<div>
  <x-admin.modal show="open" title="Choose an image" width="max-w-5xl">
    <div class="p-5">
      <div class="flex flex-wrap gap-3 mb-4">
        <div class="relative flex-1 min-w-[200px]"><x-admin.icon name="search" class="size-4 absolute left-3 top-3 text-muted"/><input type="search" class="input pl-9" placeholder="Search by name or alt text" wire:model.live.debounce.300ms="search"></div>
        <select class="input w-auto" wire:model.live="folder"><option value="">All folders</option>@foreach($folders as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach</select>
        <label class="btn btn-primary cursor-pointer"><x-admin.icon name="upload"/>Upload<input type="file" class="sr-only" multiple accept="image/*" wire:model="uploads"></label>
      </div>
      <div wire:loading wire:target="uploads" class="text-sm text-muted mb-3">Uploading…</div>
      @error('uploads')<p class="error mb-3">{{ $message }}</p>@enderror
      @error('uploads.*')<p class="error mb-3">{{ $message }}</p>@enderror
      <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
        @forelse($items as $m)
          <button type="button" wire:key="mp-{{ $m->id }}" wire:click="choose({{ $m->id }})" class="group text-left">
            <div class="aspect-square rounded-lg overflow-hidden border border-line bg-[conic-gradient(#f3f1ec_25%,#fff_0_50%,#f3f1ec_0_75%,#fff_0)] bg-[length:16px_16px] group-hover:ring-2 group-hover:ring-gold transition">
              <img src="{{ $m->url() }}" alt="{{ $m->alt }}" loading="lazy" class="w-full h-full {{ $m->mime === 'image/svg+xml' || str_contains($m->folder, 'logo') || str_contains($m->folder, 'brand') ? 'object-contain p-2' : 'object-cover' }}">
            </div>
            <div class="mt-1 text-[11px] text-muted truncate font-mono">{{ $m->filename }}</div>
          </button>
        @empty
          <div class="col-span-full"><x-admin.empty icon="image" title="No images found" text="Upload an image to use it here."/></div>
        @endforelse
      </div>
      @if($items->count() >= $limit)<div class="text-center mt-5"><button class="btn btn-secondary" wire:click="$set('limit', {{ $limit + 48 }})">Show more</button></div>@endif
    </div>
  </x-admin.modal>
</div>
