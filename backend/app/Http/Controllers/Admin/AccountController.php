<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAccountRequest;
use App\Http\Requests\Admin\UpdateAccountRequest;
use App\Http\Requests\Admin\UpdateAccountStatusRequest;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private readonly AccountManagementService $accountService) {}

    public function index(Request $request): View
    {
        $overview = $this->accountService->getOverview($request->only(['search', 'role', 'status']));
        $warehouses = Warehouse::query()->orderBy('name')->get(['id', 'name']);
        $roles = AccountManagementService::manageableRoleValues();

        // ?edit=ID switches the form card to "Edit account" (administrator accounts are never editable)
        $editing = $request->filled('edit')
            ? User::query()->with('supplier')->where('role', '!=', \App\Enums\UserRole::Administrator->value)->find((int) $request->input('edit'))
            : null;

        return view('admin.accounts', compact('overview', 'warehouses', 'roles', 'editing'));
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $user = $this->accountService->manageAccount(null, AccountManagementService::ACTION_CREATE, $request->user(), $request->validated(), $request->ip());

        return redirect()->route('admin.accounts')->with('success', "Account created for {$user->name}.");
    }

    public function update(UpdateAccountRequest $request, User $user): RedirectResponse
    {
        $updated = $this->accountService->manageAccount($user, AccountManagementService::ACTION_UPDATE, $request->user(), $request->validated(), $request->ip());

        return redirect()->route('admin.accounts')->with('success', "Account for {$updated->name} updated.");
    }

    public function updateStatus(UpdateAccountStatusRequest $request, User $user): RedirectResponse
    {
        $action = $request->validated('status') === User::STATUS_ACTIVE ? AccountManagementService::ACTION_ACTIVATE : AccountManagementService::ACTION_DEACTIVATE;
        $updated = $this->accountService->manageAccount($user, $action, $request->user(), [], $request->ip());

        return redirect()->route('admin.accounts')->with('success', "Account for {$updated->name} is now {$updated->status}.");
    }
}
