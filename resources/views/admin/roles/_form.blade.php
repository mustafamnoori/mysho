@php
    $isEdit = $role->exists;
    $isLocked = $isEdit && ! $role->isEditable();
    $selected = array_map('strval', (array) old('permissions', $selectedPermissions));
    $totalPermissionCount = collect($permissionGroups)->sum(fn ($group) => count($group['permissions'] ?? []));
    $formAction = $isEdit ? route('admin.roles.update', $role) : route('admin.roles.store');
@endphp

<form action="{{ $formAction }}" method="POST" class="space-y-6" data-role-form>
    @csrf
    @if($isEdit && ! $isLocked)
        @method('PUT')
    @endif

    @if($isLocked)
        <div class="rounded-2xl border border-pink-100 bg-pink-50/70 p-4 text-sm font-bold leading-6 text-sheinPink dark:border-pink-900/30 dark:bg-pink-900/10">
            <i class="fa-solid fa-lock ml-1"></i>
            هذا دور أساسي محمي لا يمكن تعديله أو حذفه. مدير النظام يمتلك جميع الصلاحيات تلقائياً بما فيها إدارة الموظفين والأدوار.
        </div>
    @endif

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
        <h2 class="mb-5 border-b border-gray-100 pb-4 text-lg font-bold text-gray-900 dark:border-gray-700 dark:text-white">
            <i class="fa-solid fa-id-badge ml-1 text-sheinPink"></i> بيانات الدور
        </h2>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            @if(! $isEdit)
                <div>
                    <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">مفتاح الدور <span class="text-sheinPink">*</span></label>
                    <input type="text" name="key" value="{{ old('key') }}" required maxlength="40" dir="ltr"
                           pattern="[a-z][a-z0-9_]*"
                           class="w-full rounded-xl border-2 {{ $errors->has('key') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-900"
                           placeholder="sales_manager">
                    <x-input-error :messages="$errors->get('key')" class="mt-2" />
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">أحرف إنجليزية صغيرة وأرقام وشرطة سفلية فقط، لا يمكن تغييره لاحقاً.</p>
                </div>
            @else
                <div>
                    <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">مفتاح الدور</label>
                    <input type="text" value="{{ $role->key }}" readonly dir="ltr"
                           class="w-full cursor-not-allowed rounded-xl border-2 border-transparent bg-gray-100 p-3 text-gray-500 outline-none dark:bg-gray-900 dark:text-gray-400">
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">المفتاح ثابت لحماية ارتباط الموظفين بالدور.</p>
                </div>
            @endif

            <div>
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم الدور <span class="text-sheinPink">*</span></label>
                <input type="text" name="label" value="{{ old('label', $role->label) }}" required maxlength="100"
                       @disabled($isLocked)
                       class="w-full rounded-xl border-2 {{ $errors->has('label') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 disabled:cursor-not-allowed disabled:opacity-70 dark:bg-gray-900"
                       placeholder="مثال: موظف مبيعات">
                <x-input-error :messages="$errors->get('label')" class="mt-2" />
            </div>

            <div class="md:col-span-2">
                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">وصف الدور (اختياري)</label>
                <textarea name="description" rows="3" maxlength="500" @disabled($isLocked)
                          class="w-full rounded-xl border-2 {{ $errors->has('description') ? 'border-red-500' : 'border-transparent' }} bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 disabled:cursor-not-allowed disabled:opacity-70 dark:bg-gray-900"
                          placeholder="اشرح باختصار مهام هذا الدور...">{{ old('description', $role->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>
        </div>
    </div>

    @if($errors->has('role'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-700 dark:border-red-900/30 dark:bg-red-900/20 dark:text-red-300">
            {{ $errors->first('role') }}
        </div>
    @endif

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8">
        <div class="mb-5 flex flex-col gap-3 border-b border-gray-100 pb-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    <i class="fa-solid fa-user-shield ml-1 text-sheinPink"></i> الصلاحيات المفصلة
                </h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    تم تحديد <span data-permissions-count class="font-extrabold text-sheinPink">{{ count($selected) }}</span>
                    من {{ $totalPermissionCount }} صلاحية. صلاحيات إدارة الموظفين والأدوار محصورة بمدير النظام.
                </p>
            </div>
            @if(! $isLocked)
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-select-all-permissions class="rounded-lg bg-gray-900 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-black dark:bg-gray-700 dark:hover:bg-gray-600">
                        تحديد الكل
                    </button>
                    <button type="button" data-clear-all-permissions class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-bold text-gray-600 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        إلغاء تحديد الكل
                    </button>
                </div>
            @endif
        </div>
        <x-input-error :messages="$errors->get('permissions')" class="mb-3" />
        <x-input-error :messages="$errors->get('permissions.*')" class="mb-3" />

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" data-permissions-editor>
            @foreach($permissionGroups as $groupKey => $group)
                <div class="rounded-xl border border-gray-100 bg-sheinLight/50 p-4 dark:border-gray-700 dark:bg-gray-900/40" data-permission-group>
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-extrabold text-gray-800 dark:text-gray-100">
                            <input type="checkbox" data-group-toggle title="تحديد أو إلغاء كل صلاحيات القسم"
                                   @disabled($isLocked)
                                   class="h-4 w-4 rounded border-gray-300 text-sheinPink focus:ring-sheinPink disabled:cursor-not-allowed dark:border-gray-600 dark:bg-gray-700">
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
                                       @disabled($isLocked)
                                       class="mt-0.5 h-4 w-4 rounded border-gray-300 text-sheinPink focus:ring-sheinPink disabled:cursor-not-allowed dark:border-gray-600 dark:bg-gray-700">
                                <span class="leading-5 text-gray-700 dark:text-gray-200">{{ $permissionLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row">
        @if(! $isLocked)
            <button type="submit" class="flex-1 rounded-xl bg-sheinPink py-3.5 text-lg font-bold text-white shadow-lg transition hover:bg-red-600">
                {{ $isEdit ? 'حفظ التعديلات' : 'إنشاء الدور' }}
            </button>
        @endif
        <a href="{{ route('admin.roles.index') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-6 py-3.5 font-bold text-gray-600 transition hover:border-sheinPink hover:text-sheinPink dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
            {{ $isLocked ? 'رجوع' : 'إلغاء' }}
        </a>
    </div>
</form>
