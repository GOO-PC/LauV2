<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SembradorAdministrador extends Seeder
{
    public function run(): void
    {
        $correo = mb_strtoupper(trim((string) config('laura.admin.email')), 'UTF-8');
        $contrasena = (string) config('laura.admin.password');

        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('LAURA_ADMIN_EMAIL debe contener un correo válido.');
        }

        if ($contrasena === '') {
            throw new RuntimeException('Define LAURA_ADMIN_PASSWORD antes de crear el administrador.');
        }

        $esquema = Schema::connection('usuarios');

        if (! $esquema->hasTable('usuarios')) {
            throw new RuntimeException('No existe la tabla Usuarios en la conexión usuarios.');
        }

        $columnas = collect($esquema->getColumns('usuarios'))->keyBy('name');
        $camposRequeridos = ['Correo', 'Contrasena', 'ID_Sistema', 'ID_Cargo'];
        $columnasFaltantes = array_values(array_diff($camposRequeridos, $columnas->keys()->all()));

        if ($columnasFaltantes !== []) {
            throw new RuntimeException(
                'La tabla Usuarios no tiene las columnas requeridas: '.implode(', ', $columnasFaltantes)
            );
        }

        $conexion = DB::connection('usuarios');
        $permisos = ['ID_Sistema' => 3, 'ID_Cargo' => 4];

        $conexion->transaction(function () use ($conexion, $columnas, $correo, $contrasena, $permisos): void {
            $usuario = $conexion->table('usuarios')->where('Correo', $correo)->first();

            if ($usuario !== null) {
                $conexion->table('usuarios')->where('Correo', $correo)->update($permisos);
                $this->command?->info("Se actualizaron los privilegios de {$correo}; su contraseña se conservó.");

                return;
            }

            $atributos = [
                'Nombre' => 'Administrador',
                'ApellidoP' => '',
                'ApellidoM' => '',
                'Correo' => $correo,
                'Contrasena' => Hash::make($contrasena),
            ] + $permisos + ['Estatus' => 1];
            $atributos = array_intersect_key($atributos, $columnas->all());

            $valoresFaltantes = collect($columnas)
                ->filter(fn (array $columna): bool => ! $columna['nullable']
                    && $columna['default'] === null
                    && ! $columna['auto_increment'])
                ->pluck('name')
                ->diff(array_keys($atributos))
                ->values()
                ->all();

            if ($valoresFaltantes !== []) {
                throw new RuntimeException(
                    'La tabla Usuarios requiere valores adicionales para: '.implode(', ', $valoresFaltantes)
                );
            }

            $conexion->table('usuarios')->insert($atributos);
            $this->command?->info("Se creó el administrador {$correo} con acceso al módulo de gestiones.");
        });
    }
}
