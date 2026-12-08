@extends('layouts.app')
@section('title','Iniciar sesión')
@push('styles')
<style>
 .login-install-tools{position:fixed;top:calc(env(safe-area-inset-top,0px) + 1rem);right:calc(env(safe-area-inset-right,0px) + 1rem);z-index:1060;text-align:right}
 .login-install-feedback{max-width:min(320px,calc(100vw - 2rem))}
 @media(max-width:575px){.login-wrap{padding-top:4.5rem}}
</style>
@endpush
@section('content')
<div class="login-install-tools">
 <button class="btn btn-outline-primary shadow-sm" id="install-app" type="button" aria-controls="install-feedback">
  <i class="bi bi-download" aria-hidden="true"></i> Instalar aplicación
 </button>
 <p class="alert alert-info small py-2 px-3 mt-2 login-install-feedback" id="install-feedback" role="status" aria-live="polite" hidden></p>
</div>
<div class="login-wrap"><div class="card panel-card shadow-sm"><div class="card-body p-4 p-md-5">
<div class="text-center mb-4"><div class="brand-mark d-inline-flex mb-3">L</div><h1 class="h4">{{ config('app.name') }}</h1><p class="muted">Acceso al sistema de gestiones</p></div>
<form method="POST" action="{{ route('login.store') }}">@csrf
 <div class="mb-3"><label for="correo" class="form-label">Correo institucional</label><input id="correo" name="correo" type="email" class="form-control" autocomplete="username" value="{{ old('correo') }}" required autofocus></div>
 <div class="mb-3"><label for="password" class="form-label">Contraseña</label><div class="input-group"><input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required><button class="btn btn-outline-secondary" id="toggle-password" type="button" aria-controls="password" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button></div></div>
 <button type="submit" class="btn btn-primary w-100">Ingresar</button>
</form>
</div></div></div>
@endsection
@push('scripts')
<script>
const passwordInput = document.getElementById('password');
const togglePasswordButton = document.getElementById('toggle-password');
togglePasswordButton.addEventListener('click', () => {
 const isVisible = passwordInput.type === 'text';
 passwordInput.type = isVisible ? 'password' : 'text';
 togglePasswordButton.textContent = isVisible ? 'Mostrar' : 'Ocultar';
 togglePasswordButton.setAttribute('aria-label', isVisible ? 'Mostrar contraseña' : 'Ocultar contraseña');
 togglePasswordButton.setAttribute('aria-pressed', String(!isVisible));
});

const installButton = document.getElementById('install-app');
const installFeedback = document.getElementById('install-feedback');
let deferredInstallPrompt = null;
const showInstallFeedback = (message) => {
 installFeedback.textContent = message;
 installFeedback.hidden = false;
};
const isInstalled = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

if (isInstalled()) {
 installButton.hidden = true;
}

window.addEventListener('beforeinstallprompt', (event) => {
 event.preventDefault();
 deferredInstallPrompt = event;
 installButton.hidden = false;
});

window.addEventListener('appinstalled', () => {
 deferredInstallPrompt = null;
 installButton.hidden = true;
 showInstallFeedback('Laura se instaló correctamente.');
});

installButton.addEventListener('click', async () => {
 if (deferredInstallPrompt) {
  const prompt = deferredInstallPrompt;
  deferredInstallPrompt = null;

  try {
   await prompt.prompt();
   const { outcome } = await prompt.userChoice;
   showInstallFeedback(outcome === 'accepted' ? 'Instalación aceptada. Busca Laura en la pantalla de inicio.' : 'Instalación cancelada.');
  } catch (error) {
   console.error('No se pudo iniciar la instalación de Laura:', error);
   showInstallFeedback('No se pudo iniciar la instalación. Inténtalo de nuevo desde Chrome.');
  }

  return;
 }

 const isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
 showInstallFeedback(isIOS
  ? 'En Safari, toca Compartir y elige “Agregar a pantalla de inicio”.'
  : 'Si no aparece la instalación automática, abre el menú de Chrome (⋮) y elige “Instalar aplicación” o “Agregar a pantalla principal”.');
});
</script>
@endpush
