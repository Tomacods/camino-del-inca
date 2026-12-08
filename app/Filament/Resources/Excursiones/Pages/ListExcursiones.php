<?php

namespace App\Filament\Resources\Excursiones\Pages;

use App\Filament\Resources\Excursiones\ExcursionResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListExcursiones extends ListRecords
{
    public const PESTANA_ACTIVAS = 'activas';

    public const PESTANA_TERMINADAS = 'terminadas';

    protected static string $resource = ExcursionResource::class;

    protected static ?string $title = 'Mis excursiones';

    // Las activas primero: es la pestaña que se abre. La regla de cada una está en Excursion::scopeTerminadas().
    // Al buscar la excursión de una acción no se filtra por pestaña: si el guía reporta la etapa final desde «Activas»,
    // la excursión pasa a «Terminadas» y el aviso del final igual la tiene que encontrar. Que sea del guía lo sigue
    // controlando ExcursionResource::getEloquentQuery().
    // Filament pasa la consulta por el nombre del parámetro: tiene que llamarse $query.
    public function getTabs(): array
    {
        return [
            self::PESTANA_ACTIVAS => Tab::make('Activas')
                ->modifyQueryUsing(fn (Builder $query) => $query->activas())
                ->excludeQueryWhenResolvingRecord(),
            self::PESTANA_TERMINADAS => Tab::make('Terminadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->terminadas())
                ->excludeQueryWhenResolvingRecord(),
        ];
    }
}
