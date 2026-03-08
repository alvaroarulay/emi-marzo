<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\DB;
use App\Models\Actual;
use App\Models\CodigoContable;
use App\Models\Auxiliares;
use App\Models\Oficinas;
use App\Models\Responsables;
use App\Models\Unidadadmin;
use App\Models\Logs;
use App\Models\Asignaciones;
use App\Models\actaAsignacion;
use App\Models\actaDevolucion;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Jenssegers\Date\Date;
use Carbon\Carbon;
use App\Exports\ActivosTotalesExport;
use Maatwebsite\Excel\Facades\Excel;


class ActualController extends Controller
{
   public function index(Request $request)
{
    $buscar   = $request->buscar;
    $criterio = $request->criterio;
    $unidadv  = $request->unidad;
    $idrol    = \Auth::user()->idrol;
    $unidad   = \Auth::user()->unidad;

    // Determinar unidad efectiva
    $unidadSeleccionada = ($idrol == 1 && $unidadv != '') ? $unidadv : $unidad;

    // Obtener título
    $unidadInfo = Unidadadmin::where('unidad', $unidadSeleccionada)->first();
    $titulo = $unidadInfo->descrip . ' - ' . $unidadInfo->ciudad;

    // Total de registros
    $total = Actual::where('unidad', $unidadSeleccionada)->count();

    // Construcción del query base
    $query = Actual::join('unidadadmin','actual.unidad','=','unidadadmin.unidad')
        ->join('oficina', function ($join) {
            $join->on('unidadadmin.unidad', '=', 'oficina.unidad');
            $join->on('actual.codofic', '=', 'oficina.codofic');
        })
        ->join('resp', function ($join) {
            $join->on('unidadadmin.unidad', '=', 'resp.unidad');
            $join->on('resp.codofic', '=', 'oficina.codofic');
            $join->on('actual.codresp', '=', 'resp.codresp');
            $join->on('actual.codofic', '=', 'resp.codofic');
        })
        ->join('codcont','actual.codcont','=','codcont.codcont')
        ->join('auxiliar', function ($join) {
            $join->on('unidadadmin.unidad', '=', 'auxiliar.unidad');
            $join->on('auxiliar.codcont', '=', 'codcont.codcont');
            $join->on('actual.codaux', '=', 'auxiliar.codaux');
            $join->on('actual.codcont', '=', 'auxiliar.codcont');
        })
        ->select(
            'actual.id', 'actual.unidad', 'actual.codigo', 'codcont.nombre',
            'auxiliar.nomaux', 'actual.vidautil', 'oficina.nomofic', 'resp.nomresp',
            'actual.descripcion', 'actual.codestado', 'actual.estadoasignacion',
            'actual.dia', 'actual.mes', 'actual.ano', 'actual.costo', 'actual.costo_ant',
            'actual.cod_rube', 'actual.codigosec', 'actual.observ', 'actual.codcont',
            'actual.codaux'
        )
        ->where('unidadadmin.unidad', '=', $unidadSeleccionada);

    // Filtro de búsqueda
    if (!empty($buscar)) {
        $query->where("actual.$criterio", 'like', "%$buscar%");
    }

    // Paginación
    $actuales = $query->distinct()->paginate(10);

    return [
        'pagination' => [
            'total'        => $actuales->total(),
            'current_page' => $actuales->currentPage(),
            'per_page'     => $actuales->perPage(),
            'last_page'    => $actuales->lastPage(),
            'from'         => $actuales->firstItem(),
            'to'           => $actuales->lastItem(),
        ],
        'actuales' => $actuales,
        'total'    => $total,
        'titulo'   => $titulo,
        'idrol'    => $idrol
    ];
}
    public function show($id)
    {
        $actual = Actual::find($id);
        $responsable = Responsables::select('nomresp')->where('codresp','=',$actual->codresp)->where('codofic','=',$actual->codofic)->first();
        $codcont = CodigoContable::select('nombre')->where('codcont','=',$actual->codcont)->first();
        $auxiliar = Auxiliares::select('nomaux')->where('codaux','=',$actual->codaux)->first();
        $oficina = Oficinas::select('nomofic')->where('codofic','=',$actual->codofic)->first();
        return view('actuales.ver', ['actual' => $actual,'responsable'=>$responsable,'codcont'=>$codcont,'auxiliar'=>$auxiliar,'oficina'=>$oficina]);
    }
    public function update(Request $request)
    {
        $articuloant = Actual::where('id','=',$request->id)->first();
        $codActualizar = $request->id;
        $contcodcont = $articuloant->codcont != $request->codcont ? true : false;
        $contcodaux = $articuloant->codaux != $request->codaux ? true : false;
        $contdescripcion = $articuloant->descripcion != $request->descripcion ? true : false;
        $contobserv = $articuloant->observ != $request->observacion ? true : false;
        $contcodestado = $articuloant->codestado != $request->estado ? true : false;
        $contcodsec = $articuloant->codigosec != $request->codsec ? true : false;

        $articulo = Actual::findOrFail($request->id);
        $articulo->codcont = $request->codcont;
        $articulo->codaux = $request->codaux;
        $articulo->descripcion = $request->descripcion;
        $articulo->observ = $request->observacion;
        $articulo->codestado = $request->estado;
        $articulo->codigosec = $request->codsec;
        $articulo->codimage= $request->id;
        $articulo->estadodbf = 1;
        $articulo->save();

        if ($contcodcont){
        $logs = new Logs();
        $logs->codactual = $request->id;
        $logs->descripcion = 'Se Modifico el Grupo Contable';
        $logs->user = auth()->user()->name;
        $logs->save();
        };
        if ($contcodaux){
        $logs = new Logs();
        $logs->codactual = $request->id;
        $logs->descripcion = 'Se Modifico el Auxliar';
        $logs->user = auth()->user()->name;
        $logs->save();
        };
        if ($contdescripcion){
        $logs = new Logs();
        $logs->codactual = $request->id;
        $logs->descripcion = 'Se Modifico la Descripción del Activo';
        $logs->user = auth()->user()->name;
        $logs->save();
        };
        if ($contobserv){
        $logs = new Logs();
        $logs->codactual = $request->id;
        $logs->descripcion = 'Se Modifico la observación del Activo';
        $logs->user = auth()->user()->name;
        $logs->save();
        };
        if ($contcodestado){
        $logs = new Logs();
        $logs->codactual = $request->id;
        $logs->descripcion = 'Se Modifico el Estado del Activo';
        $logs->user = auth()->user()->name;
        $logs->save();
        };
        if ($contcodsec){
        $logs = new Logs();
        $logs->codactual = $request->id;
        $logs->descripcion = 'Se Modifico el código Secundario';
        $logs->user = auth()->user()->name;
        $logs->save();
        };
   
        return response()->json(['message' => 'Datos Actualizados Correctamente!!!']);

    }
    public function updateResponasable(Request $request){
        $data = $request->data;
        $codoficina = \Auth::user()->codofic;
        $codresponsable = \Auth::user()->codresp;
        try {
            for ($i=0; $i < count($data); $i++) {

                $id = $data[$i]['id'];

                $articuloant = Actual::where('id','=',$id)->first();

                $asignacion = New Asignaciones();
                $asignacion->codactual = $id;
                $asignacion->codresp = $articuloant->codresp ;
                $asignacion->codofic = $articuloant->codofic;
                $asignacion->usuario = \Auth::user()->username;
                $asignacion->save();
                        
                $articulo = Actual::findOrFail($id);
                $articulo->codresp = $codresponsable;
                $articulo->codofic = $codoficina;
                $articulo->estadoasignacion = 0;
                $articulo->estadodbf = 1;
                $articulo->save();
                
                $logs = new Logs();
                $logs->codactual = $id;
                $logs->descripcion = 'Se Modifico el Responsable y Oficina';
                $logs->user = \Auth::user()->username;
                $logs->save();
            }
            
            } catch (Exception $e) {
            return response()->json(['message' => 'Excepción capturada: '.$e->getMessage()]);
            }
            return response()->json(['message' => 'Datos Actualizados Correctamente!!!']);
    }
    public function imprimir($id){
        $actual = Actual::find($id);
        $responsable = Responsables::select('nomresp')->where('codresp','=',$actual->codresp)->first();
        $codcont = CodigoContable::select('nombre')->where('codcont','=',$actual->codcont)->first();
        $auxiliar = Auxiliares::select('nomaux')->where('codaux','=',$actual->codaux)->first();
        $oficina = Oficinas::select('nomofic')->where('codofic','=',$actual->codofic)->first();
        $qr = QrCode::generate('http://emi.test/actuales/veractual/'.$actual->id);
        $pdf = \PDF::loadView('plantillapdf.pdf',compact('actual','responsable','codcont','auxiliar','oficina','qr'));
        $pdf->set_paper("A7", "landscape");
        return $pdf->download('ejemplo.pdf');
    }
    public function verinvitado($id){
        $actual = $this->actuales->obtenerActualPorId($id);
        $responsable = Responsables::select('nomresp')->where('codresp','=',$actual->codresp)->first();
        $codcont = CodigoContable::select('nombre')->where('codcont','=',$actual->codcont)->first();
        $auxiliar = Auxiliares::select('nomaux')->where('codaux','=',$actual->codaux)->first();
        $oficina = Oficinas::select('nomofic')->where('codofic','=',$actual->codofic)->first();
        return view('actuales.actualver', ['actual' => $actual,'responsable'=>$responsable,'codcont'=>$codcont,'auxiliar'=>$auxiliar,'oficina'=>$oficina]);
    }
    public function reporteActivos(Request $request)
    {   
        
        $idrol = \Auth::user()->idrol;
        $unidad = $request->unidad;
        $idgrupo = $request->idgrupo;
        $idaux = $request->idaux;
        $oficina = $request->idoficina;
        $query = Actual::join('unidadadmin','actual.unidad','=','unidadadmin.unidad')
                                ->leftJoin('oficina', function ($join) {
                                    $join->on('unidadadmin.unidad', '=', 'oficina.unidad');
                                    $join->on('actual.codofic', '=', 'oficina.codofic');
                                })
                                ->leftJoin('resp', function ($join) {
                                            $join->on('unidadadmin.unidad', '=', 'resp.unidad');
                                            $join->on('resp.codofic', '=', 'oficina.codofic');
                                            $join->on('actual.codresp', '=', 'resp.codresp');
                                            $join->on('actual.codofic', '=', 'resp.codofic');
                                        })
                                ->join('codcont','actual.codcont','=','codcont.codcont')
                                ->join('auxiliar', function ($join) {
                                    $join->on('unidadadmin.unidad', '=', 'auxiliar.unidad');
                                    $join->on('auxiliar.codcont', '=', 'codcont.codcont');
                                    $join->on('actual.codaux', '=', 'auxiliar.codaux');
                                    $join->on('actual.codcont', '=', 'auxiliar.codcont');
                                })
                                ->join('estado','actual.codestado','=','estado.codestado')
                                ->select('actual.id','actual.unidad','actual.codigo','codcont.nombre',
                                'auxiliar.nomaux','actual.vidautil','oficina.nomofic','resp.nomresp',
                                'actual.descripcion','estado.nomestado','actual.estadoasignacion',
                                'actual.codigosec','actual.observ','actual.codcont','actual.codaux');        
        if($idrol == 1){
            $actuales = $query->where('actual.unidad','=',$unidad)->distinct()->get();
        }else{
            $actuales = $query->where('actual.unidad','=',\Auth::user()->unidad)->distinct()->get();  
        }
        if($request->idoficina!=0){
            $actuales = $query->where('actual.codofic','=',$oficina)->distinct()->get();
        }
        if($idgrupo!=0){
            $actuales = $query->where('actual.codcont','=',$idgrupo)->distinct()->get();
        }
        if($idaux!=0 && $idgrupo!=0){
            $actuales = $query->where('actual.codcont','=',$idgrupo)->where('actual.codaux','=',$idaux)->distinct()->get();
        }
        return response()->json(['actuales'=>$actuales]);
    }
    public function buscarActivos(Request $request){
        $codigo = $request->codigo;
        $actuales = Actual::join('oficina', function ($join) {
            $join->on('actual.unidad', '=', 'oficina.unidad');
            $join->on('actual.codofic', '=', 'oficina.codofic');
        })
        ->join('resp', function ($join) {
                    $join->on('actual.unidad', '=', 'resp.unidad');
                    $join->on('actual.codresp', '=', 'resp.codresp');
                    $join->on('actual.codofic', '=', 'resp.codofic');
                })
        ->join('codcont','actual.codcont','=','codcont.codcont')
        ->join('auxiliar', function ($join) {
            $join->on('actual.unidad', '=', 'auxiliar.unidad');
            $join->on('actual.codaux', '=', 'auxiliar.codaux');
            $join->on('actual.codcont', '=', 'auxiliar.codcont');
        })
       ->leftJoin(DB::raw("( SELECT codactual, unidad, MAX(created_at) as created_at
                                FROM asignacion
                                GROUP BY codactual, unidad
                            ) AS ult_asignacion
                        "), function ($join) {
                            $join->on('ult_asignacion.codactual', '=', 'actual.id');
                            $join->on('ult_asignacion.unidad', '=', 'actual.unidad');
                        })
        ->select('actual.id', 'actual.unidad', 'actual.codigo', 'codcont.nombre',
                'auxiliar.nomaux', 'actual.vidautil', 'oficina.nomofic', 'resp.nomresp',
                'actual.descripcion', 'actual.codestado', 'actual.estadoasignacion',
                'actual.codresp','actual.codofic','actual.codaux',DB::raw("DATE_FORMAT(ult_asignacion.created_at, '%d/%m/%Y') as fecha_asignacion"))
       ->where('actual.unidad','=',$request->unidad)
        /*->where('resp.unidad','=',$request->unidad)
        ->where('auxiliar.unidad','=',$request->unidad)
        ->where('ult_asignacion.unidad','=',$request->unidad)*/
        ->distinct()
        ->where('actual.codigo','=',$codigo)->get();
        return response()->json(['actuales'=>$actuales]);
    }
    public function buscarActivoResp(Request $request){
        $codresp = $request->codresp;
        $codofic = $request->codofic;
        $unidad = $request->unidad;
        $actuales = Actual::where('actual.codresp','=',$codresp)
                    ->where('actual.codofic','=',$codofic)
                    ->where('actual.unidad','=',$unidad)
                    ->get();
        return response()->json(['actuales'=>$actuales,'total'=>$actuales->count()]);
    }
    public function updateAsignacion(Request $request){
        $data = $request->data;
        $codresp = $request->codresp2;
        $codofic = $request->codofic2;
        $unidad = $request->unidad;
        try {
           $id_dev = New actaDevolucion();
           $id_dev->save();

           $id_asig = New actaAsignacion();
           $id_asig->save();

           for ($i=0; $i < count($data); $i++) {
                
                $codigo = $data[$i]['codigo'];
                $id = $data[$i]['id'];
                $articuloant = Actual::where('id','=',$id)->first();

                $devolucion = New Asignaciones();
                $devolucion->unidad = $articuloant->unidad;
                $devolucion->codigo = $codigo;
                $devolucion->unidad = $articuloant->unidad;
                $devolucion->codresp = $articuloant->codresp;
                $devolucion->codofic = $articuloant->codofic;
                $devolucion->usuario = \Auth::user()->username;
                $devolucion->descripcion = 0;
                $devolucion->id_asignacion = $id_dev->id;
                $devolucion->save();

                $asignacion = New Asignaciones();
                $asignacion->unidad = $unidad;
                $asignacion->codigo = $codigo;
                $asignacion->unidad = $unidad;
                $asignacion->codresp = $codresp;
                $asignacion->codofic = $codofic;
                $asignacion->usuario = \Auth::user()->username;
                $asignacion->descripcion = 1;
                $asignacion->id_asignacion = $id_asig->id;
                $asignacion->save();

                $articulo = Actual::findOrFail($id);
                $articulo->unidad = $unidad;
                $articulo->codresp = $codresp;
                $articulo->codofic = $codofic;
                $articulo->estadodbf = 1;
                $articulo->save();
                
                $logs = new Logs();
                $logs->codactual = $data[$i]['id'];
                $logs->descripcion = 'Se Modifico el Responsable y Oficina';
                $logs->user = \Auth::user()->username;
                $logs->save();
                
                $codigo = $data[$i]['codigo'];

            }
            
        } catch (Exception $e) {
            return response()->json(['message' => 'Excepción capturada: '.$e->getMessage()]);
        }
            return response()->json(['message' => 'Datos Actualizados Correctamente!!!','id_dev'=>$id_dev->id,'id_asig'=>$id_asig->id]);
    }
    public function repAsignaciones(Request $request){
        Date::setLocale('es');
        if(isset($request->fecha)){
            $fechaTitulo = Date::parse($request->fecha)->format('j \\de F \\de Y');
            }
        else{
            $fechaTitulo = Date::now()->format('l j F Y');
        }
        $fechDerecha = Date::now()->format('d/M/Y');
        $unidad = \Auth::user()->unidad;
        if($request->data==''){
            $codcont = $request->codcont;
            $datos = Actual::join('auxiliar',function ($join) {
                    $join->on('actual.codaux', '=', 'auxiliar.codaux');
                    $join->on('actual.codcont', '=', 'auxiliar.codcont');
                })
                ->join('estado','actual.codestado','=','estado.id') ->join('unidadadmin','actual.unidad','=','unidadadmin.unidad') 
                ->select('actual.codigo','actual.codaux','auxiliar.nomaux','actual.observ', 'estado.nomestado', 'actual.descripcion','actual.observ') 
                ->distinct() ->where('actual.unidad','=',$request->unidad) ->where('actual.codresp','=',$request->codresp) 
                ->where('actual.codofic','=',$request->codofic)->get();
            $total = $datos->count();
        }else{
            $arraycodcont = explode(",", $request->data);
            $datos=[];
            $actuales = Actual::join('auxiliar',function ($join) {
                $join->on('actual.codaux', '=', 'auxiliar.codaux');
                $join->on('actual.codcont', '=', 'auxiliar.codcont');
            })
            ->join('estado','actual.codestado','=','estado.id')
            ->join('unidadadmin','actual.unidad','=','unidadadmin.unidad')
            ->select('actual.codigo','actual.codaux','auxiliar.nomaux','estado.nomestado', 'actual.descripcion','actual.codcont','actual.observ')
            ->distinct()
            ->where('actual.unidad','=',$request->unidad)
            ->where('actual.codresp','=',$request->codresp)
            ->where('actual.codofic','=',$request->codofic)
            ->get();

            for ($i=0; $i < count($arraycodcont); $i++) {
                for($j=0; $j < count($actuales); $j++){
                    
                    if($arraycodcont[$i] == $actuales[$j]->codcont){
                        $datos[]=$actuales[$j];
                        //array_push($datos, $actuales[$j]);
                    }
                }
            }
            $total = count($datos);
        }
        if($request->unidad==''){
            $responsable = Responsables::join('unidadadmin','resp.unidad','=','unidadadmin.unidad')
                                        ->join('oficina', function ($join) {
                                            $join->on('unidadadmin.unidad', '=', 'oficina.unidad');
                                            $join->on('resp.codofic', '=', 'oficina.codofic');
                                        })
                                        ->select('resp.nomresp','oficina.nomofic','resp.cargo','oficina.codofic','resp.ci','unidadadmin.descrip as unidad')
                                        ->where('resp.unidad','=',$unidad)
                                        ->where('resp.codresp','=',$request->codresp)
                                        ->where('resp.codofic','=',$request->codofic)->first();}
            else{
        $responsable = Responsables::join('unidadadmin','resp.unidad','=','unidadadmin.unidad')
                        ->join('oficina',function ($join) {
                        $join->on('unidadadmin.unidad','=','oficina.unidad');
                        $join->on('resp.codofic','=','oficina.codofic');
                        })
                    ->select('resp.nomresp','oficina.nomofic','resp.cargo','oficina.codofic','resp.ci','unidadadmin.descrip as unidad')
                    ->where('resp.unidad','=',$request->unidad)
                    ->where('resp.codresp','=',$request->codresp)
                    ->where('resp.codofic','=',$request->codofic)->first();}
            $pdf=Pdf::loadView('plantillapdf.repAsignacion',['datos'=>$datos,'responsable'=>$responsable,'fechaTitulo'=>$fechaTitulo,'fechaDerecha'=>$fechDerecha,'total'=>$total, 'unidad'=>$unidad]);
            $pdf->set_paper(array(0,0,800,617));
            return $pdf->stream();
        }
        public function repDevoluciones(Request $request){
            
            Date::setLocale('es');
            if(isset($request->fecha)){
                $fechaTitulo = Date::parse($request->fecha)->format('j \\de F \\de Y');
                }
            else{
                $fechaTitulo = Date::now()->format('l j F Y');
            }
            $fechDerecha = Date::now()->format('d/M/Y');
            $unidad = $request->unidad;
            if($request->data==''){
                $codcont = $request->codcont;
                $datos = Actual::join('auxiliar',function ($join) {
                        $join->on('actual.codaux', '=', 'auxiliar.codaux');
                            $join->on('actual.codcont', '=', 'auxiliar.codcont');
                    })
                    ->join('estado','actual.codestado','=','estado.id')
                    ->select('actual.codigo','actual.codaux','auxiliar.nomaux','estado.nomestado', 'actual.descripcion','actual.observ')
                    ->distinct()
                    ->where('actual.unidad','=',$request->unidad)
                    ->where('actual.codresp','=',$request->codresp)
                    ->where('actual.codofic','=',$request->codofic)->get();
                $total = $datos->count();
            }else{
                $arraycodcont = explode(",", $request->data);
                $datos=[];
                $actuales = Actual::join('auxiliar',function ($join) {
                    $join->on('actual.codaux', '=', 'auxiliar.codaux');
                        $join->on('actual.codcont', '=', 'auxiliar.codcont');
                })
                ->join('estado','actual.codestado','=','estado.id')
                ->select('actual.codigo','actual.codaux','auxiliar.nomaux','estado.nomestado', 'actual.descripcion','actual.codcont')
                ->distinct()
                ->where('actual.unidad','=',$request->unidad)
                ->where('actual.codresp','=',$request->codresp)
                ->where('actual.codofic','=',$request->codofic)
                ->get();

                for ($i=0; $i < count($arraycodcont); $i++) {
                    for($j=0; $j < count($actuales); $j++){
                        
                        if($arraycodcont[$i] == $actuales[$j]->codcont){
                            $datos[]=$actuales[$j];
                            //array_push($datos, $actuales[$j]);
                        }
                    }
                }
                $total = count($datos);
            }
        if($request->unidad == ''){
            $responsable =  Responsables::join('unidadadmin','resp.unidad','=','unidadadmin.unidad')
                                        ->join('oficina', function ($join) {
                                            $join->on('unidadadmin.unidad', '=', 'oficina.unidad');
                                            $join->on('resp.codofic', '=', 'oficina.codofic');
                                        })
                                        ->select('resp.nomresp','oficina.nomofic','resp.cargo','oficina.codofic','resp.ci','unidadadmin.descrip as unidad')
                                        ->where('resp.unidad','=',\Auth::user()->unidad)
                        ->where('resp.codresp','=',$request->codresp) 
                                        ->where('resp.codofic','=',$request->codofic)->first();}
        else{
        $responsable =  Responsables::join('unidadadmin','resp.unidad','=','unidadadmin.unidad')
                                        ->join('oficina', function ($join) {
                                            $join->on('unidadadmin.unidad', '=', 'oficina.unidad');
                                            $join->on('resp.codofic', '=', 'oficina.codofic');
                                        })
                                        ->select('resp.nomresp','oficina.nomofic','resp.cargo','oficina.codofic','resp.ci','unidadadmin.descrip as unidad')
                                        ->where('resp.unidad','=',$request->unidad)
                        ->where('resp.codresp','=',$request->codresp) 
                                        ->where('resp.codofic','=',$request->codofic)->first();
        }
            $pdf=Pdf::loadView('plantillapdf.repDevolucion',['datos'=>$datos,'responsable'=>$responsable,'fechaTitulo'=>$fechaTitulo,'fechaDerecha'=>$fechDerecha,'total'=>$total, 'unidad'=>$unidad]);
            $pdf->set_paper(array(0,0,800,617));
            return $pdf->stream();
            
    }
    public function buscarActivoEstado(Request $request){  
        $buscar = $request->buscar;
        $criterio = $request->criterio;
        $unidad = $request->unidad;
        $query = Actual::join('oficina', function ($join) {
            $join->on('actual.unidad', '=', 'oficina.unidad');
            $join->on('actual.codofic', '=', 'oficina.codofic');
        })
        ->join('resp', function ($join) {
                    $join->on('actual.unidad', '=', 'resp.unidad');
                    $join->on('actual.codresp', '=', 'resp.codresp');
                    $join->on('actual.codofic', '=', 'resp.codofic');
                })
        ->select('actual.codigo','oficina.nomofic', 'resp.nomresp','actual.codestado','actual.codresp','actual.codofic','actual.id',
                'actual.descripcion')
        ->where('actual.unidad','=',$unidad)
        ->distinct();
        if ($buscar==''){
              $actuales = $query->paginate(5);
        }
        else{
            $actuales = $query->where('actual.'.$criterio, 'like', '%'. $buscar . '%')->paginate(5);
        }
        return [
                'pagination' => [
                    'total'        => $actuales->total(),
                    'current_page' => $actuales->currentPage(),
                    'per_page'     => $actuales->perPage(),
                    'last_page'    => $actuales->lastPage(),
                    'from'         => $actuales->firstItem(),
                    'to'           => $actuales->lastItem(),
                ],
                'actuales'=>$actuales,
                ];
    }
    public function gcontable(Request $request){
        $codresp = $request->codresp;
        $codofic = $request->codofic;
        $unidad = $request->unidad;
        $gcontables = Actual::join('codcont','codcont.codcont','=','actual.codcont')
                        ->select('codcont.codcont','codcont.nombre')
                        ->distinct()
                        ->where('actual.codresp','=',$codresp)
                        ->where('actual.codofic','=',$codofic)
                        ->where('actual.unidad','=',$unidad)
                        ->get();
        return response()->json(['gcontables'=>$gcontables]);
    }
    public function auxiliar(Request $request){
        $codcont = $request->codcont;
        $codaux = $request->codaux;
        $buscar = $request->buscar;
        $criterio = $request->criterio;
        $unidad = $request->unidad;
        if($buscar==''){
            $actuales = Actual::select('id','codigo','descripcion as descrip')
            ->where('codcont','=',$codcont)->where('codaux','=',$codaux)->where('unidad','=',$unidad)->get();
            return response()->json(['actuales'=>$actuales,'totalactuales'=>$actuales->count()]);
        }else{
            if($criterio=='codigo'){
            $actuales = Actual::select('id','codigo','descripcion as descrip')
            ->where('codcont','=',$codcont)
            ->where('codaux','=',$codaux)
            ->where('unidad','=',$unidad)
            ->where('actual.'.$criterio, 'like', '%'. $buscar . '%')
            ->get();
            return response()->json(['actuales'=>$actuales,'totalactuales'=>$actuales->count()]);
            }
            else{
                $actuales = Actual::select('id','codigo','descripcion as descrip')
                ->where('codcont','=',$codcont)
                ->where('codaux','=',$codaux)
                ->where('unidad','=',$unidad)
                ->where('actual.'.$criterio.'cion', 'like', '%'. $buscar . '%')
                ->get();
                return response()->json(['actuales'=>$actuales,'totalactuales'=>$actuales->count()]);
            }
        }
    }
    public function responsable(Request $request){
        $codofic = $request->codofic;
        $codresp = $request->codresp;
        $buscar = $request->buscar;
        $criterio = $request->criterio;
        $unidad = $request->unidad;
        if($buscar==''){
            $actuales = Actual::select('id','codigo','descripcion')
            ->where('codofic','=',$codofic)
            ->where('codresp','=',$codresp)
            ->where('unidad','=',$unidad)
            ->get();
            return response()->json(['actuales'=>$actuales,'totalactuales'=>$actuales->count()]);
        }else{
            $actuales = Actual::select('id','codigo','descripcion')
            ->where('codofic','=',$codofic)
            ->where('codresp','=',$codresp)
            ->where('unidad','=',$unidad)
            ->where('actual.'.$criterio, 'like', '%'. $buscar . '%')
            ->get();
            return response()->json(['actuales'=>$actuales,'totalactuales'=>$actuales->count()]);
        }
    }
    public function xlsactivos(Request $request){
        $fechai = Carbon::parse($request->fechai);
        $fechaf = Carbon::parse($request->fechaf);
        $unidad = $request->unidad;

        return Excel::download(new ActivosTotalesExport($fechai, $fechaf,$unidad), 'activos.xlsx');

    }
}
