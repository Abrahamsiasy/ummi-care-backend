<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Services\RolePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Role::class);

        return view('settings.roles.index', [
            'roles' => Role::query()->with('permissions')->orderBy('name')->get(),
            'permissions' => RolePermissionService::permissions(),
            'locked' => [RoleName::SuperAdmin->value, RoleName::Mother->value],
        ]);
    }

    public function update(Request $request, Role $role, RolePermissionService $service): RedirectResponse
    {
        $this->authorize('update', $role);
        $service->sync($role, $request->input('permissions', []));

        return back()->with('success', __('settings.saved'));
    }
}
