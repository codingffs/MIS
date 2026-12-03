<?php

namespace App\Filament\Resources\Talukas\Pages;

use App\Filament\Resources\Talukas\TalukaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTalukas extends ManageRecords
{
    protected static string $resource = TalukaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
