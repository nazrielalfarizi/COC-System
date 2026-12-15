<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#f4f6f9" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0b0f16" media="(prefers-color-scheme: dark)">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
{{-- Pasang tema & status sidebar sebelum CSS dimuat agar tidak berkedip --}}
<script>
    (function () {
        var root = document.documentElement, theme = 'system', sidebar = null;
        try { theme = localStorage.getItem('coc-theme') || 'system'; sidebar = localStorage.getItem('coc-sidebar'); } catch (e) {}
        var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        root.classList.toggle('dark', dark);
        root.dataset.theme = theme;
        if (sidebar === 'collapsed') { root.dataset.sidebar = 'collapsed'; }
    })();
</script>
@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
