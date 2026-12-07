<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$sqlAlunos = "SELECT emprestimo.idEmprestimo, aluno.NomeAluno AS Leitor, turma.NomeTurma AS Turma, turma.AnoTurma, livro.NomeLivro AS Livro, emprestimo.StatusEmprestimo AS Estado, IFNULL(DATE_FORMAT(devolucao.DataDevolucao, '%d/%m/%Y'), '-') AS DataDevolucaoFmt
FROM emprestimo
INNER JOIN aluno ON emprestimo.aluno_idAluno = aluno.idAluno
INNER JOIN livro ON emprestimo.livro_idLivro = livro.idLivro
INNER JOIN turma ON aluno.Turma_idTurma = turma.IdTurma
LEFT JOIN devolucao ON emprestimo.idEmprestimo = devolucao.emprestimo_idEmprestimo WHERE emprestimo.StatusEmprestimo = 1";

$sqlProfessores = "SELECT emprestimo.idEmprestimo, prof.NomeProf AS Leitor, 'Professor' AS Turma, '' AS AnoTurma, livro.NomeLivro AS Livro, emprestimo.StatusEmprestimo AS Estado, IFNULL(DATE_FORMAT(devolucao.DataDevolucao, '%d/%m/%Y'), '-') AS DataDevolucaoFmt
FROM emprestimo
INNER JOIN prof ON emprestimo.prof_idProf = prof.idProf
INNER JOIN livro ON emprestimo.livro_idLivro = livro.idLivro
LEFT JOIN devolucao ON emprestimo.idEmprestimo = devolucao.emprestimo_idEmprestimo WHERE emprestimo.StatusEmprestimo = 1";

$sql = "($sqlAlunos) UNION ($sqlProfessores)";
$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Empréstimos Ativos (A Prazo)';
$pdf->subtituloRodape = 'Relatório Institucional de Empréstimos Ativos';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $pdf->desenharIntro('Abaixo estão listados todos os empréstimos ativos dentro do prazo regular de devolução.');
    $pdf->configurarTabela(
        ['Título do Livro', 'Leitor (Aluno / Professor)', 'Turma / Vínculo', 'Prazo para Devolução'],
        [63, 50, 31, 36],
        ['L', 'L', 'L', 'C']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $turma = !empty($row->AnoTurma) ? $row->AnoTurma . ' ' . $row->Turma : $row->Turma;
        $pdf->adicionarLinha([$row->Livro, $row->Leitor, $turma, $row->DataDevolucaoFmt], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há empréstimos ativos no momento.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Emprestimos_Ativos.pdf');
