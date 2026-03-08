<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Asignaciones;
use App\Models\actaAsignacion;
use Barryvdh\DomPDF\Facade\Pdf;
use Jenssegers\Date\Date;
use App\Models\Responsables;
use Carbon\Carbon;

class AsignacionesController extends Controller
{
   public function repAsignaciones(Request $request){
        $unidad = $request->unidad;
        $idoficina = $request->idoficina;
        $idresp=$request->idresp;
        $fechaini=$request->fechaini;
        $fechafin=$request->fechafin;
        $query = Asignaciones::join('actual','asignacion.codigo','=','actual.codigo')
            ->join('resp as resp_ant', function ($join) {
                $join->on('asignacion.unidad', '=', 'resp_ant.unidad');
                $join->on('asignacion.codresp', '=', 'resp_ant.codresp');
                $join->on('asignacion.codofic', '=', 'resp_ant.codofic');
            })
            ->join('oficina as ofi_ant', function ($join) {
                $join->on('asignacion.unidad', '=', 'ofi_ant.unidad');
                $join->on('asignacion.codofic', '=', 'ofi_ant.codofic');
            })
            ->join('resp as resp_act', function ($join) {
                $join->on('actual.unidad', '=', 'resp_act.unidad');
                $join->on('actual.codresp', '=', 'resp_act.codresp');
                $join->on('actual.codofic', '=', 'resp_act.codofic');
            })
            ->join('oficina as ofi_act', function ($join) {
                $join->on('actual.unidad', '=', 'ofi_act.unidad');
                $join->on('actual.codofic', '=', 'ofi_act.codofic');
            })
            ->select(
                'actual.codigo',
                'resp_ant.nomresp as resp_ant',
                'ofi_ant.nomofic as ofi_ant',
                'resp_act.nomresp as resp_act',
                'ofi_act.nomofic as ofi_act',
                'asignacion.usuario',
                DB::raw("DATE_FORMAT(asignacion.created_at, '%d/%m/%Y') as fecha_asignacion")
            )->where('asignacion.descripcion','=',0)->where('asignacion.unidad','=',$unidad);
        if($idoficina!=0){
            $query=$query->where('asignacion.codofic','=',$idoficina);
        };
        if($idresp!=0){
            $query=$query->where('asignacion.codresp','=',$idresp);
        };
        if($fechaini!=0 && $fechafin!=0){
            $query=$query->whereBetween('asignacion.created_at', [
                Carbon::parse($request->fechaini)->startOfDay(),
                Carbon::parse($request->fechafin)->endOfDay()
            ]);
        };
        $asignaciones=$query->orderby('asignacion.created_at','desc')->get();

        return response()->json(['asignaciones' => $asignaciones]);      

    }
    public function actaAsignaciones(Request $request){
        $codresp = $request->codresp;
        $codofic = $request->codofic;
        $id_asig = $request->id_asig;
        $unidadv = $request->unidad;
        $idrol = \Auth::user()->idrol;
        $unidad = \Auth::user()->unidad;
        
        Date::setLocale('es');
        $fechaTitulo = Date::now()->format('l j F Y');
        $fechDerecha = Date::now()->format('d/M/Y');
    
        $datos =Asignaciones::join('actual','actual.codigo','=','asignacion.codigo')
                               ->join('auxiliar',function ($join) {
                                    $join->on('actual.codaux', '=', 'auxiliar.codaux');
                                    $join->on('actual.codcont', '=', 'auxiliar.codcont');
                                })
            ->join('estado','actual.codestado','=','estado.id')
            ->join('unidadadmin','actual.unidad','=','unidadadmin.unidad')
            ->select('actual.codigo','actual.codaux','auxiliar.nomaux','estado.nomestado', 'actual.descripcion','actual.codcont','actual.observ')
            ->distinct()
            ->where('asignacion.id_asignacion','=',$id_asig)
            ->where('asignacion.codresp','=',$codresp)
            ->where('asignacion.codofic','=',$codofic)
            //->where('asignacion.unidad','=',$unidad)
            ->where('asignacion.descripcion','=',1)
            ->get();

        $total = $datos->count();
        $query = Responsables::join('unidadadmin','resp.unidad','=','unidadadmin.unidad')
                            ->join('oficina',function($join){
                                $join->on('unidadadmin.unidad','=','oficina.unidad');
                                $join->on('resp.codofic','=','oficina.codofic');})
                            ->select('resp.nomresp','oficina.nomofic','resp.cargo','oficina.codofic','resp.ci','unidadadmin.descrip as unidad')->where('resp.codresp','=',$codresp)->where('resp.codofic','=',$codofic);
        if($idrol == 1){
            if($unidadv == ''){
                $responsable = $query->where('resp.unidad','=',$unidad)->first();
            }
            else{
                $responsable = $query->where('resp.unidad','=',$unidadv)->first();  
            }
        }
        else{
            $responsable = $query->where('resp.unidad','=',$unidad)->first();
        }
        $pdf=Pdf::loadView('plantillapdf.repAsignacion',['datos'=>$datos,'responsable'=>$responsable,'fechaTitulo'=>$fechaTitulo,'fechaDerecha'=>$fechDerecha,'total'=>$total,'unidad'=>$unidad]);
        $pdf->set_paper(array(0,0,800,617));
        return $pdf->stream();
    }
    public function asigxresponsable(Request $request){
        $unidad = $request->unidad;
        $idoficina = $request->idoficina;
        $idresp=$request->idresp;
        $fechaini=$request->fechaini;
        $fechafin=$request->fechafin;
        $query = Asignaciones::join('actual','asignacion.codigo','=','actual.codigo')
            ->join('resp', function ($join) {
                $join->on('asignacion.unidad', '=', 'resp.unidad');
                $join->on('asignacion.codresp', '=', 'resp.codresp');
                $join->on('asignacion.codofic', '=', 'resp.codofic');
            })
            ->join('oficina', function ($join) {
                $join->on('asignacion.unidad', '=', 'oficina.unidad');
                $join->on('asignacion.codofic', '=', 'oficina.codofic');
            })
            ->select(
                'actual.codigo','actual.descripcion','resp.nomresp','resp.cargo','oficina.nomofic',
                DB::raw("DATE_FORMAT(asignacion.created_at, '%d/%m/%Y %H:%i:%s') as fecha_asignacion")
            )->where('asignacion.descripcion','=',1)->where('asignacion.unidad','=',$unidad);
        if($idoficina!=0){
            $query=$query->where('asignacion.codofic','=',$idoficina);
        };
        if($idresp!=0){
            $query=$query->where('asignacion.codresp','=',$idresp);
        };
        if($fechaini!=0 && $fechafin!=0){
            $query=$query->whereBetween('asignacion.created_at', [
                Carbon::parse($request->fechaini)->startOfDay(),
                Carbon::parse($request->fechafin)->endOfDay()
            ]);
        };
        $asignaciones=$query->orderby('asignacion.created_at','desc')->get();

        return response()->json(['asignaciones' => $asignaciones]);     
    }
}
