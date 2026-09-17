<?php

namespace App\Filament\Resources\Inventories\Pages;

use App\Filament\Resources\Inventories\InventoryResource;
use App\Models\ActivityLog;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListInventories extends ListRecords
{
    protected static string $resource = InventoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New Item')
                ->button()
                ->visible(fn() => app()->environment('local'))
                ->color('success')
                ->size('xs')
                ->outlined()
                ->icon('heroicon-m-plus-circle')
                ->after(function ($record) {
                    // Log the inventory creation activity
                    ActivityLog::create([
                        'user_id'   => Auth::id() ?? 'System',
                        'activity'  => "Created a new inventory item: {$record->name} (Code: {$record->itemcode}, ID: {$record->id})",
                        'module'    => 'Inventory Management',
                        'ipaddress' => request()->ip(),
                        'windows'   => request()->userAgent(),
                    ]);
                }),
        ];
    }
}
