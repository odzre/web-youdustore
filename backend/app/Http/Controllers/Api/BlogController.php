<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $query = Blog::query()
            ->whereNotNull('published_at');

        // optional search (tidak mengganggu fungsi lama)
        if ($request->search) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        $blogs = $query
            ->orderByDesc('published_at')
            ->paginate(10);

        $data = collect($blogs->items())->map(function ($blog) {
            return [
                'id' => $blog->id,
                'title' => $blog->title,
                'slug' => $blog->slug,
                'content' => $blog->content,
                'image' => $blog->image ? asset("storage/{$blog->image}") : null,
                'published_at' => $blog->published_at,
                'views' => $blog->views,
            ];
        });

        return response()->json([
            'success' => true,
            'blogs' => $data,
            'pagination' => [
                'current_page' => $blogs->currentPage(),
                'last_page' => $blogs->lastPage(),
                'per_page' => $blogs->perPage(),
                'total' => $blogs->total(),
            ]
        ]);
    }

    public function show($slug)
    {
        $blog = Blog::where('slug', $slug)->first();

        if (!$blog) {
            return response()->json([
                'success' => false,
                'message' => 'Blog tidak ditemukan'
            ], 404);
        }

        // anti spam view (simple throttle by IP)
        $key = 'blog_view_' . $blog->id . '_' . request()->ip();

        if (!cache()->has($key)) {
            $blog->increment('views');
            cache()->put($key, true, now()->addMinutes(10));
        }

        return response()->json([
            'success' => true,
            'blog' => [
                'id' => $blog->id,
                'title' => $blog->title,
                'slug' => $blog->slug,
                'content' => $blog->content,
                'image' => $blog->image ? asset("storage/{$blog->image}") : null,
                'published_at' => $blog->published_at,
                'views' => $blog->views,
            ],
        ]);
    }
}
