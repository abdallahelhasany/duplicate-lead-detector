<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') | Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Work+Sans:wght@400;500;600;700&display=swap">
    @if (file_exists(public_path('build/manifest.json')))
        @vite('resources/css/app.css')
    @endif
</head>
<body>
    <header class="topbar"><div class="topbar-inner"><a class="brand" href="/">Abdallah Elhasany<small>Duplicate Lead Detector</small></a></div></header>
    <main>
        <div class="card error-page">
            <div class="code">@yield('code')</div>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a class="btn" href="/">Back to the dashboard</a>
        </div>
    </main>
    <footer class="footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
