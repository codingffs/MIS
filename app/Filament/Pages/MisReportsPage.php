<?php

namespace App\Filament\Pages;

use App\Exports\MisReportExport;
use App\Models\District;
use App\Models\User;
use App\Services\MisReportService;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;

class MisReportsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'MIS Reports & Exports';

    protected static ?string $title = 'MIS Reports & Exports';

    protected static string|\UnitEnum|null $navigationGroup = 'MIS Reports';

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.pages.mis-reports-page';

    public string $reportKey = 'stage_summary';
    public ?string $date_from = null;
    public ?string $date_to = null;
    public ?int $executive_id = null;
    public ?int $district_id = null;
    public ?string $taluka_category = null;
    public ?string $unit_type = null;
    public ?string $component = null;

    public static function canAccess(): bool
    {
        return ! auth()->user()?->hasRole(User::ROLE_CLIENT);
    }

    public function resetFilters(): void
    {
        $this->date_from = null;
        $this->date_to = null;
        $this->executive_id = null;
        $this->district_id = null;
        $this->taluka_category = null;
        $this->unit_type = null;
        $this->component = null;
    }

    public function getFilters(): array
    {
        return [
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'executive_id' => $this->executive_id,
            'district_id' => $this->district_id,
            'taluka_category' => $this->taluka_category,
            'unit_type' => $this->unit_type,
            'component' => $this->component,
        ];
    }

    public function getReportData(): array
    {
        return app(MisReportService::class)->generate($this->reportKey, $this->getFilters());
    }

    public function exportExcel()
    {
        $data = $this->getReportData();
        $filename = $this->reportKey . '_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new MisReportExport($data['title'], $data['columns'], $data['rows']),
            $filename
        );
    }

    public function exportPdf()
    {
        $data = $this->getReportData();
        $pdf = Pdf::loadView('exports.mis-report-pdf', $data)->setPaper('a4', 'landscape');
        $filename = $this->reportKey . '_' . now()->format('Ymd_His') . '.pdf';
        return response()->streamDownload(fn () => print($pdf->output()), $filename);
    }

    public function getExecutives()
    {
        return User::whereIn('role', [User::ROLE_PARTNER, User::ROLE_FILE_EXECUTIVE, User::ROLE_SUPER_ADMIN])->orderBy('name')->get();
    }

    public function getDistricts()
    {
        return District::orderBy('name')->get();
    }
}
