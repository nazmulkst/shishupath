@props(['mood' => 'happy'])
{{-- বাঘু: original tiger-cub guide, drawn for Shishupath. Mood changes eyes and mouth. --}}
<svg {{ $attributes->merge(['class' => 'h-16 w-16 shrink-0']) }} viewBox="0 0 120 120" role="img" aria-label="{{ __('public.baghu') }}">
    <circle cx="26" cy="30" r="16" fill="#ea580c"/><circle cx="26" cy="30" r="8" fill="#fed7aa"/>
    <circle cx="94" cy="30" r="16" fill="#ea580c"/><circle cx="94" cy="30" r="8" fill="#fed7aa"/>
    <circle cx="60" cy="64" r="46" fill="#f97316"/>
    <path d="M60 18v16M48 20l4 13M72 20l-4 13" stroke="#431407" stroke-width="5" stroke-linecap="round"/>
    <path d="M14 60h14M15 72l13-4M106 60H92M105 72l-13-4" stroke="#431407" stroke-width="5" stroke-linecap="round"/>
    <ellipse cx="60" cy="84" rx="27" ry="19" fill="#fff7ed"/>
    <ellipse cx="60" cy="74" rx="8" ry="5" fill="#431407"/>
    @if ($mood === 'thinking')
        <circle cx="42" cy="54" r="8" fill="#fff"/><circle cx="44" cy="51" r="4" fill="#1c1917"/>
        <circle cx="78" cy="54" r="8" fill="#fff"/><circle cx="80" cy="51" r="4" fill="#1c1917"/>
        <path d="M70 40l16-4" stroke="#431407" stroke-width="4" stroke-linecap="round"/>
        <path d="M54 90h14" stroke="#431407" stroke-width="4" stroke-linecap="round"/>
    @elseif ($mood === 'careful')
        <circle cx="42" cy="56" r="9" fill="#fff"/><circle cx="42" cy="57" r="4.5" fill="#1c1917"/>
        <circle cx="78" cy="56" r="9" fill="#fff"/><circle cx="78" cy="57" r="4.5" fill="#1c1917"/>
        <path d="M32 42l18 5M88 42l-18 5" stroke="#431407" stroke-width="4" stroke-linecap="round"/>
        <ellipse cx="60" cy="91" rx="5" ry="6" fill="#7c2d12"/>
    @else
        <path d="M34 56q8-10 16 0M70 56q8-10 16 0" stroke="#1c1917" stroke-width="5" fill="none" stroke-linecap="round"/>
        <path d="M46 86q14 14 28 0" stroke="#7c2d12" stroke-width="5" fill="#fca5a5" stroke-linecap="round"/>
        <circle cx="30" cy="74" r="6" fill="#fb7185" opacity=".5"/><circle cx="90" cy="74" r="6" fill="#fb7185" opacity=".5"/>
    @endif
</svg>
