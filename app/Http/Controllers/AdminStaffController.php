<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminStaffController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->q);
        $roleFilter = (string) $request->role;
        $staffRoles = config('permissions.staff_roles', []);

        $query = User::query()
            ->whereIn('role', $staffRoles)
            ->withCount('orders');

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        if ($roleFilter !== '' && in_array($roleFilter, $staffRoles, true)) {
            $query->where('role', $roleFilter);
        }

        $staff = $query
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $allStaff = User::query()->whereIn('role', $staffRoles)->get(['role', 'is_active']);

        $stats = [
            'total' => $allStaff->count(),
            'active' => $allStaff->where('is_active', true)->count(),
            'admins' => $allStaff->where('role', User::ROLE_ADMIN)->count(),
            'employees' => $allStaff->where('role', '!=', User::ROLE_ADMIN)->count(),
        ];

        return view('admin.staff.index', compact('staff', 'stats', 'search', 'roleFilter', 'staffRoles'));
    }

    public function create()
    {
        $member = new User([
            'role' => User::ROLE_ORDERS,
            'is_active' => true,
        ]);

        return view('admin.staff.create', $this->formData($member, (array) config('permissions.roles.' . User::ROLE_ORDERS, [])));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $this->validateStaff($request);
        $role = (string) $data['role'];

        $member = new User();
        $member->name = $data['name'];
        $member->email = $data['email'];
        $member->phone = $data['phone'] ?? null;
        $member->password = Hash::make($data['password']);
        $member->forceFill([
            'role' => $role,
            'permissions' => $this->resolvePermissions($request, $role, null),
            'is_active' => $request->boolean('is_active', true),
        ]);
        $member->save();

        $logger->created($member, $member->name);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', 'تم إضافة الموظف «' . $member->name . '» بدور ' . $member->role_label . ' بنجاح!');
    }

    public function edit(User $staff)
    {
        $this->ensureStaff($staff);

        $selected = $staff->isAdmin()
            ? []
            : ($staff->usesCustomPermissions()
                ? $staff->effectivePermissions()
                : (array) config('permissions.roles.' . $staff->role, []));

        return view('admin.staff.edit', $this->formData($staff, $selected));
    }

    public function update(Request $request, User $staff, ActivityLogger $logger)
    {
        $this->ensureStaff($staff);
        $data = $this->validateStaff($request, $staff);
        $newRole = (string) $data['role'];
        $newActive = $request->has('is_active') ? $request->boolean('is_active') : ($staff->is_active ?? true);

        if ($staff->is($this->currentUser())) {
            if ($newRole !== User::ROLE_ADMIN) {
                throw ValidationException::withMessages([
                    'role' => 'لا يمكنك تغيير دورك أو إزالة صلاحيات المدير عن حسابك بنفسك.',
                ]);
            }

            if (! $newActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'لا يمكنك تعطيل حسابك بنفسك.',
                ]);
            }
        }

        $losesActiveAdmin = $staff->isAdmin() && $staff->is_active
            && ! ($newRole === User::ROLE_ADMIN && $newActive);

        if ($losesActiveAdmin && $this->activeAdminCount() <= 1) {
            throw ValidationException::withMessages([
                $newRole !== User::ROLE_ADMIN ? 'role' : 'is_active' => 'يجب أن يبقى مدير نظام نشط واحد على الأقل.',
            ]);
        }

        $before = $staff->getAttributes();

        $staff->name = $data['name'];
        $staff->email = $data['email'];
        $staff->phone = $data['phone'] ?? null;

        if (! empty($data['password'])) {
            $staff->password = Hash::make($data['password']);
        }

        $staff->forceFill([
            'role' => $newRole,
            'permissions' => $this->resolvePermissions($request, $newRole, $staff),
            'is_active' => $newActive,
        ]);
        $staff->save();

        $logger->updated($staff, $before, $staff->name);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', 'تم تحديث بيانات الموظف «' . $staff->name . '» وصلاحياته بنجاح!');
    }

    public function toggle(User $staff, ActivityLogger $logger)
    {
        $this->ensureStaff($staff);

        if ($staff->is($this->currentUser())) {
            return back()->with('error', 'لا يمكنك تعطيل حسابك بنفسك.');
        }

        if ($staff->is_active && $staff->isAdmin() && $this->activeAdminCount() <= 1) {
            return back()->with('error', 'يجب أن يبقى مدير نظام نشط واحد على الأقل.');
        }

        $before = $staff->getAttributes();
        $staff->forceFill(['is_active' => ! $staff->is_active]);
        $staff->save();

        $logger->updated($staff, $before, $staff->name);

        return back()->with('success', $staff->is_active
            ? 'تم تفعيل حساب الموظف «' . $staff->name . '».'
            : 'تم تعطيل حساب الموظف «' . $staff->name . '».');
    }

    public function destroy(User $staff, ActivityLogger $logger)
    {
        $this->ensureStaff($staff);

        if ($staff->is($this->currentUser())) {
            return back()->with('error', 'لا يمكنك حذف حسابك الحالي.');
        }

        if ($staff->isAdmin() && $staff->is_active && $this->activeAdminCount() <= 1) {
            return back()->with('error', 'يجب أن يبقى مدير نظام نشط واحد على الأقل.');
        }

        if ($staff->orders()->exists()) {
            return back()->with('error', 'لا يمكن حذف هذا الموظف لأنه مرتبط بطلبات مسجلة. يمكنك تعطيل حسابه بدلاً من ذلك.');
        }

        $name = $staff->name;
        $staff->delete();
        $logger->deleted($staff, $name);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', 'تم حذف الموظف «' . $name . '» بنجاح!');
    }

    private function currentUser(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    private function ensureStaff(User $staff): void
    {
        if (! in_array($staff->role, config('permissions.staff_roles', []), true)) {
            abort(404);
        }
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $member, array $selectedPermissions): array
    {
        return [
            'member' => $member,
            'selectedPermissions' => array_values(array_map('strval', $selectedPermissions)),
            'staffRoles' => config('permissions.staff_roles', []),
            'permissionGroups' => collect(config('permissions.groups', []))
                ->reject(fn ($group, $key) => $key === 'administration')
                ->all(),
            'roleDefaults' => config('permissions.roles', []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateStaff(Request $request, ?User $staff = null): array
    {
        $staffRoles = config('permissions.staff_roles', []);
        $validPermissions = array_values(array_diff(User::allPermissionKeys(), config('permissions.admin_only_permissions', [])));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$staff ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in($staffRoles)],
            'is_active' => ['nullable', 'boolean'],
            'permissions_submitted' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($validPermissions)],
        ], [
            'name.required' => 'أدخل اسم الموظف.',
            'name.max' => 'اسم الموظف لا يتجاوز 255 حرفاً.',
            'email.required' => 'أدخل البريد الإلكتروني.',
            'email.email' => 'البريد الإلكتروني غير صالح.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم لحساب آخر.',
            'phone.max' => 'رقم الهاتف لا يتجاوز 30 رقماً.',
            'password.required' => 'أدخل كلمة المرور.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'role.required' => 'اختر دور الموظف.',
            'role.in' => 'الدور المحدد غير صالح.',
            'permissions.*.in' => 'إحدى الصلاحيات المحددة غير صالحة.',
        ], [
            'name' => 'اسم الموظف',
            'email' => 'البريد الإلكتروني',
            'phone' => 'رقم الهاتف',
            'password' => 'كلمة المرور',
            'role' => 'الدور',
            'is_active' => 'حالة الحساب',
            'permissions' => 'الصلاحيات',
        ]);

        return $data;
    }

    /**
     * @return array<int, string>|null
     */
    private function resolvePermissions(Request $request, string $role, ?User $existing): ?array
    {
        if ($role === User::ROLE_ADMIN) {
            return null;
        }

        if ($request->boolean('permissions_submitted')) {
            return array_values(array_unique(array_map('strval', (array) $request->input('permissions', []))));
        }

        if ($existing && $existing->role === $role) {
            return $existing->permissions;
        }

        // عند تغيير الدور بدون تخصيص، استخدم صلاحيات الدور الافتراضية.
        return null;
    }
}
