@props(['avatar'])
{{-- Original drawings for child profiles. The list is App\Enums\Avatar. --}}
<svg {{ $attributes->merge(['class' => 'h-16 w-16 shrink-0']) }} viewBox="0 0 100 100" aria-hidden="true">
    @switch($avatar)
        @case(\App\Enums\Avatar::Tiger)
            <circle cx="50" cy="50" r="48" fill="#fef3c7"/>
            <circle cx="24" cy="28" r="11" fill="#ea580c"/><circle cx="76" cy="28" r="11" fill="#ea580c"/>
            <circle cx="50" cy="54" r="33" fill="#f97316"/>
            <path d="M50 22v12M41 24l3 9M59 24l-3 9M18 50h10M19 60l10-3M82 50H72M81 60l-10-3" stroke="#431407" stroke-width="4" stroke-linecap="round"/>
            <ellipse cx="50" cy="69" rx="17" ry="12" fill="#fff7ed"/><ellipse cx="50" cy="62" rx="5" ry="3.5" fill="#431407"/>
            <circle cx="38" cy="50" r="4" fill="#1c1917"/><circle cx="62" cy="50" r="4" fill="#1c1917"/>
            <path d="M43 71q7 7 14 0" stroke="#7c2d12" stroke-width="3" fill="none" stroke-linecap="round"/>
            @break
        @case(\App\Enums\Avatar::Elephant)
            <circle cx="50" cy="50" r="48" fill="#dbeafe"/>
            <ellipse cx="21" cy="46" rx="16" ry="21" fill="#64748b"/><ellipse cx="79" cy="46" rx="16" ry="21" fill="#64748b"/>
            <ellipse cx="22" cy="47" rx="9" ry="13" fill="#fda4af"/><ellipse cx="78" cy="47" rx="9" ry="13" fill="#fda4af"/>
            <circle cx="50" cy="44" r="25" fill="#94a3b8"/>
            <path d="M50 52v22q0 11 11 9" stroke="#94a3b8" stroke-width="13" fill="none" stroke-linecap="round"/>
            <path d="M45 66h10M45 74h10" stroke="#64748b" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="40" cy="42" r="4" fill="#1c1917"/><circle cx="60" cy="42" r="4" fill="#1c1917"/>
            @break
        @case(\App\Enums\Avatar::Doel)
            <circle cx="50" cy="50" r="48" fill="#dcfce7"/>
            <path d="M24 60L8 34l24 12z" fill="#1e293b"/>
            <ellipse cx="48" cy="58" rx="27" ry="20" fill="#1e293b"/><ellipse cx="52" cy="67" rx="19" ry="11" fill="#fff"/>
            <circle cx="68" cy="40" r="15" fill="#1e293b"/><path d="M82 37l13 5-14 4z" fill="#f59e0b"/>
            <circle cx="72" cy="37" r="4.5" fill="#fff"/><circle cx="73" cy="37" r="2.5" fill="#1c1917"/>
            <path d="M28 54l24 4" stroke="#fff" stroke-width="5" stroke-linecap="round"/>
            <path d="M44 77v11M56 77v11M39 88h10M51 88h10" stroke="#92400e" stroke-width="3" stroke-linecap="round"/>
            @break
        @case(\App\Enums\Avatar::Fish)
            <circle cx="50" cy="50" r="48" fill="#cffafe"/>
            <path d="M30 50L8 32v36z" fill="#db2777"/><path d="M44 32q12-16 24-2zM46 69q8 13 18 1z" fill="#db2777"/>
            <ellipse cx="55" cy="50" rx="33" ry="22" fill="#f472b6"/>
            <path d="M44 38q8 12 0 24M56 36q8 14 0 28" stroke="#fce7f3" stroke-width="4" fill="none" stroke-linecap="round"/>
            <circle cx="74" cy="45" r="5.5" fill="#fff"/><circle cx="75" cy="45" r="3" fill="#1c1917"/>
            <path d="M75 57q5 1 9-3" stroke="#831843" stroke-width="3" fill="none" stroke-linecap="round"/>
            @break
        @case(\App\Enums\Avatar::Turtle)
            <circle cx="50" cy="50" r="48" fill="#fef9c3"/>
            <ellipse cx="28" cy="72" rx="8" ry="10" fill="#65a30d"/><ellipse cx="60" cy="72" rx="8" ry="10" fill="#65a30d"/>
            <circle cx="81" cy="52" r="12" fill="#84cc16"/><path d="M14 66L5 71l11 2z" fill="#65a30d"/>
            <path d="M12 68a32 34 0 0 1 64 0z" fill="#15803d"/>
            <path d="M34 48l10-7 10 7v11H34zM34 59l-9 8M54 59l9 8M44 41v-6" stroke="#bbf7d0" stroke-width="3" fill="none" stroke-linejoin="round" stroke-linecap="round"/>
            <circle cx="84" cy="49" r="3" fill="#1c1917"/><path d="M82 58q4 1 7-2" stroke="#365314" stroke-width="2.5" fill="none" stroke-linecap="round"/>
            @break
        @case(\App\Enums\Avatar::Butterfly)
            <circle cx="50" cy="50" r="48" fill="#ede9fe"/>
            <ellipse cx="29" cy="39" rx="19" ry="17" fill="#8b5cf6"/><ellipse cx="71" cy="39" rx="19" ry="17" fill="#8b5cf6"/>
            <ellipse cx="33" cy="66" rx="14" ry="13" fill="#f59e0b"/><ellipse cx="67" cy="66" rx="14" ry="13" fill="#f59e0b"/>
            <circle cx="28" cy="38" r="7" fill="#ddd6fe"/><circle cx="72" cy="38" r="7" fill="#ddd6fe"/>
            <path d="M48 28q-4-12-12-13M52 28q4-12 12-13" stroke="#1e293b" stroke-width="3" fill="none" stroke-linecap="round"/>
            <rect x="45" y="27" width="10" height="52" rx="5" fill="#1e293b"/>
            @break
    @endswitch
</svg>
