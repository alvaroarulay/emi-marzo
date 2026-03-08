<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Baja;

class BajaController extends Controller
{
    public function index(Request $request){
        $idrol = \Auth::user()->idrol;
        $unidad = \Auth::user()->unidad;
        if($idrol==1){
            $unidad = $request->unidad;
        }
        $baja = Baja::join('bajas','baja.id','bajas.codbaja')->select('baja.id','baja.descbaja')->where('bajas.unidad', $unidad);
        $baja = $baja->groupby('baja.id','baja.descbaja','bajas.codbaja')->get();
        return response()->json($baja);
    }
}
