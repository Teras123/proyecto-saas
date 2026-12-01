<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Models\Tenant\Post;

class PostController
{
    public function index()
    {
        return view('tenant.posts.index', [
            'posts' => Post::with('author')->get(),
        ]);
    }

    public function show(Post $post)
    {
        return view('tenant.posts.show', [
            'post' => $post,
            'userCanDeletePost' => $post->author->is(auth()->user()) || auth()->user()?->isOwner(),
        ]);
    }

    public function destroy(Post $post)
    {
        if ($post->author->is(auth()->user()) || auth()->user()?->isOwner()) {
            $post->delete();

            return redirect()->route('tenant.posts.index')->with('toast', ['type' => 'success', 'text' => 'Post deleted.']);
        }
    }
}
