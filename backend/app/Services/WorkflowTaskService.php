<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\FulfillmentTask;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Workflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkflowTaskService
{
    /**
     * Daily and weekly workflows with their pending fulfillment tasks.
     *
     * @param  array{search?: string|null, status?: string|null, cadence?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function getOverview(?int $warehouseId, array $filters = []): array
    {
        $workflows = Workflow::query()
            ->withCount([
                'tasks as open_tasks_count' => fn ($q) => $q->whereIn('status', $this->openStatuses()),
                'tasks as completed_tasks_count' => fn ($q) => $q->where('status', FulfillmentTask::STATUS_COMPLETED),
            ])
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderBy('cadence')
            ->orderBy('name')
            ->get();

        $allTasks = FulfillmentTask::query()
            ->with(['workflow', 'assignee', 'purchaseOrder'])
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('id')
            ->get();

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
        $cadenceFilter = strtolower(trim((string) ($filters['cadence'] ?? '')));

        $tasks = $allTasks
            ->map(fn (FulfillmentTask $task): array => $this->formatTask($task))
            ->filter(function (array $task) use ($search, $statusFilter, $cadenceFilter): bool {
                // Default view shows only work that is still pending.
                if ($statusFilter === '' && ! in_array($task['status'], $this->openStatuses(), true)) {
                    return false;
                }

                if ($statusFilter !== '' && $statusFilter !== 'all' && $task['status'] !== $statusFilter) {
                    return false;
                }

                if ($cadenceFilter !== '' && $task['cadence'] !== $cadenceFilter) {
                    return false;
                }

                if ($search !== '') {
                    $haystack = mb_strtolower($task['title'].' '.$task['workflow'].' '.$task['assignee'].' '.$task['po_number']);

                    if (! str_contains($haystack, $search)) {
                        return false;
                    }
                }

                return true;
            })
            ->values()
            ->all();

        return [
            'workflows' => $workflows->map(fn (Workflow $workflow): array => [
                'id' => $workflow->id,
                'name' => $workflow->name,
                'cadence' => $workflow->cadence,
                'description' => $workflow->description ?? '',
                'open_tasks' => (int) $workflow->open_tasks_count,
                'completed_tasks' => (int) $workflow->completed_tasks_count,
            ])->all(),
            'tasks' => $tasks,
            'summary' => [
                'pending' => $allTasks->where('status', FulfillmentTask::STATUS_PENDING)->count(),
                'in_progress' => $allTasks->where('status', FulfillmentTask::STATUS_IN_PROGRESS)->count(),
                'overdue' => $allTasks
                    ->filter(fn (FulfillmentTask $t): bool => in_array($t->status, $this->openStatuses(), true)
                        && $t->due_at !== null && $t->due_at->isPast())
                    ->count(),
                'completed' => $allTasks->where('status', FulfillmentTask::STATUS_COMPLETED)->count(),
            ],
        ];
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public function getAssignableStaff(?int $warehouseId): array
    {
        return User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->whereIn('role', [UserRole::WarehouseStaff->value, UserRole::LogisticsCoordinator->value])
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
            ->all();
    }

    /**
     * @return array<int, array{id: int, po_number: string}>
     */
    public function getOpenPurchaseOrders(?int $warehouseId): array
    {
        return PurchaseOrder::query()
            ->whereIn('status', [
                PurchaseOrder::STATUS_ISSUED,
                PurchaseOrder::STATUS_ACKNOWLEDGED,
                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ])
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderByDesc('ordered_at')
            ->get(['id', 'po_number'])
            ->map(fn (PurchaseOrder $po): array => ['id' => $po->id, 'po_number' => $po->po_number])
            ->all();
    }

    /**
     * @param  array{name: string, cadence: string, description?: string|null}  $data
     */
    public function createWorkflow(?int $warehouseId, array $data, User $actor, ?string $ipAddress = null): Workflow
    {
        $targetWarehouseId = $warehouseId ?? Warehouse::query()->orderBy('id')->value('id');

        if ($targetWarehouseId === null) {
            throw ValidationException::withMessages(['name' => 'No warehouse exists to attach this workflow to.']);
        }

        return DB::transaction(function () use ($targetWarehouseId, $data, $actor, $ipAddress): Workflow {
            $workflow = Workflow::query()->create([
                'warehouse_id' => $targetWarehouseId,
                'name' => $data['name'],
                'cadence' => $data['cadence'],
                'description' => $data['description'] ?? null,
            ]);

            $this->log($actor, 'workflow.created', "Created {$workflow->cadence} workflow \"{$workflow->name}\".", Workflow::class, $workflow->id, $ipAddress);

            return $workflow;
        });
    }

    /**
     * @param  array{title: string, workflow_id?: int|string|null, purchase_order_id?: int|string|null, assigned_to?: int|string|null, due_at?: string|null}  $data
     */
    public function createTask(?int $warehouseId, array $data, User $actor, ?string $ipAddress = null): FulfillmentTask
    {
        $workflow = ! empty($data['workflow_id']) ? Workflow::query()->findOrFail((int) $data['workflow_id']) : null;

        if ($workflow !== null && $warehouseId !== null && (int) $workflow->warehouse_id !== $warehouseId) {
            abort(403, 'You can only add tasks to workflows of your own warehouse.');
        }

        $targetWarehouseId = $warehouseId ?? $workflow?->warehouse_id ?? Warehouse::query()->orderBy('id')->value('id');

        if ($targetWarehouseId === null) {
            throw ValidationException::withMessages(['title' => 'No warehouse exists to attach this task to.']);
        }

        if (! empty($data['purchase_order_id'])) {
            $order = PurchaseOrder::query()->findOrFail((int) $data['purchase_order_id']);

            if ((int) $order->warehouse_id !== (int) $targetWarehouseId) {
                throw ValidationException::withMessages(['purchase_order_id' => 'This purchase order belongs to another warehouse.']);
            }
        }

        $assigneeId = $this->resolveAssignee($data['assigned_to'] ?? null, (int) $targetWarehouseId);

        return DB::transaction(function () use ($targetWarehouseId, $workflow, $data, $assigneeId, $actor, $ipAddress): FulfillmentTask {
            $task = FulfillmentTask::query()->create([
                'workflow_id' => $workflow?->id,
                'warehouse_id' => $targetWarehouseId,
                'purchase_order_id' => ! empty($data['purchase_order_id']) ? (int) $data['purchase_order_id'] : null,
                'assigned_to' => $assigneeId,
                'title' => $data['title'],
                'status' => FulfillmentTask::STATUS_PENDING,
                'due_at' => $data['due_at'] ?? null,
            ]);

            $this->log($actor, 'fulfillment_task.created', "Created fulfillment task \"{$task->title}\".", FulfillmentTask::class, $task->id, $ipAddress);

            return $task;
        });
    }

    /**
     * Update the status (and optionally the assignee) of a fulfillment task.
     *
     * @param  array{status: string, assigned_to?: int|string|null}  $data
     */
    public function updateTask(?int $warehouseId, FulfillmentTask $task, array $data, User $actor, ?string $ipAddress = null): FulfillmentTask
    {
        if ($warehouseId !== null && (int) $task->warehouse_id !== $warehouseId) {
            abort(403, 'You are not authorized to modify a task from another warehouse.');
        }

        if (in_array($task->status, [FulfillmentTask::STATUS_COMPLETED, FulfillmentTask::STATUS_CANCELLED], true)) {
            if ($data['status'] !== $task->status) {
                throw ValidationException::withMessages([
                    'status' => "Task \"{$task->title}\" is already {$task->status} and cannot be reopened.",
                ]);
            }

            if (array_key_exists('assigned_to', $data) && (int) ($data['assigned_to'] ?? 0) !== (int) ($task->assigned_to ?? 0)) {
                throw ValidationException::withMessages([
                    'assigned_to' => "Task \"{$task->title}\" is already {$task->status} and cannot be reassigned.",
                ]);
            }
        }

        $assigneeId = array_key_exists('assigned_to', $data)
            ? $this->resolveAssignee($data['assigned_to'], $warehouseId)
            : $task->assigned_to;

        return DB::transaction(function () use ($task, $data, $assigneeId, $actor, $ipAddress): FulfillmentTask {
            $previous = $task->status;

            $task->status = $data['status'];
            $task->assigned_to = $assigneeId;
            $task->save();

            $this->log(
                $actor,
                'fulfillment_task.updated',
                "Task \"{$task->title}\" moved from {$previous} to {$task->status}.",
                FulfillmentTask::class,
                $task->id,
                $ipAddress
            );

            return $task->fresh(['workflow', 'assignee']);
        });
    }

    /**
     * @return array<int, string>
     */
    private function openStatuses(): array
    {
        return [FulfillmentTask::STATUS_PENDING, FulfillmentTask::STATUS_IN_PROGRESS];
    }

    private function resolveAssignee(int|string|null $userId, ?int $warehouseId): ?int
    {
        if ($userId === null || $userId === '') {
            return null;
        }

        $user = User::query()->findOrFail((int) $userId);

        if ($warehouseId !== null && (int) $user->warehouse_id !== $warehouseId) {
            throw ValidationException::withMessages(['assigned_to' => 'The assignee does not belong to your warehouse.']);
        }

        return $user->id;
    }

    private function log(User $actor, string $action, string $description, string $subjectType, int $subjectId, ?string $ipAddress): void
    {
        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTask(FulfillmentTask $task): array
    {
        $open = in_array($task->status, $this->openStatuses(), true);

        return [
            'id' => $task->id,
            'title' => $task->title,
            'status' => $task->status,
            'workflow' => $task->workflow?->name ?? 'Ad hoc',
            'cadence' => $task->workflow?->cadence ?? '',
            'assignee_id' => $task->assigned_to,
            'assignee' => $task->assignee?->name ?? 'Unassigned',
            'po_number' => $task->purchaseOrder?->po_number ?? '—',
            'due_at' => $task->due_at?->format('Y-m-d h:i A') ?? 'No due date',
            'is_overdue' => $open && $task->due_at !== null && $task->due_at->isPast(),
        ];
    }
}
