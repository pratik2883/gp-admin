<?php

namespace App\Filament\Resources\AppErrorLogs;

use App\Filament\Resources\AppErrorLogs\Pages\ManageAppErrorLogs;
use App\Models\AppErrorLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AppErrorLogResource extends Resource
{
    protected static ?string $model = AppErrorLog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bug-ant';

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'App Crash Logs';

    public static function getPluralLabel(): ?string
    {
        return 'App Crash & Error Logs';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user'])->latest('id');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('app_name')
                    ->label('App')
                    ->badge(),
                TextEntry::make('error_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'fatal' => 'danger',
                        'api_error' => 'warning',
                        default => 'info',
                    }),
                TextEntry::make('user.name')
                    ->label('User')
                    ->placeholder('Guest / Unauthenticated'),
                TextEntry::make('user.mobile')
                    ->label('Mobile')
                    ->placeholder('—'),
                TextEntry::make('role')
                    ->badge()
                    ->placeholder('—'),
                TextEntry::make('platform')
                    ->badge()
                    ->placeholder('—'),
                TextEntry::make('app_version')
                    ->label('Version')
                    ->placeholder('—'),
                TextEntry::make('screen')
                    ->placeholder('—'),
                IconEntry::make('is_resolved')
                    ->label('Resolved')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->label('Occurred At')
                    ->dateTime(),
                TextEntry::make('error_message')
                    ->label('Error Message')
                    ->columnSpanFull(),
                TextEntry::make('stack_trace')
                    ->label('Stack Trace')
                    ->placeholder('No stack trace')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                TextColumn::make('app_name')
                    ->label('App')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'mr_app' ? 'warning' : 'info'),
                TextColumn::make('error_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'fatal' => 'danger',
                        'api_error' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->placeholder('Guest'),
                TextColumn::make('role')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('platform')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('app_version')
                    ->label('Ver')
                    ->placeholder('—'),
                TextColumn::make('error_message')
                    ->label('Error')
                    ->limit(60)
                    ->searchable()
                    ->tooltip(fn (AppErrorLog $record): string => $record->error_message),
                IconColumn::make('is_resolved')
                    ->label('Resolved')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('app_name')
                    ->options([
                        'gp_app' => 'GP / Specialist App',
                        'mr_app' => 'MR App',
                    ]),
                SelectFilter::make('error_type')
                    ->options([
                        'fatal' => 'Fatal Crash',
                        'non_fatal' => 'Non-Fatal',
                        'api_error' => 'API Error',
                    ]),
                SelectFilter::make('platform')
                    ->options([
                        'android' => 'Android',
                        'ios' => 'iOS',
                        'web' => 'Web',
                    ]),
                TernaryFilter::make('is_resolved')
                    ->label('Resolved'),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('toggle_resolved')
                    ->label(fn (AppErrorLog $record): string => $record->is_resolved ? 'Reopen' : 'Resolve')
                    ->icon(fn (AppErrorLog $record): string => $record->is_resolved ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                    ->color(fn (AppErrorLog $record): string => $record->is_resolved ? 'warning' : 'success')
                    ->action(function (AppErrorLog $record): void {
                        $record->is_resolved = ! $record->is_resolved;
                        $record->save();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAppErrorLogs::route('/'),
        ];
    }
}
