<?php
return [
    'base_usuarios' => env('LAURA_DB_USUARIOS', 'laura'),
    'admin' => [
        'email' => env('LAURA_ADMIN_EMAIL', 'admin@empresa.com'),
        'password' => env('LAURA_ADMIN_PASSWORD'),
    ],
    'catalogos' => [
        'colonias' => ['tabla'=>'cat_colonia','pk'=>'idcolonia','nombre'=>'nombre','columnas'=>['idcolonia','nombre','codigo_postal','Circunscripcion']],
        'tipos-gestion' => ['tabla'=>'tiposgestion','pk'=>'ID_TipoGestion','nombre'=>'TipoGestion','columnas'=>['ID_TipoGestion','TipoGestion','Estatus']],
        'areas-responsables' => ['tabla'=>'areasresponsables','pk'=>'ID_AreaResponsable','nombre'=>'AreaResponsable','columnas'=>['ID_AreaResponsable','AreaResponsable','Estatus']],
        'subdirecciones' => ['tabla'=>'subdirecciones','pk'=>'ID_Subdireccion','nombre'=>'Subdireccion','columnas'=>['ID_Subdireccion','Subdireccion','Estatus']],
    ],
];
