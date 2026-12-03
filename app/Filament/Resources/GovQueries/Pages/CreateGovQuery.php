<?php

namespace App\Filament\Resources\GovQueries\Pages;

use App\Filament\Resources\GovQueries\GovQueryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGovQuery extends CreateRecord
{
    protected static string $resource = GovQueryResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
