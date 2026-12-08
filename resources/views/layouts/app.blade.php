<!doctype html>
<html lang="es">
<head>
 <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
 <meta name="csrf-token" content="{{ csrf_token() }}">
 <meta name="theme-color" content="#4e73df">
 <meta name="mobile-web-app-capable" content="yes">
 <meta name="apple-mobile-web-app-capable" content="yes">
 <meta name="apple-mobile-web-app-title" content="Laura">
 <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
 <link rel="icon" type="image/png" href="{{ asset('icons/laura-icon-192-v2.png') }}">
 <link rel="apple-touch-icon" href="{{ asset('icons/laura-icon-192-v2.png') }}">
 <title>@yield('title','Laura') · {{ config('app.name') }}</title>
 <link rel="stylesheet" href="{{ asset('laura/css/bootstrap.min.css') }}">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
 <link href="{{ asset('laura/css/laura-modern.css') }}?v=2" rel="stylesheet">
 @stack('styles')
</head>
<body>
<div class="app-shell">
 @auth
 <aside class="app-sidebar" id="app-sidebar" aria-label="Navegación principal">
  <button class="sidebar-close" type="button" aria-label="Cerrar menú lateral" data-sidebar-close>&times;</button>
  <div class="brand"><span class="brand-mark">L</span><div>{{ config('app.name') }}<small>Sistema de gestiones</small></div></div>
  <div class="side-label">GESTIONES</div>
  <a class="side-link {{ request()->routeIs('home')?'active':'' }}" href="{{ route('home') }}"><i class="bi bi-speedometer2"></i> Panel de gestiones</a>
  <a class="side-link {{ request()->routeIs('gestiones.indice','gestiones.detalle')?'active':'' }}" href="{{ route('gestiones.indice') }}"><i class="bi bi-list-check"></i> Todas las gestiones</a>
  <a class="side-link {{ request()->routeIs('gestiones.nueva')?'active':'' }}" href="{{ route('gestiones.nueva') }}"><i class="bi bi-plus-circle"></i> Nueva gestión</a>
  @if(auth()->user()->administraCatalogos('circunscripciones'))
  <a class="side-link {{ request()->routeIs('gestiones.archivos')?'active':'' }}" href="{{ route('gestiones.archivos') }}"><i class="bi bi-archive"></i> Archivo anual</a>
  <div class="side-label">CATÁLOGOS</div>
  @foreach(['colonias'=>'Colonias','calles'=>'Calles','codigos-postales'=>'Códigos postales','secciones'=>'Secciones','tipos-gestion'=>'Tipos de gestión','areas-responsables'=>'Áreas responsables','subdirecciones'=>'Subdirecciones'] as $clave=>$nombre)
  <a class="side-link {{ request()->route('recurso')===$clave?'active':'' }}" href="{{ route('catalogos.indice',$clave) }}"><i class="bi bi-card-list"></i> {{ $nombre }}</a>
  @endforeach
  @endif
 </aside>
 <button class="sidebar-backdrop" type="button" aria-label="Cerrar menú lateral" tabindex="-1" data-sidebar-close hidden></button>
 @endauth
 <div class="app-main">
  @auth
  <header class="app-topbar"><div class="topbar-heading"><button class="sidebar-toggle" type="button" aria-controls="app-sidebar" aria-expanded="true" aria-label="Ocultar menú lateral"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button><span>@yield('section','Panel de control')</span></div>
   <div class="account"><small class="muted">Usuario #{{ auth()->id() }}</small><form action="{{ route('logout') }}" method="POST">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-box-arrow-right"></i> Salir</button></form></div>
  </header>
  @endauth
  <main class="app-content">
   @if(session('exito'))<div class="alert alert-success" role="status">{{ session('exito') }}</div>@endif
   @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Revisa la información.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
   @yield('content')
  </main>
 </div>
</div>
<script src="{{ asset('laura/js/bootstrap.bundle.min.js') }}"></script>
 <script src="{{ asset('laura/js/sidebar.js') }}?v=1"></script>
<script>
 if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
   navigator.serviceWorker.register('{{ asset('sw.js') }}').catch((error) => {
    console.error('No se pudo registrar el service worker de Laura:', error);
   });
  });
 }
</script>
@stack('scripts')
</body>
</html>
