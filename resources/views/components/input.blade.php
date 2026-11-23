@props([
    'label' => null,
    'type' => 'text',
    'name' => '',
    'value' => '',
    'placeholder' => '',
    'required' => false,
    'id' => null,
    'showToggle' => false,
])

<div class="space-y-2">
    @if ($label)
        <label for="{{ $id ?? $name }}" class="block text-sm font-medium text-[#1f2544]">
            {{ $label }}
            @if ($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    @if ($showToggle && $type === 'password')
        <div class="relative">
    @endif

    <input
        id="{{ $id ?? $name }}"
        type="{{ $type }}"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        {{ $required ? 'required' : '' }}
        {{ $attributes->merge(['class' => 'min-h-[46px] w-full rounded-2xl border border-[#e7ebff] bg-[#f7f9ff] px-3.5 py-2.5 text-sm text-[#1f2544] placeholder:text-[#7c859f] shadow-sm transition duration-200 ease-out focus:border-[#687EFF] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#dfe7ff]'.($showToggle && $type === 'password' ? ' pr-12' : '')]) }}
    >

    @if ($showToggle && $type === 'password')
        <button
            type="button"
            data-auth-toggle-password="{{ $name }}"
            aria-label="Tampilkan password"
            aria-controls="{{ $id ?? $name }}"
            aria-pressed="false"
            class="absolute inset-y-0 right-2 inline-flex w-10 items-center justify-center rounded-xl text-[#687EFF] transition hover:bg-[#687EFF]/10 focus:outline-none focus:ring-2 focus:ring-[#687EFF]/40"
        >
            <svg data-password-eye class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                <circle cx="12" cy="12" r="2.7" />
            </svg>
            <svg data-password-eye-slash class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.1 0 9.5 6 9.5 6a16.8 16.8 0 0 1-3.1 3.7M6.2 6.3C3.8 8 2.5 12 2.5 12s3.4 6 9.5 6a10 10 0 0 0 3.1-.5" />
                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
            </svg>
        </button>
        </div>
    @endif
</div>
