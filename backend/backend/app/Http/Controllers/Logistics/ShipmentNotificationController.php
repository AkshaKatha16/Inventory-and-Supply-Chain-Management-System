<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Logistics\StoreShipmentNotificationRequest;
use App\Services\ShipmentNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentNotificationController extends Controller
{
    public function __construct(
        private readonly ShipmentNotificationService $notificationService
    ) {}

    /**
     * Display dispatch and delay notifications for logistics coordinators and warehouse staff.
     */
    public function index(Request $request): View
    {
        $notifications = $this->notificationService->getNotificationsForUser(
            $request->user(),
            $request->only(['search', 'type', 'state'])
        );

        return view('logistics.notifications', compact('notifications'));
    }

    /**
     * Broadcast a dispatch or delay notification to the chosen role audience.
     */
    public function store(StoreShipmentNotificationRequest $request): RedirectResponse
    {
        $result = $this->notificationService->sendNotification(
            $request->user(),
            $request->validated(),
            $request->ip()
        );

        $statusLabel = $result['type'] === 'delayed' ? 'Delayed' : 'Dispatched';

        return redirect()
            ->route('logistics.notifications')
            ->with('success', "{$statusLabel} notification for {$result['tracking_number']} sent to {$result['recipients_count']} recipient(s).");
    }

    /**
     * Mark a single dispatch or delay notification as read.
     */
    public function markAsRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $this->notificationService->markAsRead($request->user(), $id);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'id' => $id]);
        }

        return redirect()
            ->route('logistics.notifications')
            ->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all visible dispatch and delay notifications as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $updated = $this->notificationService->markAllAsRead($request->user());

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'updated' => $updated]);
        }

        return redirect()
            ->route('logistics.notifications')
            ->with('success', $updated > 0 ? "Marked {$updated} notification(s) as read." : 'All notifications are already read.');
    }
}
