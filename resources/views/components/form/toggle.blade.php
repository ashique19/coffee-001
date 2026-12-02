@props(['label', 'name', 'hint' => null])

<label class="form-toggle flex cursor-pointer items-center justify-between gap-3 select-none {{ $attributes->get('class') }}">
    <span class="form-toggle__copy min-w-0 flex-1">
        <span class="form-toggle__label block text-sm font-medium text-[var(--app-text)]">{{ $label }}</span>
        @if($hint)
            <span class="form-toggle__hint block text-xs text-[var(--app-muted)]">{{ $hint }}</span>
        @endif
    </span>
    <span class="relative inline-flex shrink-0 items-center" dir="ltr">
        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $name }}"
            {{ $attributes->except('class')->merge(['class' => 'peer sr-only']) }}
        />
        <span class="h-6 w-11 rounded-full bg-slate-300 transition-colors duration-200 ease-in-out peer-checked:bg-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--app-accent)] peer-focus-visible:ring-offset-1 dark:bg-slate-600"></span>
        <span class="pointer-events-none absolute start-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform duration-200 ease-in-out peer-checked:translate-x-5"></span>
    </span>
</label>
