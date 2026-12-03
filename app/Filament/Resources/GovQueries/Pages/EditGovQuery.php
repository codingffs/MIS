<?php

namespace App\Filament\Resources\GovQueries\Pages;

use App\Filament\Resources\GovQueries\GovQueryResource;
use Filament\Resources\Pages\EditRecord;

class EditGovQuery extends EditRecord
{
    protected static string $resource = GovQueryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
