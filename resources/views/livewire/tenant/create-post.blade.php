<div>
    @include('partials.settings-heading', [
        'heading' => __('Create post'),
        'subheading' => __('Create a new post.'),
    ])

    <form wire:submit="save" class="max-w-sm space-y-6">
        @csrf
        <flux:input id="title" name="title" wire:model="title" label="Title" placeholder="Post title" />

        <flux:textarea id="body" rows="6" label="Body" name="body" wire:model="body" placeholder="Post body" />

        <div class="grid gap-2">
            <flux:label>Image</flux:label>

            @if ($image)
                <img id="image-preview" src="{{ $image->temporaryUrl() }}" class="rounded-md max-w-xs max-h-64" />
            @endif

            <div class="flex items-center gap-2" x-data>
                <input id="image-input" type="file" wire:model.live="image" name="image" class="hidden" x-ref="fileInput" />
                <flux:button id="select-image-button" type="button" variant="filled" @click="$refs.fileInput.click()">Select image</flux:button>

                @if ($image)
                    <flux:button id="remove-image-button" variant="danger" type="button" wire:click="removeImage">Remove image</flux:button>
                @endif
            </div>

            <flux:error name="image" />
        </div>

        <div class="flex items-center gap-3">
            <flux:button id="submit-button" variant="primary" type="submit">Post</flux:button>
            <a href="{{ route('tenant.posts.index') }}">
                <flux:button id="cancel-button" type="button" variant="filled">Cancel</flux:button>
            </a>
        </div>
    </form>
</div>
