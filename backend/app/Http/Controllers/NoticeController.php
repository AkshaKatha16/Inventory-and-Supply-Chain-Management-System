<?php

namespace App\Http\Controllers;

use App\Services\BroadcastService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inbox where every role reads broadcasts (F20) and approval decisions (F16).
 */
class NoticeController extends Controller
{
    public function __construct(private readonly BroadcastService $broadcastService) {}

    public function index(Request $request): View
    {
        $inbox = $this->broadcastService->inboxFor($request->user());

        return view('notices.index', compact('inbox'));
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $this->broadcastService->markRead($request->user(), $id);

        return redirect()->route('notices.index');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $this->broadcastService->markAllRead($request->user());

        return redirect()->route('notices.index')->with('success', 'All notices marked as read.');
    }
}
