<x-layouts::app :title="__('Posts')" container>
    <div class="mb-6">
        <div class="flex items-start justify-between">
            <div>
                <flux:heading size="xl" level="1">{{ __('Posts') }}</flux:heading>
                <flux:subheading size="lg" class="mb-6">{{ __('See all posts.') }}</flux:subheading>
            </div>

            <flux:button id="new-post-button" href="{{ route('tenant.posts.create') }}" variant="primary">
                {{ __('New post') }}
            </flux:button>
        </div>
        <flux:separator variant="subtle" />
    </div>

    <div>
        @forelse($posts as $post)
            <a href="{{ route('tenant.posts.show', $post) }}">
                <div id="post-{{ $post->id }}" class="block mt-8 rounded-lg shadow overflow-hidden border border-zinc-200 dark:border-zinc-700">
                    <div class="bg-transparent p-6">
                        <h3 class="text-xl font-semibold text-gray-900 dark:text-white">
                            {{ $post->title }}
                        </h3>
                        <p class="mt-3 text-base text-gray-800 dark:text-gray-200">
                            {{ Str::limit($post->body, 160) }}
                        </p>
                        <div class="mt-6 flex items-center">
                            <div class="shrink-0 size-8 bg-zinc-200 rounded-sm overflow-hidden dark:bg-zinc-700">
                                <div class="w-full h-full flex items-center justify-center text-sm">
                                    {{ $post->author->initials() }}
                                </div>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ $post->author->name }}
                                </p>
                                <div class="flex text-sm text-gray-500 dark:text-gray-300">
                                    <time datetime="{{ $post->created_at->format('Y-m-d') }}">
                                        {{ $post->created_at->format('M d, Y') }}
                                    </time>
                                    <span class="mx-1">
                                        &middot;
                                    </span>
                                    <span>
                                        {{ count(explode(' ', $post->body)) }} words
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        @empty
            <div id="empty-state" class="text-center">
                No posts found.
            </div>
        @endforelse
    </div>
</x-layouts::app>
