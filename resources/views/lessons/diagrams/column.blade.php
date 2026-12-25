{{-- A sum as written in a notebook. Division has its own shape. --}}
@include($diagram['op'] === '/' ? 'lessons.diagrams._division' : 'lessons.diagrams._column', ['diagram' => $diagram])
