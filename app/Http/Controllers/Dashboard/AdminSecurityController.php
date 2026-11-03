<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminSecurityController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard.admin.security.index', [
            'users' => User::query()->with('roles')->orderBy('role')->orderBy('name')->paginate(25, ['*'], 'users_page'),
            'auditLogs' => AuditLog::query()->with('user')->latest('created_at')->paginate(30, ['*'], 'logs_page'),
            'roles' => ['admin' => 'Admin', 'teacher' => 'Teacher', 'student' => 'Student', 'guardian' => 'Guardian'],
            'currentUserId' => $request->user()->id,
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'teacher', 'student', 'guardian'])],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
        ]);

        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'لا يمكن تغيير دور حسابك أو تعطيله من هذه الشاشة.']);
        }

        DB::transaction(function () use ($validated, $user): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $willStopBeingActiveAdmin = $lockedUser->isAdmin()
                && ($validated['role'] !== 'admin' || $validated['status'] !== 'active');

            if ($willStopBeingActiveAdmin && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'يجب الإبقاء على مدير نشط واحد على الأقل في النظام.',
                ]);
            }

            $oldValues = ['role' => $lockedUser->role, 'status' => $lockedUser->status];
            $lockedUser->update($validated);
            $role = Role::where('name', $this->roleName($validated['role']))
                ->where('guard_name', 'web')
                ->firstOrFail();
            $lockedUser->syncRoles([$role]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            AuditLog::log('user_access_updated', $lockedUser, $oldValues, $validated);
        });

        return back()->with('success', 'تم تحديث دور المستخدم وحالة حسابه.');
    }

    private function roleName(string $role): string
    {
        return match ($role) {
            'admin' => 'Admin',
            'teacher' => 'Teacher',
            'student' => 'Student',
            'guardian' => 'Guardian',
        };
    }
}
