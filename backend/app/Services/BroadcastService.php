<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Broadcast;
use App\Models\User;
use App\Notifications\SystemBroadcastNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Feature 20: system-wide broadcast and emergency notifications.
 * Mirrors Administrator::broadcastAlert(message) and Notification::send() in the class diagram.
 */
class BroadcastService
{
    /**
     * @return array<string, mixed>
     */
    public function getOverview(): array
    {
        $broadcasts = Broadcast::query()
            ->with('author')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit(20)
            ->get();

        $history = $broadcasts->map(function (Broadcast $b): array {
            $stats = DatabaseNotification::query()
                ->where('type', SystemBroadcastNotification::class)
                ->where('data->broadcast_id', $b->id)
                ->selectRaw('count(*) as sent, sum(case when read_at is null then 0 else 1 end) as read_count')
                ->first();

            return [
                'id' => $b->id,
                'title' => $b->title,
                'body' => $b->body,
                'severity' => $b->severity,
                'audience' => $b->audience,
                'author' => $b->author?->name ?? '—',
                'published_at' => $b->published_at?->format('Y-m-d h:i A') ?? '—',
                'sent' => (int) ($stats->sent ?? 0),
                'read' => (int) ($stats->read_count ?? 0),
            ];
        })->all();

        return [
            'history' => $history,
            'summary' => [
                'total' => Broadcast::query()->count(),
                'emergency' => Broadcast::query()->where('severity', Broadcast::SEVERITY_EMERGENCY)->count(),
                'last_24h' => Broadcast::query()->where('published_at', '>=', now()->subDay())->count(),
            ],
            'audiences' => array_merge([Broadcast::AUDIENCE_ALL], array_map(fn (UserRole $r) => $r->value, UserRole::cases())),
            'severities' => Broadcast::SEVERITIES,
        ];
    }

    /**
     * Administrator::broadcastAlert(message): delivers the message as a notification
     * to every active user in the audience (Notification "sent to" User 0..*).
     *
     * @param  array{title: string, severity: string, audience: string}  $data
     * @return array{broadcast: Broadcast, recipients: int}
     */
    public function broadcastAlert(string $message, array $data, User $actor, ?string $ipAddress = null): array
    {
        $data['body'] = $message;

        return DB::transaction(function () use ($data, $actor, $ipAddress): array {
            $broadcast = Broadcast::query()->create([
                'created_by' => $actor->id,
                'title' => $data['title'],
                'body' => $data['body'],
                'severity' => $data['severity'],
                'audience' => $data['audience'],
                'published_at' => now(),
            ]);

            $recipients = User::query()
                ->where('status', User::STATUS_ACTIVE)
                ->when($data['audience'] !== Broadcast::AUDIENCE_ALL, fn ($q) => $q->where('role', $data['audience']))
                ->get();

            Notification::send($recipients, new SystemBroadcastNotification($broadcast));

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'broadcast.published',
                'description' => "Published {$broadcast->severity} broadcast \"{$broadcast->title}\" to {$recipients->count()} user(s).",
                'subject_type' => Broadcast::class,
                'subject_id' => $broadcast->id,
                'ip_address' => $ipAddress,
            ]);

            return ['broadcast' => $broadcast, 'recipients' => $recipients->count()];
        });
    }

    /**
     * Notices (broadcasts and approval decisions) received by one user, newest first.
     *
     * @return array{notices: \Illuminate\Support\Collection, unread: int}
     */
    public function inboxFor(User $user): array
    {
        return [
            'notices' => $user->notifications()->latest()->limit(50)->get(),
            'unread' => $user->unreadNotifications()->count(),
        ];
    }

    public function markRead(User $user, string $id): void
    {
        $user->notifications()->whereKey($id)->firstOrFail()->markAsRead();
    }

    public function markAllRead(User $user): void
    {
        $user->unreadNotifications->markAsRead();
    }
}
