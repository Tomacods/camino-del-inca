<?php

namespace App\Filament\Resources\Excursiones\Tables;

use App\Filament\Resources\Excursiones\Actions\IniciarRecorrido;
use App\Filament\Resources\Excursiones\Actions\ReportarEtapa;
use App\Filament\Resources\Excursiones\ExcursionResource;
use App\Filament\Resources\Excursiones\Pages\ListarIntegrantesExcursion;
use App\Filament\Resources\Excursiones\Pages\ListExcursiones;
use App\Models\Excursion;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExcursionesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // La columna de integrantes los cuenta por reserva, la acción de Iniciar Recorrido (CU-11) mira la duración del
            // recorrido y la de Reportar Etapa (CU-12), sus etapas y la etapa actual: se traen con la excursión para no
            // consultar por cada fila.
            // Filament pasa la consulta por el nombre del parámetro: tiene que llamarse $query.
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'paquete.recorrido.etapas',
                'etapaActual',
                'reservasConfirmadas.excursionistas',
            ]))
            // El orden depende de la pestaña (ver ListExcursiones::getTabs()). Se decide acá y no en la pestaña porque
            // Filament aplica este orden después del filtro de la pestaña.
            // En «Activas», arriba de todo la salida en curso: la que admite reportar etapa (CU-12, ver
            // Excursion::scopeEnCursoPrimero()). Después, la que ya salió y todavía se puede iniciar (CU-11, ver
            // Excursion::scopeSinIniciarPrimero()). Después, las próximas, de la más cercana a la más lejana. Las que ya
            // salieron son siempre de esos dos primeros grupos: las demás están en «Terminadas».
            // En «Terminadas», de la más reciente a la más vieja.
            // Filament pasa la página por el nombre del parámetro: tiene que llamarse $livewire.
            ->defaultSort(fn (Builder $query, ListExcursiones $livewire) => $livewire->activeTab === ListExcursiones::PESTANA_TERMINADAS
                ? $query->orderByDesc('fecha_salida')
                : $query
                    ->enCursoPrimero()
                    ->sinIniciarPrimero()
                    ->orderBy('fecha_salida'))
            ->columns([
                TextColumn::make('paquete.nombre')
                    ->label('Paquete'),
                TextColumn::make('fecha_salida')
                    ->label('Salida')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('cupo')
                    ->label('Cupo'),
                // La cabecera de integrantes y los nombres de etapa largos van en dos renglones: así la tabla entra en una
                // pantalla de 1366 px sin esconder la acción de Reportar Etapa (CU-12).
                TextColumn::make('integrantes')
                    ->label('Integrantes confirmados')
                    ->wrapHeader()
                    ->state(fn (Excursion $record) => $record->contarIntegrantesConfirmados()),
                TextColumn::make('fecha_hora_inicio_recorrido')
                    ->label('Inicio del recorrido')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),
                TextColumn::make('etapaActual.nombre')
                    ->label('Etapa actual')
                    ->wrap()
                    ->placeholder('—'),
            ])
            ->recordUrl(fn (Excursion $record) => ExcursionResource::getUrl('integrantes', ['record' => $record]))
            ->recordActions([
                ListarIntegrantesExcursion::accionListarIntegrantes(),
                IniciarRecorrido::accionIniciarRecorrido(),
                ReportarEtapa::accionReportarEtapa(),
            ])
            // A2 (en «Activas»): el guía todavía no tiene excursiones a su cargo, o ya terminaron todas.
            ->emptyStateHeading(fn (ListExcursiones $livewire) => $livewire->activeTab === ListExcursiones::PESTANA_TERMINADAS
                ? 'Todavía no terminó ninguna de tus excursiones'
                : 'No tenés excursiones activas')
            ->emptyStateDescription(fn (ListExcursiones $livewire) => $livewire->activeTab === ListExcursiones::PESTANA_TERMINADAS
                ? 'Cuando reportes la etapa final de una salida o pase su último día, va a aparecer en esta lista.'
                : 'Cuando tengas una salida a tu cargo, va a aparecer en esta lista. Las que ya terminaron están en «Terminadas».');
    }
}
