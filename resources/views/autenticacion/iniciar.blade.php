@extends('layouts.app')
@section('title','Iniciar sesión')
@section('content')
<div class="login-wrap"><div class="card panel-card shadow-sm"><div class="card-body p-4 p-md-5">
<div class="text-center mb-4"><div class="brand-mark d-inline-flex mb-3">L</div><h1 class="h4">{{ config('app.name') }}</h1><p class="muted">Acceso al sistema de gestiones</p></div>
<form method="POST" action="{{ route('login.store') }}">@csrf
 <div class="mb-3"><label for="correo" class="form-label">Correo institucional</label><input id="correo" name="correo" type="email" class="form-control" autocomplete="username" value="{{ old('correo') }}" required autofocus></div>
 <div class="mb-3"><label for="password" class="form-label">Contraseña</label><input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required></div>
 <button type="submit" class="btn btn-primary w-100">Ingresar</button>
</form>
</div></div></div>
@endsection
