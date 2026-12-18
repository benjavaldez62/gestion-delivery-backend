<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\EstadoPagos;
use App\Models\EstadoPedido;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\User;
use App\Services\TicketService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PagosDemoSeeder extends Seeder
{
    /**
     * Carga pagos ficticios en efectivo para poblar la vista de pagos en entorno local.
     *
     * Requiere haber ejecutado previamente los seeders de roles, usuarios, clientes,
     * métodos de pago, estados de pedido y estados de pago. Es idempotente por referencia.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new \LogicException('PagosDemoSeeder solo puede ejecutarse en el entorno local.');
        }

        $zonaPagos = (string) config('app.pagos_timezone', 'America/Argentina/Buenos_Aires');
        $zonaApp = (string) config('app.timezone', 'UTC');
        $ahora = Carbon::now($zonaPagos);
        $hoy = $ahora->toDateString();
        $haceDosDias = $ahora->copy()->subDays(2)->toDateString();
        $haceCuatroDiasMes = $ahora->day > 4
            ? $ahora->copy()->subDays(4)->toDateString()
            : $ahora->copy()->startOfMonth()->toDateString();

        $efectivo = MetodoPago::where('nombre', 'Efectivo')->firstOrFail();
        $estadosPago = EstadoPagos::whereIn('nombre', ['Pagado', 'Pendiente', 'Fallido'])
            ->get()
            ->keyBy('nombre');
        $estadosPedido = EstadoPedido::whereIn('nombre', ['Entregado', 'En camino', 'En preparación', 'Cancelado'])
            ->get()
            ->keyBy('nombre');

        $clientes = Cliente::whereIn('username', [
            'alinablue21',
            'juan-martin96',
            'cata_lopez001',
            'gusmachax779',
        ])->get()->keyBy('username');

        $repartidores = User::whereIn('email', [
            'sebastiangomez@test.com',
            'studyfabri.a@gmail.com',
        ])->get()->keyBy('email');

        $cocinero = User::where('email', 'felipemartinez@test.com')->first();

        foreach (['Pagado', 'Pendiente', 'Fallido'] as $nombre) {
            if (! $estadosPago->has($nombre)) {
                throw new \RuntimeException("Falta el estado de pago requerido: {$nombre}.");
            }
        }

        foreach (['Entregado', 'En camino', 'En preparación', 'Cancelado'] as $nombre) {
            if (! $estadosPedido->has($nombre)) {
                throw new \RuntimeException("Falta el estado de pedido requerido: {$nombre}.");
            }
        }

        if ($clientes->isEmpty()) {
            throw new \RuntimeException('No hay clientes cargados. Ejecute DatabaseSeeder antes de PagosDemoSeeder.');
        }

        $clientePorDefecto = $clientes->first();
        $ticketService = app(TicketService::class);
        $costoEnvio = 1500.00;

        $registros = [
            [
                'referencia' => 'DEMO-EF-01',
                'cliente' => 'alinablue21',
                'nombre_cliente' => 'Alina Ramírez',
                'estado_pedido' => 'Entregado',
                'repartidor' => 'sebastiangomez@test.com',
                'subtotal' => 9500.00,
                'estado_pago' => 'Pagado',
                'fecha_pago' => $hoy,
                'pagado_en' => $ahora->copy()->subHours(2),
                'comprobante' => 'DEMO-TK-0001',
            ],
            [
                'referencia' => 'DEMO-EF-02',
                'cliente' => 'juan-martin96',
                'nombre_cliente' => 'Juan Martín Pérez',
                'estado_pedido' => 'Entregado',
                'repartidor' => 'studyfabri.a@gmail.com',
                'subtotal' => 14500.00,
                'estado_pago' => 'Pagado',
                'fecha_pago' => $hoy,
                'pagado_en' => $ahora->copy()->subHour(),
                'comprobante' => 'DEMO-TK-0002',
            ],
            [
                'referencia' => 'DEMO-EF-03',
                'cliente' => 'cata_lopez001',
                'nombre_cliente' => 'Catalina López',
                'estado_pedido' => 'En camino',
                'repartidor' => 'sebastiangomez@test.com',
                'subtotal' => 18000.00,
                'estado_pago' => 'Pagado',
                'fecha_pago' => $hoy,
                'pagado_en' => $ahora->copy()->subMinutes(25),
                'comprobante' => null,
            ],
            [
                'referencia' => 'DEMO-EF-04',
                'cliente' => 'gusmachax779',
                'nombre_cliente' => 'Gustavo Machado',
                'estado_pedido' => 'Entregado',
                'repartidor' => 'studyfabri.a@gmail.com',
                'subtotal' => 12000.00,
                'estado_pago' => 'Pagado',
                'fecha_pago' => $haceCuatroDiasMes,
                'pagado_en' => null,
                'comprobante' => 'DEMO-TK-0003',
            ],
            [
                'referencia' => 'DEMO-EF-05',
                'cliente' => 'cata_lopez001',
                'nombre_cliente' => 'Catalina López',
                'estado_pedido' => 'En camino',
                'repartidor' => 'sebastiangomez@test.com',
                'subtotal' => 11000.00,
                'estado_pago' => 'Pendiente',
                'fecha_pago' => null,
                'pagado_en' => null,
                'comprobante' => null,
            ],
            [
                'referencia' => 'DEMO-EF-06',
                'cliente' => 'juan-martin96',
                'nombre_cliente' => 'Juan Martín Pérez',
                'estado_pedido' => 'En preparación',
                'repartidor' => null,
                'subtotal' => 8500.00,
                'estado_pago' => 'Pendiente',
                'fecha_pago' => null,
                'pagado_en' => null,
                'comprobante' => null,
            ],
            [
                'referencia' => 'DEMO-EF-07',
                'cliente' => 'alinablue21',
                'nombre_cliente' => 'Alina Ramírez',
                'estado_pedido' => 'Cancelado',
                'repartidor' => 'studyfabri.a@gmail.com',
                'subtotal' => 13500.00,
                'estado_pago' => 'Fallido',
                'fecha_pago' => $haceDosDias,
                'pagado_en' => null,
                'comprobante' => null,
            ],
        ];

        DB::transaction(function () use (
            $registros,
            $clientes,
            $clientePorDefecto,
            $repartidores,
            $cocinero,
            $estadosPedido,
            $estadosPago,
            $efectivo,
            $costoEnvio,
            $ticketService,
            $zonaApp,
            $ahora
        ): void {
            foreach ($registros as $item) {
                $cliente = $clientes->get($item['cliente'], $clientePorDefecto);
                $repartidor = $item['repartidor'] ? $repartidores->get($item['repartidor']) : null;
                $total = $item['subtotal'] + $costoEnvio;

                $pago = Pago::withTrashed()->where('referencia', $item['referencia'])->first();
                $pedido = $pago ? Pedido::withTrashed()->find($pago->pedido_id) : null;

                $datosPedido = [
                    'cliente_id' => $cliente->id,
                    'nombre_cliente' => $item['nombre_cliente'],
                    'cocinero_id' => $cocinero?->id,
                    'repartidor_id' => $repartidor?->id,
                    'estado_pedidos_id' => $estadosPedido->get($item['estado_pedido'])->id,
                    'metodo_pago_id' => $efectivo->id,
                    'subtotal' => $item['subtotal'],
                    'monto_total' => $total,
                ];

                if ($pedido) {
                    if ($pedido->trashed()) {
                        $pedido->restore();
                    }
                    $pedido->update($datosPedido);
                } else {
                    $pedido = Pedido::create($datosPedido);
                }

                $pagadoEnGuardado = $item['pagado_en'] instanceof Carbon
                    ? $item['pagado_en']->copy()->setTimezone($zonaApp)
                    : null;

                $datosPago = [
                    'pedido_id' => $pedido->id,
                    'metodo_pago_id' => $efectivo->id,
                    'estado_pago_id' => $estadosPago->get($item['estado_pago'])->id,
                    'monto' => $total,
                    'fecha_pago' => $item['fecha_pago'],
                    'pagado_en' => $pagadoEnGuardado,
                    'referencia' => $item['referencia'],
                ];

                if ($pago) {
                    if ($pago->trashed()) {
                        $pago->restore();
                    }
                    $pago->update($datosPago);
                } else {
                    $pago = Pago::create($datosPago);
                }

                if ($item['comprobante'] !== null) {
                    $fechaEmision = $item['pagado_en'] instanceof Carbon
                        ? $item['pagado_en']
                        : Carbon::parse($item['fecha_pago'] ?? $ahora->toDateString(), $ahora->getTimezone())->setTime(13, 30);

                    $comprobante = Comprobante::withTrashed()
                        ->where('numero_comprobante', $item['comprobante'])
                        ->first();

                    $datosComprobante = [
                        'pago_id' => $pago->id,
                        'tipo_comprobante' => 'Ticket no fiscal',
                        'numero_comprobante' => $item['comprobante'],
                        'titular' => $item['nombre_cliente'],
                        'contenido_ticket' => $ticketService->construir($pedido, $item['comprobante'], $fechaEmision),
                    ];

                    if ($comprobante) {
                        if ($comprobante->trashed()) {
                            $comprobante->restore();
                        }
                        $comprobante->update($datosComprobante);
                    } else {
                        Comprobante::create($datosComprobante);
                    }
                }
            }
        });
    }
}
