<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use XBase\TableReader;
use Illuminate\Support\Facades\DB;

class BajasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $basePath = public_path('vsiaf/dbfs');
        $fileName = 'ACTUAL.DBF';

        // Normalizamos: buscamos el archivo sin importar mayúsculas/minúsculas
        $files = scandir($basePath);
        $targetFile = null;

        foreach ($files as $file) {
            if (strcasecmp($file, $fileName) === 0) {
                $targetFile = $file;
                break;
            }
        }

        if (!$targetFile) {
            throw new Exception("No se encontró el archivo DBF (ACTUAL.DBF) en $basePath");
        }

        $actuales = new TableReader($basePath . DIRECTORY_SEPARATOR . $targetFile, [
            'encoding' => 'cp1252'
        ]);

        $codigos = [];

        // Recorremos la tabla actual.dbf y guardamos los códigos
        while ($actual = $actuales->nextRecord()) {
            $codigo = $actual->get('codigo');
            if ($codigo) {
                $codigos[] = $codigo;
            }
        }

        // Eliminamos de la BD todos los registros que NO estén en actual.dbf
        if (!empty($codigos)) {
            DB::table('actual')
                ->whereNotIn('codigo', $codigos)
                ->delete();
        }
    }
    public function unidades(){
        $basePath = public_path('vsiaf/dbfs');
        $fileName = 'ACTUAL.DBF';

        // Normalizamos: buscamos el archivo sin importar mayúsculas/minúsculas
        $files = scandir($basePath);
        $targetFile = null;

        foreach ($files as $file) {
            if (strcasecmp($file, $fileName) === 0) {
                $targetFile = $file;
                break;
            }
        }

        if (!$targetFile) {
            throw new Exception("No se encontró el archivo DBF (ACTUAL.DBF) en $basePath");
        }

        $actuales = new TableReader($basePath . DIRECTORY_SEPARATOR . $targetFile, [
            'encoding' => 'cp1252'
        ]);

        $codigos = [];

        // Recorremos la tabla actual.dbf y guardamos los códigos
        while ($actual = $actuales->nextRecord()) {
            $codigo = $actual->get('codigo');
           DB::table('actual')->where('codigo',$codigo)->update(['unidad'=>$actual->get('unidad')]);
        }
    }
}
