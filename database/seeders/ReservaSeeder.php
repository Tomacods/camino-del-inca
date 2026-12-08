<?php

namespace Database\Seeders;

use App\Enums\EstadoPermiso;
use App\Enums\EstadoReserva;
use App\Enums\EstadoSaldo;
use App\Models\Paquete;
use App\Models\Reserva;
use Illuminate\Database\Seeder;

class ReservaSeeder extends Seeder
{
    // Al menos una reserva en cada estado, todas con 3 meses de anticipación o más. Los números se escriben a mano, en
    // el orden de fecha_reserva (el dígito verificador es módulo 11 con pesos 2 a 7; 000120 se saltea porque su resto
    // es 10). Las fechas límite vencen a las 23:59:59 del día, un mes antes de la salida, como en el prototipo.
    public function run(): void
    {
        // Finalizada y todavía sin valoración: pagó la seña al reservar y el saldo antes de la fecha límite.
        $this->crearReserva('Camino Inca Clásico', '2026-09-07', [
            'numero_reserva' => '000118-1',
            'correo_electronico' => 'paula.benitez@mail.com',
            'fecha_reserva' => '2026-05-18 15:40:00',
            'estado' => EstadoReserva::Finalizada,
            'estado_saldo' => EstadoSaldo::Abonado,
            'noches_extra_antes' => 0,
            'noches_extra_despues' => 0,
            'fecha_limite_saldo' => '2026-08-07 23:59:59',
            'fecha_limite_confirmacion' => '2026-08-07 23:59:59',
        ], [
            ['nombre' => 'Paula', 'apellido' => 'Benítez', 'documento_pasaporte' => 'AAB905731', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::Obtenido],
        ]);

        // Se abonó el total al reservar: no tiene fecha límite de saldo.
        $this->crearReserva('Camino Inca Clásico', '2026-09-07', [
            'numero_reserva' => '000119-3',
            'correo_electronico' => 'carlos.gomez@mail.com',
            'fecha_reserva' => '2026-06-01 11:20:00',
            'estado' => EstadoReserva::Finalizada,
            'estado_saldo' => EstadoSaldo::Abonado,
            'noches_extra_antes' => 0,
            'noches_extra_despues' => 0,
            'fecha_limite_saldo' => null,
            'fecha_limite_confirmacion' => '2026-08-07 23:59:59',
        ], [
            ['nombre' => 'Carlos', 'apellido' => 'Gómez', 'documento_pasaporte' => 'AAC118204', 'equipo_camping' => true, 'estado_permiso' => EstadoPermiso::Obtenido],
            ['nombre' => 'Ana', 'apellido' => 'Gómez', 'documento_pasaporte' => 'AAC118205', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::Obtenido],
        ]);

        $this->crearReserva('Camino Inca Corto', '2027-01-11', [
            'numero_reserva' => '000121-1',
            'correo_electronico' => 'martina.lopez@mail.com',
            'fecha_reserva' => '2026-09-05 14:05:00',
            'estado' => EstadoReserva::Cancelada,
            'estado_saldo' => EstadoSaldo::Adeudado,
            'noches_extra_antes' => 0,
            'noches_extra_despues' => 0,
            'fecha_limite_saldo' => '2026-12-11 23:59:59',
            'fecha_limite_confirmacion' => '2026-12-11 23:59:59',
        ], [
            ['nombre' => 'Martina', 'apellido' => 'López', 'documento_pasaporte' => 'AAD330917', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::Pendiente],
        ]);

        // Se abonó el total al reservar: no tiene fecha límite de saldo.
        $this->crearReserva('Camino Inca Clásico', '2026-12-14', [
            'numero_reserva' => '000122-3',
            'correo_electronico' => 'valentina.diaz@mail.com',
            'fecha_reserva' => '2026-09-10 16:45:00',
            'estado' => EstadoReserva::Confirmada,
            'estado_saldo' => EstadoSaldo::Abonado,
            'noches_extra_antes' => 1,
            'noches_extra_despues' => 0,
            'fecha_limite_saldo' => null,
            'fecha_limite_confirmacion' => '2026-11-14 23:59:59',
        ], [
            ['nombre' => 'Valentina', 'apellido' => 'Díaz', 'documento_pasaporte' => 'AAE402215', 'equipo_camping' => true, 'estado_permiso' => EstadoPermiso::Obtenido],
            ['nombre' => 'Joaquín', 'apellido' => 'Pereyra', 'documento_pasaporte' => 'AAE402388', 'equipo_camping' => true, 'estado_permiso' => EstadoPermiso::Obtenido],
        ]);

        $this->crearReserva('Camino Inca Clásico', '2027-01-04', [
            'numero_reserva' => '000123-5',
            'correo_electronico' => 'diego.morales@mail.com',
            'fecha_reserva' => '2026-09-28 09:10:00',
            'estado' => EstadoReserva::SinPermiso,
            'estado_saldo' => EstadoSaldo::Adeudado,
            'noches_extra_antes' => 0,
            'noches_extra_despues' => 2,
            'fecha_limite_saldo' => '2026-12-04 23:59:59',
            'fecha_limite_confirmacion' => '2026-12-04 23:59:59',
        ], [
            ['nombre' => 'Diego', 'apellido' => 'Morales', 'documento_pasaporte' => 'AAF517402', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::Obtenido],
            ['nombre' => 'Camila', 'apellido' => 'Morales', 'documento_pasaporte' => 'AAF517403', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::NoObtenido],
        ]);

        // La reserva del prototipo.
        $this->crearReserva('Camino Inca Clásico', '2027-01-18', [
            'numero_reserva' => '000124-7',
            'correo_electronico' => 'lucia.fernandez@mail.com',
            'fecha_reserva' => '2026-09-30 10:30:00',
            'estado' => EstadoReserva::Pendiente,
            'estado_saldo' => EstadoSaldo::Adeudado,
            'noches_extra_antes' => 1,
            'noches_extra_despues' => 1,
            'fecha_limite_saldo' => '2026-12-18 23:59:59',
            'fecha_limite_confirmacion' => '2026-12-18 23:59:59',
        ], [
            ['nombre' => 'Lucía', 'apellido' => 'Fernández', 'documento_pasaporte' => 'AAG604118', 'equipo_camping' => true, 'estado_permiso' => EstadoPermiso::Pendiente],
            ['nombre' => 'Martín', 'apellido' => 'Fernández', 'documento_pasaporte' => 'AAG604119', 'equipo_camping' => true, 'estado_permiso' => EstadoPermiso::Pendiente],
            ['nombre' => 'Sofía', 'apellido' => 'Ruiz', 'documento_pasaporte' => 'AAG611025', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::Pendiente],
        ]);

        // Confirmada con el saldo todavía adeudado.
        $this->crearReserva('Camino Inca Clásico', '2027-02-01', [
            'numero_reserva' => '000125-9',
            'correo_electronico' => 'federico.rios@mail.com',
            'fecha_reserva' => '2026-10-01 18:20:00',
            'estado' => EstadoReserva::Confirmada,
            'estado_saldo' => EstadoSaldo::Adeudado,
            'noches_extra_antes' => 0,
            'noches_extra_despues' => 0,
            'fecha_limite_saldo' => '2027-01-01 23:59:59',
            'fecha_limite_confirmacion' => '2027-01-01 23:59:59',
        ], [
            ['nombre' => 'Federico', 'apellido' => 'Ríos', 'documento_pasaporte' => 'AAH715300', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::Obtenido],
            ['nombre' => 'Lorena', 'apellido' => 'Ríos', 'documento_pasaporte' => 'AAH715301', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::Obtenido],
        ]);

        // Confirmada en una salida de guia@: para ver los integrantes con esa cuenta (CU-10). Se abonó el total al reservar.
        $this->crearReserva('Camino Inca Clásico', '2027-03-01', [
            'numero_reserva' => '000126-0',
            'correo_electronico' => 'gabriela.sosa@mail.com',
            'fecha_reserva' => '2026-10-05 12:15:00',
            'estado' => EstadoReserva::Confirmada,
            'estado_saldo' => EstadoSaldo::Abonado,
            'noches_extra_antes' => 0,
            'noches_extra_despues' => 0,
            'fecha_limite_saldo' => null,
            'fecha_limite_confirmacion' => '2027-02-01 23:59:59',
        ], [
            ['nombre' => 'Gabriela', 'apellido' => 'Sosa', 'documento_pasaporte' => 'AAJ820144', 'equipo_camping' => true, 'estado_permiso' => EstadoPermiso::Obtenido],
            ['nombre' => 'Tomás', 'apellido' => 'Acosta', 'documento_pasaporte' => 'AAJ820145', 'equipo_camping' => false, 'estado_permiso' => EstadoPermiso::Obtenido],
        ]);
    }

    // whereDate compara sólo el día, como Excursion::buscarPorFechaSalida(): así los seeders corren también en SQLite
    // (las pruebas), que guarda la fecha con hora.
    private function crearReserva(string $nombrePaquete, string $fechaSalida, array $datosReserva, array $excursionistas): void
    {
        $excursion = Paquete::where('nombre', $nombrePaquete)->firstOrFail()
            ->excursiones()->whereDate('fecha_salida', $fechaSalida)->firstOrFail();

        $reserva = Reserva::firstOrCreate(
            ['numero_reserva' => $datosReserva['numero_reserva']],
            ['id_excursion' => $excursion->id_excursion] + $datosReserva,
        );

        foreach ($excursionistas as $excursionista) {
            $reserva->excursionistas()->firstOrCreate(
                ['documento_pasaporte' => $excursionista['documento_pasaporte']],
                $excursionista,
            );
        }

        // Como Reserva::generarReserva(): lo que se compró queda fijo en la reserva.
        $reserva->fijarDatosDeCompra();
    }
}
