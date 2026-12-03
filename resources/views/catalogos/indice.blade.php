@extends('layouts.app')
@section('title',ucfirst(str_replace('-',' ',$recurso)))
@section('section','Catálogos de gestiones')
@section('content')
<h1 class="h3 mb-3">{{ ucfirst(str_replace('-',' ',$recurso)) }}</h1>
<div class="panel-card p-4">
<form method="GET" class="d-flex gap-2 mb-3"><input class="form-control" aria-label="Buscar" placeholder="Buscar por nombre" name="buscar" value="{{ $busqueda }}"><button class="btn btn-primary">Buscar</button></form>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr>@foreach($columnas as $campo)<th>{{ str_replace('_',' ',$campo) }}</th>@endforeach</tr></thead><tbody>
@forelse($filas as $fila)<tr>@foreach($columnas as $campo)<td>{{ $fila->$campo ?? '—' }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($columnas) }}" class="muted">Sin registros.</td></tr>@endforelse
</tbody></table></div>{{ $filas->links() }}
</div>
@endsection
