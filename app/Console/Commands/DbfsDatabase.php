<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\Auxiliares;
use App\Models\Oficinas;
use App\Models\Responsables;
use App\Models\Actual;
use App\Models\Bajas;
use App\Models\Asignaciones;
use App\Models\actaAsignacion;
use Carbon\Carbon;
use XBase\TableReader;
use XBase\TableEditor;

class DbfsDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'database:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backup de base de datos Vsiaf';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $ruta = '/var/www/html/emi/public/vsiaf/dbfs/';
            exec("sudo chmod -R 0777 $ruta");
                $this->update_auxiliares();
                $this->update_oficinas();
                $this->update_responsables();
                $this->update_bajas();
                $this->update_activos();
                $this->update_transferencias();
            exec("sudo chown -R vsiaf2:vsiaf2 $ruta");
            exec("sudo chmod -R 0777 $ruta"); 
            return Command::SUCCESS;
        } catch (Exception $e) {

           return Comand::ERROR;
            // return response()->json(['message' => 'Excepción capturada: '.$e->getMessage()]);
        }
    }
     protected function auxiliares(){
        $auxsaaf = Auxiliares::count();
        $auxvsiaf = 0;
        $table = $this->ruta('AUXILIAR.DBF');
        while ($record = $table->nextRecord()) {
            $auxvsiaf++;
        }
        $table->close();
        return ['auxsaaf'=>$auxsaaf, 'auxvsiaf'=>$auxvsiaf];
    }
     protected function oficinas(){
        $oficsaaf = Oficinas::count();
        $oficvsiaf = 0;
        $table = $this->ruta('OFICINA.DBF');
        while ($record = $table->nextRecord()) {
            $oficvsiaf++;
        }
        $table->close();
        return ['oficsaaf'=>$oficsaaf, 'oficvsiaf'=>$oficvsiaf];
    }
     protected function responsables(){
        $respsaaf = Responsables::count();
        $respvsiaf = 0;
        $table = $this->ruta('resp.DBF');
        while ($record = $table->nextRecord()) {
            $respvsiaf++;
        }
        $table->close();
        return ['respsaaf'=>$respsaaf, 'respvsiaf'=>$respvsiaf];
    }
     protected function activos(){
        $actualessaaf = Actual::count();
        $actualesvsiaf = 0;
        $table = $this->ruta('actual.DBF');
        while ($record = $table->nextRecord()) {
            $actualesvsiaf++;
        }
        $table->close();
        return ['actualessaaf'=>$actualessaaf, 'actualesvsiaf'=>$actualesvsiaf];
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
     protected function transferencias(){
        $transfsaaf = Asignaciones::where('descripcion', '=', 1)->count();
        $transvsiaf = 0;
        $table = $this->ruta('trasfe.DBF');
        while ($record = $table->nextRecord()) {
            $transvsiaf++;
        }
        $table->close();
        return ['transsaaf'=>$transfsaaf, 'transvsiaf'=>$transvsiaf];
    }
    protected function update_auxiliares()
    {
        $auxiliares = $this->auxiliares();

        // Helper para mapear datos
        $mapearDatos = function ($datos) {
            $map = [];
            foreach ($datos as $dato) {
                $map[$dato->unidad . '|' . $dato->codaux . '|' . $dato->codcont] = [
                    'entidad' => $dato->entidad,
                    'unidad'  => $dato->unidad,
                    'codcont' => $dato->codcont,
                    'codaux'  => $dato->codaux,
                    'nomaux'  => $this->limpiarTexto($dato->nomaux),
                    'feult'   => Carbon::parse($dato->created_at)->format('Ymd'),
                ];
            }
            return $map;
        };

        // Caso: DBF → BD
        if ($auxiliares['auxsaaf'] < $auxiliares['auxvsiaf']) {
            $datosMap = $mapearDatos(Auxiliares::all());
            $table    = $this->ruta('AUXILIAR.DBF');

            while ($record = $table->nextRecord()) {
                $key = $record->get('unidad') . '|' . $record->get('codaux') . '|' . $record->get('codcont');
                if (!isset($datosMap[$key])) {
                    DB::table('auxiliar')->insert([
                        'entidad'    => $record->get('entidad'),
                        'unidad'     => $record->get('unidad'),
                        'codcont'    => $record->get('codcont'),
                        'codaux'     => $record->get('codaux'),
                        'nomaux'     => $record->get('nomaux'),
                        'usuar'      => $record->get('usuar'),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $table->close();
            return true;
        }

        // Caso: BD → DBF
        if ($auxiliares['auxsaaf'] > $auxiliares['auxvsiaf']) {
            try {
                $datos = Auxiliares::all();
                if ($datos->isEmpty()) {
                    return false;
                }

                $datosMap   = $mapearDatos($datos);
                $procesados = [];
                $table      = $this->ruta_update('AUXILIAR.DBF');

                while ($record = $table->nextRecord()) {
                    $key = $record->get('unidad') . '|' . $record->get('codaux') . '|' . $record->get('codcont');
                    if (isset($datosMap[$key])) {
                        $dato = $datosMap[$key];
                        $record->set('nomaux', $dato['nomaux']);
                        $record->set('feult', $dato['feult']);
                        $table->writeRecord();
                        $procesados[$key] = true;
                    }
                }

                // Insertar los que no estaban
                foreach ($datosMap as $key => $dato) {
                    if (!isset($procesados[$key])) {
                        $newRecord = $table->appendRecord();
                        foreach ($dato as $campo => $valor) {
                            $newRecord->set($campo, $valor);
                        }
                        $newRecord->set('usuar', auth()->user()->username);
                        $table->writeRecord();
                    }
                }

                $table->save()->close();
                Auxiliares::where('estadodbf', 1)->update(['estadodbf' => 0]);

                return true;
            } catch (Exception $e) {
                return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
            }
        }
        if($auxiliares['auxsaaf'] == $auxiliares['auxvsiaf']){
               try {
                $datos = Auxiliares::where('estadodbf', 1)->get();
                if ($datos->isEmpty()) {
                    return false;
                }
                $datosMap   = $mapearDatos($datos);
                $table      = $this->ruta_update('auxiliar.DBF');
                while ($record = $table->nextRecord()) {
                    $key = $record->get('unidad') . '|' . $record->get('codaux').'|'.$record->get('codcont');
                    if (isset($datosMap[$key])) {
                        $dato = $datosMap[$key];
                        $record->set('unidad', $dato['unidad']);
                        $record->set('nomaux', $dato['nomaux']);
                        $record->set('feult', $dato['feult']);
                        $table->writeRecord();
                    }
                }
                $table->save()->close();
                Auxiliares::where('estadodbf', 1)->update(['estadodbf' => 0]);
                return true;
            } catch (Exception $e) {
                return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
            }            
        }

        return false;
    }
    protected function update_oficinas()
    {
        $oficinas = $this->oficinas();

        // Helper para mapear datos
        $mapearDatos = function ($datos) {
            $map = [];
            foreach ($datos as $dato) {
                    $map[$dato->unidad . '|' . $dato->codofic] = [
                        'entidad' => $dato->entidad,
                        'unidad'  => $dato->unidad,
                        'codofic' => $dato->codofic,
                        'nomofic'  => $this->limpiarTexto($dato->nomofic),
                        'feult'   => Carbon::parse($dato->created_at)->format('Ymd'),
                        'api_estado' => $dato->api_estado,
                    ];
                }
                return $map;
            };

        // Caso: DBF → BD
        if ($oficinas['oficsaaf'] < $oficinas['oficvsiaf']) {
            $datosMap = $mapearDatos(Oficinas::all());
            $table    = $this->ruta('OFICINA.DBF');

            while ($record = $table->nextRecord()) {
                $key = $record->get('unidad') . '|' . $record->get('codofic');
                if (!isset($datosMap[$key])) {
                    DB::table('oficina')->insert([
                        'entidad'    => $record->get('entidad'),
                        'unidad'     => $record->get('unidad'),
                        'codofic'    => $record->get('codofic'),
                        'nomofic'    => $record->get('nomofic'),
                        'usuar'      => $record->get('usuar'),
                        'feult'      => $this->limpiarCampo($record->get('feult')),
                        'api_estado' => $record->get('api_estado'),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $table->close();
            return true;
        }

        // Caso: BD → DBF
        if ($oficinas['oficsaaf'] > $oficinas['oficvsiaf']) {
            try {
                $datos = Oficinas::all();
                if ($datos->isEmpty()) {
                    return false;
                }

                $datosMap   = $mapearDatos($datos);
                $procesados = [];
                $table      = $this->ruta_update('oficina.DBF');

                while ($record = $table->nextRecord()) {
                    $key = $record->get('unidad') . '|' . $record->get('codofic');
                    if (isset($datosMap[$key])) {
                        $dato = $datosMap[$key];
                        $record->set('unidad', $dato['unidad']);
                        $record->set('nomofic', $dato['nomofic']);
                       /* $record->set('feult', $dato['feult']);*/
                        $record->set('api_estado', $dato['api_estado']);
                        $table->writeRecord();
                        $procesados[$key] = true;
                    }
                }

                // Insertar los que no estaban
                foreach ($datosMap as $key => $dato) {
                    if (!isset($procesados[$key])) {
                        $newRecord = $table->appendRecord();
                        foreach ($dato as $campo => $valor) {
                            $newRecord->set($campo, $valor);
                        }
                        $newRecord->set('usuar', auth()->user()->username);
                        $table->writeRecord();
                    }
                }

                $table->save()->close();
                return true;
            } catch (Exception $e) {
                return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
            }
        }
        if($oficinas['oficsaaf'] == $oficinas['oficvsiaf']){
               try {
                $datos = Oficinas::where('estadodbf', 1)->get();
                if ($datos->isEmpty()) {
                    return false;
                }
                $datosMap   = $mapearDatos($datos);
                $table      = $this->ruta_update('oficina.DBF');
                while ($record = $table->nextRecord()) {
                    $key = $record->get('unidad') . '|' . $record->get('codofic');
                    if (isset($datosMap[$key])) {
                        $dato = $datosMap[$key];
                        $record->set('unidad', $dato['unidad']);
                        $record->set('nomofic', $dato['nomofic']);
                        $record->set('feult', $dato['feult']);
                        $record->set('api_estado', 1);
                        $table->writeRecord();
                    }
                }
                $table->save()->close();
                Oficinas::where('estadodbf', 1)->update(['estadodbf' => 0]);
                return true;
            } catch (Exception $e) {
                return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
            }            
        }
        return false;
    }
    protected function update_responsables(){
        $resp = $this->responsables();

        // Helper para mapear datos
        $mapearDatos = function ($datos) {
            $map = [];
            foreach ($datos as $dato) {
                    $map[$dato->unidad . '|' . $dato->codofic.'|'.$dato->codresp] = [
                        'entidad' => $dato->entidad,
                        'unidad'  => $dato->unidad,
                        'codofic' => $dato->codofic,
                        'codresp' => $dato->codresp,
                        'nomresp'  => $this->limpiarTexto($dato->nomresp),
                        'cargo'  => $this->limpiarTexto($dato->cargo),
                        'ci'  => $dato->ci,
                        'cod_exp' => $dato->cod_exp,
                        'feult'   => Carbon::parse($dato->created_at)->format('Ymd'),
                        'api_estado' => $dato->api_estado,
                    ];
                }
                return $map;
            };

        // Caso: DBF → BD
        if ($resp['respsaaf'] < $resp['respvsiaf']) {
            $datosMap = $mapearDatos(Responsables::all());
            $table    = $this->ruta('resp.DBF');

            while ($record = $table->nextRecord()) {
                $key = $record->get('unidad') . '|' . $record->get('codofic').'|'.$record->get('codresp');
                if (!isset($datosMap[$key])) {
                    DB::table('resp')->insert([
                        'entidad'    => $record->get('entidad'),
                        'unidad'     => $record->get('unidad'),
                        'codofic'    => $record->get('codofic'),
                        'codresp'    => $record->get('codresp'),
                        'nomresp'    => $record->get('nomresp'),
                        'cargo'      => $record->get('cargo'),
                        'ci'         => $record->get('ci'),
                        'cod_exp'    => $record->get('cod_exp'),
                        'usuar'      => $record->get('usuar'),
                        'feult'      => $this->limpiarCampo($record->get('feult')),
                        'api_estado' => $record->get('api_estado'),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $table->close();
            return true;
        }

        // Caso: BD → DBF
        if ($resp['respsaaf'] > $resp['respvsiaf']) {
            try {
                $datos = Responsables::all();
                if ($datos->isEmpty()) {
                    return false;
                }

                $datosMap   = $mapearDatos($datos);
                $procesados = [];
                $table      = $this->ruta_update('resp.DBF');

                while ($record = $table->nextRecord()) {
                    $key = $record->get('unidad') . '|' . $record->get('codofic').'|'.$record->get('codresp');
                    if (isset($datosMap[$key])) {
                        $dato = $datosMap[$key];
                        $record->set('unidad', $dato['unidad']);
                        $record->set('nomresp', $dato['nomresp']);
                        $record->set('cargo', $dato['cargo']);
                        $record->set('ci', $dato['ci']);
                        $record->set('cod_exp', $dato['cod_exp']);
                        $record->set('feult', $dato['feult']);
                        $record->set('api_estado', 1);
                        $table->writeRecord();
                        $procesados[$key] = true;
                    }
                }

                // Insertar los que no estaban
                foreach ($datosMap as $key => $dato) {
                    if (!isset($procesados[$key])) {
                        $newRecord = $table->appendRecord();
                        foreach ($dato as $campo => $valor) {
                            $newRecord->set($campo, $valor);
                        }
                        $newRecord->set('usuar', auth()->user()->username);
                        $table->writeRecord();
                    }
                }

                $table->save()->close();
                return true;
            } catch (Exception $e) {
                return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
            }
        }
        if($resp['respsaaf'] == $resp['respvsiaf']){
               try {
                $datos = Responsables::where('estadodbf', 1)->get();
                if ($datos->isEmpty()) {
                    return false;
                }
                $datosMap   = $mapearDatos($datos);
                $table      = $this->ruta_update('resp.DBF');
                while ($record = $table->nextRecord()) {
                    $key = $record->get('unidad') . '|' . $record->get('codofic').'|'.$record->get('codresp');
                    if (isset($datosMap[$key])) {
                        $dato = $datosMap[$key];
                        $record->set('unidad', $dato['unidad']);
                        $record->set('nomresp', $dato['nomresp']);
                        $record->set('cargo', $dato['cargo']);
                        $record->set('ci', $dato['ci']);
                        $record->set('cod_exp', $dato['cod_exp']);
                        $record->set('feult', $dato['feult']);
                        $record->set('api_estado', 1);
                        $table->writeRecord();
                    }
                }
                $table->save()->close();
                Oficinas::where('estadodbf', 1)->update(['estadodbf' => 0]);
                return true;
            } catch (Exception $e) {
                return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
            }            
        }
        return false;
    }
    protected function update_activos(){
         $actuales = $this->activos();

        // Helper para mapear datos
        $mapearDatos = function ($datos) {
            $map = [];
            foreach ($datos as $dato) {
                    $map[$dato->codigo] = [
                        'entidad'   => $dato->entidad,
                        'unidad'    => $dato->unidad,
                        'codigo'    => $dato->codigo,
                        'codcont'   => $dato->codcont,
                        'codaux'    => $dato->codaux,
                        'vidautil'  => $dato->vidautil,
                        'descrip'   => $this->limpiarTexto($dato->descripcion),
                        'costo'     => $dato->costo,
                        'depacu'    => 0,
                        'mes'       => $dato->mes,
                        'ano'       => $dato->ano,
                        'dia'       => $dato->dia,
                        'codofic'   => $dato->codofic,
                        'codresp'   => $dato->codresp,
                        'codestado' => $dato->codestado,
                        'org_fin'   => $dato->org_fin,
                        'usuar'     => $dato->usuar,
                        'api_estado'=> $dato->api_estado,
                        'codigosec' => $dato->codigosec,
                        'feult'   => Carbon::parse($dato->created_at)->format('Ymd'),
                    ];
                }
                return $map;
            };

        // Caso: DBF → BD
        if ($actuales['actualessaaf'] < $actuales['actualesvsiaf']) {
            $datosMap = $mapearDatos(Actual::all());
            $table    = $this->ruta('actual.DBF');

            while ($record = $table->nextRecord()) {
                $key = $record->get('codigo');
                if (!isset($datosMap[$key])) {
                    DB::table('actual')->insert([
                        'unidad' => $record->get('unidad'),
                        'entidad' => $record->get('entidad'),
                        'codigo' => $record->get('codigo'),
                        'codcont' => $record->get('codcont'),
                        'codaux' => $record->get('codaux'),
                        'vidautil' => $record->get('vidautil'),
                        'descripcion' => $record->get('descrip'),
                        'costo' => $record->get('costo'),
                        'depacu' => $record->get('depacu'),
                        'mes' => $record->get('mes'), 
                        'ano' => $record->get('ano'), 
                        'b_rev' => $record->get('b_rev'),
                        'dia' => $record->get('dia'), 
                        'codofic' => $record->get('codofic'),
                        'codresp' => $record->get('codresp'),
                        'dia_ant' => $record->get('dia_ant'), 
                        'mes_ant' => $record->get('mes_ant'), 
                        'ano_ant' => $record->get('ano_ant'),
                        'vut_ant' => $record->get('vut_ant'),
                        'costo_ant' => $record->get('costo_ant'),
                        'band_ufv' => $record->get('band_ufv'), 
                        'codestado' => $record->get('codestado'),
                        'cod_rube' => $record->get('cod_rube'),
                        'nro_conv' => $record->get('nro_conv'),
                        'org_fin' => $record->get('org_fin'),
                        'usuar' => $record->get('usuar'),
                        'api_estado' => $record->get('api_estado'),
                        'codigosec' => $record->get('codigosec'),
                        'banderas' => $record->get('banderas'),
                        'fec_mod' => $record->get('fec_mod'),
                        'usu_mod' => $record->get('usu_mod'),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $table->close();
            return true;
        }

        // Caso: BD → DBF
        if ($actuales['actualessaaf'] > $actuales['actualesvsiaf']) {
            try {
                $datos = Actual::all();
                if ($datos->isEmpty()) {
                    return false;
                }

                $datosMap   = $mapearDatos($datos);
                $procesados = [];
                $table      = $this->ruta_update('actual.DBF');

                while ($record = $table->nextRecord()) {
                    $key = $record->get('codigo');
                    if (isset($datosMap[$key])) {
                        $dato = $datosMap[$key];
                        $record->set('unidad', $dato['unidad']);
                        $record->set('codcont',$dato['codcont']);
                        $record->set('codaux', $dato['codaux']);
                        $record->set('descrip', $dato['descrip']);
                        $record->set('codestado', $dato['codestado']);
                        $record->set('codigosec', $dato['codigosec']);
                        $record->set('usuar',$dato['usuar']);
                        $table->writeRecord();
                        $procesados[$key] = true;
                    }
                }

                // Insertar los que no estaban
                foreach ($datosMap as $key => $dato) {
                    if (!isset($procesados[$key])) {
                        $newRecord = $table->appendRecord();
                        foreach ($dato as $campo => $valor) {
                            $newRecord->set($campo, $valor);
                        }
                        $newRecord->set('usuar', auth()->user()->username);
                        $table->writeRecord();
                    }
                }

                $table->save()->close();
                return true;
            } catch (Exception $e) {
                return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
            }
        }
         if ($actuales['actualessaaf'] == $actuales['actualesvsiaf']) {
                try {
                    $datos = Actual::where('estadodbf','=',1)->get();
                    if ($datos->isEmpty()) {
                        return false;
                    }

                    $datosMap   = $mapearDatos($datos);
                    $table      = $this->ruta_update('actual.DBF');

                    while ($record = $table->nextRecord()) {
                        $key = $record->get('codigo');
                        if (isset($datosMap[$key])) {
                            $dato = $datosMap[$key];
                            $record->set('unidad', $dato['unidad']);
                            $record->set('codcont',$dato['codcont']);
                            $record->set('codaux', $dato['codaux']);
                            $record->set('descrip', $dato['descrip']);
                            $record->set('codestado', $dato['codestado']);
                            $record->set('codigosec', $dato['codigosec']);
                            $record->set('usuar',$dato['usuar']);
                            $table->writeRecord();
                        }
                    }
                    Actual::where('estadodbf', 1)->update(['estadodbf' => 0]);
                    $table->save()->close();
                    return true;
                    } catch (Exception $e) {
                        return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
                    }
            }
        return false;
    }
    protected function update_bajas(){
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
                        'ano'       => $dato->ano,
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
                        'ano'       => $record->get('ano'),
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
                        'feult'      => $this->limpiarCampo($record->get('feult')),
                        'created_at'=> now(),
                        'updated_at'=> now()  
                    ]);
                }
            }
            $table->close();
            if (!empty($delete_actuales)) {
                DB::table('actual')
                    ->whereIn('codigo', $delete_actuales)
                    ->delete();
            }
            return true;
        }
        return false;
    }
    protected function update_transferencias(){
         $transf = $this->transferencias();

        // Helper para mapear datos
        $mapearDatos = function ($datos) {
            $map = [];
            foreach ($datos as $dato) {
                    $map[$dato->codigo] = [
                        'entidad' => $dato->entidad,
                        'unidad'  => $dato->unidad,
                        'codigo' => $dato->codigo,
                        'codofic' => $dato->codofic,
                        'codresp'  => $dato->codresp,
                        'feult'   => Carbon::parse($dato->created_at)->format('Ymd'),
                        'unidadini' => $dato->unidadini,
                    ];
                }
                return $map;
            };

        // Caso: DBF → BD
        if ($transf['transsaaf'] < $transf['transvsiaf']) {
            $datosMap = $mapearDatos(Asignaciones::all());
            $table    = $this->ruta('trasfe.DBF');

            while ($record = $table->nextRecord()) {
                $key = $record->get('codigo');
                if (!isset($datosMap[$key])) {
                    $id_asig = New actaAsignacion();
                    $id_asig->save();
                    DB::table('asignacion')->insert([
                        'entidad'    => $record->get('entidad'),
                        'unidad'     => $record->get('unidad'),
                        'codigo'     => $record->get('codigo'),
                        'codofic'    => $record->get('codofic'),
                        'codresp'    => $record->get('codresp'),
                        'usuario'    =>'admin',
                        'descripcion'=> 1,
                        'id_asignacion'=>$id_asig->id,
                        'created_at' => $record->get('feult'),
                        'updated_at' => $record->get('feult'),
                    ]);
                }
            }

            $table->close();
            return true;
        }

        // Caso: BD → DBF
        if ($transf['transsaaf'] > $transf['transvsiaf']) {
            try {
                $datos = Asignaciones::all();
                if ($datos->isEmpty()) {
                    return false;
                }

                $datosMap   = $mapearDatos($datos);
                $procesados = [];
                $table      = $this->ruta_update('trasfe.DBF');

                while ($record = $table->nextRecord()) {
                    $key = $record->get('codigo');
                    if (isset($datosMap[$key])) {
                        $procesados[$key] = true;
                    }
                }

                // Insertar los que no estaban
                foreach ($datosMap as $key => $dato) {
                    if (!isset($procesados[$key])) {
                        $newRecord = $table->appendRecord();
                        foreach ($dato as $campo => $valor) {
                            $newRecord->set($campo, $valor);
                        }
                        $newRecord->set('usuar', auth()->user()->username);
                        $table->writeRecord();
                    }
                }

                $table->save()->close();
                return true;
            } catch (Exception $e) {
                return response()->json(['message' => 'Excepción capturada: ' . $e->getMessage()]);
            }
        }
        return false;
    }
    protected function ruta($fileName) {
        $ruta = '/var/www/html/emi/public/vsiaf/dbfs/';
	    exec("sudo chown -R vsiaf2:vsiaf2 $ruta");
		exec("sudo chmod -R 0777 $ruta");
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
    protected function ruta_update($fileName) {
        $ruta = '/var/www/html/emi/public/vsiaf/dbfs/';
	    exec("sudo chown -R vsiaf2:vsiaf2 $ruta");
		exec("sudo chmod -R 0777 $ruta");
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

        $ruta = new TableEditor($basePath . DIRECTORY_SEPARATOR . $targetFile, [
            'encoding' => 'cp1252'
        ]);

        return $ruta;
    }
    private function limpiarTexto($texto)
    {
        $replace = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'ñ' => 'n', 'Ñ' => 'N','*' => 'x','Ã‰'=>'E','Ã“'=>'O',
        ];
        return strtr($texto, $replace);
    }
    private function limpiarCampo($valor) {
        // Si el valor está vacío o contiene null byte
            if (empty($valor) || $valor === "\u{0000}") {
                // Opción 1: asignar fecha actual
                return Carbon::now()->format('Y-m-d');

                // Opción 2: devolver NULL si prefieres marcarlo como vacío
                // return null;
            }

            try {
                // Carbon puede parsear la fecha directamente
                return Carbon::parse($valor)->format('Y-m-d');
            } catch (\Exception $e) {
                // Si no se puede parsear, fallback a fecha actual
                return Carbon::now()->format('Y-m-d');
            }
    }
}
