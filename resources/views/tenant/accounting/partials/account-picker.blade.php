{{--
    One Business account picker. The saved account is shown by its code and name; picking another searches
    Business as you type.
--}}
@php
    $selectedId = old($field, $mapping?->business_account_id);
    $selectedId = is_numeric($selectedId) && (int) $selectedId > 0 ? (int) $selectedId : null;
    $name = preg_replace('/\.(\w+)/', '[$1]', $field);
    $fieldId = str_replace('.', '-', $field);
@endphp
<select id="{{ $fieldId }}" name="{{ $name }}" class="sgh-select w-full" data-business-account
        aria-invalid="@error($field) true @else false @enderror"
        @isset($describedBy) aria-describedby="{{ $describedBy }}" @endisset>
    <option value="">{{ __('accounting.settings.search_accounts') }}</option>
    @if($selectedId !== null)
        <option value="{{ $selectedId }}" selected>
            {{ $mapping?->business_account_id === $selectedId ? $mapping->business_account_code . ' — ' . $mapping->business_account_name : '#' . $selectedId }}
        </option>
    @endif
</select>
@error($field)
    <p class="mt-1 text-sm text-destructive">{{ $message }}</p>
@enderror
