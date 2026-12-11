@props(['href'])
<a href="{{ $href }}"
    {{ $attributes->class(['relative text-sm font-medium opacity-75 transition after:absolute after:-bottom-1.5 after:left-0 after:h-0.5 after:w-full after:origin-left after:scale-x-0 after:rounded-full after:bg-current after:transition-transform hover:opacity-100 hover:after:scale-x-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-current']) }}>{{ $slot }}</a>
