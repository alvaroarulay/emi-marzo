<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\DB;
use App\Models\Bajas;

class BajasController extends Controller
{
     public function repBajas(Request $request)
    {   
        $idrol = \Auth::user()->idrol;
        $unidad = auth()->user()->unidad;
        $idgrupo = $request->idgrupo;
        $idaux = $request->idaux;
        $idoficina = $request->idoficina;
        $idbaja = $request->idbaja;
        if($idrol == 1){
             $unidad = $request->unidad;
        }
        $query = Bajas::leftJoin('oficina', function ($join) {
                                    $join->on('bajas.unidad', '=', 'oficina.unidad');
                                    $join->on('bajas.codofic', '=', 'oficina.codofic');
                                })
                                ->leftJoin('resp', function ($join) {
                                            $join->on('bajas.unidad', '=', 'resp.unidad');
                                            $join->on('bajas.codresp', '=', 'resp.codresp');
                                            $join->on('bajas.codofic', '=', 'resp.codofic');
                                        })
                                ->join('codcont','bajas.codcont','=','codcont.codcont')
                                ->join('auxiliar', function ($join) {
                                    $join->on('bajas.codaux', '=', 'auxiliar.codaux');
                                    $join->on('bajas.codcont', '=', 'auxiliar.codcont');
                                })
                                ->select('bajas.id','bajas.unidad','bajas.codigo','codcont.nombre',
                                'auxiliar.nomaux','oficina.nomofic','resp.nomresp',
                                'bajas.descrip','bajas.motivo',DB::raw("CONCAT(bajas.dia,'/',bajas.mes,'/',bajas.ano) as fec_inc"),
                                DB::raw("CONCAT(bajas.d_baja,'/',bajas.m_baja,'/',bajas.a_baja) as fec_baj"),
                                'bajas.resolucion')->where('bajas.unidad','=', $unidad);        
        $query->when($request->idoficina != 0, fn($q) => $q->where('bajas.codofic', $idoficina))
            ->when($idgrupo != 0, fn($q) => $q->where('bajas.codcont', $idgrupo))
            ->when($idaux != 0 && $idgrupo != 0, fn($q) => $q->where('bajas.codaux', $idaux))
            ->when($idbaja != 0, fn($q) => $q->where('bajas.codbaja', $idbaja));

        $bajas = $query->distinct()->get();
        return response()->json(['bajas'=>$bajas]);
    }
}
