@extends('layouts.public')
@section('title', 'Berita & info — Mejeng Auto')
@section('content')
<div class="sec-h"><h2>Berita &amp; info terbaru</h2></div>
<div class="news-grid">
@forelse($posts as $b)
  <a class="card newscard" href="{{ route('berita.show',$b) }}">
    @if($b->photo)<div class="banner-img"><img src="{{ $b->photo }}" alt="{{ $b->title }}" loading="lazy"></div>@endif
    <b>{{ $b->title }}</b><div class="small mute">{{ $b->created_at->translatedFormat('d F Y') }}</div>
    <p class="mute small">{{ \Illuminate\Support\Str::limit($b->body, 140) }}</p>
  </a>
@empty<div class="card" style="grid-column:1/-1">Belum ada berita.</div>@endforelse
</div>
@endsection
