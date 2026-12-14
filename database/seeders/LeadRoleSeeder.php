<?php

namespace Database\Seeders;

use App\Models\LeadRole;
use Illuminate\Database\Seeder;

class LeadRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'code' => 'investor',
                'name' => 'Inversionista',
                'description' => 'Persona interesada en invertir en proyectos inmobiliarios.',
            ],
            [
                'code' => 'family',
                'name' => 'Familia',
                'description' => 'Persona que busca una propiedad para vivir con su familia.',
            ],
            [
                'code' => 'business',
                'name' => 'Empresa',
                'description' => 'Empresa interesada en adquirir propiedades.',
            ],
            [
                'code' => 'partner',
                'name' => 'Socio comercial',
                'description' => 'Persona interesada en establecer una alianza comercial.',
            ],
        ];

        foreach ($roles as $role) {
            LeadRole::updateOrCreate(
                ['code' => $role['code']],
                [
                    'name' => $role['name'],
                    'description' => $role['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
