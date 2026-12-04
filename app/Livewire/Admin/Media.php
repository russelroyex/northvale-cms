<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\Media as MediaFile;
use App\Support\Media\MediaLibrary;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('admin.layout'), Title('Media')]
class Media extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    use WithFileUploads, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';
    #[Url]
    public string $folder = '';
    #[Url]
    public string $type = '';
    public ?int $selected = null;
    public string $alt = '';
    public string $title = '';
    public array $uploads = [];

    public function updating($name): void
    {
        if (in_array($name, ['search', 'folder', 'type'], true)) {
            $this->resetPage();
        }
    }

    public function updatedUploads(): void
    {
        $this->validate(['uploads.*' => ['file', 'max:' . MediaLibrary::MAX_KB]], [], ['uploads.*' => 'file']);
        $ok = 0;
        foreach ($this->uploads as $file) {
            try {
                MediaLibrary::store($file, auth()->id());
                $ok++;
            } catch (\InvalidArgumentException $e) {
                $this->toast($file->getClientOriginalName() . ': ' . $e->getMessage(), 'error');
            }
        }
        $this->uploads = [];
        if ($ok) {
            ActivityLog::record('upload', "Uploaded $ok file(s)");
            $this->toast("$ok file(s) uploaded.");
        }
    }

    public function select(int $id): void
    {
        $m = MediaFile::findOrFail($id);
        $this->selected = $id;
        $this->alt = (string) $m->alt;
        $this->title = (string) $m->title;
        unset($this->current, $this->usages);
    }

    #[Computed]
    public function current(): ?MediaFile
    {
        return $this->selected ? MediaFile::find($this->selected) : null;
    }

    #[Computed]
    public function usages(): array
    {
        return $this->current ? MediaLibrary::usages($this->current) : [];
    }

    public function saveDetails(): void
    {
        $this->validate(['alt' => ['nullable', 'string', 'max:255'], 'title' => ['nullable', 'string', 'max:255']]);
        $this->current?->update(['alt' => strip_tags($this->alt), 'title' => strip_tags($this->title)]);
        $this->toast('Details saved.');
    }

    public function delete(): void
    {
        $m = $this->current;
        if (!$m) {
            return;
        }
        if ($this->usages) {
            $this->toast('This file is still in use. Replace it where it is used first.', 'error');
            return;
        }
        Storage::disk($m->disk)->delete($m->path);
        ActivityLog::record('delete', 'Deleted media ' . $m->filename);
        $m->delete();
        $this->selected = null;
        $this->toast('File deleted.');
    }

    public function render()
    {
        $q = MediaFile::query()
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('filename', 'like', "%{$this->search}%")->orWhere('title', 'like', "%{$this->search}%")->orWhere('alt', 'like', "%{$this->search}%")))
            ->when($this->folder, fn ($q) => $q->where('folder', $this->folder))
            ->when($this->type === 'image', fn ($q) => $q->where('mime', 'like', 'image/%'))
            ->when($this->type === 'document', fn ($q) => $q->where('mime', 'not like', 'image/%'))
            ->latest('id');
        return view('livewire.admin.media', [
            'files' => $q->paginate(48),
            'folders' => MediaFile::distinct()->orderBy('folder')->pluck('folder'),
            'totalSize' => MediaFile::sum('size'),
            'count' => MediaFile::count(),
        ]);
    }
}
