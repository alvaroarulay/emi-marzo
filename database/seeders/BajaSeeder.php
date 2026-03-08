<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Bajas;
use XBase\TableReader;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BajaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
         $bajas = $this->bajas();

        // Helper para mapear datos
        $mapearDatos = function ($datos) {
            $map = [];
            foreach ($datos as $dato) {
                    $map[$dato->codigo] = [
                        'entidad'   => $dato->entidad,
                        'unidad'    => $dato->unidad,
                        'codigo'    => $dato->codigo,
                        'codbaja'   => $dato->codbaja,
                        'codcont'   => $dato->codcont,
                        'codaux'    => $dato->codaux,
                        'codofic'   => $dato->codofic,
                        'codresp'   => $dato->codresp,
                        'costo'     => $dato->costo,
                        'depacu'    => $dato->depacu_ant,
                        'descrip'   => $this->limpiarTexto($dato->descrip),
                        'd_baja'    => $dato->d_baja,
                        'dia'       => $dato->dia,
                        'm_baja'    => $dato->m_baja,
                        'mes'       => $dato->mes,
                        'a_baja'    => $dato->a_baja,
                        'ano'       => $dato->año,
                        'b_rev'     => $dato->b_rev,
                        'vidautil'  => $dato->vidautil,
                        'resolucion'=> $dato->resolucion,
                        'motivo'    => $dato->motivo,
                        'depacu'    => $dato->depacu,
                        'actua'     => $dato->actua,
                        'depgestion'=> $dato->depgestion,
                        'cosbajini' => $dato->cosbajini,
                        'cosdaini'  => $dato->cosdaini,
                        'cosactbaj' => $dato->cosactbaj,
                        'usuar'     => $dato->usuar,
                        'feult'   => Carbon::parse($dato->created_at)->format('Ymd')                        
                    ];
                }
                return $map;
            };

        // Caso: DBF → BD
        if ($bajas['bajassaaf'] < $bajas['bajasvsiaf']) {
            $datosMap = $mapearDatos(Bajas::all());
            $table    = $this->ruta('bajas.DBF');
            $delete_actuales = [];
            while ($record = $table->nextRecord()) {
                $key = $record->get('codigo');
                $delete_actuales[] = $key;
                if (!isset($datosMap[$key])) {
                    DB::table('bajas')->insert([
                        'entidad'   => $record->get('entidad'),
                        'unidad'    => $record->get('unidad'),
                        'codigo'    => $record->get('codigo'),
                        'codbaja'   => $record->get('codbaja'),
                        'codcont'   => $record->get('codcont'),
                        'codaux'    => $record->get('codaux'),
                        'codofic'   => $record->get('codofic'),
                        'codresp'   => $record->get('codresp'),
                        'costo'     => $record->get('costo'),
                        'depacu'    => $record->get('depacu_ant'),
                        'descrip'   => $record->get('descrip'),
                        'd_baja'    => $record->get('d_baja'),
                        'dia'       => $record->get('dia'),
                        'm_baja'    => $record->get('m_baja'),
                        'mes'       => $record->get('mes'),
                        'a_baja'    => $record->get('a_baja'),
                        'año'       => $record->get('ano'),
                        'b_rev'     => $record->get('b_rev'),
                        'vidautil'  => $record->get('vidautil'),
                        'resolucion'=> $record->get('resolucion'),
                        'motivo'    => $record->get('motivo'),
                        'depacu'    => $record->get('depacu'),
                        'actua'     => $record->get('actua'),
                        'depgestion'=> $record->get('depgestion'),
                        'cosbajini' => $record->get('cosbajini'),
                        'cosdaini'  => $record->get('cosdaini'),
                        'cosactbaj' => $record->get('cosactbaj'),
                        'usuar'     => $record->get('usuar'),
                        'feult'     => $record->get('feult'),
                        'created_at'=> now(),
                        'updated_at'=> now()  
                    ]);
                }
            }
            $table->close();
            return true;
        }
        return false;
    }
     protected function ruta($fileName) {
        $basePath = public_path('vsiaf/dbfs');

        $files = scandir($basePath);
        $targetFile = null;

        foreach ($files as $file) {
            if (strcasecmp($file, $fileName) === 0) {
                $targetFile = $file;
                break;
            }
        }

        if (!$targetFile) {
            throw new Exception("No se encontró el archivo DBF $fileName en $basePath");
        }

        $ruta = new TableReader($basePath . DIRECTORY_SEPARATOR . $targetFile, [
            'encoding' => 'cp1252'
        ]);

        return $ruta;
    }
     protected function bajas(){
        $bajassaaf = Bajas::count();
        $bajasvsiaf = 0;
        $table = $this->ruta('BAJAS.DBF');
        while ($record = $table->nextRecord()) {
            $bajasvsiaf++;
        }
        $table->close();
        return ['bajassaaf'=>$bajassaaf, 'bajasvsiaf'=>$bajasvsiaf];
    }
    private function limpiarTexto($texto)
    {
        $replace = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'ñ' => 'n', 'Ñ' => 'N','*' => 'x',
        ];
        return strtr($texto, $replace);
    }
}