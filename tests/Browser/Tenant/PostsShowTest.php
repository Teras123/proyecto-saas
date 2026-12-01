<?php

declare(strict_types=1);

test('post page shows the title, body, author and created at of the post', function () {
    $post = createTenantUser()->posts()->create([
        'title' => 'Foo post',
        'body' => 'Post body...',
    ]);

    tenantVisit('/posts/' . $post->id)
        ->assertSee('Foo post')
        ->assertSee('Post body...')
        ->assertSee($post->author->name)
        ->assertSee($post->created_at->format('M d, Y'));
});

test('posts can be deleted by app owner', function () {
    $post1 = createTenantUser()->posts()->create([
        'title' => 'Foo post',
        'body' => 'Foo post body...',
    ]);
    $post2 = createTenantUser()->posts()->create([
        'title' => 'Bar post',
        'body' => 'Bar post body...',
    ]);

    tenantVisit('/posts/' . $post1->id)
        ->assertSee('Delete')
        ->click('#delete-post-' . $post1->id)
        ->click('#confirm-delete-post-' . $post1->id)
        ->assertNoSmoke()
        ->assertPathIs('/posts')
        ->assertMissing('#post-' . $post1->id)
        ->assertVisible('#post-' . $post2->id);
});

test('post authors can delete their own posts', function () {
    $author = createTenantUser();

    $post1 = $author->posts()->create([
        'title' => 'Foo post',
        'body' => 'Foo post body...',
    ]);

    tenantVisit('/posts/' . $post1->id, user: $author)
        ->assertSee('Delete')
        ->click('#delete-post-' . $post1->id)
        ->click('#confirm-delete-post-' . $post1->id)
        ->assertNoSmoke()
        ->assertPathIs('/posts')
        ->assertMissing('#post-' . $post1->id);
});

test('non-owner users other than the author cannot delete the post', function () {
    $author = createTenantUser();
    $otherUser = createTenantUser();

    $post = $author->posts()->create([
        'title' => 'Foo post',
        'body' => 'Foo post body...',
    ]);

    tenantVisit('/posts/' . $post->id, user: $otherUser)
        ->assertMissing('#delete-post-' . $post->id);
});
