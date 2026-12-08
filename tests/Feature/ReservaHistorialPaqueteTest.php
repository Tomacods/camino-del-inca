<?php

namespace Tests\Feature;

use App\Enums\EstadoPaquete;
use App\Enums\EstadoReserva;
use App\Enums\Rol;
use App\Enums\TipoNotificacion;
use App\Enums\TipoPago;
use App\Mail\NotificacionCliente;
use App\Models\Excursion;
use App\Models\Guia;
use App\Models\Pago;
use App\Models\Paquete;
use App\Models\Recorrido;
use App\Models\Reserva;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

// La reserva como historial de compra: el nombre del paquete y el monto total quedan fijos al registrarla
// (Reserva::fijarDatosDeCompra()). R-02 deja modificar un paquete cuyas reservas están canceladas o finalizadas, y la
// reserva tiene que seguir mostrando lo que se compró: en Mi reserva, en el correo y en el comprobante.
// Hoy es el 06/10/2026. La reserva: 3 integrantes, 2 con equipo de camping y una noche extra antes y otra después, en el
// «Camino Inca Clásico»: 3 × 750 + 2 noches × 3 × 60 + 2 equipos × 45 = 2700.
class ReservaHistorialPaqueteTest extends TestCase
{
    use RefreshDatabase;

    private const NOMBRE_ORIGINAL = 'Camino Inca Clásico';

    private const NOMBRE_NUEVO = 'Camino Inca Renovado';

    // Con estos precios, la misma reserva daría 3 × 900 + 2 × 3 × 80 + 2 × 50 = 3280.
    private const DATOS_NUEVOS = [
        'nombre' => self::NOMBRE_NUEVO,
        'precio_base' => 900,
        'costo_noche_extra_cusco' => 80,
        'costo_equipo_camping' => 50,
    ];

    private Paquete $paquete;

    private Excursion $excursion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-10-06 10:00:00'));

