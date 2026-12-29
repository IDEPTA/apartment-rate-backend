<?php

namespace App\Filament\Resources\Places\Pages;

use App\Filament\Resources\Places\PlaceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPlace extends ViewRecord
{
    protected static string $resource = PlaceResource::class;

    /**
     * Возвращает действия страницы просмотра.
     *
     * @return array
     */
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Изменить'),
        ];
    }
}
