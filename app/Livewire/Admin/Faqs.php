<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\Faq;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layout'), Title('FAQ')]
class Faqs extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public string $group = '';
    public bool $showForm = false;
    public ?int $editing = null;
    public string $question = '';
    public string $answer = '';
    public string $faqGroup = 'general';
    public ?string $questionAr = null;
    public ?string $answerAr = null;

    public function create(): void
    {
        $this->reset(['editing', 'question', 'answer', 'questionAr', 'answerAr']);
        $this->faqGroup = $this->group ?: 'general';
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $f = Faq::findOrFail($id);
        $this->editing = $id;
        $this->question = $f->question;
        $this->answer = $f->answer;
        $this->faqGroup = $f->group;
        $this->questionAr = $f->translation('question', 'ar');
        $this->answerAr = $f->translation('answer', 'ar');
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:5000'],
            'faqGroup' => ['required', 'alpha_dash', 'max:60'],
            'questionAr' => ['nullable', 'string', 'max:500'],
            'answerAr' => ['nullable', 'string', 'max:5000'],
        ], [], ['faqGroup' => 'group', 'questionAr' => 'Arabic question', 'answerAr' => 'Arabic answer']);
        $row = ['question' => strip_tags($data['question']), 'answer' => strip_tags($data['answer']), 'group' => strtolower($data['faqGroup'])];
        $faq = $this->editing ? Faq::findOrFail($this->editing) : new Faq(['sort' => (int) Faq::max('sort') + 1, 'is_active' => true]);
        $faq->fill($row)->setTranslations('ar', ['question' => trim(strip_tags((string) $this->questionAr)), 'answer' => trim(strip_tags((string) $this->answerAr))])->save();
        ActivityLog::record($this->editing ? 'update' : 'create', 'FAQ saved: ' . $row['question']);
        $this->showForm = false;
        $this->toast('FAQ saved and live.');
    }

    public function toggle(int $id): void
    {
        $f = Faq::findOrFail($id);
        $f->update(['is_active' => !$f->is_active]);
    }

    public function delete(int $id): void
    {
        $f = Faq::findOrFail($id);
        ActivityLog::record('delete', 'FAQ deleted: ' . $f->question);
        $f->delete();
        $this->toast('FAQ deleted.');
    }

    public function sort($id, $position): void
    {
        $ids = Faq::ordered()->when($this->group, fn ($q) => $q->where('group', $this->group))->pluck('id')->all();
        $ids = array_values(array_diff($ids, [(int) $id]));
        array_splice($ids, (int) $position, 0, [(int) $id]);
        $sorts = Faq::whereIn('id', $ids)->orderBy('sort')->pluck('sort')->all();
        foreach ($ids as $i => $fid) {
            Faq::whereKey($fid)->update(['sort' => $sorts[$i] ?? $i + 1]);
        }
    }

    public function render()
    {
        return view('livewire.admin.faqs', [
            'faqs' => Faq::ordered()->when($this->group, fn ($q) => $q->where('group', $this->group))->get(),
            'groups' => Faq::distinct()->orderBy('group')->pluck('group'),
        ]);
    }
}
