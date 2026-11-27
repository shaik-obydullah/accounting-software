@props([
    'href',
    'label',
    'active' => false,
])

<a href="{{ $href }}"
    @class([
        'flex items-center gap-3 rounded-lg py-1.5 text-sm font-medium transition-colors',
        'bg-indigo-50 text-indigo-700' => $active,
        'text-gray-600 hover:bg-gray-100 hover:text-gray-900' => ! $active,
    ])
    :class="collapsed ? 'justify-center px-2' : 'justify-start px-3'"
    :title="collapsed ? '{{ e($label) }}' : null"
>
    <span class="shrink-0">{{ $slot }}</span>
    <span x-show="! collapsed" class="truncate">{{ $label }}</span>
</a>
