<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#09090a">
<title>@yield('title') — Mejeng Auto</title>
<script>(function(){try{var t=localStorage.getItem("mj-theme")||(matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light");document.documentElement.dataset.theme=t;document.documentElement.classList.add("js")}catch(e){}})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Serif:ital@0;1&family=JetBrains+Mono:wght@400;500&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="icon" href="{{ asset('images/favicon.png') }}">
<link rel="stylesheet" href="{{ asset('css/mejeng.css') }}">
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="auth">
<div class="auth-split">
  <aside class="auth-side">
    <div class="as-top"><a class="brand" href="{{ route('katalog') }}">@include('partials.logo')Mejeng<em>Auto</em></a><span class="eyebrow">Showroom &amp; Service Center</span></div>
    <div class="as-mid">
      <h2>Langkah baru. <span class="it">Standar lebih tinggi.</span></h2>
      <p>Satu akun untuk membeli, menservis, dan memantau perawatan mobil Anda.</p>
      <ul class="as-list">
        <li><span>01</span><div><b>Booking servis online</b><small>Pilih cabang, tanggal, dan jam yang tersedia.</small></div></li>
        <li><span>02</span><div><b>Prediksi jadwal servis</b><small>Dihitung dari pemakaian kilometer mobil Anda.</small></div></li>
        <li><span>03</span><div><b>Riwayat yang transparan</b><small>Setiap perawatan dan suku cadang tercatat rapi.</small></div></li>
      </ul>
    </div>
    <div class="as-foot">© {{ date('Y') }} MEJENG AUTO</div>
    <span class="ghost" aria-hidden="true">MEJENG</span>
  </aside>
  <main class="auth-main">
    <a class="brand" href="{{ route('katalog') }}">@include('partials.logo')Mejeng<em>Auto</em></a>
    @include('partials.flash')
    @yield('content')
    <div style="margin-top:26px"><button class="theme-btn" type="button" data-theme-toggle aria-label="Ganti tema terang atau gelap"><span class="i-moon">@include('partials.icon',['n'=>'moon'])</span><span class="i-sun">@include('partials.icon',['n'=>'sun'])</span></button></div>
  </main>
</div>
<script src="{{ asset('js/mejeng.js') }}" defer></script>
</body>
</html>
