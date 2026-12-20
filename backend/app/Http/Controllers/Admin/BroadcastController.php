<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBroadcastRequest;
use App\Services\BroadcastService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BroadcastController extends Controller
{
    public function __construct(private readonly BroadcastService $broadcastService) {}

    public function index(): View
    {
        $overview = $this->broadcastService->getOverview();

        return view('admin.broadcasts', compact('overview'));
    }

    public function store(StoreBroadcastRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $result = $this->broadcastService->broadcastAlert($data['body'], $data, $request->user(), $request->ip());

        return redirect()->route('admin.broadcasts')
            ->with('success', "Broadcast sent to {$result['recipients']} user(s).");
    }
}
