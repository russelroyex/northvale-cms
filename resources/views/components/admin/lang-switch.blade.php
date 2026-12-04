@props(['value' => 'en', 'model' => 'lang'])
{{-- English | العربية switch for editors. Text fields then edit the chosen language; links and images are shared. --}}
<div class="inline-flex items-center rounded-lg border border-line-2 bg-paper/60 p-0.5 text-[13px]" role="group" aria-label="Editing language"
     title="{{ \App\Support\I18n\Locale::arabicEnabled() ? 'Choose which language you are editing' : 'Arabic site is off (Settings → Language & display). You can still prepare translations.' }}">
  <button type="button" wire:click="$set('{{ $model }}', 'en')" class="px-2.5 h-7 rounded-md {{ $value === 'en' ? 'bg-white shadow-sm text-ink font-medium' : 'text-muted hover:text-ink' }}">English</button>
  <button type="button" wire:click="$set('{{ $model }}', 'ar')" class="px-2.5 h-7 rounded-md font-[Tahoma,sans-serif] {{ $value === 'ar' ? 'bg-white shadow-sm text-ink font-medium' : 'text-muted hover:text-ink' }}">العربية</button>
</div>
