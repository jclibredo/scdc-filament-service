<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;


    protected  static string|UnitEnum|null $navigationGroup = 'Activity';
    protected static ?string $recordTitleAttribute = 'User Activity Logs';
    protected static ?string $pluralModelLabel = 'Logs';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make()
                    ->columnSpanFull()
                    ->description('Comprehensive tracking details for this specific system event.')
                    ->icon('heroicon-o-shield-check')
                    ->extraAttributes([
                        'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;', // Deep Sapphire Blue
                    ])
                    ->schema([
                        TextInput::make('user_id')
                            ->label('Performed By')
                            ->formatStateUsing(function ($record) {
                                // If the relation exists, display the name. Otherwise, fall back to the raw ID/System string.
                                return $record->user?->name ?? $record->user_id;
                            }),
                        TextInput::make('module')
                            ->label('Module / Feature'),
                        TextInput::make('activity')
                            ->label('Activity Description')
                            ->columnSpanFull(),
                        TextInput::make('ipaddress')
                            ->label('IP Address'),
                        TextInput::make('windows')
                            ->label('OS / Environment'),
                        DateTimePicker::make('created_at')
                            ->label('Logged At'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->extraAttributes([
                'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;', // Deep Sapphire Blue
            ])
            ->query(function ($livewire) {
                $user = Auth::user();
                if (is_int($user)) {
                    $user = User::find($user);
                }
                if (! $user instanceof User) {
                    return ActivityLog::whereRaw('1 = 0');
                }
                $search = trim((string) ($livewire->tableSearch ?? ''));
                $filters = (array) ($livewire->tableFilters ?? []);

                $hasSearch = $search !== '';
                $hasFilter = collect($filters)->contains(function ($filterState): bool {
                    if (! is_array($filterState)) {
                        return filled($filterState);
                    }
                    // Handle nested filter values (such as created_from / created_until or SelectFilter 'value')
                    $flattened = Arr::flatten($filterState);
                    return collect($flattened)->contains(fn($val) => filled($val));
                });

                // Keep table empty by default until a filter or search term is applied
                if (! $hasSearch && ! $hasFilter) {
                    return ActivityLog::whereRaw('1 = 0');
                }

                $query = ActivityLog::query()->orderBy('module', 'asc');

                $isSuperAdmin = $user->userPermissions()
                    ->where('module', 'SUPERADMIN')
                    ->exists();

                if (! $isSuperAdmin) {
                    $query->where('user_id', $user->id);
                }

                return $query;
            })
            ->recordUrl(null)
            ->columns([
                TextColumn::make('id')
                    ->label('Log ID')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('user_id')
                    ->label('User Full Name')
                    ->formatStateUsing(fn($record) => $record->user?->name ?? $record->user_id)
                    ->searchable(query: function ($query, string $search) {
                        $query->where('user_id', 'like', "%{$search}%") // Searches raw text like 'System' or raw string IDs
                            ->orWhereHas('user', function ($q) use ($search) {
                                // If using standard Laravel name column:
                                $q->where('users.name', 'like', "%{$search}%");
                            });
                    }),
                TextColumn::make('module')
                    ->label('Module')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('activity')
                    ->label('Activity')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('ipaddress')
                    ->label('IP Address')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Timestamp')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters(
                [
                    // 1. Filter by Module
                    SelectFilter::make('module')
                        ->label('Filter by Module')
                        ->options(fn() => ActivityLog::distinct()->pluck('module', 'module')->toArray())
                        ->searchable(),

                    // 2. Filter by User
                    SelectFilter::make('user_id')
                        ->label('Filter by User')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload(),

                    // 3. Filter by Windows (OS / Environment String)
                    SelectFilter::make('windows')
                        ->label('Filter by Environment')
                        ->options(fn() => ActivityLog::distinct()->whereNotNull('windows')->pluck('windows', 'windows')->toArray())
                        ->searchable(),

                    // 4. Filter by Created At Date Range (spans 2 columns with 2 inner columns)
                    Filter::make('created_at')
                        ->label('Filter by Logged Date')
                        ->columnSpan(2)
                        ->columns(2)
                        ->schema([
                            DatePicker::make('created_from')->label('Logged From'),
                            DatePicker::make('created_until')->label('Logged Until'),
                        ])
                        ->query(function ($query, array $data) {
                            return $query
                                ->when($data['created_from'], fn($q, $date) => $q->whereDate('created_at', '>=', $date))
                                ->when($data['created_until'], fn($q, $date) => $q->whereDate('created_at', '<=', $date));
                        }),
                ],
                layout: FiltersLayout::AboveContent
            )
            ->filtersFormColumns([
                'default' => 2,
                'sm'      => 2,
                'xl'      => 5,
            ])
            ->actions([
                ViewAction::make(), // Only allow viewing details
            ])
            ->bulkActions([
                //Export Data to Csv file format
                BulkActionGroup::make([
                    BulkAction::make('export')
                        ->label('Export to CSV')
                        ->icon('heroicon-o-document-arrow-down')
                        ->action(function (Collection $records) {
                            if ($records->isEmpty()) {
                                Notification::make()
                                    ->title('No records selected')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $records->loadMissing('user');

                            $headers = ['User', 'Module', 'Activity', 'IP Address', 'Environment', 'Logged At'];
                            $lines = [];
                            $lines[] = implode(',', array_map(
                                fn($field) => '"' . str_replace('"', '""', (string) $field) . '"',
                                $headers
                            ));

                            foreach ($records as $record) {
                                $row = [
                                    $record->user?->name ?? $record->user_id,
                                    $record->module,
                                    $record->activity,
                                    $record->ipaddress,
                                    $record->windows,
                                    $record->created_at?->format('Y-m-d H:i:s'),
                                ];

                                $lines[] = implode(',', array_map(
                                    fn($field) => '"' . str_replace('"', '""', (string) $field) . '"',
                                    $row
                                ));
                            }

                            $csvContent = implode("\n", $lines) . "\n";
                            $filename = 'activity_logs_' . now()->format('Y-m-d_His') . '.csv';
                            $path = 'exports/' . $filename;
                            Storage::disk('local')->put($path, $csvContent);
                            Notification::make()
                                ->title('Export ready')
                                ->success()
                                ->send();

                            return response()->download(Storage::disk('local')->path($path), $filename)->deleteFileAfterSend(true);
                        }),
                ])
                    ->button()
                    ->outlined()
                    ->icon('heroicon-m-chart-bar')
                    ->color('success')
                    ->label(' Actions'),
                // Empty to disable mass deletion or modifications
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
            'index' => ListActivityLogs::route('/'),
        ];
    }
}
