<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// La reserva guarda el nombre del paquete y el monto total que se compraron. R-02 deja modificar un paquete cuyas
// reservas están canceladas o finalizadas, y la reserva tiene que seguir mostrando lo que se compró, como un historial:
// no son datos redundantes con el paquete, sino los de ese momento. Se fijan al registrar la reserva, con el primer pago
// (Reserva::fijarDatosDeCompra()).
return new class extends Migration
{
    public function up(): void
    {
        // Nulas: toda reserva las tiene desde que se registra, pero las pruebas arman reservas a mano sin pasar por el
        // pago, y ahí Reserva::calcularMontoTotal() calcula con el paquete.
        Schema::table('reserva', function (Blueprint $table) {
            $table->string('nombre_paquete', 80)->nullable();
            $table->decimal('monto_total', 10, 2)->nullable();
        });

        $this->completarReservasExistentes();
    }

    public function down(): void
    {
        Schema::table('reserva', function (Blueprint $table) {
            $table->dropColumn(['nombre_paquete', 'monto_total']);
        });
    }

    // Las reservas que ya estaban se completan con el paquete como está hoy. Si un paquete ya se modificó, el original
    // no se puede recuperar. Con DB::table() y la cuenta escrita acá, sin los modelos: si los modelos cambian más
    // adelante, esta migración tiene que seguir corriendo igual en migrate:fresh.
    private function completarReservasExistentes(): void
    {
        $reservas = DB::table('reserva')
            ->join('excursion', 'excursion.id_excursion', '=', 'reserva.id_excursion')
            ->join('paquete', 'paquete.id_paquete', '=', 'excursion.id_paquete')
            ->select([
                'reserva.id_reserva',
                'reserva.estado',
                'reserva.estado_saldo',
                'reserva.noches_extra_antes',
                'reserva.noches_extra_despues',
                'paquete.nombre',
                'paquete.precio_base',
                'paquete.costo_noche_extra_cusco',
                'paquete.costo_equipo_camping',
            ])
            ->selectSub($this->integrantes()->selectRaw('COUNT(*)'), 'cantidad_integrantes')
            ->selectSub($this->integrantes()->where('excursionista.equipo_camping', true)->selectRaw('COUNT(*)'), 'cantidad_equipos')
            ->selectSub(
                DB::table('pago')->whereColumn('pago.id_reserva', 'reserva.id_reserva')->selectRaw('COALESCE(SUM(pago.monto), 0)'),
                'monto_abonado'
            )
            ->orderBy('reserva.id_reserva')
            ->get();

        // En una sola transacción: o se completan todas o ninguna, y no se escribe a disco una vez por reserva.
        DB::transaction(function () use ($reservas) {
            foreach ($reservas as $reserva) {
                DB::table('reserva')
                    ->where('id_reserva', $reserva->id_reserva)
                    ->update([
                        'nombre_paquete' => $reserva->nombre,
                        'monto_total' => $this->calcularMontoTotal($reserva),
                    ]);
            }
        });
    }

    private function integrantes(): Builder
    {
        return DB::table('excursionista')->whereColumn('excursionista.id_reserva', 'reserva.id_reserva');
    }

    // Como Reserva::calcularMontoTotal() hasta esta migración: una «Finalizada» con el saldo «Abonado» ya pagó todo y
    // su monto es lo que pagó; las demás, con los precios del paquete, como Paquete::calcularMonto().
    private function calcularMontoTotal(object $reserva): float
    {
        if ($reserva->estado === 'Finalizada' && $reserva->estado_saldo === 'Abonado') {
            return round((float) $reserva->monto_abonado, 2);
        }

        $integrantes = (int) $reserva->cantidad_integrantes;
        $nochesExtra = (int) $reserva->noches_extra_antes + (int) $reserva->noches_extra_despues;

        return round((float) $reserva->precio_base * $integrantes
            + $nochesExtra * $integrantes * (float) $reserva->costo_noche_extra_cusco
            + (int) $reserva->cantidad_equipos * (float) $reserva->costo_equipo_camping, 2);
    }
};
