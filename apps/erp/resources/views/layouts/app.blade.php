<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'CyberNova Dev' }}</title>
    <link rel="icon" type="image/svg+xml" href="/cybernova-icon.svg">
    <link rel="shortcut icon" href="/cybernova-icon.svg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-gray-100 font-sans">
    {{ $slot }}
    @livewireScripts
</body>
</html>
