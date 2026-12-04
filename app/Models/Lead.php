<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    public const STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'resolved' => 'Resolved'];

    protected $fillable = ['name', 'email', 'company', 'phone', 'message', 'service', 'budget', 'data', 'status', 'source_url', 'ip',
        'user_agent', 'read_at', 'resolved_at'];

    protected $casts = ['data' => 'array', 'read_at' => 'datetime', 'resolved_at' => 'datetime'];

    public function notes() { return $this->hasMany(LeadNote::class)->latest(); }

    public function tokens(): array
    {
        return [
            'name' => $this->name ?: 'there', 'first_name' => explode(' ', trim((string) $this->name))[0] ?: 'there',
            'email' => $this->email, 'company' => $this->company ?: '—', 'phone' => $this->phone ?: '—',
            'message' => $this->message ?: '—', 'service' => $this->service ?: '—', 'budget' => $this->budget ?: '—',
            'source_url' => $this->source_url ?: '—', 'submitted_at' => $this->created_at?->format('j M Y, H:i'),
            'admin_url' => route('admin.leads', ['lead' => $this->id]),
        ];
    }
}
