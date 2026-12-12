<?php

namespace App\Filament\Resources\YearEndReports;

use App\Filament\Resources\IncentiveBonuses\IncentiveBonusResource;
use App\Filament\Resources\ThirteenthMonths\ThirteenthMonthResource;
use App\Filament\Resources\YearEndReports\Pages\ListYearEndReports;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use App\Models\YearEndReport;
use App\Services\TransactionCheckService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use UnitEnum;

class YearEndReportResource extends Resource
{
    protected static ?string $model = YearEndReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Printer;
    protected  static string|UnitEnum|null $navigationGroup = 'Report Management';
    protected static ?string $navigationLabel = 'Year End';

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
            ->whereIn(
                'module',
                [
                    'SUPERADMIN',
                    'PAYROLLADMINWEEKLY',
                    'PAYROLLADMINMONTHLY',
                    'PAYROLLSUBCONWEEKLY',
                    'PAYROLLSUBCONMONTHLY',
                    'OFFICEMANAGER',
                ]
            )
            ->exists();
    }
    public static function form(Schema $schema): Schema
    {
        return  $schema
            ->schema([
                Section::make('Year-End Report Configuration')
                    ->description('Define report parameters, employee groupings, and project assignments.')
                    ->extraAttributes([
                        'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;',
                    ])
                    ->columnSpanFull()
                    ->schema([
                        Grid::make([
                            'default' => 2,
                            'lg' => 3,
                        ])->schema([
                            // 1. Report Code
                            TextInput::make('code')
                                ->label('Code')
                                ->disabled()
                                ->dehydrated()
                                ->default(fn() => strtoupper(Str::random(6)))
                                ->rules(function ($record) {
                                    // If updating, ignore the row matching the current record's code
                                    return [
                                        Rule::unique('date_periods', 'code')->ignore($record?->code, 'code')
                                    ];
                                })
                                ->required(),
                            Select::make('rep_type')
                                ->label('Resource Type')
                                ->options([
                                    'INCENTIVES' => 'INCENTIVES',
                                    '13THMONTH'  => '13TH MONTH PAY',
                                    'BONUS'      => 'BONUS',
                                ])
                                ->required()
                                ->native(false),
                            // 2. Employee Type (Linked to Categories)
                            Select::make('emptype')
                                ->label('Employee Type')
                                ->options(function () {
                                    return Category::query()
                                        ->where('cat', 'EMPLOYEE_TYPE')
                                        ->pluck('name', 'id');
                                })
                                ->default(function () {
                                    $user = Auth::user();
                                    if (!$user) return null;
                                    $isSuperAdmin = $user->userPermissions()->where('module', 'SUPERADMIN')->exists();
                                    if ($isSuperAdmin) return null; // Or set a specific default for Super Admin if preferred
                                    $hasAdminPermission = $user->userPermissions()->whereIn('module', ['PAYROLLADMINWEEKLY', 'PAYROLLADMINMONTHLY'])->exists();
                                    $hasSubConPermission = $user->userPermissions()->whereIn('module', ['PAYROLLSUBCONWEEKLY', 'PAYROLLSUBCONMONTHLY'])->exists();
                                    // If they only have SUB-CON permissions, default to the SUB-CON category ID
                                    if ($hasSubConPermission && !$hasAdminPermission) {
                                        return Category::where('cat', 'EMPLOYEE_TYPE')->where('name', 'SUB-CON')->value('id');
                                    }
                                    // If they only have ADMIN permissions, default to the ADMIN category ID
                                    if ($hasAdminPermission && !$hasSubConPermission) {
                                        return Category::where('cat', 'EMPLOYEE_TYPE')->where('name', 'ADMIN')->value('id');
                                    }

                                    return null;
                                })
                                ->disabled(function () {
                                    $user = Auth::user();
                                    if (!$user) return false;
                                    $isSuperAdmin = $user->userPermissions()->where('module', 'SUPERADMIN')->exists();
                                    if ($isSuperAdmin) return false; // Super admin can always edit
                                    $hasAdminPermission = $user->userPermissions()->whereIn('module', ['PAYROLLADMINWEEKLY', 'PAYROLLADMINMONTHLY'])->exists();
                                    $hasSubConPermission = $user->userPermissions()->whereIn('module', ['PAYROLLSUBCONWEEKLY', 'PAYROLLSUBCONMONTHLY'])->exists();
                                    return ($hasAdminPermission xor $hasSubConPermission);
                                })
                                ->dehydrated()
                                ->searchable()
                                ->preload()
                                ->live()
                                ->required(),
                            // 3. Employee Status (Linked to Categories)
                            Select::make('empstatus')
                                ->label('Employee Status')
                                ->options(function () {
                                    return Category::query()
                                        ->where('cat', 'EMPLOYEE_STATUS')
                                        ->pluck('name', 'id');
                                })
                                ->searchable()
                                ->preload()
                                ->required(),


                            DatePicker::make('datefrom')
                                ->label('Date From')
                                ->required()
                                ->live() // Forces the form to evaluate state changes instantly
                                ->maxDate(fn(Get $get) => $get('dateto')), // Prevents selecting a 'datefrom' after 'dateto'

                            DatePicker::make('dateto')
                                ->label('Date To')
                                ->required()
                                ->disabled(fn(Get $get) => empty($get('datefrom')))
                                ->minDate(fn(Get $get) => $get('datefrom')),

                            // 6. Status Toggle
                        ]),
                        Select::make('projectid')
                            ->label('Project')
                            ->helperText('Select the project associated with this report. If no project is selected, the report will include all projects.')
                            ->required()
                            ->options(function () {
                                return [
                                    'ALL' => 'All Projects',
                                ] + Project::pluck('name', 'project_code')->toArray();
                            })
                            ->searchable()
                            ->preload(),
                        // 5. Partner (Subcontractor)
                        Select::make('partners')
                            ->label('Sub. Contractor')
                            ->options(function () {
                                return Category::query()
                                    ->where('cat', 'SUBCON')
                                    ->pluck('name', 'id')
                                    ->prepend('ALL', 'ALL');
                            })
                            ->searchable()
                            ->preload()
                            ->visible(function (Get $get) {
                                $selectedId = $get('emptype');
                                if (! $selectedId) {
                                    return false;
                                }
                                $category = Category::find($selectedId);
                                return $category && strtoupper($category->name) === 'SUBCON';
                            })
                            ->required(
                                fn(Get $get) => ($cat = Category::find($get('emptype'))) && strtoupper($cat->name) === 'SUBCON'
                            ),
                        Hidden::make('status')
                            // ->label('Active Status')
                            ->default(true),
                        // ->onColor('success')
                        // ->offColor('danger'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->extraAttributes([
                'style' => 'border: 2px solid #2d2380 !important; border-radius: 0.75rem;', // Deep Sapphire Blue
            ])
            ->recordUrl(null)
            ->query(function () {
                $user = Auth::user();
                if (! $user || ! $user->id) {
                    return YearEndReport::whereRaw('1 = 0');
                }
                $query = YearEndReport::query()
                    ->whereNotnull('code');
                $isSuperAdmin = $user->userPermissions()->where('module', 'SUPERADMIN')->exists();
                if (!$isSuperAdmin) {
                    // Check for specific Administrative payroll permissions
                    $hasAdminPermission = $user->userPermissions()
                        ->whereIn('module', ['PAYROLLADMINWEEKLY', 'PAYROLLADMINMONTHLY'])
                        ->exists();
                    // Check for specific Sub-Contractor payroll permissions
                    $hasSubConPermission = $user->userPermissions()
                        ->whereIn('module', ['PAYROLLSUBCONWEEKLY', 'PAYROLLSUBCONMONTHLY'])
                        ->exists();
                    // Filter database query based on the active structural permission types
                    $query->whereHas('employeeTypeCategory', function ($q) use ($hasAdminPermission, $hasSubConPermission) {
                        $q->where(function ($subQuery) use ($hasAdminPermission, $hasSubConPermission) {
                            if ($hasAdminPermission) {
                                $subQuery->orWhere('name', 'ADMIN');
                            }
                            if ($hasSubConPermission) {
                                $subQuery->orWhere('name', 'SUB-CON');
                            }
                            // If they have neither permission, make sure they see nothing
                            if (!$hasAdminPermission && !$hasSubConPermission) {
                                $subQuery->whereRaw('1 = 0');
                            }
                        });
                    });
                }
                $code = session('session_yearendreportspid');
                if ($code) {
                    $query->where('code', $code);
                }
                // 1. Superadmin has bypass access to see everything
                return $query;
            })
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('rep_type')
                    ->label('Resource Type')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'INCENTIVES' => 'INCENTIVES',
                        '13THMONTH'  => '13TH MONTH PAY',
                        'BONUS'      => 'BONUS',
                        default      => $state,
                    })
                    ->searchable()
                    ->sortable(),

                // 1. Automatically pulls the Category name through your relationship
                TextColumn::make('employeeTypeCategory.name')
                    ->label('EMP.TYPE')
                    ->sortable()
                    ->searchable(),

                // 2. Your existing category relationship
                TextColumn::make('category.name')
                    ->label('EMP.STATS')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('projectData.name')
                    ->label('Project')
                    ->placeholder('N/A')
                    ->searchable(),
                // 6. Date Range Columns
                TextColumn::make('datefrom')
                    ->label('Date From')
                    ->date('M d, Y') // Formats as 'Jul 02, 2026'
                    ->sortable(),

                TextColumn::make('dateto')
                    ->label('Date To')
                    ->date('M d, Y')
                    ->sortable(),

                IconColumn::make('status')
                    ->label('Status')
                    ->sortable()
                    ->state(fn($record): int => (int) $record->status)
                    ->icon(fn(int $state): string => match ($state) {
                        1 => 'heroicon-o-check-circle',
                        0 => 'heroicon-o-lock-closed',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->color(fn(int $state): string => match ($state) {
                        1 => 'success',
                        0 => 'warning',
                        default => 'gray',
                    })
                    ->tooltip(fn(int $state): string => match ($state) {
                        1 => 'Active',
                        0 => 'Locked',
                        default => 'Unknown',
                    }),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // 1. FILTER: Employee Type (Filtered by Category: EMPLOYEE_TYPE)
                SelectFilter::make('empstatus')
                    ->label('Employee Type')
                    ->relationship(
                        name: 'category',
                        titleAttribute: 'name',
                        // 💡 Scopes down the drop-down list to ONLY show items under this category
                        modifyQueryUsing: fn(Builder $query) => $query->where('cat', 'EMPLOYEE_TYPE')
                    )
                    ->preload()
                    ->placeholder('All Employee Types'),

                // 2. FILTER: Employment Status (Filtered by Category: EMPLOYEE_STATUS)
                SelectFilter::make('emptype')
                    ->label('Employment Status')
                    ->relationship(
                        name: 'employeeTypeCategory',
                        titleAttribute: 'name',
                        // 💡 Scopes down the drop-down list to ONLY show items under this category
                        modifyQueryUsing: fn(Builder $query) => $query->where('cat', 'EMPLOYEE_STATUS')
                    )
                    ->preload()
                    ->placeholder('All Employee Statuses'),
            ])
            ->actions([
                ActionGroup::make([

                    EditAction::make()
                        ->visible(fn($record) => !TransactionCheckService::hasYearEndTransactions($record))
                        ->label('Update')
                        ->after(function ($record) {
                            // Logs the update activity after the changes have successfully saved
                            ActivityLog::create([
                                'user_id'   => Auth::id() ?? 'System',
                                'activity'  => "Updated year-end report code: {$record->code} (ID: {$record->id})",
                                'module'    => 'Year-End Reports',
                                'ipaddress' => request()->ip(),
                                'windows'   => request()->userAgent(),
                            ]);
                        }),

                    DeleteAction::make()
                        ->visible(fn($record) => !TransactionCheckService::hasYearEndTransactions($record))
                        ->label('Remove')
                        ->after(function ($record) {
                            // Logs the deletion activity. (The $record data is still accessible in memory)
                            ActivityLog::create([
                                'user_id'   => Auth::id() ?? 'System',
                                'activity'  => "Deleted year-end report code: {$record->code} (ID: {$record->id})",
                                'module'    => 'Year-End Reports',
                                'ipaddress' => request()->ip(),
                                'windows'   => request()->userAgent(),
                            ]);
                        }),

                    Action::make('unlockdata')
                        ->visible(fn($record): bool => (int) $record->status === 0)
                        ->label('Activate Data')
                        ->icon('heroicon-o-lock-open')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Activate Year-End Report')
                        ->modalDescription('Are you sure you want to activate this report? Its status will be set to active.')
                        ->action(function (YearEndReport $record) {
                            try {
                                $record->status = 1;
                                $record->save();
                                ActivityLog::create([
                                    'user_id'   => Auth::id() ?? 'System',
                                    'activity'  => "Activated year-end report code: {$record->code} (ID: {$record->id}) — Status set to active (1)",
                                    'module'    => 'Year-End Reports',
                                    'ipaddress' => request()->ip(),
                                    'windows'   => request()->userAgent(),
                                ]);

                                Notification::make()
                                    ->title('Year-end report activated')
                                    ->success()
                                    ->send();
                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('Failed to activate report')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('lockdata')
                        ->visible(fn($record): bool => TransactionCheckService::hasYearEndTransactions($record) && (int) $record->status !== 0)
                        ->label('Lock Data')
                        ->icon('heroicon-o-lock-closed')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Lock Year-End Report Data')
                        ->modalDescription('Are you sure you want to lock this report? Its status will be set to 0.')
                        ->action(function (YearEndReport $record) {
                            try {
                                $record->status = 0;
                                $record->save();
                                ActivityLog::create([
                                    'user_id'   => Auth::id() ?? 'System',
                                    'activity'  => "Locked year-end report code: {$record->code} (ID: {$record->id}) — Status set to inactive (0)",
                                    'module'    => 'Year-End Reports',
                                    'ipaddress' => request()->ip(),
                                    'windows'   => request()->userAgent(),
                                ]);

                                Notification::make()
                                    ->title('Year-end report locked')
                                    ->success()
                                    ->send();
                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('Failed to lock report')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('proceedToPayroll')
                        ->label('Process')
                        ->color('warning')
                        ->icon('heroicon-m-arrow-right-circle')
                        ->action(function (YearEndReport $record) {
                            session([
                                'session_yearendreportspid'  => $record->code,
                                'session_partnersid'         => $record->partners,
                                'session_employeetypeid'     => $record->emptype,
                                'session_employeestatusid'   => $record->empstatus,
                                'session_projectid'          => $record->projectid,
                                'session_reptype'            => $record->rep_type,
                            ]);
                            // dd($record->rep_type);
                            if (strtoupper($record->rep_type) === '13THMONTH') {
                                return redirect(ThirteenthMonthResource::getUrl('index'));
                            } else if (
                                strtoupper($record->rep_type) === 'INCENTIVES'
                                || strtoupper($record->rep_type) === 'BONUS'
                            ) {
                                return redirect(IncentiveBonusResource::getUrl('index'));
                            } else {
                                // Handle other report types if needed
                                Notification::make()
                                    ->title('Report Type Not Implemented')
                                    ->body('The selected report type is not yet implemented. Please contact the system administrator.')
                                    ->danger()
                                    ->send();
                                // return redirect()->back()->withErrors(['report_type' => 'This report type is not yet implemented.']);
                            }
                            // return redirect(ThirteenthMonthResource::getUrl('index'));
                        }),

                ])
                    ->label('Action')
                    ->icon('heroicon-m-chevron-down')
                    ->button()
                    ->color('warning')
                    ->size('xs')
                    ->outlined(),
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
            'index' => ListYearEndReports::route('/'),
        ];
    }
}
