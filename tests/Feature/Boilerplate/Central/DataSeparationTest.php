<?php

declare(strict_types=1);

use App\Models\Tenant\Post;
use App\Models\Tenant\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

test('a tenant cannot access users of another tenant', function () {
    $tenant1 = $this->createTenant(['email' => 'tenant@foo.test']);
    $tenant2 = $this->createTenant(['email' => 'tenant@bar.test']);

    tenancy()->initialize($tenant1);

    $user = User::factory()->create();

    expect(User::firstWhere('email', $user->email)->is($user))->toBeTrue();

    tenancy()->initialize($tenant2);

    expect(User::firstWhere('email', $user->email))->toBeNull();
});

test('a tenant cannot access posts of another tenant', function () {
    $tenant1 = $this->createTenant(['email' => 'tenant@foo.test']);
    $tenant2 = $this->createTenant(['email' => 'tenant@bar.test']);

    tenancy()->initialize($tenant1);

    $post = Post::create([
        'title' => 'foobar',
        'body' => 'test',
        'user_id' => User::first()->id,
    ]);

    expect(Post::firstWhere('title', $post->title)->is($post))->toBeTrue();

    tenancy()->initialize($tenant2);

    expect(Post::firstWhere('title', $post->title))->toBeNull();
});

test('a tenant cannot access cache of another tenant', function () {
    $tenant1 = $this->createTenant(['email' => 'tenant@foo.test']);
    $tenant2 = $this->createTenant(['email' => 'tenant@bar.test']);

    tenancy()->initialize($tenant1);

    Cache::put('foo', 'bar');

    expect(Cache::get('foo'))->toBe('bar');

    tenancy()->initialize($tenant2);

    expect(Cache::get('foo'))->toBeNull();
});

test('central cache is not accessible from tenant context and is not lost when tenancy ends', function () {
    Cache::put('foo', 'bar');

    tenancy()->initialize($this->createTenant());

    expect(Cache::get('foo'))->toBeNull();

    tenancy()->end();

    expect(Cache::get('foo'))->toBe('bar');
});

test('throttling is scoped per tenant', function () {
    $tenant1 = $this->createTenant(['email' => 'tenant@foo.test']);
    $tenant2 = $this->createTenant(['email' => 'tenant@bar.test']);

    tenancy()->initialize($tenant1);

    RateLimiter::hit('foo');

    expect(RateLimiter::attempts('foo'))->toBe(1);

    tenancy()->initialize($tenant2);

    expect(RateLimiter::attempts('foo'))->toBe(0);
});
