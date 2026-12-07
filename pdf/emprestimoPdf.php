<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$sqlAlunos = "
    SELECT
        livro.NomeLivro AS TituloLivro,
        livro.Tombo,
        genero.NomeGenero,
        emprestimo.idEmprestimo,
        turma.NomeTurma,
        aluno.NomeAluno,
        turma.AnoTurma,
        DATE_FORMAT(emprestimo.DataEmprestimo, '%d/%m/%Y') AS DataEmprestimoFmt,
        IFNULL(DATE_FORMAT(devolucao.DataDevolucao, '%d/%m/%Y'), '-') AS DataDevolucaoFmt,
        emprestimo.Quantidade_emp,
        usuario.UserUsuario
    FROM emprestimo
    LEFT JOIN aluno ON emprestimo.aluno_idAluno = aluno.idAluno
    INNER JOIN livro ON emprestimo.livro_idLivro = livro.idLivro
    INNER JOIN genero ON livro.Genero_idGenero = genero.idGenero
    INNER JOIN turma ON aluno.Turma_idTurma = turma.IdTurma
    INNER JOIN usuario ON emprestimo.usuario_idUsuario = usuario.idUsuario
    LEFT JOIN devolucao ON emprestimo.idEmprestimo = devolucao.emprestimo_idEmprestimo";

$sqlProfessores = "
    SELECT
        livro.NomeLivro AS TituloLivro,
        livro.Tombo,
        genero.NomeGenero,
        emprestimo.idEmprestimo,
        'Professor' AS NomeTurma,
        prof.NomeProf AS NomeAluno,
        '' AS AnoTurma,
        DATE_FORMAT(emprestimo.DataEmprestimo, '%d/%m/%Y') AS DataEmprestimoFmt,
        IFNULL(DATE_FORMAT(devolucao.DataDevolucao, '%d/%m/%Y'), '-') AS DataDevolucaoFmt,
        emprestimo.Quantidade_emp,
        usuario.UserUsuario
    FROM emprestimo
    LEFT JOIN prof ON emprestimo.prof_idProf = prof.idProf
    INNER JOIN livro ON emprestimo.livro_idLivro = livro.idLivro
    INNER JOIN genero ON livro.Genero_idGenero = genero.idGenero
    INNER JOIN usuario ON emprestimo.usuario_idUsuario = usuario.idUsuario
    LEFT JOIN devolucao ON emprestimo.idEmprestimo = devolucao.emprestimo_idEmprestimo
    WHERE prof.idProf IS NOT NULL";

$sql = "($sqlAlunos) UNION ($sqlProfessores) ORDER BY DataEmprestimoFmt DESC";
$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('L', 'mm', 'A4');
$pdf->tituloRelatorio = 'Registro Geral de Empréstimos';
$pdf->subtituloRodape = 'Relatório Institucional de Empréstimos';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $pdf->desenharIntro('Abaixo estão apresentados todos os empréstimos realizados para alunos e professores registrados no sistema.');
    $pdf->configurarTabela(
        ['Título do Livro', 'Tombo', 'Leitor (Aluno / Professor)', 'Turma / Vínculo', 'Data Empréstimo', 'Atendente'],
        [67, 27, 59, 40, 37, 37],
        ['L', 'C', 'L', 'L', 'C', 'C']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $turma = !empty($row->AnoTurma) ? $row->AnoTurma . ' ' . $row->NomeTurma : $row->NomeTurma;
        $tombo = !empty($row->Tombo) ? $row->Tombo : '-';
        $pdf->adicionarLinha([
            $row->TituloLivro,
            $tombo,
            $row->NomeAluno,
            $turma,
            $row->DataEmprestimoFmt,
            $row->UserUsuario
        ], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há empréstimos registrados a serem exibidos.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Emprestimos.pdf');
