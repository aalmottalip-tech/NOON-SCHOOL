@php
    $active = $isActive();
@endphp
@if(str_starts_with($route, '#'))
    <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ $active ? 'bg-noon-700 text-white' : 'text-noon-200 hover:bg-noon-800 hover:text-white' }}">
        <span>{{ $icon }}</span>
        <span>{{ $label }}</span>
    </a>
@else
    <a href="{{ route($route) }}" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition-colors {{ $active ? 'bg-noon-700 text-white' : 'text-noon-200 hover:bg-noon-800 hover:text-white' }}">
        <span>{{ $icon }}</span>
        <span>{{ $label }}</span>
    </a>
@endif

