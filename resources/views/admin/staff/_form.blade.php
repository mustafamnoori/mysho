@php
    $isEdit = $member->exists;
    $roleValue = old('role', $member->role ?? 'orders_staff');
    $activeValue = old('is_active', $member->is_active ?? true);
    $selected = array_map('strval', (array) old('permissions', $selectedPermissions));
    $isAdminRole = $roleValue === 'admin';
    $permissionMode = old('permission_mode', $isEdit && $member->usesCustomPermissions() ? 'custom' : 'role');
    $totalPermissionCount = collect($permissionGroups)->sum(fn ($group) => count($group['permissions'] ?? []));
@endphp

<form action="{{ $isEdit ? route('admin.staff.update', $member) : route('admin.staff.store') }}" method="POST" class="space-y-6"
      data-staff-form
      data-role-defaults="{{ json_encode($roleDefaults, JSON_UNESCAPED_UNICODE) }}">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
        <h2 class="mb-5 border-b border-gray-100 pb-4 text-lg font-bold text-gray-900 dark:border-gray-700 dark:text-white">
            <i class="fa-solid fa-id-card ml-1 text-sheinPink"></i> البيانات الأساسية
        </h2>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم الموظف <span class="text-sheinPink">*</span></label>
                <input type="text" name="name" value="{{ old('name', $member->name) }}" required maxlength="255"
                       class="w-full rounded-xl border-2 {{ $errors->has('name') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="الاسم الكامل">
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">البريد الإلكتروني <span class="text-sheinPink">*</span></label>
                <input type="email" name="email" value="{{ old('email', $member->email) }}" required maxlength="255" dir="ltr"
                       class="w-full rounded-xl border-2 {{ $errors->has('email') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="employee@example.com">
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رقم الهاتف (اختياري)</label>
                <input type="text" name="phone" value="{{ old('phone', $member->phone) }}" maxlength="30" dir="ltr"
                       class="w-full rounded-xl border-2 {{ $errors->has('phone') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="07XXXXXXXXX">
                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
            </div>

            <div class="md:col-span-2">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-100 bg-sheinLight/60 p-4 dark:border-gray-700 dark:bg-gray-900/40">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked((bool) $activeValue)
                           class="h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
                    <span>
                        <span class="block text-sm font-bold text-gray-800 dark:text-gray-200">الحساب مفعّل</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">عند التعطيل لن يتمكن الموظف من تسجيل الدخول أو الوصول للوحة التحكم.</span>
                    </span>
                </label>
                <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">
                    كلمة المرور @if(! $isEdit)<span class="text-sheinPink">*</span>@endif
                </label>
                <input type="password" name="password" @if(! $isEdit) required @endif minlength="8" autocomplete="new-password"
                       class="w-full rounded-xl border-2 {{ $errors->has('password') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="8 أحرف على الأقل">
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                @if($isEdit)
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">اتركها فارغة إن لم ترغب بتغيير كلمة المرور.</p>
                @endif
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">تأكيد كلمة المرور</label>
                <input type="password" name="password_confirmation" @if(! $isEdit) required @endif minlength="8" autocomplete="new-password"
                       class="w-full rounded-xl border-2 border-transparent bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                       placeholder="أعد كتابة كلمة المرور">
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4 dark:border-gray-700">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                <i class="fa-solid fa-user-shield ml-1 text-sheinPink"></i> الدور والصلاحيات
            </h2>
            <a href="{{ route('admin.roles.index') }}" class="text-xs font-bold text-sheinPink hover:underline">
                إدارة الأدوار والصلاحيات
            </a>
        </div>

        <div class="mb-6 max-w-xl">
            <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">دور الموظف</label>
            <select name="role" data-staff-role required
                    class="w-full rounded-xl border-2 {{ $errors->has('role') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900">
                @foreach($staffRoles as $roleKey => $roleLabel)
                    <option value="{{ $roleKey }}" @selected($roleValue === $roleKey)>{{ $roleLabel }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
            <div class="mt-2 space-y-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                @foreach($roleDescriptions as $roleKey => $roleDescription)
                    @if(filled($roleDescription))
                        <p data-role-description="{{ $roleKey }}" @if($roleValue !== $roleKey) hidden @endif>
                            {{ $roleDescription }}
                        </p>
                    @endif
                @endforeach
            </div>
        </div>

        <div data-staff-admin-note class="rounded-xl border border-pink-100 bg-pink-50/70 p-4 text-sm font-bold text-sheinPink dark:border-pink-900/30 dark:bg-pink-900/10" @if(! $isAdminRole) hidden @endif>
            <i class="fa-solid fa-circle-info ml-1"></i>
            مدير النظام يمتلك جميع الصلاحيات تلقائياً ولا يمكن تقييدها.
        </div>

        <div data-staff-mode-box @if($isAdminRole) hidden @endif>
            <input type="hidden" name="permissions_submitted" value="1">
            <p class="mb-3 text-sm font-bold text-gray-700 dark:text-gray-300">طريقة تحديد الصلاحيات</p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $permissionMode !== 'custom' ? 'border-sheinPink bg-pink-50/60 dark:bg-pink-900/10' : 'border-gray-200 dark:border-gray-700' }}">
                    <input type="radio" name="permission_mode" value="role" data-permission-mode @checked($permissionMode !== 'custom')
                           class="mt-0.5 h-4 w-4 border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-700">
                    <span>
                        <span class="block text-sm font-bold text-gray-800 dark:text-gray-100">صلاحيات الدور الافتراضية</span>
                        <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">يرث الموظف الصلاحيات الحالية للدور، وأي تعديل مستقبلي على الدور ينتقل إليه تلقائياً.</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition {{ $permissionMode === 'custom' ? 'border-sheinPink bg-pink-50/60 dark:bg-pink-900/10' : 'border-gray-200 dark:border-gray-700' }}">
                    <input type="radio" name="permission_mode" value="custom" data-permission-mode @checked($permissionMode === 'custom')
                           class="mt-0.5 h-4 w-4 border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-700">
                    <span>
                        <span class="block text-sm font-bold text-gray-800 dark:text-gray-100">صلاحيات مخصصة لهذا الموظف</span>
                        <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">حدّد كل صلاحية يدوياً بشكل مفصل دون التأثر بتعديلات الدور.</span>
                    </span>
                </label>
            </div>
            <x-input-error :messages="$errors->get('permission_mode')" class="mt-2" />
        </div>

        <div data-staff-permissions class="mt-6" @if($isAdminRole || $permissionMode !== 'custom') hidden @endif>
            <div class="mb-4 flex flex-col gap-3 rounded-xl border border-gray-100 bg-sheinLight/60 p-4 dark:border-gray-700 dark:bg-gray-900/40 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-extrabold text-gray-800 dark:text-gray-100">الصلاحيات المفصلة</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        تم تحديد <span data-permissions-count class="font-extrabold text-sheinPink">{{ count($selected) }}</span>
                        من {{ $totalPermissionCount }} صلاحية. عند منح أي صلاحية في قسم تُضاف صلاحية العرض تلقائياً.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-select-all-permissions class="rounded-lg bg-gray-900 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                        تحديد الكل
                    </button>
                    <button type="button" data-clear-all-permissions class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-600 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        إلغاء تحديد الكل
                    </button>
                </div>
            </div>
            <x-input-error :messages="$errors->get('permissions')" class="mb-3" />
            <x-input-error :messages="$errors->get('permissions.*')" class="mb-3" />

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" data-permissions-editor>
                @foreach($permissionGroups as $groupKey => $group)
                    <div class="rounded-xl border border-gray-100 bg-sheinLight/50 p-4 dark:border-gray-700 dark:bg-gray-900/40" data-permission-group>
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <label class="flex cursor-pointer items-center gap-2 text-sm font-extrabold text-gray-800 dark:text-gray-100">
                                <input type="checkbox" data-group-toggle title="تحديد أو إلغاء كل صلاحيات القسم"
                                       class="h-4 w-4 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-700">
                                <i class="fa-solid {{ $group['icon'] ?? 'fa-lock' }} text-sheinPink"></i>
                                {{ $group['label'] }}
                            </label>
                            <span class="shrink-0 rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                <span data-group-checked>0</span> / {{ count($group['permissions']) }}
                            </span>
                        </div>
                        <div class="space-y-2">
                            @foreach($group['permissions'] as $permissionKey => $permissionLabel)
                                <label class="flex cursor-pointer items-start gap-2.5 rounded-lg bg-white px-3 py-2 text-sm transition hover:bg-pink-50/40 dark:bg-gray-800 dark:hover:bg-gray-700/60">
                                    <input type="checkbox" name="permissions[]" value="{{ $permissionKey }}"
                                           data-permission-checkbox
                                           data-permission-group-key="{{ $groupKey }}"
                                           @checked(in_array($permissionKey, $selected, true))
                                           @disabled($isAdminRole || $permissionMode !== 'custom')
                                           class="mt-0.5 h-4 w-4 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-700">
                                    <span class="leading-5 text-gray-700 dark:text-gray-200">{{ $permissionLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('permissions.*')" class="mt-3" />
        </div>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row">
        <button type="submit" class="flex-1 rounded-xl bg-sheinPink py-3.5 text-lg font-bold text-white shadow-lg transition hover:bg-red-600">
            {{ $isEdit ? 'حفظ التعديلات' : 'إضافة الموظف' }}
        </button>
        <a href="{{ route('admin.staff.index') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-6 py-3.5 font-bold text-gray-600 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
            إلغاء
        </a>
    </div>
</form>
