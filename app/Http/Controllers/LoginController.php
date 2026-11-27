<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function formulario(): View
    {
        return view('auth.login');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $dados = $request->validate(
            ['login' => ['required', 'string'], 'password' => ['required', 'string']],
            ['login.required' => 'Informe o usuário.', 'password.required' => 'Informe a senha.'],
        );
        $login = Str::lower(trim($dados['login']));
        $chave = 'login|'.$login.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($chave, 5)) {
            throw ValidationException::withMessages([
                'login' => 'Muitas tentativas. Aguarde '.RateLimiter::availableIn($chave).' segundos.',
            ]);
        }

        if (! Auth::attempt(['login' => $login, 'password' => $dados['password']])) {
            RateLimiter::hit($chave);
            throw ValidationException::withMessages(['login' => 'Usuário ou senha incorretos.']);
        }

        RateLimiter::clear($chave);
        $request->session()->regenerate();

        return redirect()->intended(route('painel'));
    }

    public function sair(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
