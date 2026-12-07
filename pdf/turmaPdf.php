<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$sql = "SELECT
            turma.AnodeInicio,
            turma.AnoTurma,
            turma.NomeTurma,
            turma.IdTurma
        FROM turma";

$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Relatório de Turmas';
$pdf->subtituloRodape = 'Relatório Institucional de Turmas';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $pdf->desenharIntro('Abaixo estão listadas todas as turmas cadastradas na instituição, divididas por ano e período de início.');
    $pdf->configurarTabela(
        ['Série / Ano', 'Identificação da Turma', 'Ano de Início'],
        [36, 99, 45],
        ['C', 'L', 'C']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $serie = !empty($row->AnoTurma) ? $row->AnoTurma : '-';
        $inicio = !empty($row->AnodeInicio) ? $row->AnodeInicio : '-';

        $pdf->adicionarLinha([$serie, $row->NomeTurma, $inicio], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há turmas cadastradas a serem exibidas.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Turmas.pdf');
