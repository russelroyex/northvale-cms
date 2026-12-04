<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Livewire\Admin\Leads;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function leads(Request $request)
    {
        $f = $request->only(['tab', 'search', 'period', 'service']);
        $f['search'] = $request->query('q', $f['search'] ?? null);
        $query = Leads::filtered($f)->latest();
        ActivityLog::record('export', 'Exported leads to CSV');
        $name = 'leads-' . now()->format('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, ['Received', 'Status', 'Name', 'Email', 'Phone', 'Company', 'Interest', 'Budget', 'Message', 'Page', 'Other fields']);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $l) {
                    $cells = [$l->created_at->format('Y-m-d H:i'), $l->status, $l->name, $l->email, $l->phone, $l->company, $l->service, $l->budget,
                        $l->message, $l->source_url, collect($l->data['extra'] ?? [])->map(fn ($v, $k) => "$k: $v")->implode('; ')];
                    // neutralise spreadsheet formulas
                    $cells = array_map(fn ($c) => is_string($c) && preg_match('/^[=+\-@\t\r]/', $c) ? "'" . $c : $c, $cells);
                    fputcsv($out, $cells);
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function subscribers(Request $request)
    {
        $query = \App\Livewire\Admin\Subscribers::filtered($request->only(['tab', 'q', 'period']))->latest();
        ActivityLog::record('export', 'Exported newsletter subscribers to CSV');
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Email', 'Status', 'Language', 'Subscribed on', 'Page']);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $s) {
                    $cells = [$s->email, $s->status, $s->language === 'ar' ? 'Arabic' : 'English', $s->created_at->format('Y-m-d H:i'), $s->source_url];
                    $cells = array_map(fn ($c) => is_string($c) && preg_match('/^[=+\-@\t\r]/', $c) ? "'" . $c : $c, $cells);
                    fputcsv($out, $cells);
                }
            });
            fclose($out);
        }, 'subscribers-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
