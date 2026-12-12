<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#164e3b">
    <title>@yield('title', 'Wisata Air Terjun') · Curug Bayan</title>
    <link rel="stylesheet" href="{{ asset('vendor-ui/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bayan.css') }}">
    <script defer src="{{ asset('vendor-ui/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('vendor-ui/lucide.min.js') }}"></script>
    <script defer src="{{ asset('vendor-ui/sweetalert2.all.min.js') }}"></script>
    @stack('scripts')
    <script defer src="{{ asset('js/bayan.js') }}"></script>
</head>
<body class="@yield('body-class')">
<a href="#main" class="skip-link">Langsung ke konten</a>
@yield('body')
</body>
</html>
