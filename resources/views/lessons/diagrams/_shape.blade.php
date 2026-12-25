{{-- One shape of a pattern in a 24 × 24 box. --}}
@switch($shape)
    @case('circle')<circle cx="12" cy="12" r="10" fill="#dc2626"/>@break
    @case('square')<rect x="2.5" y="2.5" width="19" height="19" fill="#0284c7"/>@break
    @case('triangle')<path d="M12 2L22.5 21H1.5Z" fill="#059669"/>@break
    @case('star')<path d="M12 1l3.2 7 7.6.8-5.7 5.1 1.6 7.5L12 17.6l-6.7 3.8 1.6-7.5L1.2 8.8l7.6-.8z" fill="#f59e0b"/>@break
    @default<rect x="2" y="2" width="20" height="20" rx="3" fill="#fff" stroke="#475569" stroke-width="1.5" stroke-dasharray="3 2"/><text x="12" y="17.5" text-anchor="middle" font-size="15" font-weight="700" fill="#475569">?</text>
@endswitch
