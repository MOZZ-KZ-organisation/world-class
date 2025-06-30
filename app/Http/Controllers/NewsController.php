<?php

namespace App\Http\Controllers;

use App\Http\Resources\NewsResource;
use App\Models\News;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $query = News::with('images')->latest('created_at');
        if ($request->boolean('has_video')) {
            $query->where('has_video', true);
        }
        if ($request->filled('tag')) {
            $query->whereJsonContains('tags', $request->tag);
        }
        return NewsResource::collection($query->get());
    }

    public function show(News $news)
    {
        $news->increment('views');
        return new NewsResource($news->load('images'));
    }
}
