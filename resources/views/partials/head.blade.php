<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow, noarchive">
<title>{{ isset($title) && $title ? $title.' · '.$brand['name'] : $brand['name'] }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<meta name="theme-color" content="#4f46e5">
{{-- Apply the saved theme before first paint to avoid a flash of the wrong theme. --}}
<script>
    (function () {
        var t = localStorage.getItem('theme') || document.documentElement.dataset.theme || 'system';
        if (t === 'dark' || (t === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
