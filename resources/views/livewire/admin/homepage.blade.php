<div>
  <x-admin.page-header title="Homepage builder" eyebrow="Design" description="Add, reorder, hide and edit the sections of the homepage. Each theme keeps its own arrangement, so switching themes never loses your work.">
    <x-slot:actions>
      <select class="input w-auto" wire:model.live="theme">
        @foreach($themes as $slug => $m)<option value="{{ $slug }}">{{ $m['name'] }}{{ $slug === $active ? ' (active)' : '' }}</option>@endforeach
      </select>
      <a href="{{ url('/') }}" target="_blank" class="btn btn-secondary"><x-admin.icon name="external-link"/>View live</a>
    </x-slot:actions>
  </x-admin.page-header>
  @if($theme !== $active)<div class="mb-4 rounded-lg border border-warning/30 bg-warning-50 px-4 py-3 text-sm text-warning">You are arranging the homepage of <b>{{ $themes[$theme]['name'] }}</b>, which is not the live theme. Use Preview to see it.</div>@endif
  <livewire:admin.section-editor :scope="$page->scope()" :theme="$theme" :key="'home-' . $theme"/>
</div>
