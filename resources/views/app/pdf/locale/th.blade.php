<style type="text/css">
    @foreach ([
        ['', 'normal', 'normal'],
        ['-Bold', 'normal', 'bold'],
        ['-Italic', 'italic', 'normal'],
        ['-BoldItalic', 'italic', 'bold'],
    ] as [$suffix, $style, $weight])
        @php
            $path = resource_path('static/fonts/THSarabunNew'.$suffix.'.ttf');
            $source = ($embed_fonts ?? false) ? 'data:font/ttf;base64,'.base64_encode(file_get_contents($path)) : $path;
        @endphp

        @font-face {
            font-family: 'THSarabunNew';
            font-style: {{ $style }};
            font-weight: {{ $weight }};
            src: url("{{ $source }}") format('truetype');
        }
    @endforeach

    body {
        font-family: @if ($preferred_font ?? null) "{{ $preferred_font }}", @endif "THSarabunNew", sans-serif !important;
    }
</style>
