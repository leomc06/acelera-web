<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_sem_login_vai_para_a_tela_de_entrada(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_entra_com_senha_certa_sem_diferenciar_maiusculas_no_usuario_e_sai(): void
    {
        $usuario = User::factory()->create(['login' => 'admin', 'password' => 'admin123']);

        $this->post('/entrar', ['login' => 'ADMIN', 'password' => 'admin123'])->assertRedirect(route('painel'));
        $this->assertAuthenticatedAs($usuario);
        $this->assertNotSame('admin123', $usuario->password, 'a senha é guardada com hash');

        $this->post('/sair')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_senha_errada_nao_entra_e_ha_limite_de_tentativas(): void
    {
        User::factory()->create(['login' => 'admin', 'password' => 'admin123']);

        foreach (range(1, 5) as $_) {
            $this->post('/entrar', ['login' => 'admin', 'password' => 'ADMIN123'])->assertSessionHasErrors('login');
        }
        $this->post('/entrar', ['login' => 'admin', 'password' => 'admin123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_permissoes_por_perfil(): void
    {
        $adm = User::factory()->create();
        $vet = User::factory()->veterinario()->create();

        $this->assertTrue(Gate::forUser($adm)->allows('administrar'));
        $this->assertTrue(Gate::forUser($adm)->allows('registrar-saida'));
        $this->assertFalse(Gate::forUser($vet)->allows('administrar'));
        $this->assertTrue(Gate::forUser($vet)->allows('registrar-saida'));
    }
}
