<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Client;
use App\Models\ClientFile;
use App\Models\Document;
use App\Models\FileComponent;
use App\Models\GovQuery;
use App\Models\Stage;
use App\Models\StageHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class MisReportService
{
    public const REPORTS = [
        'stage_summary' => '1. Stage-wise Summary',
        'stage_ageing' => '2. Stage Ageing & SLA Overdue',
        'executive_workload' => '3. Executive-wise Workload',
        'pending_documents' => '4. Pending Documents',
        'open_queries' => '5. Open Government Queries',
        'sanction_vs_disbursement' => '6. Sanction vs Disbursement',
        'upcoming_claims' => '7. Upcoming Claims (30/60/90 Days)',
        'district_taluka' => '8. District / Taluka Analysis',
        'fee_collection' => '9. Fee Collection & Outstanding',
        'conversion_funnel' => '10. Conversion Funnel',
    ];

    public function generate(string $reportKey, array $filters = []): array
    {
        return match ($reportKey) {
            'stage_summary' => $this->stageSummary($filters),
            'stage_ageing' => $this->stageAgeing($filters),
            'executive_workload' => $this->executiveWorkload($filters),
            'pending_documents' => $this->pendingDocuments($filters),
            'open_queries' => $this->openQueries($filters),
            'sanction_vs_disbursement' => $this->sanctionVsDisbursement($filters),
            'upcoming_claims' => $this->upcomingClaims($filters),
            'district_taluka' => $this->districtTaluka($filters),
            'fee_collection' => $this->feeCollection($filters),
            'conversion_funnel' => $this->conversionFunnel($filters),
            default => $this->stageSummary($filters),
        };
    }

    protected function applyFileFilters(Builder $query, array $f): Builder
    {
        return $query
            ->when(! empty($f['date_from']), fn ($q) => $q->whereDate('created_at', '>=', $f['date_from']))
            ->when(! empty($f['date_to']), fn ($q) => $q->whereDate('created_at', '<=', $f['date_to']))
            ->when(! empty($f['executive_id']), fn ($q) => $q->where('assigned_to', $f['executive_id']))
            ->when(! empty($f['taluka_category']), fn ($q) => $q->where('taluka_category', $f['taluka_category']))
            ->when(! empty($f['unit_type']), fn ($q) => $q->where('unit_type', $f['unit_type']))
            ->when(! empty($f['district_id']), fn ($q) => $q->whereHas('taluka', fn ($t) => $t->where('district_id', $f['district_id'])))
            ->when(! empty($f['component']), fn ($q) => $q->whereHas('components', fn ($c) => $c
                ->where('component', $f['component'])
                ->where(fn ($w) => $w->where('eligible_amt', '>', 0)->orWhere('sanctioned_amt', '>', 0))));
    }

    protected function stageSummary(array $f): array
    {
        $stages = Stage::orderBy('sort_order')->get();
        $files = $this->applyFileFilters(ClientFile::query(), $f)->get()->groupBy('current_stage_id');

        $rows = [];
        foreach ($stages as $s) {
            $group = $files->get($s->id, collect());
            $rows[] = [
                $s->code,
                $s->name,
                $group->count(),
                number_format($group->sum('final_efci') / 10_000_000, 2),
            ];
        }

        return [
            'title' => self::REPORTS['stage_summary'],
            'columns' => ['Code', 'Stage', 'File Count', 'Total Final EFCI (₹ Cr)'],
            'rows' => $rows,
        ];
    }

    protected function stageAgeing(array $f): array
    {
        $files = $this->applyFileFilters(
            ClientFile::with(['client', 'currentStage', 'assignedUser']),
            $f
        )->where('status', 'active')->get();

        $rows = $files->map(function (ClientFile $file) {
            $days = $file->daysInCurrentStage();
            $sla = $file->currentStage?->sla_days;
            $status = $file->isSlaOverdue() ? 'OVERDUE' : 'Within SLA';

            return [
                $file->file_no,
                $file->client?->name ?? '—',
                $file->currentStage ? "{$file->currentStage->code} - {$file->currentStage->name}" : '—',
                $days,
                $sla ?? '—',
                $status,
                $file->assignedUser?->name ?? 'Unassigned',
            ];
        })->values()->all();

        return [
            'title' => self::REPORTS['stage_ageing'],
            'columns' => ['File No.', 'Client', 'Current Stage', 'Days in Stage', 'SLA (Days)', 'SLA Status', 'Executive'],
            'rows' => $rows,
        ];
    }

    protected function executiveWorkload(array $f): array
    {
        $execs = User::whereIn('role', [User::ROLE_PARTNER, User::ROLE_FILE_EXECUTIVE, User::ROLE_SUPER_ADMIN])->get();
        $rows = [];

        foreach ($execs as $exec) {
            $files = $this->applyFileFilters(ClientFile::with('currentStage')->where('assigned_to', $exec->id), $f)
                ->where('status', 'active')
                ->get();

            $overdueActions = $files->filter(fn ($file) => $file->next_action_date && $file->next_action_date->isPast())->count();
            $movesThisMonth = StageHistory::where('user_id', $exec->id)
                ->whereMonth('changed_at', now()->month)
                ->whereYear('changed_at', now()->year)
                ->count();

            $rows[] = [
                $exec->name,
                $files->count(),
                $overdueActions,
                $movesThisMonth,
                number_format($files->sum('final_efci') / 10_000_000, 2),
            ];
        }

        return [
            'title' => self::REPORTS['executive_workload'],
            'columns' => ['Executive', 'Open Files', 'Overdue Actions', 'Stage Moves (Month)', 'Total EFCI (₹ Cr)'],
            'rows' => $rows,
        ];
    }

    protected function pendingDocuments(array $f): array
    {
        $docs = Document::with(['file.client'])
            ->whereIn('status', ['pending', 'rejected'])
            ->whereHas('file', fn ($q) => $this->applyFileFilters($q, $f))
            ->orderBy('created_at')
            ->get();

        $rows = $docs->map(fn (Document $d) => [
            $d->file?->file_no ?? '—',
            $d->file?->client?->name ?? '—',
            $d->title,
            strtoupper($d->status),
            (int) $d->created_at->diffInDays(now()),
        ])->values()->all();

        return [
            'title' => self::REPORTS['pending_documents'],
            'columns' => ['File No.', 'Client', 'Document', 'Status', 'Days Pending'],
            'rows' => $rows,
        ];
    }

    protected function openQueries(array $f): array
    {
        $queries = GovQuery::with(['file.client'])
            ->where('status', 'open')
            ->whereHas('file', fn ($q) => $this->applyFileFilters($q, $f))
            ->orderBy('raised_on')
            ->get();

        $rows = $queries->map(fn (GovQuery $q) => [
            $q->file?->file_no ?? '—',
            $q->file?->client?->name ?? '—',
            $q->query_no,
            $q->raised_on?->format('d M Y') ?? '—',
            $q->raised_by,
            $q->sla_due_on?->format('d M Y') ?? '—',
            (int) $q->raised_on->diffInDays(now()),
        ])->values()->all();

        return [
            'title' => self::REPORTS['open_queries'],
            'columns' => ['File No.', 'Client', 'Query No.', 'Raised On', 'Raised By', 'SLA Due', 'Age (Days)'],
            'rows' => $rows,
        ];
    }

    protected function sanctionVsDisbursement(array $f): array
    {
        $components = FileComponent::with(['file.client', 'claims'])
            ->when(! empty($f['component']), fn ($q) => $q->where('component', $f['component']))
            ->whereHas('file', fn ($q) => $this->applyFileFilters($q, $f))
            ->get();

        $rows = $components->map(function (FileComponent $fc) {
            $claimed = (float) $fc->claims->sum('claimed_amt');
            $received = (float) $fc->claims->sum('received_amt');
            $base = (float) ($fc->sanctioned_amt > 0 ? $fc->sanctioned_amt : $fc->eligible_amt);
            $balance = max(0, $base - $received);

            return [
                $fc->file?->file_no ?? '—',
                $fc->file?->client?->name ?? '—',
                strtoupper($fc->component),
                number_format((float) $fc->eligible_amt, 2),
                number_format((float) $fc->sanctioned_amt, 2),
                number_format($claimed, 2),
                number_format($received, 2),
                number_format($balance, 2),
            ];
        })->values()->all();

        return [
            'title' => self::REPORTS['sanction_vs_disbursement'],
            'columns' => ['File No.', 'Client', 'Component', 'Eligible (₹)', 'Sanctioned (₹)', 'Claimed (₹)', 'Received (₹)', 'Balance (₹)'],
            'rows' => $rows,
        ];
    }

    protected function upcomingClaims(array $f): array
    {
        $claims = Claim::with(['fileComponent.file.client'])
            ->where('status', 'scheduled')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', now()->addDays(90))
            ->when(! empty($f['component']), fn ($q) => $q->whereHas('fileComponent', fn ($c) => $c->where('component', $f['component'])))
            ->whereHas('fileComponent.file', fn ($q) => $this->applyFileFilters($q, $f))
            ->orderBy('due_date')
            ->get();

        $rows = $claims->map(function (Claim $c) {
            $daysLeft = (int) now()->diffInDays($c->due_date, false);
            $bucket = $daysLeft <= 30 ? '0–30 Days' : ($daysLeft <= 60 ? '31–60 Days' : '61–90 Days');
            return [
                $c->fileComponent?->file?->file_no ?? '—',
                $c->fileComponent?->file?->client?->name ?? '—',
                strtoupper($c->fileComponent?->component ?? '—'),
                'Year ' . $c->claim_year,
                $c->due_date->format('d M Y'),
                $bucket,
            ];
        })->values()->all();

        return [
            'title' => self::REPORTS['upcoming_claims'],
            'columns' => ['File No.', 'Client', 'Component', 'Claim Year', 'Due Date', 'Window'],
            'rows' => $rows,
        ];
    }

    protected function districtTaluka(array $f): array
    {
        $files = $this->applyFileFilters(ClientFile::with(['taluka.district']), $f)->get();
        $grouped = $files->groupBy(fn (ClientFile $file) => ($file->taluka?->district?->name ?? 'Unknown') . ' | Cat ' . $file->taluka_category);

        $rows = [];
        foreach ($grouped as $key => $group) {
            [$dist, $cat] = explode(' | ', $key);
            $rows[] = [
                $dist,
                $cat,
                $group->count(),
                number_format($group->sum('final_efci') / 10_000_000, 2),
            ];
        }

        return [
            'title' => self::REPORTS['district_taluka'],
            'columns' => ['District', 'Taluka Category', 'File Count', 'Total Final EFCI (₹ Cr)'],
            'rows' => $rows,
        ];
    }

    protected function feeCollection(array $f): array
    {
        $clients = Client::with(['invoices', 'receipts'])
            ->when(! empty($f['district_id']), fn ($q) => $q->where('district_id', $f['district_id']))
            ->when(! empty($f['taluka_category']), fn ($q) => $q->where('taluka_category', $f['taluka_category']))
            ->when(! empty($f['executive_id']) || ! empty($f['unit_type']), function ($q) use ($f) {
                $q->whereHas('files', function ($fq) use ($f) {
                    $fq->when(! empty($f['executive_id']), fn ($x) => $x->where('assigned_to', $f['executive_id']))
                        ->when(! empty($f['unit_type']), fn ($x) => $x->where('unit_type', $f['unit_type']));
                });
            })
            ->get();

        $rows = [];
        foreach ($clients as $c) {
            $invoices = $c->invoices
                ->when(! empty($f['date_from']), fn ($col) => $col->filter(fn ($i) => $i->invoice_date && $i->invoice_date->toDateString() >= $f['date_from']))
                ->when(! empty($f['date_to']), fn ($col) => $col->filter(fn ($i) => $i->invoice_date && $i->invoice_date->toDateString() <= $f['date_to']));
            $receipts = $c->receipts
                ->when(! empty($f['date_from']), fn ($col) => $col->filter(fn ($r) => $r->receipt_date && $r->receipt_date->toDateString() >= $f['date_from']))
                ->when(! empty($f['date_to']), fn ($col) => $col->filter(fn ($r) => $r->receipt_date && $r->receipt_date->toDateString() <= $f['date_to']));

            $billed = (float) $invoices->sum('total_amount');
            $received = (float) $receipts->sum('amount');
            $outstanding = max(0, $billed - $received);
            if ($billed > 0 || $received > 0) {
                $rows[] = [
                    $c->name,
                    number_format($billed, 2),
                    number_format($received, 2),
                    number_format($outstanding, 2),
                ];
            }
        }

        return [
            'title' => self::REPORTS['fee_collection'],
            'columns' => ['Client', 'Billed (₹)', 'Received (₹)', 'Outstanding (₹)'],
            'rows' => $rows,
        ];
    }

    protected function conversionFunnel(array $f): array
    {
        $files = $this->applyFileFilters(ClientFile::with('currentStage'), $f)->get();
        $buckets = [
            'Enquiries (S01–S02)' => fn ($code) => in_array($code, ['S01', 'S02'], true),
            'Engaged (S03–S05)' => fn ($code) => in_array($code, ['S03', 'S04', 'S05'], true),
            'Filed & Scrutiny (S06–S08)' => fn ($code) => in_array($code, ['S06', 'S07', 'S08'], true),
            'Sanctioned & Claims (S09–S10)' => fn ($code) => in_array($code, ['S09', 'S10'], true),
            'Closed (S11)' => fn ($code) => $code === 'S11',
        ];

        $rows = [];
        foreach ($buckets as $label => $fn) {
            $group = $files->filter(fn (ClientFile $file) => $fn($file->currentStage?->code));
            $rows[] = [
                $label,
                $group->count(),
                number_format($group->sum('final_efci') / 10_000_000, 2),
            ];
        }

        return [
            'title' => self::REPORTS['conversion_funnel'],
            'columns' => ['Funnel Stage', 'File Count', 'Total Final EFCI (₹ Cr)'],
            'rows' => $rows,
        ];
    }
}
