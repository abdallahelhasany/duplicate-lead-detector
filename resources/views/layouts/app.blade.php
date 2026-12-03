<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Duplicate Lead Detector') | Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Work+Sans:wght@400;500;600;700&display=swap">
    @vite('resources/css/app.css')
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}">Abdallah Elhasany<small>Duplicate Lead Detector</small></a>
            @auth
                <nav class="nav" aria-label="Main">
                    <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
                    <a href="{{ route('clusters.index') }}" @class(['active' => request()->routeIs('clusters.*')])>Clusters</a>
                    <a href="{{ route('pairs.index') }}" @class(['active' => request()->routeIs('pairs.*')])>Review queue</a>
                    <a href="{{ route('leads.index') }}" @class(['active' => request()->routeIs('leads.*')])>Leads</a>
                    <a href="{{ route('scan.create') }}" @class(['active' => request()->routeIs('scan.*')])>Scan CSV</a>
                    <a href="{{ route('audit.index') }}" @class(['active' => request()->routeIs('audit.*')])>Audit</a>
                </nav>
                <div class="who">
                    <span>{{ auth()->user()->name }} <span class="badge">{{ auth()->user()->role }}</span></span>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-quiet btn-sm" type="submit">Sign out</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main>
        @if (session('status'))
            <div class="alert alert-ok" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->has('pair'))
            <div class="alert alert-danger" role="alert">{{ $errors->first('pair') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
