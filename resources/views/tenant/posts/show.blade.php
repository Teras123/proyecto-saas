<x-layouts::app :title="$post->title" container>
    <div class="flex items-start justify-between gap-4 mb-4">
        <flux:heading id="post-title" size="xl">{{ $post->title }}</flux:heading>
        @if($userCanDeletePost)
            <form method="POST" action="{{ route('tenant.posts.delete', $post) }}" class="shrink-0">
                @csrf
                @method('DELETE')
                <flux:modal.trigger name="delete-post-modal">
                    <flux:button id="delete-post-{{ $post->id }}" variant="danger">
                        Delete
                    </flux:button>
                </flux:modal.trigger>

                <flux:modal name="delete-post-modal" focusable class="max-w-lg">
                    <div class="space-y-6">
                        <div>
                            <flux:heading size="lg">{{ __('Delete post') }}</flux:heading>
                            <flux:subheading>{{ __('Are you sure you want to delete this post?') }}</flux:subheading>
                        </div>

                        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                            <flux:modal.close>
                                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                            </flux:modal.close>

                            <flux:button id="confirm-delete-post-{{ $post->id }}" variant="danger" type="submit">{{ __('Delete') }}</flux:button>
                        </div>
                    </div>
                </flux:modal>
            </form>
        @endif
    </div>

    <div class="flex items-center">
        <flux:avatar :name="$post->author->name" :initials="$post->author->initials()" />
        <div class="ml-3">
            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                {{ $post->author->name }}
            </p>
            <div class="flex text-sm text-gray-500 dark:text-gray-300">
                <time datetime="{{ $post->created_at->format('Y-m-d') }}">
                    {{ $post->created_at->format('M d, Y') }}
                </time>
            </div>
        </div>
    </div>

    <p id="post-body" class="text-base text-gray-800 dark:text-gray-200 mt-8">{{ $post->body }}</p>

    @if($post->image_link)
        <img src="{{ $post->image_link }}" class="block mt-4 rounded-md w-auto h-auto max-w-xs max-h-64 object-contain">
    @endif
</x-layouts::app>
