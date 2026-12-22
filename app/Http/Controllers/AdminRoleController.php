<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminRoleController extends Controller
{
    public function index()
    {
        $roles = Role::query()
            ->withCount('users')
            ->orderByDesc('is_locked')
            ->orderBy('id')
            ->get();

        $assignableCount = count($this->assignablePermissionKeys());
        $totalPermissions = count(User::allPermissionKeys());

        $stats = [
            'total' => $roles->count(),
            'custom' => $roles->where('is_locked', false)->count(),
            'assigned_staff' => User::query()->whereIn('role', $roles->pluck('key')->all())->count(),
            'permissions' => $totalPermissions,
        ];

        return view('admin.roles.index', compact('roles', 'stats', 'assignableCount', 'totalPermissions'));
    }

    public function create()
    {
        $role = new Role([
            'permissions' => [],
            'is_locked' => false,
        ]);

        return view('admin.roles.create', $this->formData($role, []));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $this->validateRole($request);
        $key = (string) $data['key'];

        if (in_array($key, ['admin', 'customer', 'vendor'], true)) {
            throw ValidationException::withMessages([
                'key' => 'هذا المفتاح محجوز لنظام الأدوار الأساسي، اختر مفتاحاً آخر.',
            ]);
        }

        $role = Role::create([
            'key' => $key,
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'permissions' => $this->normalizeSubmittedPermissions($request),
            'is_locked' => false,
        ]);

        $logger->created($role, $role->label);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'تم إنشاء الدور «' . $role->label . '» وتحديد صلاحياته بنجاح!');
    }

    public function edit(Role $role)
    {
        $selected = $role->isAdmin()
            ? $this->assignablePermissionKeys()
            : ($role->permissions ?? []);

        return view('admin.roles.edit', $this->formData($role, (array) $selected));
    }

    public function update(Request $request, Role $role, ActivityLogger $logger)
    {
        if (! $role->isEditable()) {
            throw ValidationException::withMessages([
                'role' => 'دور مدير النظام محمي ولا يمكن تعديل صلاحياته.',
            ]);
        }

        $data = $this->validateRole($request, $role);
        $before = $role->getAttributes();

        $role->label = $data['label'];
        $role->description = $data['description'] ?? null;
        $role->permissions = $this->normalizeSubmittedPermissions($request);
        $role->save();

        $logger->updated($role, $before, $role->label);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'تم تحديث دور «' . $role->label . '» وصلاحياته بنجاح!');
    }

    public function destroy(Role $role, ActivityLogger $logger)
    {
        if (! $role->isEditable()) {
            return back()->with('error', 'لا يمكن حذف هذا الدور لأنه دور أساسي محمي.');
        }

        $usersCount = User::query()->where('role', $role->key)->count();

        if ($usersCount > 0) {
            return back()->with(
                'error',
                'لا يمكن حذف الدور «' . $role->label . '» لأنه مسند حالياً إلى ' . $usersCount . ' موظف. انقل الموظفين إلى دور آخر أولاً.'
            );
        }

        $label = $role->label;
        $role->delete();
        $logger->deleted($role, $label);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'تم حذف الدور «' . $label . '» بنجاح!');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Role $role, array $selectedPermissions): array
    {
        return [
            'role' => $role,
            'selectedPermissions' => array_values(array_map('strval', $selectedPermissions)),
            'permissionGroups' => collect(config('permissions.groups', []))
                ->reject(fn ($group, $key) => $key === 'administration')
                ->filter(fn ($group, $key) => ! in_array($key, ['staff', 'roles'], true))
                ->all(),
            'permissionCount' => count($this->assignablePermissionKeys()),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function assignablePermissionKeys(): array
    {
        return array_values(array_diff(
            User::allPermissionKeys(),
            (array) config('permissions.admin_only_permissions', []),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRole(Request $request, ?Role $role = null): array
    {
        $assignable = $this->assignablePermissionKeys();

        $rules = [
            'label' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($assignable)],
        ];

        if ($role === null) {
            $rules['key'] = [
                'required',
                'string',
                'max:40',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('roles', 'key'),
                Rule::notIn(['admin', 'customer', 'vendor']),
            ];
        }

        return $request->validate($rules, [
            'key.required' => 'أدخل مفتاح الدور.',
            'key.max' => 'مفتاح الدور لا يتجاوز 40 حرفاً.',
            'key.regex' => 'مفتاح الدور يبدأ بحرف إنجليزي صغير ويحتوي أحرفاً صغيرة وأرقاماً وشرطات سفلية فقط.',
            'key.unique' => 'هذا المفتاح مستخدم لدور آخر.',
            'key.not_in' => 'هذا المفتاح محجوز لنظام الأدوار الأساسي.',
            'label.required' => 'أدخل اسم الدور.',
            'label.max' => 'اسم الدور لا يتجاوز 100 حرف.',
            'description.max' => 'وصف الدور لا يتجاوز 500 حرف.',
            'permissions.array' => 'صيغة الصلاحيات غير صالحة.',
            'permissions.*.in' => 'إحدى الصلاحيات المحددة غير صالحة أو محصورة بمدير النظام.',
        ], [
            'key' => 'مفتاح الدور',
            'label' => 'اسم الدور',
            'description' => 'وصف الدور',
            'permissions' => 'الصلاحيات',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function normalizeSubmittedPermissions(Request $request): array
    {
        $assignable = $this->assignablePermissionKeys();
        $submitted = array_map('strval', (array) $request->input('permissions', []));
        $filtered = array_values(array_intersect($submitted, $assignable));

        return User::normalizePermissionList($filtered);
    }
}
