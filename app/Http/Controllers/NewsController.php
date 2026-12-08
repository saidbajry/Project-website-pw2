<?php

namespace App\Http\Controllers;

use App\Models\Post;

class NewsController extends Controller
{
    public function index()
    {
        return view('berita.index', ['posts' => Post::where('is_published', true)->where('type', 'berita')->latest()->limit(60)->get()]);
    }

    public function show(Post $post)
    {
        abort_unless($post->is_published, 404);
        return view('berita.show', [
            'post' => $post,
            'lain' => Post::where('is_published', true)->where('type', 'berita')->where('id', '!=', $post->id)->latest()->take(3)->get(),
        ]);
    }
}
