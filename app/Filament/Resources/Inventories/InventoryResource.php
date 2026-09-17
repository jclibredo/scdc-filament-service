<?php

namespace App\Filament\Resources\Inventories;

use App\Filament\Resources\Inventories\Pages\ListInventories;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ActionGroup;
// use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
// use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class InventoryResource extends Resource
{
    protected static ?string $model = Inventory::class;

    protected  static string|UnitEnum|null $navigationGroup = 'Inventory Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Inventory';
    public static function shouldRegisterNavigation(): bool
    {
        $user = Auth::user();
        // If $user is an integer (ID), fetch the actual User model from the database
        if (is_int($user)) {
            $user = User::find($user);
        }
        // Check if we have a valid User model instance now
        if (! $user instanceof User) {
            return false;
        }
        return $user->userPermissions()
            ->whereIn('module', ['SUPERADMIN', 'INVENTORY'])
            ->exists();
    }
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Inventory Item Profile')
                    ->columnSpanFull()
                    ->extraAttributes([
                        'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;',
                    ])
                    ->description('Manage inventory item specification, classification codes, stock thresholds, and descriptions.')
                    ->icon('heroicon-o-archive-box')
                    ->columns(2)
                    ->schema([

                        TextInput::make('itemcode')
                            ->label('Item Code')
                            ->required()
                            ->numeric()
                            ->length(6)
                            ->unique(Inventory::class, 'itemcode', ignoreRecord: true)
                            ->default(function () {
                                do {
                                    // Generates a 6-digit numeric string padded with leading zeros if needed
                                    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                                } while (Inventory::where('itemcode', $code)->exists());
                                return $code;
                            })
                            ->readOnly()
                            ->maxLength(6),

                        TextInput::make('name')
                            ->label('Item Name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('brand')
                            ->label('Brand')
                            ->required()
                            ->maxLength(255),


                        Select::make('category')
                            ->label('Category')
                            ->relationship(
                                name: 'typeCategory', // 👈 Rename foreign key relationship method on Inventory model
                                titleAttribute: 'name',
                                modifyQueryUsing: fn(Builder $query) => $query->where('cat', 'ASSETS')
                            )
                            ->required()
                            ->searchable()
                            ->preload()
                            ->native(false),

                        Select::make('unit')
                            ->label('Unit')
                            ->relationship(
                                name: 'unitCategory', // 👈 Rename foreign key relationship method on Inventory model
                                titleAttribute: 'name',
                                modifyQueryUsing: fn(Builder $query) => $query->where('cat', 'UNIT')
                            )
                            ->required()
                            ->searchable()
                            ->preload()
                            ->native(false),

                        TextInput::make('treshold')
                            ->label('Threshold')
                            ->numeric()
                            ->required(),

                        Textarea::make('description')
                            ->label('Description')
                            ->columnSpanFull()
                            ->rows(3)
                            ->maxLength(65535),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->extraAttributes([
                'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;',
            ])
            ->columns([
                TextColumn::make('itemcode')
                    ->label('Item Code')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Item Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('brand')
                    ->label('Brand')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('typeCategory.name')
                    ->label('Category')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unitCategory.name')
                    ->label('Unit')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('treshold')
                    ->label('Threshold')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                // EditAction::make(),
                // DeleteAction::make(),
                ActionGroup::make([
                    EditAction::make()
                        ->label('Update'),
                    DeleteAction::make()
                        ->label('Remove'),
                ])->label('Action')
                    ->icon('heroicon-m-chevron-down')
                    ->button()
                    ->color('success')
                    ->size('xs')
                    ->outlined(),
            ]);
        // ->bulkActions([
        //     BulkActionGroup::make([
        //         DeleteBulkAction::make(),
        //     ]),
        // ]);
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
            'index' => ListInventories::route('/'),
            // 'create' => CreateInventory::route('/create'),
            // 'edit' => EditInventory::route('/{record}/edit'),
        ];
    }
}
