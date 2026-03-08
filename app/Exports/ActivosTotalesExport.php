<?php
namespace App\Exports;
use App\Models\Actual;
use App\Models\Unidadadmin;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\WithStyles;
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

class ActivosTotalesExport implements FromCollection, WithHeadings, WithStyles, WithEvents, WithDrawings, WithCustomStartCell
{
    protected $fechai;
    protected $fechaf;
    protected $unidad;

    public function __construct($fechai, $fechaf,$unidad)
    {
        $this->fechai = $fechai;
        $this->fechaf = $fechaf;
        $this->unidad = $unidad;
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
    // Centrar la columna A (ej. "A1:A100")
        $sheet->getStyle('A')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); 
        $sheet->getStyle('B')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);   
    return [
            7 =>  [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => Color::COLOR_WHITE], // Color de fuente
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => '1F3E7F'], // Color de fondo (azul institucional)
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
        $query =Actual::join('oficina', function ($join) {
                                    $join->on('actual.unidad', '=', 'oficina.unidad');
                                    $join->on('actual.codofic', '=', 'oficina.codofic');})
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
                    ->join('estado','actual.codestado','=','estado.codestado')
                    ->leftJoin(DB::raw("( SELECT codigo, unidad, MAX(created_at) as created_at
                                FROM asignacion
                                GROUP BY codigo, unidad
                            ) AS ult_asignacion
                        "), function ($join) {
                            $join->on('ult_asignacion.codigo', '=', 'actual.codigo');
                            $join->on('ult_asignacion.unidad', '=', 'actual.unidad');
                        })
                    ->select('actual.unidad',
                    'actual.codigo',
                    'actual.descripcion',
                    'actual.observ',
                    'codcont.nombre', 
                    'auxiliar.nomaux',
                    'actual.vidautil',
                    'oficina.nomofic',
                    'resp.nomresp',
                    DB::raw("CONCAT(dia, '/', mes, '/', año) AS fecha_incorporacion"),
                    DB::raw("DATE_FORMAT(ult_asignacion.created_at, '%d/%m/%Y') as fecha_asignacion"),
                    'estado.nomestado')
            ->whereBetween('actual.updated_at', [Carbon::parse($this->fechai)->startOfDay(), Carbon::parse($this->fechaf)->endOfDay()])->distinct();
        if($this->unidad=='todos'){return  $query->get();}
        else{return  $query->where('actual.unidad','=',$this->unidad)->get();}
    }

    public function headings(): array
    {
        return [
            'UNIDAD', 'CÓDIGO', 'DESCRIPCIÓN', 'OBSERVACIONES', 'GRUPO CONTABLE', 'AUXILIAR', 'VIDA ÚTIL',
            'OFICINA', 'RESPONSABLE', 'FECHA INC.', 'FECHA ASIG.', 'ESTADO'
        ];
    }
    public function registerEvents(): array
    {
       return [
            BeforeSheet::class => function (BeforeSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setCellValue('A2', 'ESCUELA MILITAR DE INGENIERÍA'); 
                $direccion = Unidadadmin::where('unidad','=',$this->unidad)->first();
                $sheet->setCellValue('A3', 'ACTIVOS DE LA '.$direccion->descrip);
                $sheet->mergeCells('A2:L2');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A2')->getAlignment()->setHorizontal('center');
                $sheet->mergeCells('A3:L3');
                $sheet->getStyle('A3')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A3')->getAlignment()->setHorizontal('center');
                $sheet->setCellValue('A4', 'DETALLE DE ACTIVOS'); 
                $sheet->mergeCells('A4:L4');
                $sheet->getStyle('A4')->getFont()->setBold(true)->setUnderline(true)->setSize(12);
                $sheet->getStyle('A4')->getAlignment()->setHorizontal('center');
                $sheet->setCellValue('A5', 'Al ' . Date::now()->format('d/m/Y'));
                $sheet->mergeCells('A5:L5');
                $sheet->getStyle('A5')->getFont()->setSize(12);
                $sheet->getStyle('A5')->getAlignment()->setHorizontal('center');
            },
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->getDefaultRowDimension()->setRowHeight(-1);
                $sheet->getStyle($sheet->calculateWorksheetDimension())->getAlignment()->setWrapText(true);
                $sheet->getColumnDimension('A')->setWidth(10);
                $sheet->getColumnDimension('B')->setWidth(20); 
                $sheet->getColumnDimension('C')->setWidth(45);
                $sheet->getColumnDimension('D')->setWidth(45);
                $sheet->getColumnDimension('E')->setWidth(25);
                $sheet->getColumnDimension('F')->setWidth(25);
                $sheet->getColumnDimension('G')->setWidth(10);
                $sheet->getColumnDimension('H')->setWidth(25);
                $sheet->getColumnDimension('I')->setWidth(25);
                $sheet->getColumnDimension('J')->setWidth(20);
                $sheet->getColumnDimension('K')->setWidth(20);
                $sheet->getColumnDimension('L')->setWidth(10);
                $rowCount = $sheet->getHighestRow();
             
                $sheet->getStyle('A7:L'.($rowCount))->applyFromArray([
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
