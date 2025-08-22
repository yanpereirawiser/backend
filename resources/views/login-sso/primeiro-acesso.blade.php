@extends('base')

@section('title', 'Confirmação de primeiro acesso')

@section('content')
<link href="{{ asset('css/primeiro-acesso.css') }}" rel="stylesheet">

<div class="container">
    <div class="form-card">
        <h1>Software Vale Gás</h1>
        <h2>Confirmação de Primeiro Acesso</h2>

        @if(session('error'))
            <div class="alert">
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('confirmar_login') }}">
            @csrf

            <label for="email">E-mail</label>
            <input type="email" name="email" id="email" readonly value="{{ old('email', $email ?? '') }}">

            @foreach($perfil_acesso as $key => $value)
              <input type="hidden" name="perfil_acesso[]" value="{{ $value }}">
            @endforeach

            <label for="perfil">Nome Completo</label>
            <input type="text" name="nome" id="nome" readonly value="{{ old('nome', $nome ?? '') }}">

            <label for="cpf">CPF</label>
            <input type="text" name="cpf" id="cpf" required value="{{ old('cpf') }}">
            @if ($errors->has('cpf'))
                <div class="error">{{ $errors->first('cpf') }}</div>
            @endif

            <label for="matricula">Matrícula</label>
            <input type="text" name="matricula" id="matricula" required value="{{ old('matricula') }}">
            @if ($errors->has('matricula'))
                <div class="error">{{ $errors->first('matricula') }}</div>
            @endif

            <button  id="btnSubmit" type="submit">Confirmar</button>
        </form>
        <div>
          <img src="{{ asset('imgs/nacional-gas.png') }}" alt="Logo Nacional Gás" class="logo">
        </div>


    </div>
</div>
@endsection
