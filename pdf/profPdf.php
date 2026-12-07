<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$sql = "SELECT prof.idProf,
prof.NomeProf,
prof.EmailProf,
prof.MateriaProf
FROM prof
ORDER BY TRIM(prof.NomeProf) ASC";

$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Relatório de Professores';
$pdf->subtituloRodape = 'Relatório Institucional de Professores';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $pdf->desenharIntro('Abaixo estão listados todos os professores cadastrados no sistema e suas respectivas disciplinas de atuação.');
    $pdf->configurarTabela(
        ['Nome do Professor', 'Contato / E-mail', 'Disciplina'],
        [72, 63, 45],
        ['L', 'L', 'L']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $email = !empty($row->EmailProf) ? $row->EmailProf : '-';
        $materia = !empty($row->MateriaProf) ? $row->MateriaProf : '-';

        $pdf->adicionarLinha([$row->NomeProf, $email, $materia], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há professores cadastrados a serem exibidos.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Professores.pdf');
