<?php

namespace Tests\Feature;

use App\Enums\EstadoPaquete;
use App\Enums\Rol;
use App\Filament\Resources\Excursiones\Pages\ListExcursiones;
use App\Models\Etapa;
use App\Models\Excursion;
use App\Models\Guia;
use App\Models\Paquete;
use App\Models\Recorrido;
use App\Models\Usuario;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

// «Mis excursiones» del guía, separada en «Activas» y «Terminadas» (ver Excursion::scopeTerminadas()).
class MisExcursionesTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuarioGuia;

    private Usuario $otroUsuarioGuia;

    private Recorrido $recorrido;

    private array $etapas = [];

    // De Rosa Quispe. Hoy es el miércoles 21/10/2026 y el recorrido dura 4 días (de lunes a jueves).
    private Excursion $enCurso;

    private Excursion $enCursoAtrasada;

    private Excursion $sinIniciar;

    private Excursion $futura;

    private Excursion $terminadaPorEtapaFinal;

    private Excursion $terminadaPorFecha;

    private Excursion $terminadaHaceMas;

    // De Andrés Mamani.
    private Excursion $futuraDeOtroGuia;

    private Excursion $terminadaDeOtroGuia;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-10-21 09:00:00');

        $this->crearDatos();
    }

    /* ------------------------------- Las pestañas ------------------------------ */

    // Arriba, las que están en curso (la atrasada salió antes); después, la que todavía se puede iniciar, y al final las
    // próximas.
    public function test_activas_muestra_las_en_curso_las_sin_iniciar_y_las_proximas(): void
    {
        $this->listado()
            ->assertSee('Mis excursiones')
            ->assertSet('activeTab', ListExcursiones::PESTANA_ACTIVAS)
            ->assertCanSeeTableRecords([$this->enCursoAtrasada, $this->enCurso, $this->sinIniciar, $this->futura], inOrder: true)
            ->assertCanNotSeeTableRecords([$this->terminadaPorEtapaFinal, $this->terminadaPorFecha, $this->terminadaHaceMas])
            ->assertCountTableRecords(4);
    }

    public function test_terminadas_va_de_la_mas_reciente_a_la_mas_vieja(): void
    {
        $this->listado()
            ->set('activeTab', ListExcursiones::PESTANA_TERMINADAS)
            ->assertCanSeeTableRecords([$this->terminadaPorEtapaFinal, $this->terminadaPorFecha, $this->terminadaHaceMas], inOrder: true)
            ->assertCanNotSeeTableRecords([$this->enCursoAtrasada, $this->enCurso, $this->sinIniciar, $this->futura])
            ->assertCountTableRecords(3);
    }

    // El jueves 22 todavía es un día del recorrido, pero el guía ya reportó la etapa final: el viaje terminó.
    public function test_con_la_etapa_final_reportada_termina_aunque_no_haya_pasado_el_ultimo_dia(): void
    {
        $this->assertTrue($this->terminadaPorEtapaFinal->getUltimoDiaRecorrido()->greaterThanOrEqualTo(today()));
        $this->assertTrue(Excursion::terminadas()->whereKey($this->terminadaPorEtapaFinal->id_excursion)->exists());
    }

    // Salió el lunes 5 y nunca se inició: el jueves 8 terminó su último día.
    public function test_pasado_el_ultimo_dia_sin_iniciar_termina(): void
    {
        $this->assertTrue(Excursion::terminadas()->whereKey($this->terminadaPorFecha->id_excursion)->exists());
    }

    // La que salió el 12 terminó su último día el 15, pero le falta la etapa final: el guía la puede reportar tarde
    // (CU-12) y la tiene que encontrar en «Activas».
    public function test_una_en_curso_sigue_activa_despues_del_ultimo_dia_hasta_reportar_la_etapa_final(): void
    {
        $this->assertTrue(Excursion::activas()->whereKey($this->enCursoAtrasada->id_excursion)->exists());

        $this->enCursoAtrasada->actualizarEtapaActual($this->etapas[4]->id_etapa);

        $this->assertTrue(Excursion::terminadas()->whereKey($this->enCursoAtrasada->id_excursion)->exists());
    }

    public function test_cada_excursion_esta_en_una_sola_pestana(): void
    {
        $activas = Excursion::activas()->pluck('id_excursion');
        $terminadas = Excursion::terminadas()->pluck('id_excursion');

        $this->assertEmpty($activas->intersect($terminadas));
        $this->assertEqualsCanonicalizing(Excursion::pluck('id_excursion')->all(), $activas->merge($terminadas)->all());
    }

    // Al reportar la etapa final desde «Activas», el aviso igual encuentra la excursión, que pasa a «Terminadas».
    public function test_al_reportar_la_etapa_final_desde_activas_pasa_a_terminadas(): void
    {
        $this->enCursoAtrasada->update(['id_etapa_actual' => $this->etapas[3]->id_etapa]);

        $this->listado()
            ->callAction(TestAction::make('reportarEtapa')->table($this->enCursoAtrasada))
            ->assertNotified('Recorrido finalizado')
            ->assertCanNotSeeTableRecords([$this->enCursoAtrasada])
            ->set('activeTab', ListExcursiones::PESTANA_TERMINADAS)
            ->assertCanSeeTableRecords([$this->enCursoAtrasada]);
    }

    /* ------------------------- Cada guía ve las suyas ------------------------- */

    public function test_el_guia_no_ve_las_excursiones_de_otro_guia_en_ninguna_pestana(): void
    {
        $this->listado()
            ->assertCanNotSeeTableRecords([$this->futuraDeOtroGuia, $this->terminadaDeOtroGuia])
            ->set('activeTab', ListExcursiones::PESTANA_TERMINADAS)
            ->assertCanNotSeeTableRecords([$this->futuraDeOtroGuia, $this->terminadaDeOtroGuia]);
    }

    public function test_el_otro_guia_ve_las_suyas_en_cada_pestana(): void
    {
        $this->actingAs($this->otroUsuarioGuia);

        Livewire::test(ListExcursiones::class)
            ->assertCanSeeTableRecords([$this->futuraDeOtroGuia])
            ->assertCountTableRecords(1)
            ->set('activeTab', ListExcursiones::PESTANA_TERMINADAS)
            ->assertCanSeeTableRecords([$this->terminadaDeOtroGuia])
            ->assertCountTableRecords(1);
    }

    public function test_sin_excursiones_cada_pestana_lo_avisa(): void
    {
        $this->actingAs($this->crearGuia('nuevo@caminodelinca.test', 'Julia', 'Condori'));

        Livewire::test(ListExcursiones::class)
            ->assertSee('No tenés excursiones activas')
            ->set('activeTab', ListExcursiones::PESTANA_TERMINADAS)
            ->assertSee('Todavía no terminó ninguna de tus excursiones');
    }

    /* -------------------------------- Ayudantes -------------------------------- */

    private function listado()
    {
        $this->actingAs($this->usuarioGuia);

        return Livewire::test(ListExcursiones::class);
    }

    private function crearDatos(): void
    {
        $this->usuarioGuia = $this->crearGuia('guia@caminodelinca.test', 'Rosa', 'Quispe');
        $this->otroUsuarioGuia = $this->crearGuia('luko@caminodelinca.test', 'Andrés', 'Mamani');

        $this->recorrido = Recorrido::create(['nombre' => 'Camino Clásico', 'duracion_dias' => 4, 'cantidad_campings' => 3]);

        foreach ([1 => 'Piscacucho', 2 => 'Wayllabamba', 3 => 'Pacaymayo', 4 => 'Machu Picchu'] as $orden => $nombre) {
            $this->etapas[$orden] = Etapa::create(['id_recorrido' => $this->recorrido->id_recorrido, 'nombre' => $nombre, 'orden' => $orden]);
        }

        $this->enCurso = $this->crearExcursion('Camino Inca Clásico', '2026-10-19', $this->usuarioGuia, '2026-10-19 07:00:00', 2);
        $this->enCursoAtrasada = $this->crearExcursion('Camino Inca Atrasado', '2026-10-12', $this->usuarioGuia, '2026-10-12 07:00:00', 3);
        $this->sinIniciar = $this->crearExcursion('Camino Inca Express', '2026-10-19', $this->usuarioGuia);
        $this->futura = $this->crearExcursion('Camino Inca Próximo', '2026-11-02', $this->usuarioGuia);
        $this->terminadaPorEtapaFinal = $this->crearExcursion('Camino Inca Rápido', '2026-10-19', $this->usuarioGuia, '2026-10-19 07:00:00', 4);
        $this->terminadaPorFecha = $this->crearExcursion('Camino Inca Olvidado', '2026-10-05', $this->usuarioGuia);
        $this->terminadaHaceMas = $this->crearExcursion('Camino Inca de Septiembre', '2026-09-07', $this->usuarioGuia, '2026-09-07 07:00:00', 4);

        $this->futuraDeOtroGuia = $this->crearExcursion('Camino Inca Corto', '2026-11-02', $this->otroUsuarioGuia);
        $this->terminadaDeOtroGuia = $this->crearExcursion('Camino Inca Corto de Octubre', '2026-10-05', $this->otroUsuarioGuia, '2026-10-05 07:00:00', 4);
    }

    private function crearGuia(string $correo, string $nombre, string $apellido): Usuario
    {
        $usuario = Usuario::create(['correo' => $correo, 'password' => 'guia1234', 'rol' => Rol::Guia]);
        Guia::create(['id_usuario' => $usuario->id_usuario, 'nombre' => $nombre, 'apellido' => $apellido]);

        return $usuario;
    }

    // $ordenEtapaActual: la última etapa reportada, o null si todavía no se reportó ninguna.
    private function crearExcursion(string $nombrePaquete, string $fechaSalida, Usuario $usuarioGuia, ?string $inicioRecorrido = null, ?int $ordenEtapaActual = null): Excursion
    {
        $paquete = Paquete::create([
            'id_recorrido' => $this->recorrido->id_recorrido,
            'nombre' => $nombrePaquete,
            'precio_base' => 750,
            'costo_noche_extra_cusco' => 60,
            'costo_equipo_camping' => 45,
            'cantidad_porteadores' => 2,
            'estado' => EstadoPaquete::Activo,
            'fecha_creacion' => '2026-01-05',
        ]);

        return Excursion::create([
            'id_paquete' => $paquete->id_paquete,
            'id_guia' => $usuarioGuia->id_usuario,
            'id_etapa_actual' => $ordenEtapaActual === null ? null : $this->etapas[$ordenEtapaActual]->id_etapa,
            'fecha_salida' => $fechaSalida,
            'cupo' => 12,
            'plazas_retenidas' => 0,
            'fecha_hora_inicio_recorrido' => $inicioRecorrido,
        ]);
    }
}
