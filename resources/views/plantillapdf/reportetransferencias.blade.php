

<html>
<head>
	<style>
	@page {
		margin: 0cm 0cm;
	}
	body{
		font-family: 'consolas', sans-serif;
		margin-top: 3.5cm;
		margin-left: 0.7cm;
		margin-right: 0.7cm;
		margin-bottom: 1cm;
		width: 21.59cm;
	}
	hr{
		margin: 0;
		border-top: 1px solid rgb(0, 0, 0);
	}
	#customers {
		border-collapse: collapse;
		font-size: 5pt;
	}
	#customers td, #customers th {
		padding: 5px;
		border: 1px solid #000;
	}
	#customers th {
		text-align: left;
		background-color: #ddd;
		color: black;
	}
	#customers thead { display: table-header-group; }
	.eslogan{
		font-size: xx-small;
		font-style: italic;
	}
	#cabecera tr td{
		margin:0;
		padding:0;
		font-size: 6pt;
	}
	header {
		position: fixed;
		top: 1cm;
		left: 1cm;
		right: 1cm;
		height: 3cm;
		}
	footer {
		position: absolute;
		bottom: 0cm;
		left: 0.5cm;
		right: 0cm;
		height: 1.5cm;
	}
	footer table{
		width: 29cm;
		border-collapse: collapse;
		border:solid, 1px;
	}
	.page-break {
	    page-break-after: always;
	}
</style>
</head>
<body>
	<header>
		<div style="width: 18cm; height: 3cm;">
            <table>
                <tr>
                    <td>
                        <div style="width: 4cm; height: 2.5cm; text-align: center;">
                            <img src="img/emi.jpg" alt="" style="width: auto; height: 1.5cm; ">
                        </div>
                    </td>
                    <td>
                        <div style="width: 14cm; height: 2.2cm;">
                            <p style="margin-top: 0.5cm; text-align: center;" >
                                <b>ESCUELA MILITAR DE INGENIERÍA</b>
                                <br>
                                <b style="font-size: 8pt;">{{$titulo}}</b>
                                <br>
                                <b style="font-size: 6pt;">{{$fechatitulo}} </b>
                            </p>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
	</header>
	<main>
		<table id="customers">
			<thead>
				<tr style="border: 1px solid ;">
					<th style="width: 0.5cm; text-align:center;">NRO.</th>
					<th style="width: 4cm; text-align:center;">OFICINA ANTERIOR</th>
					<th style="width: 4cm; text-align:center;">RESPONSABLE ANTERIOR</th>
					<th style="width: 4cm; text-align:center;">OFICINA ACTUAL</th>
					<th style="width: 4cm; text-align:center;">RESPONSABLE ACTUAL</th>
					<th style="width: 1cm; text-align:center;">FECHA DE TRANSFERENCIA</th>
				</tr>
			</thead>
			<tbody>
				<?php
              $contador = 1;
				?>
				@foreach ($actuales as $actual)
					@if(isset($datos[$actual->id]))
                        <tr>
                            <td style="text-align:center;" colspan="6"><b>ACTIVO: {{$actual->codigo . ' - ' . $actual->descripcion}}</b></td>
                        </tr>
                        @foreach ($datos[$actual->id] as $dato)
                            <tr>
                                <td style="text-align: center;">{{$contador++}}</td>
                                <td style="text-align: center;">{{$dato['nomofic_ant']}}</td>
                                <td style="text-align: center;">{{$dato['nomresp_ant']}}</td>
                                <td style="text-align: center;">{{$dato['nomofic_act']}}</td>
                                <td style="text-align: center;">{{$dato['nomresp_act']}}</td>
                                <td style="text-align: center;">{{$dato['fecha_asignacion']}}</td>
                            </tr>
                        @endforeach
				    @endif
				@endforeach
			</tbody>
		</table>
		
	</main>
	<script type="text/php">
     if ( isset($pdf) ) {
			$pdf->page_script('
				$font = $fontMetrics->get_font("Arial, Helvetica, sans-serif", "NORMAL");
				$pdf->text(530, 20, "Página: $PAGE_NUM de $PAGE_COUNT", $font, 7);
			');
		}
	</script>
</body>
</html>