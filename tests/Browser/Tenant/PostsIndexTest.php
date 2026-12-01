<?php

declare(strict_types=1);

use App\Models\Tenant\Post;
use App\Models\Tenant\User;

test('post index page lists posts', function () {
    $post = User::factory()->create()->posts()->create([
        'title' => 'Foo post',
        'body' => 'foo post body',
    ]);

    tenantVisit('/posts')
        ->assertSee('Foo post')
        ->assertSee('foo post body')
        ->assertSee($post->author->name)
        ->assertVisible('#post-' . $post->id);
});

test('clicking a post navigates to the show post page', function () {
    $post = User::factory()->create()->posts()->create([
        'title' => 'Bar post',
        'body' => 'bar post body',
    ]);

    tenantVisit('/posts')
        ->click('#post-' . $post->id)
        ->assertNoSmoke()
        ->assertPathIs('/posts/' . $post->id);
});

test('the new post button navigates to the create post page', function () {
    tenantVisit('/posts')
        ->assertSee('New post')
        ->click('#new-post-button')
        ->assertNoSmoke()
        ->assertPathIs('/posts/create');
});

test('post index shows empty state when no posts exist', function () {
    Post::query()->delete();

    tenantVisit('/posts')
        ->assertSee('No posts found.');
});
