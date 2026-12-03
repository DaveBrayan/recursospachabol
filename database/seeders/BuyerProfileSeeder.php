<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\CatalogoRecursosService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BuyerProfileSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(CatalogoRecursosService::class);

        $buyer = User::updateOrCreate(
            ['email' => 'carlos@pachabol.com'],
            [
                'name' => 'Ing. Carlos Mendoza',
                'phone' => '+591 76767729',
                'company' => 'Consultora Técnica Andina SRL',
                'nit' => '4829103018',
                'city' => 'La Paz, Bolivia',
                'password' => Hash::make('pachabol123'),
            ]
        );

        $service->seedDemoOrdersForUser($buyer);
    }
}
