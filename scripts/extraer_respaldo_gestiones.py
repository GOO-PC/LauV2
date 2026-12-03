#!/usr/bin/env python3
"""Extrae únicamente las tablas de gestiones y autenticación del ZIP original.
No conecta a MySQL ni modifica el ZIP. Usar en un equipo autorizado.
"""
import argparse
import re
from pathlib import Path
from zipfile import ZipFile

TABLAS = {
    'alcaldias', 'archivos_gestion', 'areasresponsables', 'calles', 'cat_calle',
    'cat_colonia', 'circunscripciones', 'codigospostales', 'colonias', 'coordinadores',
    'gestiones', 'gestiones_historico2024', 'gestionesdos', 'origen', 'subdirecciones',
    'tiposgestion', 'predios', 'lugar', 'zonasusos',
}


def extraer_tablas(contenido, permitidas):
    secciones = list(re.finditer(r'^-- Table structure for table `([^`]+)`\r?$', contenido, re.M))
    if not secciones:
        raise ValueError('El SQL no tiene el formato de mysqldump esperado.')
    # Separar el final común (restablecimiento de variables de la sesión).
    fin = re.search(r'^/\*!40103 SET TIME_ZONE=@OLD_TIME_ZONE \*/;', contenido, re.M)
    if not fin:
        raise ValueError('No se encontró el cierre estándar de mysqldump.')
    partes = [contenido[:secciones[0].start()]]
    encontradas = set()
    for i, coincidencia in enumerate(secciones):
        tabla = coincidencia.group(1).lower()
        if tabla in permitidas:
            limite = secciones[i+1].start() if i+1 < len(secciones) else fin.start()
            partes.append(contenido[coincidencia.start():limite])
            encontradas.add(tabla)
    partes.append(contenido[fin.start():])
    if 'gestiones' in permitidas and 'gestiones' not in encontradas:
        raise ValueError('No se encontraron las gestiones originales.')
    return ''.join(partes), encontradas


def main():
    argumentos = argparse.ArgumentParser(description=__doc__)
    argumentos.add_argument('zip', type=Path, help='Ruta de Laura_Laravel13.zip')
    argumentos.add_argument('--salida', type=Path, default=Path('respaldos_filtrados'))
    opciones = argumentos.parse_args()
    opciones.salida.mkdir(parents=True, exist_ok=True)
    with ZipFile(opciones.zip) as archivo:
        for original, destino, permitidas in [
            ('laura_circunscripciones.sql','gestiones_origen.sql',TABLAS),
            ('laura.sql','usuarios_origen.sql',{'usuarios','cargos','sistemas'}),
        ]:
            candidatos = [n for n in archivo.namelist() if n.endswith('/storage/app/private/setup/'+original)]
            if len(candidatos) != 1:
                raise ValueError(f'No se identificó un único respaldo: {original}')
            contenido = archivo.read(candidatos[0]).decode('utf-8-sig')
            sql, tablas = extraer_tablas(contenido, permitidas)
            ruta = opciones.salida / destino
            with ruta.open('x', encoding='utf-8', newline='\n') as salida:
                salida.write(sql)
            print(f'{ruta}: {len(tablas)} tablas. Contiene datos privados; no compartir.')


if __name__ == '__main__':
    main()
