<?php

declare(strict_types=1);

use App\Models\Tenant\Post;

test('users can create posts using the create post page', function () {
    tenantVisit('/posts/create')
        ->assertSee('Create Post')
        ->assertVisible('#title')
        ->assertVisible('#body')
        ->assertVisible('#select-image-button')
        ->assertVisible('#cancel-button')
        ->assertVisible('#submit-button')
        ->type('#title', 'Foobar post')
        ->type('#body', 'Body of foobar post.')
        ->click('#submit-button')
        ->assertNoSmoke()
        // Redirected to the show post page
        ->assertPathIsNot('/posts/create')
        ->assertPathIs('/posts/*')
        ->assertSeeIn('#post-title', 'Foobar post')
        ->assertSeeIn('#post-body', 'Body of foobar post.');

    $post = Post::firstWhere('title', 'Foobar post');

    expect($post)->not()->toBeNull();
});

test('users can navigate from the create post page to the post index by clicking the cancel button', function () {
    tenantVisit('/posts/create')
        ->click('#cancel-button')
        ->assertNoSmoke()
        ->assertPathIs('/posts');
});

test('create post form shows an error after submitting invalid data', function () {
    $originalPostCount = Post::count();

    // Missing title, validation should fail
    tenantVisit('/posts/create')
        ->type('#body', 'Body without a title.')
        ->click('#submit-button')
        ->assertNoSmoke()
        ->assertSee('The title field is required.');

    expect(Post::count())->toBe($originalPostCount);
});
