<?php

namespace App\Filament\Resources\InvenIns\Pages;

use App\Filament\Resources\InvenIns\InvenInResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInvenIn extends EditRecord
{
    protected static string $resource = InvenInResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
