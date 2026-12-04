<?php
return [
    'base_usuarios' => env('LAURA_DB_USUARIOS', 'laura'),
    'admin' => [
        'email' => env('LAURA_ADMIN_EMAIL', 'admin@empresa.com'),
        'password' => env('LAURA_ADMIN_PASSWORD'),
    ],
    'catalogos' => [
        'colonias' => ['tabla'=>'colonias','pk'=>'id_colonia','nombre'=>'nombre','columnas'=>['id_colonia','nombre','id_alcaldia','activo']],
        'calles' => ['tabla'=>'calles','pk'=>'id_calle','nombre'=>'nombre','columnas'=>['id_calle','nombre','id_alcaldia','activo']],
        'codigos-postales' => ['tabla'=>'codigos_postales','pk'=>'codigo_postal','nombre'=>'codigo_postal','columnas'=>['codigo_postal']],
        'secciones' => ['tabla'=>'secciones','pk'=>'ID_Seccion','nombre'=>'Seccion','columnas'=>['ID_Seccion','Seccion','Activo','Estatus']],
        'tipos-gestion' => ['tabla'=>'tiposgestion','pk'=>'ID_TipoGestion','nombre'=>'TipoGestion','columnas'=>['ID_TipoGestion','TipoGestion','Estatus']],
        'areas-responsables' => ['tabla'=>'areasresponsables','pk'=>'ID_AreaResponsable','nombre'=>'AreaResponsable','columnas'=>['ID_AreaResponsable','AreaResponsable','Estatus']],
        'subdirecciones' => ['tabla'=>'subdirecciones','pk'=>'ID_Subdireccion','nombre'=>'Subdireccion','columnas'=>['ID_Subdireccion','Subdireccion','Estatus']],
    ],
];
