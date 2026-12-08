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
<link rel="stylesheet" href="{{ asset('css/extra.css') }}">
</head>
<body class="app-body">
@php
  $role = auth()->user()->role;
  $menus = [
    'customer' => [['pelanggan.dashboard','Ringkasan','home'],['pelanggan.garasi','Garasi digital','key'],['pelanggan.booking','Booking servis','calendar'],['pelanggan.prediksi','Prediksi servis','clock'],['pelanggan.riwayat','Riwayat servis','list'],['pelanggan.tagihan','Tagihan','wallet'],['pelanggan.profil','Profil saya','users'],['katalog','Katalog kendaraan','car']],
    'staff' => [['sim.dashboard','Dashboard operasional','home'],['sim.crm','CRM (prospek)','list'],['sim.pelanggan','Pelanggan','users'],['sim.template','Template WhatsApp','file'],['sim.bengkel','Manajemen bengkel','wrench'],['sim.pembayaran','Pembayaran','wallet'],['sim.inventaris','Inventaris','box'],['sim.cms','Manajemen CMS','layout']],
    'owner' => [['eksekutif.dashboard','Dashboard eksekutif','chart'],['eksekutif.laporan','Laporan komprehensif','file']],
  ][$role];
  $menus[] = ['akun.password','Ganti password','lock'];
  $roleName = ['customer'=>'Portal pelanggan','staff'=>'SIM internal','owner'=>'Eksekutif'][$role];
  $newLeads = $role === 'staff' ? \App\Models\Prospect::where('status','baru')->count() : 0;
@endphp
<div class="app">
  <div class="scrim"></div>
  <aside class="side" aria-label="Menu utama">
    <a class="brand" href="{{ route('katalog') }}">@include('partials.logo')Mejeng<em>Auto</em></a>
    <div class="role">{{ $roleName }}<br><span class="who">{{ auth()->user()->name }}</span></div>
    @foreach ($menus as [$r, $label, $icon])
      <a class="m {{ request()->routeIs($r, $r.'.*') ? 'on' : '' }}" href="{{ route($r) }}">@include('partials.icon',['n'=>$icon]) {{ $label }}@if($r === 'sim.crm' && $newLeads)<span class="badge-n" title="Prospek baru">{{ $newLeads }}</span>@endif</a>
    @endforeach
    <div class="sp"></div>
    <div class="foot">
      <button class="theme-btn" type="button" data-theme-toggle aria-label="Ganti tema terang atau gelap"><span class="i-moon">@include('partials.icon',['n'=>'moon'])</span><span class="i-sun">@include('partials.icon',['n'=>'sun'])</span></button>
      <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm">@include('partials.icon',['n'=>'logout']) Keluar</button></form>
    </div>
  </aside>
  <header class="mtop"><button class="menu-btn" type="button" data-toggle="drawer" aria-label="Buka menu">@include('partials.icon',['n'=>'menu'])</button><a class="brand" href="{{ route('katalog') }}">@include('partials.logo')Mejeng<em>Auto</em></a><button class="theme-btn" type="button" data-theme-toggle aria-label="Ganti tema terang atau gelap"><span class="i-moon">@include('partials.icon',['n'=>'moon'])</span><span class="i-sun">@include('partials.icon',['n'=>'sun'])</span></button></header>
  <div class="main">
    <div class="head"><div><span class="eyebrow">{{ now()->translatedFormat('l, d F Y') }} · {{ $roleName }}</span><h1>@yield('title')</h1>@hasSection('sub')<p class="mute">@yield('sub')</p>@endif</div><div class="no-print">@yield('actions')</div></div>
    @include('partials.flash')
    @yield('content')
  </div>
  @if ($role === 'customer')
  <nav class="bnav" aria-label="Navigasi cepat">
    @foreach (array_slice($menus, 0, 4) as [$r, $label, $icon])
      <a href="{{ route($r) }}" class="{{ request()->routeIs($r) ? 'on' : '' }}">@include('partials.icon',['n'=>$icon]){{ explode(' ', $label)[0] }}</a>
    @endforeach
    <button type="button" data-toggle="drawer">@include('partials.icon',['n'=>'menu'])Menu</button>
  </nav>
  @endif
</div>
<script src="{{ asset('js/mejeng.js') }}" defer></script>
</body>
</html>
