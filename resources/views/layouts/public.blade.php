<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#09090a">
    <title>@yield('title', 'Mejeng Auto — Showroom & Service Center')</title>
    <script>
    (function() {
        try {
            var t = localStorage.getItem("mj-theme") || (matchMedia("(prefers-color-scheme: dark)").matches ?
                "dark" : "light");
            document.documentElement.dataset.theme = t;
            document.documentElement.classList.add("js")
        } catch (e) {}
    })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500&family=Manrope:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="icon" href="{{ asset('images/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/mejeng.css') }}">
    <link rel="stylesheet" href="{{ asset('css/extra.css') }}">
</head>

<body class="public">
    <header class="topbar @hasSection('hero') dark @endif">
        <div class="bar-in">
            <a class="brand" href="{{ route('katalog') }}">@include('partials.logo')Mejeng<em>Auto</em></a>
            <nav aria-label="Navigasi utama">
                <a href="{{ route('katalog') }}"
                    class="{{ request()->routeIs('katalog','kendaraan') ? 'on' : '' }}">Koleksi</a>
                <a href="{{ route('berita') }}" class="{{ request()->routeIs('berita*') ? 'on' : '' }}">Berita</a>
                <a href="{{ route('pelanggan.booking') }}">Booking servis</a>
                <a href="{{ route('pelanggan.prediksi') }}">Prediksi servis</a>
                @guest<a class="m-only" href="{{ route('login') }}">Masuk</a><a class="m-only"
                    href="{{ route('daftar') }}">Daftar</a>@endguest
            </nav>
            <div class="act">
                <button class="theme-btn" type="button" data-theme-toggle
                    aria-label="Ganti tema terang atau gelap"><span
                        class="i-moon">@include('partials.icon',['n'=>'moon'])</span><span
                        class="i-sun">@include('partials.icon',['n'=>'sun'])</span></button>
                @auth
                @php($home = ['customer' => 'pelanggan.dashboard', 'staff' => 'sim.dashboard', 'owner' =>
                'eksekutif.dashboard'][auth()->user()->role] ?? 'katalog')
                <a class="btn btn-sm btn-primary" href="{{ route($home) }}">Portal saya</a>
                @else
                <a class="btn btn-sm btn-ghost" href="{{ route('login') }}">Masuk</a><a class="btn btn-sm btn-primary"
                    href="{{ route('daftar') }}">Daftar</a>
                @endauth
                <button class="menu-btn" type="button" data-toggle="nav" aria-label="Menu"
                    aria-expanded="false">@include('partials.icon',['n'=>'menu'])</button>
            </div>
        </div>
    </header>
    <main>@hasSection('hero') @yield('hero') @endif<div class="wrap" style="margin-top:22px">
            @include('partials.flash')@yield('content')</div>
    </main>
    <footer class="site">
        <div class="wrap">
            <div class="cols c3" style="gap:28px">
                <div><a class="brand" href="{{ route('katalog') }}">@include('partials.logo')Mejeng<em>Auto</em></a>
                    <p style="margin-top:14px;max-width:34ch">Showroom mobil dan bengkel resmi. Beli, servis, dan rawat
                        dalam satu tempat.</p>
                </div>
                <div><b>Layanan</b>
                    <p><a href="{{ route('katalog') }}">Koleksi mobil</a><br><a
                            href="{{ route('pelanggan.booking') }}">Booking servis</a><br><a
                            href="{{ route('pelanggan.prediksi') }}">Prediksi servis</a></p>
                </div>
                <div><b>Akses internal</b>
                    <p><a href="{{ route('sim.login') }}">Login staf</a><br><a
                            href="{{ route('eksekutif.login') }}">Dashboard eksekutif</a></p>
                </div>
            </div>
            <div class="foot-word" aria-hidden="true">MEJENG AUTO</div>
        </div>
    </footer>
    <script src="{{ asset('js/mejeng.js') }}" defer></script>
</body>

</html>