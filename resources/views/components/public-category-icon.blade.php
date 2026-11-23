@props(['name' => '', 'icon' => null, 'iconUrl' => null])

@php
    $categoryName = mb_strtolower($name);
    $categoryType = match ($icon) {
        'coffee' => 'drink',
        'bowl-hot' => 'food',
        'leaf' => 'produce',
        'closet' => 'fashion',
        'brush' => 'beauty',
        'mobile-alt' => 'electronic',
        'home-alt-2' => 'home',
        default => match (true) {
        str_contains($categoryName, 'minum'), str_contains($categoryName, 'drink'), str_contains($categoryName, 'kopi') => 'drink',
        str_contains($categoryName, 'makan'), str_contains($categoryName, 'food'), str_contains($categoryName, 'snack'), str_contains($categoryName, 'roti') => 'food',
        str_contains($categoryName, 'buah'), str_contains($categoryName, 'sayur'), str_contains($categoryName, 'fresh') => 'produce',
        str_contains($categoryName, 'pakaian'), str_contains($categoryName, 'fashion'), str_contains($categoryName, 'busana') => 'fashion',
        str_contains($categoryName, 'kecantikan'), str_contains($categoryName, 'beauty'), str_contains($categoryName, 'kosmetik') => 'beauty',
        str_contains($categoryName, 'elektronik'), str_contains($categoryName, 'electronic') => 'electronic',
        str_contains($categoryName, 'rumah'), str_contains($categoryName, 'peralatan') => 'home',
        default => 'general',
        },
    };

@endphp

<span {{ $attributes->class(['public-category-art-icon', 'is-' . $categoryType]) }} aria-hidden="true">
    @if ($iconUrl)
        <img data-category-icon-image src="{{ $iconUrl }}" alt="" loading="lazy" class="h-6 w-6 object-contain">
    @endif
    <svg data-category-icon-fallback @class(['h-6 w-6 shrink-0', 'hidden' => $iconUrl]) style="width: 24px; height: 24px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @switch($icon)
            @case('coffee')
                <path d="M5 8h12l-1 12H7L5 8Z" />
                <path d="M17 10h1a2 2 0 1 1 0 4h-1M8 4v2m4-2v2" />
                @break
            @case('bowl-hot')
                <path d="M4 12h16l-2 7H6l-2-7Z" />
                <path d="M3 12a9 9 0 0 1 18 0M8 3v3m4-4v4m4-3v3" />
                @break
            @case('leaf')
                <path d="M20 4c-8 0-14 3-14 10a6 6 0 0 0 6 6c7 0 10-6 8-16Z" />
                <path d="M4 21c3-5 7-8 12-11" />
                @break
            @case('closet')
                <path d="m12 3 7 3-2 4-2-1v12H9V9L7 10 5 6l7-3Z" />
                <path d="M12 4v3" />
                @break
            @case('brush')
                <path d="m14 4 6 6M12 6l6 6M4 20l8-8 4 4-8 8H4v-4Z" />
                <path d="m3 21 2-2" />
                @break
            @case('mobile-alt')
                <rect x="6" y="2.5" width="12" height="19" rx="2" />
                <path d="M10 5h4m-3 13h2" />
                @break
            @case('home-alt-2')
                <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z" />
                @break
            @default
                <path d="m4 7 8-4 8 4v10l-8 4-8-4V7Z" />
                <path d="m4 7 8 4 8-4M12 11v10" />
        @endswitch
    </svg>
</span>
