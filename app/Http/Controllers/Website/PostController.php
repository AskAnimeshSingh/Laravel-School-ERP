<?php

namespace App\Http\Controllers\Website;

use App\Models\WebsitePost;
use Illuminate\Contracts\View\View;

class PostController extends SiteController
{
    public function show(string $slug): View
    {
        $post = WebsitePost::query()->published()->where('slug', $slug)->firstOrFail();

        return $this->render('website.post', [
            'post' => $post,
            'related' => $this->posts([$post->type])->whereKeyNot($post->id)->take(3)->get(),
        ]);
    }
}
