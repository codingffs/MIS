<?php

namespace App\Filament\Widgets;

use App\Models\Claim;
use App\Models\ClientFile;
use App\Models\Document;
use App\Models\FileComponent;
use App\Models\GovQuery;
use App\Models\Invoice;
use App\Models\Receipt;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MisStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $activeFiles = ClientFile::where('status', 'active')->count();
        $overdueSla = ClientFile::with('currentStage')
            ->where('status', 'active')
            ->get()
            ->filter(fn (ClientFile $f) => $f->isSlaOverdue())
            ->count();

        $openQueries = GovQuery::where('status', 'open')->count();
        $pendingDocs = Document::where('status', 'pending')->count();

        $sanctionedCr = round((float) FileComponent::sum('sanctioned_amt') / 10_000_000, 2);
        $disbursedCr = round((float) Claim::sum('received_amt') / 10_000_000, 2);

        $billed = (float) Invoice::sum('total_amount');
        $collected = (float) Receipt::sum('amount');

        return [
            Stat::make('Active Files', $activeFiles)
                ->description("{$overdueSla} SLA overdue")
                ->color($overdueSla > 0 ? 'danger' : 'success'),
            Stat::make('Open Gov Queries', $openQueries)
                ->description("{$pendingDocs} pending documents")
                ->color($openQueries > 0 ? 'warning' : 'success'),
            Stat::make('Sanctioned vs Disbursed', "₹{$sanctionedCr} Cr")
                ->description("Disbursed: ₹{$disbursedCr} Cr")
                ->color('info'),
            Stat::make('Fee Collection', '₹' . number_format($collected, 0))
                ->description('Billed: ₹' . number_format($billed, 0))
                ->color('primary'),
        ];
    }
}
