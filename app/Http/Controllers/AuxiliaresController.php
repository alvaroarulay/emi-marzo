<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Auxiliares;
use App\Models\Unidadadmin;
use App\Models\Oficinas;
use App\Models\Responsables;
use XBase\TableReader;
use Illuminate\Support\Facades\Storage;

class AuxiliaresController extends Controller
{
   
    public function index(Request $request)
    {
        
        $buscar = $request->buscar;
        $criterio = $request->criterio;
        $unidadv = $request->unidad;
        $unidad = Responsables::select('unidad')->where('codresp','=',\Auth::user()->codresp)->where('codofic','=',\Auth::user()->codofic)->first();
        
        if($unidadv == ''){
            $totalaux = Auxiliares::where('auxiliar.codcont','=',$request->codcont)->where('auxiliar.unidad','=',$unidad->unidad)->count();
            if ($buscar==''){
                $auxiliares = Auxiliares::join('codcont','auxiliar.codcont','=','codcont.codcont')
                ->select('auxiliar.id','auxiliar.codaux','auxiliar.nomaux','codcont.nombre','codcont.codcont')
                ->distinct()
                ->where('auxiliar.codcont','=',$request->codcont)
                ->where('auxiliar.unidad','=',$unidad->unidad)
                ->get();
            }
            else{
                $auxiliares = Auxiliares::join('codcont','auxiliar.codcont','=','codcont.codcont')
                ->select('auxiliar.id','auxiliar.codaux','auxiliar.nomaux','codcont.nombre','codcont.codcont')
                ->distinct()
                ->where('auxiliar.codcont','=',$request->codcont)
                ->where('auxiliar.unidad','=',$unidad->unidad)
                ->where($criterio, 'like', '%'. $buscar . '%')->orderBy('id', 'desc')->get();
            }
            return [
                'auxiliares' => $auxiliares,
                'totalaux' => $totalaux
            ];
        }else{
            $totalaux = Auxiliares::where('auxiliar.codcont','=',$request->codcont)->where('auxiliar.unidad','=',$unidadv)->count();
            if ($buscar==''){
                $auxiliares = Auxiliares::join('codcont','auxiliar.codcont','=','codcont.codcont')
                ->select('auxiliar.id','auxiliar.codaux','auxiliar.nomaux','codcont.nombre','codcont.codcont')
                ->distinct()
                ->where('auxiliar.codcont','=',$request->codcont)
                ->where('auxiliar.unidad','=',$unidadv)
                ->get();
            }
            else{
                $auxiliares = Auxiliares::join('codcont','auxiliar.codcont','=','codcont.codcont')
                ->select('auxiliar.id','auxiliar.codaux','auxiliar.nomaux','codcont.nombre','codcont.codcont')
                ->distinct()
                ->where('auxiliar.codcont','=',$request->codcont)
                ->where('auxiliar.unidad','=',$unidadv)
                ->where($criterio, 'like', '%'. $buscar . '%')->orderBy('id', 'desc')->get();
            }
            return [
                'auxiliares' => $auxiliares,
                'totalaux' => $totalaux
            ];
        }
    }
    public function selectAuxiliar($id){
       
        $unidad = Unidadadmin::where('estado','=','1')->first();

        $auxiliares = Auxiliares::select('id','nomaux','codaux')
            ->where('codcont','=',$id)
            ->get();
        return response()->json(['auxiliares'=>$auxiliares]);
    }
    public function update(Request $request){
        try {
            $auxiliar = Auxiliares::findOrFail($request->id);
            $auxiliar->nomaux = $request->nomaux;
            $auxiliar->codcont = $request->codcont;
            $auxiliar->estadodbf = 1;
            $auxiliar->save();
        } catch (Exception $e) {
            return response()->json(['message' => 'Excepción capturada: '+  $e->getMessage()]);
        }
        
        return response()->json(['message' => 'Datos Actualizados Correctamente!!!']);
    }
    public function listarxunixgrup(Request $request){
        $unidad = $request->unidad;
        $codcont = $request->grupo;
        $query = Auxiliares::join('actual', function ($join) {
                    $join->on('actual.codcont', '=', 'auxiliar.codcont');
                    $join->on('actual.codaux', '=', 'auxiliar.codaux');
                    $join->on('actual.unidad', '=', 'auxiliar.unidad');
                })->select('auxiliar.*')
                ->where('auxiliar.codcont','=',$codcont)->where('auxiliar.unidad','=',$unidad);
        if($request->idoficina!=0){
            $codofic = Oficinas::find($request->idoficina);
            $query=$query->where('actual.codofic','=',$codofic->codofic);
        }
        $auxiliares=$query->groupby('auxiliar.codaux','auxiliar.id')->get();
        return response()->json(['auxiliares'=>$auxiliares]);
    }
     public function listarxbajas(Request $request){
        $unidad = $request->unidad;
        $codcont = $request->grupo;
        $query = Auxiliares::join('bajas', function ($join) {
                    $join->on('bajas.codcont', '=', 'auxiliar.codcont');
                    $join->on('bajas.codaux', '=', 'auxiliar.codaux');
                    $join->on('bajas.unidad', '=', 'auxiliar.unidad');
                })->select('auxiliar.*')
                ->where('auxiliar.codcont','=',$codcont)->where('auxiliar.unidad','=',$unidad);
        if($request->idoficina!=0){
            $query=$query->where('bajas.codofic','=',$request->idoficina);
        }
        $auxiliares=$query->groupby('auxiliar.codaux','auxiliar.id')->get();
        return response()->json(['auxiliares'=>$auxiliares]);
    }
}
