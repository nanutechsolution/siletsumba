<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\SlugRedirect;

class PageController extends Controller
{
    public function show($slug)
    {
        $categories = Category::whereHas('articles', function ($q) {
            $q->where('status', 'published');
        })
            ->withCount(['articles' => function ($q) {
                $q->where('status', 'published');
            }])
            ->get();
        $page = Page::where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (! $page) {
            if ($target = SlugRedirect::targetUrl('/page/' . $slug)) {
                return redirect()->to($target, 301);
            }

            abort(404);
        }

        return view('frontend.pages.show', compact('page', 'categories'));
    }
}
