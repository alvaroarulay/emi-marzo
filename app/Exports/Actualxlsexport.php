<?php

namespace App\Exports;

use App\Models\Actual;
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


class Actualxlsexport implements FromCollection, WithHeadings, WithStyles, WithEvents, WithDrawings, WithCustomStartCell
{
    /**
    * @return \Illuminate\Support\Collection
    */
    protected $unidad;
    protected $idoficina;
    protected $idgrupo;
    protected $idaux;

    public function __construct($unidad, $idoficina, $idgrupo,$idaux)
    {
        $this->unidad = $unidad;
        $this->idoficina = $idoficina;
        $this->idgrupo = $idgrupo;
        $this->idaux = $idaux;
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
        $hoy = Date::now()->format('Y-m-d');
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
                ->select('actual.codigo','actual.descripcion',
                 DB::raw("CASE actual.codestado
                        WHEN 1 THEN 'BUENO'
                        WHEN 2 THEN 'REGULAR'
                        WHEN 3 THEN 'MALO'
                    END AS estado
                "),
                'actual.costo',DB::raw("CONCAT(actual.dia, '/', actual.mes, '/', actual.ano) as fecha_inc"),
                DB::raw("TIMESTAMPDIFF(YEAR,STR_TO_DATE(CONCAT(actual.dia, '/', actual.mes, '/', actual.ano), '%d/%m/%Y'),DATE('{$hoy}')) AS vida_util_consumida"),
                'codcont.nombre','auxiliar.nomaux','oficina.nomofic','resp.nomresp','resp.cargo','resp.ci')->where('actual.unidad','=',$this->unidad);
        if($this->idoficina!=0){
            $codofic=Oficinas::find($this->idoficina);
            $query = $query->where('actual.codofic','=',$codofic->codofic);
        }
        if($this->idgrupo!=0){
            if($this->idaux!=0){
                $query = $query->where('actual.codcont','=',$this->idgrupo)->where('actual.codaux','=',$this->idaux);
            }
            $query = $query->where('actual.codcont','=',$this->idgrupo);
        }
        $query = $query->orderby('actual.codigo', 'asc')->get();
    $report = $query->map(function ($item, $index) {
        $item->nro = $index + 1;
        return [
            $item->nro,$item->codigo,$item->descripcion,$item->costo,$item->fecha_inc,$item->estado,$item->vida_util_consumida,$item->nombre,$item->nomaux,$item->nomofic,$item->nomresp,
            $item->cargo,$item->ci,
        ];
    });
        return $report;
    }
    public function headings(): array
    { 
        return [
            'NRO','CÓDIGO','DESCRIPCIÓN DEL BIEN','COSTO HISTORICO','FECHA HISTORICO','ESTADO','VIDA UTIL CONSUMIDA (EN AÑOS)','GRUPO CONTABLE','AUXILIAR','OFICINA','RESPONSABLE','CARGO','CARNET'
        ];
    }
    public function registerEvents(): array
    {
       return [
            BeforeSheet::class => function (BeforeSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setCellValue('A2', 'INVENTARIO ACTUALIZADO'); 
                $direccion = Unidadadmin::where('unidad','=',$this->unidad)->first();
                $sheet->setCellValue('A3', 'INVENTARIO DE LA '.$direccion->descrip);
                $sheet->mergeCells('A2:M2');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A2')->getAlignment()->setHorizontal('center');
                $sheet->mergeCells('A3:M3');
                $sheet->getStyle('A3')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A3')->getAlignment()->setHorizontal('center');
                $sheet->setCellValue('A4', 'DETALLE DE INVENTARIO'); 
                $sheet->mergeCells('A4:M4');
                $sheet->getStyle('A4')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A4')->getAlignment()->setHorizontal('center');
                $sheet->setCellValue('A5', 'Al ' . Date::now()->format('d/m/Y'));
                $sheet->mergeCells('A5:M5');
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
                $sheet->getColumnDimension('F')->setWidth(15);
                $sheet->getColumnDimension('G')->setWidth(15);
                $sheet->getColumnDimension('H')->setWidth(25);
                $sheet->getColumnDimension('I')->setWidth(20);
                $sheet->getColumnDimension('J')->setWidth(35);
                $sheet->getColumnDimension('K')->setWidth(35);
                $sheet->getColumnDimension('L')->setWidth(35);
                $sheet->getColumnDimension('M')->setWidth(15);
                $rowCount = $sheet->getHighestRow();
                 // Fórmula para sumar la columna de costo histórico (columna O = 15)
                $sheet->setCellValue('C'.($rowCount+1), '=ROWS(D8:D'.$rowCount.')');
                // Etiqueta "Totales"
                $sheet->setCellValue('B'.($rowCount+1), 'CANTIDAD');


                $sheet->getStyle('A7:M'.($rowCount+1))->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['argb' => '000000'],
                        ],
                    ],
                ]);
                $sheet->getStyle('A'.($rowCount+1).':M'.($rowCount+1))->applyFromArray([
                    'font' => [
                        'size' => 10,
                        'bold' => true,
                    ],
                ]);
               }, 
        ];
    }
}
