<?php

namespace App\Filament\Resources\Suppliers;

use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Models\Supplier;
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
use UnitEnum;
use Illuminate\Support\Str;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;
    protected  static string|UnitEnum|null $navigationGroup = 'Utility Management';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    protected static ?string $recordTitleAttribute = 'Supplier';
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Supplier Profile')
                    ->columnSpanFull()
                    ->extraAttributes([
                        'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;', // Deep Sapphire Blue
                    ])
                    ->description('Establish supplier identification code, business details, contact information, and account status.')
                    ->icon('heroicon-o-truck')
                    ->columns(2) // 2-column grid layout
                    ->schema([

                        TextInput::make('supcode')
                            ->label('Supplier Code')
                            ->required()
                            ->unique(Supplier::class, 'supcode', ignoreRecord: true)
                            ->default(function () {
                                do {
                                    // Generates a 6-character uppercase alphanumeric code (e.g., "A8K92X")
                                    $code = strtoupper(Str::random(6));
                                } while (Supplier::where('supcode', $code)->exists());

                                return $code;
                            })
                            ->readOnly() // Prevents manual editing; remove if you want users to override it
                            ->maxLength(6),
                        Toggle::make('status')
                            ->label('Status')
                            ->default(true)
                            ->required(),

                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->columnSpanFull()
                            ->maxLength(255),

                        TextInput::make('address')
                            ->label('Address')
                            ->required()
                            ->columnSpanFull()
                            ->extraInputAttributes([
                                'style' => 'block-size: 100px !important;', // Set custom height in px
                            ])
                            ->maxLength(255),

                        TextInput::make('contact_details')
                            ->label('Contact Details')
                            ->required()
                            ->extraInputAttributes([
                                'style' => 'block-size: 100px !important;', // Set custom height in px
                            ])
                            ->columnSpanFull()
                            ->maxLength(255),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->extraAttributes([
                'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;', // Deep Sapphire Blue
            ])
            ->columns([
                TextColumn::make('supcode')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('address')
                    ->label('Address')
                    ->searchable(),

                TextColumn::make('contact_details')
                    ->label('Contact Details')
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
            'index' => ListSuppliers::route('/'),
        ];
    }
}
