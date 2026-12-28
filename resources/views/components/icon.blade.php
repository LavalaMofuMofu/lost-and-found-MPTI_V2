@props(['name'])
@php
$paths = [
    'grid' => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'ticket' => '<path d="M4 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4zM14 6v12"/>',
    'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
    'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
    'back' => '<path d="m14.5 5-7 7 7 7"/>',
    'next' => '<path d="m9.5 5 7 7-7 7"/>',
    'pin' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.800 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
    'box' => '<path d="M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8"/>',
    'link' => '<path d="M8 7H6.500a4.500 4.500 0 0 0 0 9H8M16 7h1.500a4.500 4.500 0 0 1 0 9H16M8.500 11.500h7"/>',
    'check' => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
    'camera' => '<path d="M4 8.500A1.500 1.500 0 0 1 5.500 7H8l1.500-2h5L16 7h2.500A1.500 1.500 0 0 1 20 8.500v9a1.500 1.500 0 0 1-1.500 1.500h-13A1.500 1.500 0 0 1 4 17.500z"/><circle cx="12" cy="13" r="3.500"/>',
    'clock' => '<circle cx="12" cy="12" r="8"/><path d="M12 7.500V12l3 2"/>',
    'chart' => '<path d="M5 19V11M12 19V5M19 19v-6"/>',
    'more' => '<circle cx="6" cy="12" r="1.200"/><circle cx="12" cy="12" r="1.200"/><circle cx="18" cy="12" r="1.200"/>',
    'lock' => '<rect x="5" y="11" width="14" height="9" rx="2.500"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    'exit' => '<path d="M14 5H7a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h7M11 12h9M17 9l3 3-3 3"/>',
    'book' => '<path d="M4.5 6.5A2.5 2.5 0 0 1 7 4h4.5v16H7a2.5 2.5 0 0 0-2.5 2V6.5zM19.5 6.5A2.5 2.5 0 0 0 17 4h-4.5v16H17a2.5 2.5 0 0 1 2.5 2V6.5z"/>',
    'down' => '<path d="m6 9 6 6 6-6"/>',
    'arrow' => '<path d="M5 12h14m-5-5 5 5-5 5"/>',
];
@endphp
<svg {{ $attributes->merge(['class' => 'h-6 w-6 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.800" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>
