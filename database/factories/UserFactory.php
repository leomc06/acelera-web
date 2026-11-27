<?php

namespace Database\Factories;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'login' => fake()->unique()->userName(),
            'password' => 'senha-de-teste',
            'perfil' => Perfil::Administrativo,
        ];
    }

    public function veterinario(): static
    {
        return $this->state(['perfil' => Perfil::Veterinario]);
    }
}
