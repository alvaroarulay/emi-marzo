<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Oficinas;
use App\Models\Actual;
use App\Models\Responsables;
use App\Models\Unidadadmin;

class OficinasController extends Controller
{
    public function index(Request $request)
    {
        $buscar = $request->buscar;
        $criterio = $request->criterio;
        $unidad = $request->unidad;

        if ($buscar==''){
            $oficinas = Oficinas::select('oficina.id','oficina.codofic','oficina.nomofic','oficina.api_estado','oficina.observ')
            ->distinct()
            ->where('oficina.unidad','=',$unidad)
            ->paginate(10);
        }
        else{
            $oficinas = Oficinas::select('oficina.id','oficina.codofic','oficina.nomofic','oficina.api_estado','oficina.observ')
            ->distinct()
            ->where('oficina.unidad','=',$unidad)
            ->where($criterio, 'like', '%'. $buscar . '%')->orderBy('id', 'desc')
            ->paginate(10);
        }
        return [
            'pagination' => [
                'total'        => $oficinas->total(),
                'current_page' => $oficinas->currentPage(),
                'per_page'     => $oficinas->perPage(),
                'last_page'    => $oficinas->lastPage(),
                'from'         => $oficinas->firstItem(),
                'to'           => $oficinas->lastItem(),
            ],
            'oficinas' => $oficinas
        ];
    }
   public function store(Request $request){
        $ofic = Oficinas::where('unidad','=',$request->idunidad)->count();
        try {
            $oficina = new Oficinas();
            $oficina->entidad = "170";
            $oficina->unidad = $request->idunidad;
            $oficina->codofic = $ofic + 1;
            $oficina->nomofic = $request->nomofic;
            $oficina->observ = $request->observ?$request->observ:'';
            $oficina->feult = Carbon::now()->format('Ymd');
            $oficina->usuar = auth()->user()->username;
            $oficina->api_estado = $request->estado?$request->estado:1;
            $oficina->estadodbf = 1;
            $oficina->save();
            return response()->json(['message' => 'Datos guardados correctamente!!!','idoficina'=>$oficina->id]);
        } catch (Exception $e) {
            return response()->json(['message' => 'Excepción capturada: '+  $e->getMessage()]);
        }
    }
    public function update(Request $request){
        try {
            $ofic = Oficinas::where('id','=',$request->id)->first();
            $oficina = Oficinas::findOrFail($request->id);
            $oficina->nomofic = $request->nomofic;
            $oficina->observ = $request->observ;
            $oficina->usuar = auth()->user()->username;
            $oficina->api_estado = $request->estado;
            $oficina->estadodbf = 1;
            $oficina->save();
            return response()->json(['message' => 'Datos Actualizados Correctamente!!!','idoficina'=>$oficina->id]);
        } catch (Exception $e) {
        return response()->json(['message' => 'Excepción capturada: '+  $e->getMessage()]);
        }
    }
    public function responsables(Request $request){
        if(isset($request->id)){
            $unidad = Unidadadmin::where('estado','=','1')->first();
            $responsables= Responsables::where([
                ['codofic', '=', $request->id],
                ['unidad', '=', $unidad->unidad],
            ])->get();
            $oficinas = Oficinas::where('codofic','=', $request->id)->first();
            return response()->json(
                [
                    'responsables'=>$responsables,
                    'oficinas'=>$oficinas,
                    'unidad' => $unidad,
                    'success' => true
                ]
                );
        }else
        {
            return response()->json(
                [
                   'success' => false,
                ]
                );
        }
    }
    public function responsableActuales(Request $request){
        if(isset($request->id)){
            $unidad = Unidadadmin::where('estado','=','1')->first();
            $actuales = Actual::where('unidad','=',$unidad->unidad)->get();
            $responsables= Responsables::where([
                ['codofic', '=', $request->id],
                ['unidad', '=', $unidad->unidad],
            ])->get();
            $oficinas = Oficinas::where('codofic','=', $request->id)->first();
            return response()->json(
                [
                    'responsables'=>$responsables,
                    'oficinas'=>$oficinas,
                    'unidad' => $unidad,
                    'success' => true
                ]
                );
        }else
        {
            return response()->json(
                [
                   'success' => false,
                ]
                );
        }
    }
    public function buscarOficina(Request $request){

        //if (!$request->ajax()) return redirect('/');
        $unidad = $request->unidad;
        $filtro = $request->filtro;
        $oficina = Oficinas::where('unidad','=',$unidad)->where('codofic','=', $filtro)->first();
        return response()->json(['oficina' => $oficina]);
    }
    public function activar(Request $request){
        try {

            $oficina = Oficinas::findOrFail($request->id);
            $oficina->api_estado = 1;
            $oficina->estadodbf = 1;
            $oficina->save();

            return response()->json(['message' => 'Oficina activada!!!','id'=>$oficina->id]);

        } catch (Exception $e) {

            return response()->json(['message' => 'Excepción capturada: '+  $e->getMessage()]);
        }
    }
    public function desactivar(Request $request){
        try {

            $oficina = Oficinas::findOrFail($request->id);
            $oficina->api_estado = 0;
            $oficina->estadodbf = 1;
            $oficina->save();

            return response()->json(['message' => 'Oficina desactivada!!!','id'=>$oficina->id]);

        } catch (Exception $e) {

            return response()->json(['message' => 'Excepción capturada: '+  $e->getMessage()]);
        }
    }
        public function oficinasactivos($unidad){
        return response()->json(Oficinas::where('unidad','=',$unidad)->orderby('nomofic','asc')->get());
    }
     public function listarxunidad(Request $request){
        $unidad = $request->unidad;
        $oficinas = Oficinas::join('actual', function ($join) {
                    $join->on('actual.unidad', '=', 'oficina.unidad');
                    $join->on('actual.codofic', '=', 'oficina.codofic');
                })->select('oficina.*')->where('oficina.unidad','=',$unidad)->groupby('oficina.id')->orderby('oficina.nomofic','asc')->get();
        return ['oficinas' => $oficinas];
    }
    public function listarxasignacion(Request $request){
        $unidad = $request->unidad;
        $oficinas = Oficinas::join('asignacion', function ($join) {
                    $join->on('asignacion.unidad', '=', 'oficina.unidad');
                    $join->on('asignacion.codofic', '=', 'oficina.codofic');
                })->select('oficina.*')->where('asignacion.unidad','=',$unidad)->groupby('oficina.id')->orderby('oficina.nomofic','asc')->get();
        return ['oficinas' => $oficinas];
    }
     public function listarxbajas(Request $request){
        $unidad = $request->unidad;
        $oficinas = Oficinas::join('bajas', function ($join) {
                    $join->on('bajas.unidad', '=', 'oficina.unidad');
                    $join->on('bajas.codofic', '=', 'oficina.codofic');
                })->select('oficina.*')->where('oficina.unidad','=',$unidad)->groupby('oficina.id')->orderby('oficina.nomofic','asc')->get();
        return ['oficinas' => $oficinas];
    }
    public function listarrap (Request $request){
        $unidad = $request->unidad;
        $oficinas = Oficinas::where('oficina.unidad','=',$unidad)->groupby('oficina.id')->orderby('oficina.nomofic','asc')->get();
        return ['oficinas' => $oficinas];
    }
}
