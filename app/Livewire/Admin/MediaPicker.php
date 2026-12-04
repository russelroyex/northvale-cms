<?php

namespace App\Livewire\Admin;

use App\Models\Media;
use App\Support\Media\MediaLibrary;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Global "choose an image" dialog. Open with $dispatch('open-media-picker', { target: '…' }). */
class MediaPicker extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    use WithFileUploads;

    public bool $open = false;
    public string $target = '';
    public string $search = '';
    public string $folder = '';
    public int $limit = 48;

    #[Validate(['uploads.*' => 'file|max:10240|mimetypes:image/jpeg,image/png,image/webp,image/gif,image/svg+xml,text/xml,text/plain'])]
    public $uploads = [];

    #[On('open-media-picker')]
    public function show(string $target): void
    {
        $this->target = $target;
        $this->open = true;
        $this->limit = 48;
    }

    public function updatedUploads(): void
    {
        $this->validate();
        $last = null;
        foreach ($this->uploads as $file) {
            try {
                $last = MediaLibrary::store($file, auth()->id());
            } catch (\InvalidArgumentException $e) {
                $this->addError('uploads', $e->getMessage());
            }
        }
        $this->uploads = [];
        if ($last && $last->isImage()) {
            $this->choose($last->id);
        }
    }

    public function choose(int $id): void
    {
        $m = Media::findOrFail($id);
        $this->dispatch('media-selected', target: $this->target, url: $m->url(), alt: (string) $m->alt);
        $this->open = false;
    }

    public function render()
    {
        $items = Media::query()->where('mime', 'like', 'image/%')
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('filename', 'like', "%{$this->search}%")->orWhere('title', 'like', "%{$this->search}%")->orWhere('alt', 'like', "%{$this->search}%")))
            ->when($this->folder, fn ($q) => $q->where('folder', $this->folder))
            ->latest('id')->limit($this->limit)->get();
        $folders = Media::query()->where('mime', 'like', 'image/%')->distinct()->orderBy('folder')->pluck('folder');
        return view('livewire.admin.media-picker', compact('items', 'folders'));
    }
}
