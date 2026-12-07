<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$sql = "SELECT aluno.NomeAluno,
aluno.idAluno,
aluno.Turma_idTurma,
aluno.ContatoAluno,
aluno.EmailAluno,
'aluno' AS tipo,
turma.nomeTurma,
turma.AnoTurma
FROM aluno
LEFT JOIN turma ON aluno.Turma_idTurma = turma.idTurma
ORDER BY TRIM(aluno.NomeAluno) ASC";

$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Relatório de Alunos';
$pdf->subtituloRodape = 'Relatório Institucional de Alunos';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $pdf->desenharIntro('Abaixo estão listados todos os alunos cadastrados no sistema, organizados por suas respectivas séries e turmas.');
    $pdf->configurarTabela(
        ['Nome do Aluno', 'Número', 'E-mail', 'Série', 'Turma'],
        [60, 34, 48, 18, 20],
        ['L', 'L', 'L', 'C', 'C']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $serie = !empty($row->AnoTurma) ? $row->AnoTurma : '-';
        $turma = !empty($row->nomeTurma) ? $row->nomeTurma : '-';
        $contato = !empty($row->ContatoAluno) ? $row->ContatoAluno : '-';
        $email = !empty($row->EmailAluno) ? $row->EmailAluno : '-';

        $pdf->adicionarLinha([$row->NomeAluno, $contato, $email, $serie, $turma], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há alunos cadastrados a serem exibidos.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Alunos.pdf');
