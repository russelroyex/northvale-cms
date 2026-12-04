@props(['label' => null, 'name', 'options' => []])
{{-- Labelled select bound to a Livewire property; $options = [value => label]. --}}
<div>
  @if($label)<label class="label" for="f-{{ $name }}">{{ $label }}</label>@endif
  <select id="f-{{ $name }}" wire:model="{{ $name }}" {{ $attributes->class(['input', 'input-error' => $errors->has($name)]) }}>
    @foreach($options as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
  </select>
  @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
