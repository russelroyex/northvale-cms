<div x-data="{ drag: false }" @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop.prevent="drag = false; $refs.file.files = $event.dataTransfer.files; $refs.file.dispatchEvent(new Event('change'))">
  <x-admin.page-header title="Media" eyebrow="Content" :description="number_format($count) . ' files · ' . number_format($totalSize / 1048576, 1) . ' MB. Images are optimised on upload; files in use cannot be deleted.'">
    <x-slot:actions><label class="btn btn-primary cursor-pointer"><x-admin.icon name="upload"/>Upload<input x-ref="file" type="file" multiple class="sr-only" wire:model="uploads" accept="image/*,application/pdf,video/mp4"></label></x-slot:actions>
  </x-admin.page-header>
  <div x-show="drag" x-cloak class="fixed inset-0 z-50 bg-navy/80 grid place-items-center text-paper text-xl font-medium pointer-events-none">Drop files to upload</div>
  <div wire:loading.flex wire:target="uploads" class="mb-4 card px-4 py-3 text-sm items-center gap-2"><x-admin.icon name="refresh-cw" class="size-4 animate-spin"/>Uploading and optimising…</div>
  @error('uploads.*')<p class="error mb-3">{{ $message }}</p>@enderror

  <div class="grid xl:grid-cols-[1fr_340px] gap-5 items-start">
    <div class="card">
      <div class="flex flex-wrap gap-3 p-4 border-b border-line">
        <div class="relative flex-1 min-w-[200px]"><x-admin.icon name="search" class="size-4 absolute left-3 top-3 text-muted"/><input type="search" class="input pl-9" placeholder="Search files" wire:model.live.debounce.300ms="search"></div>
        <select class="input w-auto" wire:model.live="folder"><option value="">All folders</option>@foreach($folders as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach</select>
        <select class="input w-auto" wire:model.live="type"><option value="">All types</option><option value="image">Images</option><option value="document">Documents & video</option></select>
      </div>
      <div class="p-4 grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-3">
        @forelse($files as $m)
          <button type="button" wire:key="m-{{ $m->id }}" wire:click="select({{ $m->id }})" class="text-left group">
            <div class="aspect-square rounded-lg overflow-hidden border bg-[conic-gradient(#f3f1ec_25%,#fff_0_50%,#f3f1ec_0_75%,#fff_0)] bg-[length:16px_16px] transition {{ $selected === $m->id ? 'ring-2 ring-gold border-gold' : 'border-line group-hover:border-line-2' }}">
              @if($m->isImage())<img src="{{ $m->url() }}" alt="{{ $m->alt }}" loading="lazy" class="w-full h-full {{ $m->mime === 'image/svg+xml' || str_contains($m->folder, 'logo') || str_contains($m->folder, 'brand') ? 'object-contain p-2' : 'object-cover' }}">
              @else<div class="h-full grid place-items-center text-muted"><x-admin.icon name="file-text" class="size-7"/></div>@endif
            </div>
            <div class="mt-1 text-[11px] text-muted truncate font-mono">{{ $m->filename }}</div>
          </button>
        @empty
          <div class="col-span-full"><x-admin.empty icon="image" title="No files" text="Upload images, PDFs or MP4 video. Drag and drop works anywhere on this page."/></div>
        @endforelse
      </div>
      @if($files->hasPages())<div class="px-4 py-3 border-t border-line">{{ $files->links() }}</div>@endif
    </div>

    <div class="card xl:sticky xl:top-20">
      @if($this->current)
        @php $c = $this->current; @endphp
        <div class="aspect-[4/3] bg-paper border-b border-line rounded-t-[var(--radius-card)] overflow-hidden grid place-items-center">
          @if($c->isImage())<img src="{{ $c->url() }}" alt="" class="max-w-full max-h-full object-contain">@else<x-admin.icon name="file-text" class="size-10 text-muted"/>@endif
        </div>
        <div class="p-5 space-y-4">
          <div><div class="font-medium break-all">{{ $c->filename }}</div><div class="text-xs text-muted mt-0.5">{{ $c->mime }} · {{ $c->humanSize() }}@if($c->width) · {{ $c->width }}×{{ $c->height }}@endif</div></div>
          <div x-data="copyText"><label class="label">URL</label><div class="flex gap-2"><input class="input font-mono text-xs" readonly value="{{ url($c->url()) }}"><button class="btn btn-secondary" @click="copy(@js(url($c->url())))"><span x-text="copied ? 'Copied' : 'Copy'"></span></button></div></div>
          <div><label class="label">Alt text</label><input class="input" wire:model="alt" placeholder="Describe the image"><p class="hint">Used when this image is picked for a new place.</p></div>
          <div><label class="label">Title</label><input class="input" wire:model="title"></div>
          <button class="btn btn-primary w-full" wire:click="saveDetails">Save details</button>
          <div class="border-t border-line pt-4">
            <div class="eyebrow mb-2">Used in</div>
            @forelse($this->usages as $u)<div class="text-sm py-0.5">{{ $u }}</div>@empty<div class="text-sm text-muted">Not used anywhere.</div>@endforelse
          </div>
          <button class="btn btn-danger w-full" wire:click="delete" @disabled(count($this->usages)) wire:confirm="Delete this file permanently?"><x-admin.icon name="trash-2"/>{{ count($this->usages) ? 'In use — cannot delete' : 'Delete file' }}</button>
        </div>
      @else
        <x-admin.empty icon="mouse-pointer-click" title="Select a file" text="See its details, edit alt text and check where it is used."/>
      @endif
    </div>
  </div>
</div>
