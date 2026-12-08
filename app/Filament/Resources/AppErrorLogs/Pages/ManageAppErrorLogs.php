<?php

namespace App\Filament\Resources\AppErrorLogs\Pages;

use App\Filament\Resources\AppErrorLogs\AppErrorLogResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageAppErrorLogs extends ManageRecords
{
    protected static string $resource = AppErrorLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('firebase_crashlytics')
                ->label('Open Firebase Crashlytics')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('warning')
                ->url('https://console.firebase.google.com/project/specialistconnectpro/crashlytics', shouldOpenInNewTab: true),
        ];
    }
}
