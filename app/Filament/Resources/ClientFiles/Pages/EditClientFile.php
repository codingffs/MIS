<?php

namespace App\Filament\Resources\ClientFiles\Pages;

use App\Filament\Resources\ClientFiles\ClientFileResource;
use App\Services\SubsidyCalculatorService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditClientFile extends EditRecord
{
    protected static string $resource = ClientFileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_schedule')
                ->label('Yearly Breakdown')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('info')
                ->modalHeading('GIP 2026 3-Layer Yearly Subsidy Breakdown')
                ->modalWidth('5xl')
                ->modalSubmitAction(false)
                ->modalContent(fn () => view('filament.components.subsidy-schedule-modal', [
                    'result' => app(SubsidyCalculatorService::class)->calculate($this->record, false),
                ])),
            Action::make('recalculate')
                ->label('Recalculate Subsidy')
                ->icon(Heroicon::OutlinedCalculator)
                ->color('success')
                ->action(function () {
                    $result = app(SubsidyCalculatorService::class)->calculate($this->record, true);
                    $this->record->saveQuietly();
                    $this->refreshFormData(['final_efci', 'pec_deadline', 'extended_investment_end', 'fec_deadline']);

                    $payableCr = number_format($result['totals']['total_payable'] / 10_000_000, 2);
                    $lapsedCr = number_format($result['totals']['total_lapsed'] / 10_000_000, 2);
                    Notification::make()
                        ->title("Calculated: ₹{$payableCr} Cr Payable (Lapsed: ₹{$lapsedCr} Cr)")
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function afterSave(): void
    {
        app(SubsidyCalculatorService::class)->calculate($this->record, true);
        $this->record->saveQuietly();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
