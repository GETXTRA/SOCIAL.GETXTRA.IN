<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) && $title ? $title.' · '.$brand['name'] : $brand['title'] }}</title>
<meta name="description" content="{{ $description ?? $brand['tagline'].' '.__('AI-powered Instagram and Facebook scheduling, publishing, inbox automation and analytics.') }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<meta property="og:title" content="{{ $title ?? $brand['title'] }}">
<meta property="og:site_name" content="{{ $brand['name'] }}">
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
