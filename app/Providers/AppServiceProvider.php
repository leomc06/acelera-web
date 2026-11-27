<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Os dois perfis registram saída; todo o resto é só do Administrativo.
        Gate::define('registrar-saida', fn (User $usuario) => true);
        Gate::define('administrar', fn (User $usuario) => $usuario->podeAdministrar());
    }
}
