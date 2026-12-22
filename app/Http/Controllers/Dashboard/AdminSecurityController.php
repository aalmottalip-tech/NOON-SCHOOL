<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSecurityController extends Controller
{
    private const MANAGED_ROLES = [
        'Admin' => 'مدير النظام',
        'Teacher' => 'معلم',
        'Student' => 'طالب',
        'Guardian' => 'ولي أمر',
    ];

    private const SCHOOL_ROLES = [
        'teacher' => 'معلم',
        'student' => 'طالب',
        'guardian' => 'ولي أمر',
    ];

    public function index(Request $request): View
    {
        return view('dashboard.admin.security.index', [
            'users' => User::query()
                ->whereHas('roles', fn (Builder $roles) => $roles
                    ->where('roles.guard_name', 'web')
                    ->whereIn('roles.name', ['Teacher', 'Student', 'Guardian']))
                ->with('roles')
                ->orderBy('role')
                ->orderBy('name')
                ->paginate(25, ['*'], 'users_page'),
            'admins' => Admin::query()->with('roles')->orderBy('name')->paginate(15, ['*'], 'admins_page'),
            'auditLogs' => AuditLog::query()->with('user')->latest('created_at')->paginate(30, ['*'], 'logs_page'),
            'roles' => self::SCHOOL_ROLES,
            'currentActorId' => $request->user()->getSchoolActorId(),
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $currentRole = $user->schoolRole();
        abort_unless($currentRole !== null, 404);

        $validated = $request->validate([
            'role' => ['required', Rule::in(array_keys(self::SCHOOL_ROLES))],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
        ]);

        if ($request->user()->getSchoolActorId() === (int) $user->getKey()) {
            return back()->withErrors(['user' => 'لا يمكن تغيير دور حسابك أو تعطيله من هذه الشاشة.']);
        }

        DB::transaction(function () use ($validated, $user): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $lockedRole = $lockedUser->schoolRole();
            abort_unless($lockedRole !== null, 404);

            $oldValues = ['role' => $lockedRole, 'status' => $lockedUser->status];
            $lockedUser->update($validated);
            $role = Role::query()->where('name', ucfirst($validated['role']))
                ->where('guard_name', 'web')
                ->firstOrFail();
            $lockedUser->syncRoles($role);

            AuditLog::log('user_access_updated', $lockedUser, $oldValues, $validated);
        });

        return back()->with('success', 'تم تحديث دور المستخدم وحالة حسابه.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'min:12'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'super_admin' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated): void {
            $legacyUser = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => 'legacy_admin',
                'status' => 'inactive',
                'password' => Hash::make(Str::random(64)),
            ]);

            $admin = Admin::query()->create([
                'legacy_user_id' => $legacyUser->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
                'password' => $validated['password'],
                'super_admin' => (bool) ($validated['super_admin'] ?? false),
            ]);
            $admin->assignRole('Admin');

            AuditLog::log('admin_account_created', $admin, null, [
                'email' => $admin->email,
                'status' => $admin->status,
                'super_admin' => $admin->super_admin,
            ]);
        });

        return back()->with('success', 'تم إنشاء حساب المدير.');
    }

    public function updateAdmin(Request $request, Admin $admin): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('admins', 'email')->ignore($admin->id),
                Rule::unique('users', 'email')->ignore($admin->legacy_user_id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'password' => ['nullable', 'confirmed', 'min:12'],
            'super_admin' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $admin): void {
            $lockedAdmin = Admin::query()->lockForUpdate()->findOrFail($admin->id);
            $superAdmin = (bool) ($validated['super_admin'] ?? false);
            $willRemoveActiveSuperAdmin = $lockedAdmin->super_admin
                && (! $superAdmin || $validated['status'] !== 'active');

            if ($willRemoveActiveSuperAdmin) {
                $activeSuperAdmins = Admin::query()
                    ->where('super_admin', true)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->count();

                if ($activeSuperAdmins <= 1) {
                    throw ValidationException::withMessages([
                        'super_admin' => 'يجب الإبقاء على مدير أعلى نشط واحد على الأقل.',
                    ]);
                }
            }

            $oldValues = [
                'email' => $lockedAdmin->email,
                'status' => $lockedAdmin->status,
                'super_admin' => $lockedAdmin->super_admin,
            ];
            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
                'super_admin' => $superAdmin,
            ];

            if (filled($validated['password'] ?? null)) {
                $attributes['password'] = $validated['password'];
            }

            $lockedAdmin->update($attributes);
            User::query()->whereKey($lockedAdmin->legacy_user_id)->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
            ]);

            AuditLog::log('admin_account_updated', $lockedAdmin, $oldValues, [
                'email' => $lockedAdmin->email,
                'status' => $lockedAdmin->status,
                'super_admin' => $lockedAdmin->super_admin,
            ]);
        });

        return back()->with('success', 'تم تحديث حساب المدير.');
    }

    public function permissions(Request $request): View
    {
        $accountType = $request->string('account_type')->toString() === 'admin' ? 'admin' : 'school';
        $guard = $accountType === 'admin' ? 'admin' : 'web';
        $userSearch = $request->string('user_search')->trim()->toString();
        $selectedUserId = $request->integer('user_id');
        $usersQuery = $accountType === 'admin'
            ? Admin::query()->select(['id', 'name', 'email', 'status'])->orderBy('name')
            : User::query()->select(['id', 'name', 'email', 'role'])
                ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.guard_name', 'web')->whereIn('roles.name', ['Teacher', 'Student', 'Guardian']))
                ->orderBy('name');

        if ($userSearch !== '') {
            $usersQuery->where(function ($query) use ($userSearch): void {
                $query->where('name', 'like', '%'.$userSearch.'%')
                    ->orWhere('email', 'like', '%'.$userSearch.'%');
            });
        }

        $selectedUser = null;
        if ($selectedUserId > 0) {
            $selectedUser = $accountType === 'admin'
                ? Admin::query()->with('permissions')->findOrFail($selectedUserId)
                : User::query()->with('permissions')
                    ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.guard_name', 'web')->whereIn('roles.name', ['Teacher', 'Student', 'Guardian']))
                    ->findOrFail($selectedUserId);
        }

        return view('dashboard.admin.security.permissions', [
            'permissions' => Permission::query()->where('guard_name', $guard)->orderBy('name')->get(),
            'roles' => Role::query()
                ->where('guard_name', $guard)
                ->whereIn('name', array_keys(self::MANAGED_ROLES))
                ->with(['permissions', 'abilities'])
                ->orderBy('name')
                ->get(),
            'roleLabels' => self::MANAGED_ROLES,
            'users' => $usersQuery->paginate(15, ['id', 'name', 'email', ...($accountType === 'admin' ? ['status'] : ['role'])], 'users_page')
                ->withQueryString(),
            'selectedUser' => $selectedUser,
            'accountType' => $accountType,
            'guard' => $guard,
            'userSearch' => $userSearch,
        ]);
    }

    public function storePermission(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guard_name' => ['required', Rule::in(['web', 'admin'])],
            'name' => [
                'required',
                'string',
                'max:125',
                'regex:/^[a-z][a-z0-9_-]*(\.[a-z][a-z0-9_-]*)+$/',
                Rule::unique('permissions', 'name')->where('guard_name', $request->input('guard_name')),
            ],
        ]);

        $permission = Permission::create($validated);
        AuditLog::log('permission_created', $permission, null, [
            'name' => $permission->name,
            'guard_name' => $permission->guard_name,
        ]);

        return back()->with('success', 'تم إنشاء الصلاحية.');
    }

    public function syncRolePermissions(Request $request, Role $role): RedirectResponse
    {
        $this->ensureManagedRole($role);
        $validated = $this->validatedDecisions($request, $role->guard_name);
        $previousDecisions = $role->permissions->mapWithKeys(
            static fn (Permission $permission): array => [$permission->id => $permission->pivot->type]
        )->all();

        $role->syncAbilityDecisions($validated);

        AuditLog::log('role_permissions_updated', $role, [
            'decisions' => $previousDecisions,
        ], [
            'decisions' => $validated,
        ]);

        return back()->with('success', 'تم تحديث قرارات صلاحيات الدور.');
    }

    public function syncUserPermissions(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->schoolRole() !== null, 404);

        $validated = $this->validatedDecisions($request, 'web');
        $previousDecisions = $user->permissions->mapWithKeys(
            static fn (Permission $permission): array => [$permission->id => $permission->pivot->type]
        )->all();

        $user->syncPermissionDecisions($validated);

        AuditLog::log('user_permissions_updated', $user, [
            'decisions' => $previousDecisions,
        ], [
            'decisions' => $validated,
        ]);

        return back()->with('success', 'تم تحديث قرارات صلاحيات المستخدم.');
    }

    public function syncAdminPermissions(Request $request, Admin $admin): RedirectResponse
    {
        $validated = $this->validatedDecisions($request, 'admin');
        $previousDecisions = $admin->permissions->mapWithKeys(
            static fn (Permission $permission): array => [$permission->id => $permission->pivot->type]
        )->all();

        $admin->syncPermissionDecisions($validated);

        AuditLog::log('admin_permissions_updated', $admin, [
            'decisions' => $previousDecisions,
        ], [
            'decisions' => $validated,
        ]);

        return back()->with('success', 'تم تحديث قرارات صلاحيات المدير.');
    }

    /**
     * @return array<int, 'allow'|'deny'|'inherit'>
     */
    private function validatedDecisions(Request $request, string $guard): array
    {
        $validated = $request->validate([
            'decisions' => ['required', 'array'],
            'decisions.*' => ['required', Rule::in(['allow', 'deny', 'inherit'])],
        ]);
        $decisions = $validated['decisions'];
        $keys = array_keys($decisions);

        if (collect($keys)->contains(static fn (string|int $key): bool => ! ctype_digit((string) $key))) {
            throw ValidationException::withMessages(['decisions' => 'مفتاح صلاحية غير صالح.']);
        }

        $knownCount = Permission::query()
            ->where('guard_name', $guard)
            ->whereIn('id', array_map('intval', $keys))
            ->count();

        if ($knownCount !== count($decisions)) {
            throw ValidationException::withMessages(['decisions' => 'إحدى الصلاحيات لا تتبع نطاق الحساب المحدد.']);
        }

        return $decisions;
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
    }

    private function ensureManagedRole(Role $role): void
    {
        abort_unless(array_key_exists($role->name, self::MANAGED_ROLES), 404);
    }
}
