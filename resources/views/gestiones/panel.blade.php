@extends('layouts.app')
@section('title','Gestiones')
@section('section','Panel · Gestiones')
@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
 <div><h1 class="h3 mb-1">Resumen de gestiones</h1><p class="muted mb-0">Indicadores de la tabla operativa. Los años archivados se consultan por separado.</p></div>
 <form method="GET" class="d-flex flex-wrap gap-2 align-items-end"><div><label class="form-label small" for="desde">Desde</label><input class="form-control" type="date" id="desde" name="desde" value="{{ $fechaDesde }}"></div><div><label class="form-label small" for="hasta">Hasta</label><input class="form-control" type="date" id="hasta" name="hasta" value="{{ $fechaHasta }}"></div><button class="btn btn-primary" type="submit">Filtrar</button></form>
</div>
<div class="row g-3 mb-4">
 <div class="col-sm-6 col-xl-4"><div class="kpi"><div><small>Total de gestiones</small><strong>{{ number_format($total) }}</strong></div><i class="bi bi-list-check fs-2"></i></div></div>
 @foreach($origenes as $origen)
 <div class="col-sm-6 col-xl-4"><div class="kpi"><div><small>Año {{ $origen->fuente ?? 'sin fecha' }}</small><strong>{{ number_format($origen->cantidad) }}</strong></div><i class="bi bi-archive fs-2"></i></div></div>
 @endforeach
</div>
<div class="row g-3 mb-4">
 <div class="col-lg-6"><div class="panel-card p-4"><h2 class="h5">Estado de las gestiones (códigos originales)</h2><p class="muted small">No se asignan etiquetas no confirmadas.</p><div class="chart-wrap"><canvas id="estadoChart" aria-label="Gestiones por estado"></canvas></div></div></div>
 <div class="col-lg-6"><div class="panel-card p-4"><h2 class="h5">Tendencia mensual</h2><p class="muted small">Conteo de gestiones registradas por periodo.</p><div class="chart-wrap"><canvas id="mesChart" aria-label="Gestiones mensuales"></canvas></div></div></div>
 <div class="col-lg-12"><div class="panel-card p-4"><h2 class="h5">Distribución por área responsable</h2><div class="chart-wrap"><canvas id="areaChart" aria-label="Distribución por áreas"></canvas></div></div></div>
</div>
@if(auth()->user()->ID_Cargo > 3)
<div class="panel-card p-4 mb-4"><h2 class="h5">Mapa de calor: capturas con coordenadas</h2><p class="muted small">Ubicaciones agregadas y redondeadas a 2 decimales; sólo celdas con 3 o más registros. No se muestran ubicaciones individuales.</p>
 @if(count($calor)>0)<div id="mapaCalor" style="height:390px;border-radius:12px"></div>
 @else <p class="muted mb-0">Sin concentraciones suficientes para visualizar un mapa, o falta calidad de coordenadas.</p>@endif
</div>
@endif
@endsection
@push('styles')
@if(count($calor)>0)<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endif
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
 const estados=@json($estados->pluck('cantidad'));
 const estadoIds=@json($estados->pluck('estatus'));
 const meses=@json($meses->pluck('periodo'));
 const totalesMes=@json($meses->pluck('cantidad'));
 const areas=@json($areas->pluck('area_responsable_id'));
 const totalesArea=@json($areas->pluck('cantidad'));
 new Chart(document.getElementById('estadoChart'),{type:'doughnut',data:{labels:estadoIds.map(e=>'Estado '+e),datasets:[{data:estados,backgroundColor:['#4e73df','#36b9cc','#f6c23e','#1cc88a','#e74a3b']}]},options:{responsive:true,maintainAspectRatio:false}});
 new Chart(document.getElementById('mesChart'),{type:'line',data:{labels:meses,datasets:[{label:'Gestiones',data:totalesMes,borderColor:'#4e73df',fill:true,backgroundColor:'rgba(78,115,223,.12)',tension:.28}]},options:{responsive:true,maintainAspectRatio:false}});
 new Chart(document.getElementById('areaChart'),{type:'bar',data:{labels:areas.map(e=>'Área '+(e??'Sin asignar')),datasets:[{label:'Total',data:totalesArea,backgroundColor:'#4e73df'}]},options:{responsive:true,maintainAspectRatio:false,indexAxis:'y'}});
</script>
@if(count($calor)>0)
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
<script>
 const puntos=@json($calor);const map=L.map('mapaCalor').setView([19.43,-99.17],11);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap contributors'}).addTo(map);
 L.heatLayer(puntos.map(p=>[Number(p.lat),Number(p.lon),Number(p.cantidad)]),{radius:22,blur:16,maxZoom:13}).addTo(map);
 const b=L.latLngBounds(puntos.map(p=>[Number(p.lat),Number(p.lon)]));if(b.isValid()){map.fitBounds(b.pad(.2));}
</script>
@endif
@endpush
