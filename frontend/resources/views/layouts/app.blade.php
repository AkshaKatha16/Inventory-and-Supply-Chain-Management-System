<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — Inventory SCM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Serif:wght@500;600&display=swap" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">IS</span>
                <span>
                    <strong>Inventory SCM</strong>
                    <small>Supply chain desk</small>
                </span>
            </a>

            <p class="sidebar-label">Navigation</p>
            <nav class="side-nav">
                @foreach ($navigation['sections'] as $section)
                    @php
                        $sectionUrl = isset($section['route']) && \Illuminate\Support\Facades\Route::has($section['route'])
                            ? route($section['route'])
                            : '#'.$section['id'];
                    @endphp
                    <a href="{{ $sectionUrl }}">{{ $section['label'] }}</a>
                @endforeach
            </nav>
        </aside>

        <div class="workspace">
            <header class="topbar">
                <div>
                    <p class="eyebrow">{{ $navigation['heading'] }}</p>
                    <h1>@yield('heading', $navigation['heading'])</h1>
                </div>
                <div class="topbar-user">
                    <div>
                        <strong>{{ auth()->user()->name }}</strong>
                        <span>{{ auth()->user()->role->label() }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="button button-quiet">Log out</button>
                    </form>
                </div>
            </header>

            <main class="content">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
