<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class ProveedorBaseDatosLaura extends ServiceProvider
{
    public function register(): void
    {
        $mysql = config('database.connections.mysql');
        if (is_array($mysql)) {
            config(['database.connections.usuarios'=>array_merge($mysql,['url'=>null,'database'=>config('laura.base_usuarios')])]);
        }
    }
}
