@php
    $isEdit = ! empty($address);
    $formKey = $isEdit ? 'edit-' . $address->id : 'new';
    $hasErrors = $errors->any() && old('_address_form') === $formKey;

    $fieldValue = fn (string $field, $default = null) => old($field, $isEdit ? $address->{$field} : $default);
    $fieldErrors = fn (string $field) => $hasErrors ? $errors->get($field) : [];
    $fieldClasses = fn (string $field) => 'w-full rounded-xl border-2 bg-sheinLight p-3 outline-none transition focus:border-sheinPink focus:ring-0 dark:bg-gray-800 '
        . ($hasErrors && $errors->has($field) ? 'border-red-500' : 'border-transparent');
@endphp

<form id="address-form-{{ $formKey }}"
      action="{{ $isEdit ? route('addresses.update', $address) : route('addresses.store') }}"
      method="POST"
      data-address-form
      @if (! $hasErrors) hidden @endif
      class="mb-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-sheinDark md:p-8">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif
    <input type="hidden" name="_address_form" value="{{ $formKey }}">

    <div class="mb-6 flex items-center justify-between gap-3 border-b border-gray-100 pb-4 dark:border-gray-800">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white">
            <i class="fa-solid {{ $isEdit ? 'fa-pen-to-square' : 'fa-plus' }} ml-2 text-sheinPink"></i>
            {{ $isEdit ? 'تعديل العنوان' : 'إضافة عنوان جديد' }}
        </h2>
        <button type="button" data-address-form-close class="rounded-full p-2 text-gray-400 transition hover:bg-gray-100 hover:text-sheinPink dark:hover:bg-gray-800" aria-label="إغلاق النموذج">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label for="address-label-{{ $formKey }}" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم العنوان <span class="font-normal text-gray-400">(اختياري)</span></label>
            <input id="address-label-{{ $formKey }}" type="text" name="label" maxlength="50"
                   value="{{ $fieldValue('label') }}" placeholder="المنزل، العمل، عنوان الوالدين..."
                   class="{{ $fieldClasses('label') }}">
            <x-input-error :messages="$fieldErrors('label')" class="mt-2" />
        </div>

        <div>
            <label for="address-recipient-{{ $formKey }}" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">اسم المستلم</label>
            <input id="address-recipient-{{ $formKey }}" type="text" name="recipient_name" maxlength="255" required
                   value="{{ $fieldValue('recipient_name', auth()->user()->name) }}"
                   class="{{ $fieldClasses('recipient_name') }}">
            <x-input-error :messages="$fieldErrors('recipient_name')" class="mt-2" />
        </div>

        <div>
            <label for="address-phone-{{ $formKey }}" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">رقم الهاتف</label>
            <input id="address-phone-{{ $formKey }}" type="tel" name="phone" maxlength="20" required
                   value="{{ $fieldValue('phone', auth()->user()->phone) }}" placeholder="07XXXXXXXXX"
                   class="{{ $fieldClasses('phone') }}">
            <x-input-error :messages="$fieldErrors('phone')" class="mt-2" />
        </div>

        <div>
            <label for="address-zone-{{ $formKey }}" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">المدينة / المحافظة</label>
            <select id="address-zone-{{ $formKey }}" name="shipping_zone_id" required class="{{ $fieldClasses('shipping_zone_id') }} font-bold">
                <option value="">-- اختر المحافظة --</option>
                @foreach ($zones as $zone)
                    <option value="{{ $zone->id }}" @selected((string) $fieldValue('shipping_zone_id') === (string) $zone->id)>
                        {{ $zone->city }} ({{ number_format($zone->cost, 0) }} د.ع)
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$fieldErrors('shipping_zone_id')" class="mt-2" />
        </div>

        <div class="md:col-span-2">
            <label for="address-details-{{ $formKey }}" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">تفاصيل العنوان (المنطقة، الشارع، أقرب نقطة دالة)</label>
            <textarea id="address-details-{{ $formKey }}" name="address" rows="3" maxlength="1000" required
                      class="{{ $fieldClasses('address') }}">{{ $fieldValue('address') }}</textarea>
            <x-input-error :messages="$fieldErrors('address')" class="mt-2" />
        </div>
    </div>

    <div class="mt-6 flex flex-col gap-3 border-t border-gray-100 pt-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between">
        <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-300">
            <input type="checkbox" name="is_default" value="1"
                   @checked(old('is_default', $makeDefaultChecked)) 
                   class="h-5 w-5 rounded border-gray-300 text-sheinPink focus:ring-sheinPink dark:border-gray-600 dark:bg-gray-800">
            اجعله العنوان الافتراضي
        </label>

        <div class="flex items-center gap-3">
            <button type="button" data-address-form-close class="rounded-xl px-5 py-3 text-sm font-bold text-gray-500 transition hover:bg-gray-100 dark:hover:bg-gray-800">
                إلغاء
            </button>
            <button type="submit" class="rounded-xl bg-sheinPink px-6 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-red-600">
                <i class="fa-solid fa-floppy-disk ml-2"></i> {{ $isEdit ? 'حفظ التعديلات' : 'حفظ العنوان' }}
            </button>
        </div>
    </div>
</form>
