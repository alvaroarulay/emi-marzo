<?php

namespace App\Exports;

use App\Models\Asignaciones;
use App\Models\CodigoContable;
use App\Models\Auxiliares;
use App\Models\Oficinas;
use App\Models\Responsables;
use App\Models\Unidadadmin;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\WithStyles;
//use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithDrawings;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\BeforeSheet;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Jenssegers\Date\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Carbon\Carbon;

class Asigdevxlsexport implements FromCollection, WithHeadings, WithStyles, WithEvents, WithDrawings, WithCustomStartCell
{
    /**
    * @return \Illuminate\Support\Collection
    */
    protected $unidad;
    protected $idoficina;
    protected $idresp;
    protected $fechaini;
    protected $fechafin;

    public function __construct($unidad, $idoficina, $idresp,$fechaini,$fechafin)
    {
        $this->unidad = $unidad;
        $this->idoficina = $idoficina;
        $this->idresp = $idresp;
        $this->fechaini = $fechaini;
        $this->fechafin = $fechafin;
    }
     public function drawings()
    {
        $drawing = new Drawing();
        $drawing->setName('Logo');
        $drawing->setDescription('Logo institucional');
        $drawing->setPath(public_path('img/emi.jpg')); // Ruta al logo
        $drawing->setHeight(100); // Ajusta el tamaño
        $drawing->setCoordinates('A1'); // Posición en la hoja

        return [$drawing];
    }
    public function styles(Worksheet $sheet)
    {
        return [
            7 =>  [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => Color::COLOR_WHITE], // Color de fuente
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => '2A3B68'], // Color de fondo (azul institucional)
                ],
            ],
 
        ];
    }
    public function startCell(): string
    {
        return 'A7'; // Aquí defines que los datos comiencen en A14
    }
    public function collection()
    {
             $query = Asignaciones::join('actual', 'asignacion.codigo', '=', 'actual.codigo')
                ->join('oficina as ofi_ant', function ($join) {
                    $join->on('asignacion.unidad', '=', 'ofi_ant.unidad');
                    $join->on('asignacion.codofic', '=', 'ofi_ant.codofic');
                })
                ->join('oficina as ofi_act', function ($join) {
                    $join->on('actual.unidad', '=', 'ofi_act.unidad');
                    $join->on('actual.codofic', '=', 'ofi_act.codofic');
                })
                ->join('resp as resp_ant', function ($join) {
                            $join->on('asignacion.unidad', '=', 'resp_ant.unidad');
                            $join->on('asignacion.codofic', '=', 'resp_ant.codofic');
                            $join->on('asignacion.codresp', '=', 'resp_ant.codresp');
                        })
                ->join('resp as resp_act', function ($join) {
                            $join->on('actual.unidad', '=', 'resp_act.unidad');
                            $join->on('actual.codofic', '=', 'resp_act.codofic');
                            $join->on('actual.codresp', '=', 'resp_act.codresp');
                        })
                ->select('actual.codigo','actual.descripcion',
                 DB::raw("CASE actual.codestado
                        WHEN 1 THEN 'BUENO'
                        WHEN 2 THEN 'REGULAR'
                        WHEN 3 THEN 'MALO'
                    END AS estado
                "),DB::raw("CONCAT(actual.dia, '/', actual.mes, '/', actual.ano) as fecha_inc"),
                'ofi_ant.nomofic as nomofic_ant','ofi_act.nomofic as nomofic_act','resp_ant.nomresp as nomresp_ant','resp_ant.cargo as cargo_ant','resp_ant.ci as ci_ant',
                'resp_act.nomresp as nomresp_act','resp_act.cargo as cargo_act','resp_act.ci as ci_act',
                 DB::raw("DATE_FORMAT(asignacion.created_at, '%d/%m/%Y %H:%i') as fecha_asignacion"))
                 ->where('asignacion.descripcion','=',0)
                 ->where('actual.unidad','=',$this->unidad);
                
        if($this->idoficina!=0){
            $query=$query->where('asignacion.codofic','=',$this->idoficina);
        };
        if($this->idresp!=0){
            $query=$query->where('asignacion.codresp','=',$this->idresp);
        };
        if($this->fechaini!=0 && $this->fechafin!=0){
            $query=$query->whereBetween('asignacion.created_at', [
                Carbon::parse($this->fechaini)->startOfDay(),
                Carbon::parse($this->fechafin)->endOfDay()
            ]);
        };
        $query=$query->orderby('actual.codigo','asc')->get();
        $report = $query->map(function ($item, $index) {
            $item->nro = $index + 1;
            return [
                $item->nro,$item->codigo,$item->descripcion,$item->estado,$item->fecha_inc,$item->nomofic_ant,$item->nomresp_ant,$item->cargo_ant,$item->ci_ant,
                $item->nomofic_act,$item->nomresp_act,$item->cargo_act,$item->ci_act,$item->fecha_asignacion
            ];
        });
        return $report;
    }
    public function headings(): array
    { 
        return [
            'NRO','CÓDIGO','DESCRIPCIÓN DEL BIEN','ESTADO','FECHA HISTORICO','OFICINA ANTERIOR','RESPONSABLE ANTERIOR','CARGO ANTERIOR','CARNET ANTERIOR',
            'OFICINA','RESPONSABLE ACTUAL','CARGO ACTUAL','CARNET ACTUAL','FECHA DE TRANSFERENCIA'
        ];
    }
    public function registerEvents(): array
    {
       return [
            BeforeSheet::class => function (BeforeSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setCellValue('A2', 'LISTADO DE TRANSFERENCIAS'); 
                $direccion = Unidadadmin::where('unidad','=',$this->unidad)->first();
                $sheet->setCellValue('A3', 'TRANSFERENCIAS DE LA '.$direccion->descrip);
                $sheet->mergeCells('A2:N2');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A2')->getAlignment()->setHorizontal('center');
                $sheet->mergeCells('A3:N3');
                $sheet->getStyle('A3')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A3')->getAlignment()->setHorizontal('center');
                $sheet->setCellValue('A4', 'DETALLE DE TRANSFERENCIAS'); 
                $sheet->mergeCells('A4:N4');
                $sheet->getStyle('A4')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A4')->getAlignment()->setHorizontal('center');
                $sheet->setCellValue('A5', 'Al ' . Date::now()->format('d/m/Y'));
                $sheet->mergeCells('A5:N5');
                $sheet->getStyle('A5')->getFont()->setSize(12);
                $sheet->getStyle('A5')->getAlignment()->setHorizontal('center');
            },
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->getDefaultRowDimension()->setRowHeight(-1);
                $sheet->getStyle($sheet->calculateWorksheetDimension())->getAlignment()->setWrapText(true);
                $sheet->getColumnDimension('A')->setWidth(5);
                $sheet->getColumnDimension('B')->setWidth(20); 
                $sheet->getColumnDimension('C')->setWidth(45);
                $sheet->getColumnDimension('D')->setWidth(15);
                $sheet->getColumnDimension('E')->setWidth(15);
                $sheet->getColumnDimension('F')->setWidth(25);
                $sheet->getColumnDimension('G')->setWidth(25);
                $sheet->getColumnDimension('H')->setWidth(25);
                $sheet->getColumnDimension('I')->setWidth(10);
                $sheet->getColumnDimension('J')->setWidth(25);
                $sheet->getColumnDimension('K')->setWidth(25);
                $sheet->getColumnDimension('L')->setWidth(25);
                $sheet->getColumnDimension('M')->setWidth(10);
                $sheet->getColumnDimension('N')->setWidth(20);
                $rowCount = $sheet->getHighestRow();
             
                $sheet->getStyle('A7:N'.($rowCount))->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['argb' => '000000'],
                        ],
                    ],
                ]);
               }, 
        ];
    }
}
