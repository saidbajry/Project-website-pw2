@extends('layouts.public')

@section('hero')

@php
$banner = $promos->firstWhere('type', 'banner');

$title = $banner->title ?? 'Langkah baru. Standar lebih tinggi.';

$parts = preg_split('/(?<=[.!?])\s+ /', $title, 2); $heroImg=file_exists(public_path('images/hero.jpg')); @endphp
    <section class="hero {{ $heroImg ? 'has-img' : '' }}" @if($heroImg)
    style="--hero:url('{{ asset('images/hero.jpg') }}')" @endif>
    <div class="hero-bg" aria-hidden="true">
        <span class="ghost">MEJENG</span>
    </div>

    <div class="wrap hero-grid">

        <div>
            <span class="eyebrow">Showroom &amp; Service Center</span>

            <h1>
                {{ $parts[0] }}

                @if(!empty($parts[1]))
                <br>
                <span class="it">{{ $parts[1] }}</span>
                @endif
            </h1>

            <p>
                {{ $banner->body ?? 'Pilih mobil baru dengan garansi resmi, simulasi kredit transparan, dan bengkel resmi dalam satu tempat.' }}
            </p>

            <form class="hero-search" method="GET" action="{{ route('katalog') }}" role="search">

                <div class="searchbar">
                    @include('partials.icon', ['n' => 'search'])

                    <input name="q" value="{{ request('q') }}" placeholder="Cari merek atau model"
                        aria-label="Cari mobil" data-suggest="{{ route('suggest.katalog') }}">
                </div>

                <button class="btn btn-primary">
                    Cari mobil
                </button>
            </form>

            <div class="chips">
                @foreach($brands->take(6) as $b)
                <a class="chip" href="{{ route('katalog', ['brand' => $b]) }}#unit">
                    {{ $b }}
                </a>
                @endforeach
            </div>
        </div>

        <aside class="glass hero-card">

            <div class="hc">
                <span>Unit tersedia</span>
                <b>{{ $stats['unit'] }}</b>
            </div>

            <div class="hc">
                <span>Merek</span>
                <b>{{ $stats['merek'] }}</b>
            </div>

            <div class="hc">
                <span>Cabang bengkel</span>
                <b>{{ $stats['cabang'] }}</b>
            </div>

            <a class="btn btn-primary btn-block" href="{{ route('pelanggan.booking') }}">
                Booking servis →
            </a>

        </aside>

    </div>
    </section>

    @if($brands->count())
    <div class="marquee" aria-hidden="true">
        <div class="track">
            @for($i = 0; $i < 2; $i++) @foreach($brands as $b) <span>{{ $b }}</span>
                @endforeach
                @endfor
        </div>
    </div>
    @endif

    @endsection


    @section('content')

    @php
    $banner = $promos->firstWhere('type', 'banner');
    @endphp

    @if($banner?->photo)
    <div class="banner-img" style="margin-bottom:18px">
        <img src="{{ $banner->photo }}" alt="{{ $banner->title }}">
    </div>
    @endif


    {{-- PROMO --}}

    @if($promos->where('type', 'promo')->count())

    <div class="news-grid">

        @foreach($promos->where('type', 'promo') as $p)

        <div class="card">

            @if($p->photo)
            <div class="banner-img">
                <img src="{{ $p->photo }}" alt="{{ $p->title }}" loading="lazy">
            </div>
            @endif

            <b>{{ $p->title }}</b>

            <p class="mute small" style="margin:.3rem 0 0">
                {{ $p->body }}
            </p>

        </div>

        @endforeach

    </div>

    @endif


    {{-- KOLEKSI MOBIL --}}

    <div class="sec-h" id="unit">

        <span class="idx">01</span>

        <h2>
            Koleksi <span class="it">tersedia</span>
        </h2>

        <span class="mute small">
            {{ $vehicles->count() }} unit
        </span>

    </div>


    {{-- FILTER PENCARIAN --}}

    <form class="filter" method="GET" action="{{ route('katalog') }}">

        <div class="searchbar sg">

            @include('partials.icon', ['n' => 'search'])

            <input name="q" value="{{ request('q') }}" placeholder="Cari merek atau model" aria-label="Cari"
                data-suggest="{{ route('suggest.katalog') }}">

        </div>

        <select name="brand" aria-label="Merek">

            <option value="">Semua merek</option>

            @foreach($brands as $b)
            <option value="{{ $b }}" @selected(request('brand')===$b)>
                {{ $b }}
            </option>
            @endforeach

        </select>

        <select name="body" aria-label="Tipe">

            <option value="">Semua tipe</option>

            @foreach($bodies as $b)
            <option value="{{ $b }}" @selected(request('body')===$b)>
                {{ $b }}
            </option>
            @endforeach

        </select>

        <select name="maks" aria-label="Harga maksimal">

            <option value="">Semua harga</option>

            @foreach([250000000, 350000000, 500000000, 700000000] as $m)

            <option value="{{ $m }}" @selected(request('maks')==$m)>
                Maks. @rp($m)
            </option>

            @endforeach

        </select>

        <button class="btn btn-dark">
            Terapkan
        </button>

    </form>


    {{-- DAFTAR KENDARAAN --}}

    <div class="grid-cars">

        @forelse($vehicles as $v)

        <a class="car" href="{{ route('kendaraan', $v) }}">

            <div class="pic">

                @if($v->photo)

                <img src="{{ $v->photo }}" alt="{{ $v->title }}" loading="lazy">

                @else

                @include('partials.car')

                @endif

                <span class="tag badge">
                    {{ ucfirst($v->kondisi) }}
                </span>

            </div>

            <div class="body">

                <b>{{ $v->brand }} {{ $v->model }}</b>

                <span class="meta">
                    {{ $v->variant }} ·
                    {{ $v->year }} ·
                    {{ $v->transmission }}
                </span>

                <span class="swatches mini">

                    @foreach(array_slice($v->color_list, 0, 5) as $c)

                    <i title="{{ $c }}" style="background:{{ \App\Models\Vehicle::colorHex($c) }}">
                    </i>

                    @endforeach

                </span>

                <span class="price">
                    @rp($v->price)
                </span>

                <span class="meta">
                    Cicilan mulai
                    @rp(\App\Models\Prospect::hitung(
                    $v->price,
                    (int)($v->price * 0.25),
                    48
                    ))/bln
                </span>

                <i class="go" aria-hidden="true">↗</i>

            </div>

        </a>

        @empty

        <div class="card" style="grid-column:1/-1">
            Tidak ada unit yang cocok. Ubah filter pencarian Anda.
        </div>

        @endforelse

    </div>


    {{-- BERITA DAN INFORMASI --}}

    @if($berita->count())

    <div class="sec-h">

        <span class="idx">02</span>

        <h2>
            Berita &amp; <span class="it">info</span>
        </h2>

        <a href="{{ route('berita') }}">
            Lihat semua →
        </a>

    </div>

    <div class="news-grid">

        @foreach($berita as $b)

        <a class="card newscard" href="{{ route('berita.show', $b) }}">

            @if($b->photo)

            <div class="banner-img">
                <img src="{{ $b->photo }}" alt="{{ $b->title }}" loading="lazy">
            </div>

            @endif

            <b>{{ $b->title }}</b>

            <div class="small mute">
                {{ $b->created_at->translatedFormat('d F Y') }}
            </div>

            <p class="mute small">
                {{ \Illuminate\Support\Str::limit($b->body, 110) }}
            </p>

        </a>

        @endforeach

    </div>

    @endif


    {{-- LAYANAN PURNA JUAL --}}

    <div class="sec-h">

        <span class="idx">03</span>

        <h2>
            Layanan <span class="it">purna jual</span>
        </h2>

    </div>

    <div class="services">

        <div class="card">

            @include('partials.icon', ['n' => 'calendar'])

            <h3>Booking servis online</h3>

            <p class="mute small">
                Pilih cabang, tanggal, dan jam sesuai slot yang tersedia.
            </p>

            <a href="{{ route('pelanggan.booking') }}">
                Booking sekarang →
            </a>

        </div>

        <div class="card">

            @include('partials.icon', ['n' => 'clock'])

            <h3>Prediksi servis</h3>

            <p class="mute small">
                Jadwal servis berikutnya dihitung dari rata-rata km harian mobil Anda.
            </p>

            <a href="{{ route('pelanggan.prediksi') }}">
                Lihat prediksi →
            </a>

        </div>

        <div class="card">

            @include('partials.icon', ['n' => 'wallet'])

            <h3>Simulasi kredit</h3>

            <p class="mute small">
                Hitung DP dan cicilan langsung di halaman detail unit.
            </p>

            <a href="#unit">
                Pilih unit →
            </a>

        </div>

        <div class="card">

            @include('partials.icon', ['n' => 'shield'])

            <h3>Garansi resmi</h3>

            <p class="mute small">
                Unit baru dengan garansi pabrikan dan servis berkala pertama gratis.
            </p>

        </div>

    </div>

    @endsection