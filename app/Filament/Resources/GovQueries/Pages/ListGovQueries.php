<?php

namespace App\Filament\Resources\GovQueries\Pages;

use App\Filament\Resources\GovQueries\GovQueryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGovQueries extends ListRecords
{
    protected static string $resource = GovQueryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
