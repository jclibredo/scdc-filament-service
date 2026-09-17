<?php

namespace App\Filament\Resources\InvenIns\Pages;

use App\Filament\Resources\InvenIns\InvenInResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvenIns extends ListRecords
{
    protected static string $resource = InvenInResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
