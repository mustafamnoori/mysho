@props(['messages'])

@if ($messages)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2 text-xs font-semibold text-red-600 dark:text-red-400']) }}
         data-field-error role="alert">
        <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
        <ul class="space-y-1">
            @foreach ((array) $messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
