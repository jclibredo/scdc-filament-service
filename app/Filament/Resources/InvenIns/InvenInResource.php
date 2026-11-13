<?php

namespace App\Filament\Resources\InvenIns;

use App\Filament\Resources\InvenIns\Pages\ListInvenIns;
use App\Models\InvenIn;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class InvenInResource extends Resource
{
    protected static ?string $model = InvenIn::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'InvenIn';
    
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Stock In Profile')
                    ->columnSpanFull()
                    ->extraAttributes([
                        'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;',
                    ])
                    ->description('Record incoming inventory stock items, origins, purchase references, and tracking numbers.')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->columns(2)
                    ->schema([
                        TextInput::make('itemcode')
                            ->label('Item Code')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('qty')
                            ->label('Quantity')
                            ->numeric()
                            ->default(1)
                            ->required(),

                        TextInput::make('origin_type')
                            ->label('Origin Type')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('origin')
                            ->label('Origin')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('purchasedetails')
                            ->label('Purchase Details')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('po')
                            ->label('PO Number')
                            ->maxLength(255),

                        TextInput::make('mr')
                            ->label('MR Number')
                            ->maxLength(255),

                        TextInput::make('ps')
                            ->label('PS Number')
                            ->maxLength(255),

                        TextInput::make('ts')
                            ->label('TS Number')
                            ->maxLength(255),

                        TextInput::make('serial_num')
                            ->label('Serial Number')
                            ->maxLength(255),

                        Toggle::make('status')
                            ->label('Status')
                            ->default(true)
                            ->required()
                            ->columnSpanFull(),

                        Textarea::make('remarks')
                            ->label('Remarks')
                            ->columnSpanFull()
                            ->rows(3)
                            ->maxLength(65535),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('itemcode')
                    ->label('Item Code')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('qty')
                    ->label('Qty')
                    ->sortable(),

                TextColumn::make('origin_type')
                    ->label('Origin Type')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('origin')
                    ->label('Origin')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('po')
                    ->label('PO')
                    ->searchable(),

                TextColumn::make('mr')
                    ->label('MR')
                    ->searchable(),

                TextColumn::make('serial_num')
                    ->label('Serial No.')
                    ->searchable(),

                IconColumn::make('status')
                    ->label('Status')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('status')
                    ->label('Active Status'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvenIns::route('/'),
            // 'create' => CreateInvenIn::route('/create'),
            // 'edit' => EditInvenIn::route('/{record}/edit'),
        ];
    }
}
