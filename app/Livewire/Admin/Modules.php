<?php

namespace App\Livewire\Admin;

use App\Cms\ModuleRegistry;
use App\Cms\Prose;
use App\Models\ActivityLog;
use App\Support\Media\MediaLibrary;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('admin.layout')]
class Modules extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public string $module;
    public string $search = '';
    public bool $showForm = false;
    public ?int $editing = null;
    public array $form = [];
    public array $tr = [];          // Arabic translations of the translatable fields

    public function mount(string $module): void
    {
        abort_unless(ModuleRegistry::get($module), 404);
        $this->module = $module;
        foreach ($this->def()['fields'] as $f) {
            $this->form[$f[0]] = null;
        }
        $this->tr = array_fill_keys(array_map(fn ($f) => $f[0], $this->trFields()), null);
    }

    protected function def(): array
    {
        return ModuleRegistry::get($this->module);
    }

    /** Fields of this module that have an Arabic version. */
    public function trFields(): array
    {
        $model = $this->def()['model'];
        $keys = method_exists($model, 'translatableFields') ? (new $model)->translatableFields() : [];
        return array_values(array_filter($this->def()['fields'], fn ($f) => in_array($f[0], $keys, true)));
    }

    public function create(): void
    {
        $this->editing = null;
        $this->form = [];
        foreach ($this->def()['fields'] as $f) {
            $this->form[$f[0]] = $f[2] === 'toggle' ? ($f[0] === 'is_leadership') : null;
        }
        $this->tr = array_fill_keys(array_map(fn ($f) => $f[0], $this->trFields()), null);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $rec = $this->def()['model']::findOrFail($id);
        $this->editing = $id;
        $this->form = [];
        foreach ($this->def()['fields'] as $f) {
            $v = $rec->{$f[0]};
            $this->form[$f[0]] = $f[2] === 'list' ? implode("\n", (array) $v) : $v;
        }
        $this->tr = [];
        foreach ($this->trFields() as $f) {
            $v = method_exists($rec, 'translation') ? $rec->translation($f[0], 'ar') : null;
            $this->tr[$f[0]] = $f[2] === 'list' ? implode("\n", (array) $v) : $v;
        }
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $def = $this->def();
        $rules = [];
        foreach ($def['fields'] as $f) {
            $rules['form.' . $f[0]] = $f[3];
        }
        foreach ($this->trFields() as $f) {
            $rules['tr.' . $f[0]] = ['nullable', 'string', 'max:100000'];
        }
        $this->validate($rules, [], collect($def['fields'])->mapWithKeys(fn ($f) => ['form.' . $f[0] => strtolower($f[1])])->all());
        $data = [];
        foreach ($def['fields'] as $f) {
            $v = $this->form[$f[0]] ?? null;
            $data[$f[0]] = match ($f[2]) {
                'list' => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $v)))),
                'richtext' => app(Prose::class)->sanitize($v),
                'svg' => $v ? MediaLibrary::sanitizeSvg($v) : null,
                'toggle' => (bool) $v,
                'number' => $v === '' || $v === null ? null : (int) $v,
                default => is_string($v) ? trim(strip_tags($v)) : $v,
            };
        }
        $model = $def['model'];
        if (!empty($def['slug'])) {
            $base = Str::slug($data[$def['slug']]) ?: Str::random(6);
            $slug = $base;
            $n = 2;
            while ($model::where('slug', $slug)->when($this->editing, fn ($q) => $q->where('id', '!=', $this->editing))->exists()) {
                $slug = $base . '-' . $n++;
            }
            $data['slug'] = $slug;
            if ($this->module === 'case-studies') {
                $data['title'] = $data['client'];
            }
        }
        if ($this->editing) {
            $rec = $model::findOrFail($this->editing);
            $rec->update($data);
        } else {
            $data['sort'] = (int) $model::max('sort') + 1;
            $data['is_active'] = true;
            $rec = $model::create($data);
        }
        $ar = [];
        foreach ($this->trFields() as $f) {
            $v = $this->tr[$f[0]] ?? null;
            $ar[$f[0]] = match ($f[2]) {
                'list' => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $v)))),
                'richtext' => $v ? app(Prose::class)->sanitize($v) : null,
                default => is_string($v) ? trim(strip_tags($v)) : $v,
            };
        }
        if ($this->trFields()) {
            $rec->setTranslations('ar', $ar)->save();
        }
        ActivityLog::record($this->editing ? 'update' : 'create', ucfirst($def['singular']) . ' “' . $rec->{$def['title']} . '” saved', $rec);
        $this->showForm = false;
        $this->toast(ucfirst($def['singular']) . ' saved — live on every page that shows it.');
    }

    public function toggleActive(int $id): void
    {
        $rec = $this->def()['model']::findOrFail($id);
        $rec->update(['is_active' => !$rec->is_active]);
    }

    public function delete(int $id): void
    {
        $def = $this->def();
        $rec = $def['model']::findOrFail($id);
        ActivityLog::record('delete', ucfirst($def['singular']) . ' “' . $rec->{$def['title']} . '” deleted', $rec);
        $rec->delete();
        $this->toast(ucfirst($def['singular']) . ' deleted.');
    }

    public function sort($id, $position): void
    {
        $model = $this->def()['model'];
        $ids = $model::ordered()->pluck('id')->all();
        $ids = array_values(array_diff($ids, [(int) $id]));
        array_splice($ids, (int) $position, 0, [(int) $id]);
        foreach ($ids as $i => $rid) {
            $model::whereKey($rid)->update(['sort' => $i + 1]);
        }
    }

    #[On('media-selected')]
    public function mediaSelected(string $target, string $url, ?string $alt = null): void
    {
        if (str_starts_with($target, 'mod:')) {
            $this->form[substr($target, 4)] = $url;
        }
    }

    public function render()
    {
        $def = $this->def();
        $records = $def['model']::ordered()
            ->when($this->search, fn ($q) => $q->where($def['title'], 'like', "%{$this->search}%"))
            ->get();
        return view('livewire.admin.modules', ['def' => $def, 'records' => $records, 'all' => ModuleRegistry::all()])
            ->title($def['label'] . ' · Content blocks');
    }
}
