@props([
    'align' => 'left',
    'followX' => false,
    'width' => 'w-72 sm:w-80',
])

<span {{ $attributes->merge([
    'tabindex' => '0',
    'data-float-tip' => '',
    'data-float-tip-align' => $align,
    'data-float-tip-width' => $width,
])->merge($followX ? ['data-float-tip-follow' => 'x'] : []) }}>
    {{ $slot }}
    <div class="hidden" data-float-tip-content>
        {{ $content }}
    </div>
</span>
