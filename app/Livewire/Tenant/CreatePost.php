<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class CreatePost extends Component
{
    use WithFileUploads;

    #[Validate('required|string|max:256')]
    public $title;

    #[Validate('required|string|max:2048')]
    public $body;

    #[Validate('nullable|image|max:2048')]
    public $image;

    public function removeImage(): void
    {
        $this->image = null;
    }

    public function save()
    {
        $validated = $this->validate();

        if ($this->image) {
            $imagePath = $this->image->store('posts', 'public');
            $validated['image'] = $imagePath;
        }

        $post = auth()->user()->posts()->create($validated);

        return redirect(route('tenant.posts.show', [
            'post' => $post,
        ]))->with('toast', ['type' => 'success', 'text' => 'Post created.']);
    }

    public function render()
    {
        return view('livewire.tenant.create-post')->layout(
            'layouts.app',
            ['title' => 'Create post', 'container' => true]
        );
    }
}
