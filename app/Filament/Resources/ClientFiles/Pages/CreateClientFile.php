<?php

namespace App\Filament\Resources\ClientFiles\Pages;

use App\Filament\Resources\ClientFiles\ClientFileResource;
use App\Services\SubsidyCalculatorService;
use Filament\Resources\Pages\CreateRecord;

class CreateClientFile extends CreateRecord
{
    protected static string $resource = ClientFileResource::class;

    protected function afterCreate(): void
    {
        app(SubsidyCalculatorService::class)->calculate($this->record, true);
        $this->record->saveQuietly();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