        $this->crearExcursion();
    }

    public function test_al_registrar_la_reserva_quedan_fijos_el_nombre_del_paquete_y_el_monto_total(): void
    {
        $reserva = $this->registrarReserva()->fresh();

        $this->assertSame(self::NOMBRE_ORIGINAL, $reserva->nombre_paquete);
        $this->assertSame('2700.00', $reserva->monto_total);
        $this->assertSame(2700.0, $reserva->calcularMontoTotal());
        // La seña se cobró sobre el monto fijo.
        $this->assertSame(Pago::calcularMontoAPagar(2700, TipoPago::Sena), (float) $reserva->pagos()->value('monto'));
    }

    public function test_una_reserva_cancelada_no_cambia_al_modificar_el_paquete(): void
    {
        $reserva = $this->registrarReserva();
        $reserva->update(['estado' => EstadoReserva::Cancelada]);

        $this->paquete->modificarPaquete(self::DATOS_NUEVOS);
        $this->assertSame(self::NOMBRE_NUEVO, $this->paquete->refresh()->nombre);

        $this->assertMuestraLoComprado($reserva, TipoNotificacion::CancelacionReserva);
    }

    public function test_una_reserva_finalizada_no_cambia_al_modificar_el_paquete(): void
    {
        $reserva = $this->registrarReserva();
        $reserva->update(['estado' => EstadoReserva::Finalizada]);

        $this->paquete->modificarPaquete(self::DATOS_NUEVOS);

        $this->assertMuestraLoComprado($reserva, TipoNotificacion::EtapaFinal);
    }

    // R-02 no deja modificar el paquete mientras tenga reservas activas. Aunque los precios cambiaran igual (acá se los
    // cambia directo en la base), el saldo que paga el cliente sale del monto fijado y no de los precios del paquete.
    public function test_el_saldo_de_una_reserva_activa_sale_del_monto_fijado(): void
    {
        $reserva = $this->registrarReserva();
        $reserva->update(['estado' => EstadoReserva::Confirmada]);
        $sena = Pago::calcularMontoAPagar(2700, TipoPago::Sena);

        Paquete::whereKey($this->paquete->id_paquete)->update(['precio_base' => 900, 'costo_noche_extra_cusco' => 80, 'costo_equipo_camping' => 50]);

        $reserva = Reserva::findOrFail($reserva->id_reserva);
        $this->assertSame(2700.0, $reserva->calcularMontoTotal());
        $this->assertSame(round(2700 - $sena, 2), round($reserva->calcularSaldoPendiente(), 2));
    }

    // Las reservas que las pruebas arman a mano no pasan por el pago: sin monto fijo, se calcula con el paquete.
    public function test_sin_datos_fijos_se_usan_los_del_paquete(): void
    {
        $reserva = $this->registrarReserva();
        $reserva->update(['nombre_paquete' => null, 'monto_total' => null]);

        $reserva = Reserva::findOrFail($reserva->id_reserva);
        $this->assertSame(self::NOMBRE_ORIGINAL, $reserva->getNombrePaquete());
        $this->assertSame(2700.0, $reserva->calcularMontoTotal());
    }

    // Mi reserva (CU-18), el correo (CU-13) y el comprobante del primer pago muestran el nombre y el monto originales.
    private function assertMuestraLoComprado(Reserva $reserva, TipoNotificacion $tipoNotificacion): void
    {
        $reserva = Reserva::findOrFail($reserva->id_reserva);
        $this->assertSame(self::NOMBRE_ORIGINAL, $reserva->getNombrePaquete());
        $this->assertSame(2700.0, $reserva->calcularMontoTotal());

        Livewire::test('consultar-reserva')
            ->set('correo', 'lucia.fernandez@mail.com')
            ->set('numeroReserva', $reserva->numero_reserva)
            ->call('consultarReserva')
            ->assertSee(self::NOMBRE_ORIGINAL)
            ->assertSee('USD 2.700,00')
            ->assertDontSee(self::NOMBRE_NUEVO)
            ->assertDontSee('USD 3.280,00');

        Mail::fake();
        $this->assertTrue(Reserva::notificarCliente($tipoNotificacion, $reserva->numero_reserva));
        $correo = Mail::queued(NotificacionCliente::class)->first();
        $this->assertSame(self::NOMBRE_ORIGINAL, $correo->datos['excursion']['paquete']);
        $this->assertSame(2700.0, $correo->datos['monto_total']);
        $correo->assertSeeInHtml(self::NOMBRE_ORIGINAL);
        $correo->assertDontSeeInHtml(self::NOMBRE_NUEVO);

        $comprobante = $reserva->getDatosComprobante($reserva->pagos()->firstOrFail());
        $this->assertSame(self::NOMBRE_ORIGINAL, $comprobante['excursion']['paquete']);
        $this->assertSame(2700.0, $comprobante['monto_total']);
    }

    // Como CU-15: la reserva se registra con el primer pago, a partir de la reserva en curso que retuvo el cupo.
    private function registrarReserva(): Reserva
    {
        return Reserva::generarReserva([
            'id_retencion' => (string) Str::uuid(),
            'id_excursion' => $this->excursion->id_excursion,
            'correo_electronico' => 'lucia.fernandez@mail.com',
            'noches_extra_antes' => 1,
            'noches_extra_despues' => 1,
            'integrantes' => [
                ['nombre' => 'Lucía', 'apellido' => 'Fernández', 'documento_pasaporte' => 'AAG604118', 'equipo_camping' => true],
                ['nombre' => 'Martín', 'apellido' => 'Fernández', 'documento_pasaporte' => 'AAG604119', 'equipo_camping' => true],
                ['nombre' => 'Sofía', 'apellido' => 'Ruiz', 'documento_pasaporte' => 'AAG611025', 'equipo_camping' => false],
            ],
            'vence' => now()->addMinutes(5)->toIso8601String(),
        ], TipoPago::Sena, 'Tarjeta de crédito');
    }

    private function crearExcursion(): void
    {
        $recorrido = Recorrido::create(['nombre' => 'Camino Inca de 4 días', 'duracion_dias' => 4, 'cantidad_campings' => 3]);

        $this->paquete = Paquete::create([
            'id_recorrido' => $recorrido->id_recorrido,
            'nombre' => self::NOMBRE_ORIGINAL,
            'precio_base' => 750,
            'costo_noche_extra_cusco' => 60,
            'costo_equipo_camping' => 45,
            'cantidad_porteadores' => 6,
            'estado' => EstadoPaquete::Activo,
            'fecha_creacion' => '2026-01-05',
        ]);

        $usuario = Usuario::create(['correo' => 'guia@caminodelinca.test', 'password' => 'guia1234', 'rol' => Rol::Guia]);
        Guia::create(['id_usuario' => $usuario->id_usuario, 'nombre' => 'Rosa', 'apellido' => 'Quispe']);

        $this->excursion = Excursion::create([
            'id_paquete' => $this->paquete->id_paquete,
            'id_guia' => $usuario->id_usuario,
            'fecha_salida' => '2027-01-18',
            'cupo' => 12,
            'plazas_retenidas' => 3,
        ]);
    }
}
