<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Database\Seeder;

// Usuários fictícios, só para demonstração. Troque as senhas antes de publicar o sistema.
class UsuariosSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['login' => 'admin'], ['nome' => 'Luiz (exemplo)', 'password' => 'admin123', 'perfil' => Perfil::Administrativo]);
        User::firstOrCreate(['login' => 'vet'], ['nome' => 'Dr. Veterinário (exemplo)', 'password' => 'vet123', 'perfil' => Perfil::Veterinario]);
    }
}
