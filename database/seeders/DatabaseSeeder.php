<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            ClienteSeeder::class,
            CategoriaSeeder::class,
            ProductoSeeder::class,
            AdicionalSeeder::class,
            MetodoPagoSeeder::class,
            EstadoPedidoSeeder::class,
            PedidoSeeder::class,
            PedidoItemSeeder::class,
            EstadoPagoSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call(PagosDemoSeeder::class);
        }

        if (app()->environment('testing')) {
            $this->call(PagoSeeder::class);
        }
    }
}
