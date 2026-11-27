@extends('layouts.app')

@section('conteudo')
<form method="post" action="{{ route('login') }}" class="cartao login">
    @csrf
    <img src="{{ asset('img/cean_logo.png') }}" alt="CEAN – Centro de Apoio aos Animais">
    <h1>SIGA-CEAN</h1>
    <label>Usuário
        <input name="login" value="{{ old('login') }}" autocomplete="username" required autofocus>
    </label>
    <label>Senha
        <input name="password" id="senha" type="password" autocomplete="current-password" required>
    </label>
    <label class="linha">
        <input type="checkbox" onchange="document.getElementById('senha').type = this.checked ? 'text' : 'password'">
        Mostrar senha
    </label>
    @error('login') <p class="erro" role="alert">{{ $message }}</p> @enderror
    <button class="botao">Entrar</button>
</form>
@endsection
