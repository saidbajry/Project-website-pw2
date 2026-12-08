@extends('layouts.public')
@section('title', $post->title.' — Mejeng Auto')
@section('content')
<article class="card article">
  <a class="small" href="{{ route('berita') }}">← Semua berita</a>
  <h1 style="margin-top:8px">{{ $post->title }}</h1>
  <div class="small mute">{{ $post->created_at->translatedFormat('d F Y') }}</div>
  @if($post->photo)<div class="banner-img" style="margin:14px 0"><img src="{{ $post->photo }}" alt="{{ $post->title }}"></div>@endif
  <div class="article-body">{!! nl2br(e($post->body)) !!}</div>
</article>
@if($lain->count())
<div class="sec-h"><h2>Berita lainnya</h2></div>
<div class="news-grid">@foreach($lain as $b)
  <a class="card newscard" href="{{ route('berita.show',$b) }}">@if($b->photo)<div class="banner-img"><img src="{{ $b->photo }}" alt="" loading="lazy"></div>@endif<b>{{ $b->title }}</b><div class="small mute">{{ $b->created_at->translatedFormat('d F Y') }}</div></a>
@endforeach</div>
@endif
@endsection
