@php
    $active = $isActive();
@endphp
@if(str_starts_with($route, '#'))
    <a href="#" class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $active ? 'bg-noon-700 text-white shadow-sm' : 'text-noon-100/80 hover:bg-white/10 hover:text-white' }}">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $active ? 'bg-white/15' : 'bg-white/5 group-hover:bg-white/10' }}">{{ $icon }}</span>
        <span>{{ $label }}</span>
    </a>
@else
    <a href="{{ route($route) }}" class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $active ? 'bg-noon-700 text-white shadow-sm' : 'text-noon-100/80 hover:bg-white/10 hover:text-white' }}">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $active ? 'bg-white/15' : 'bg-white/5 group-hover:bg-white/10' }}">{{ $icon }}</span>
        <span>{{ $label }}</span>
    </a>
@endif
