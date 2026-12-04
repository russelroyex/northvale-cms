@props(['label' => null, 'name', 'type' => 'text'])
{{-- Labelled input bound to a Livewire property, with its validation message. Extra content (hints, meters) goes in the slot. --}}
<div>
  @if($label)<label class="label" for="f-{{ $name }}">{{ $label }}</label>@endif
  <input id="f-{{ $name }}" type="{{ $type }}" wire:model="{{ $name }}" {{ $attributes->class(['input', 'input-error' => $errors->has($name)]) }}>
  {{ $slot }}
  @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
