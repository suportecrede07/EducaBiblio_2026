<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$dataRaw = isset($_GET['data']) ? trim((string) $_GET['data']) : '';
$dataFiltro = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataRaw) ? $dataRaw : '';
$dataInicioRaw = isset($_GET['data_inicio']) ? trim((string) $_GET['data_inicio']) : '';
$dataFimRaw = isset($_GET['data_fim']) ? trim((string) $_GET['data_fim']) : '';
$dataInicio = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicioRaw) ? $dataInicioRaw : '';
$dataFim = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFimRaw) ? $dataFimRaw : '';
$usarPeriodo = ($dataInicio !== '' && $dataFim !== '');
if ($usarPeriodo && $dataInicio > $dataFim) {
    [$dataInicio, $dataFim] = [$dataFim, $dataInicio];
}

$sql = "SELECT
emprestimo.idEmprestimo,
aluno.NomeAluno AS Estudante,
prof.NomeProf AS Professor,
DATE_FORMAT(emprestimo.DataEmprestimo, '%d/%m/%Y') AS DataEmprestimoFormatada,
IFNULL(DATE_FORMAT(devolucao.DataDevolucao, '%d/%m/%Y'), '-') AS DataDevolucaoFormatada,
IFNULL(DATE_FORMAT(devolucao.DataDevolvida, '%d/%m/%Y'), '-') AS DataDevolvidaFormatada,
CASE
    WHEN emprestimo.StatusEmprestimo = 1 THEN 'A prazo'
    WHEN emprestimo.StatusEmprestimo = 3 THEN 'Pendente'
    WHEN emprestimo.StatusEmprestimo = 2 THEN 'Devolvido'
    WHEN emprestimo.StatusEmprestimo = 4 THEN 'Extraviado'
    ELSE 'Não definido'
END AS Estado,
livro.NomeLivro
FROM emprestimo
LEFT JOIN aluno ON emprestimo.aluno_idAluno = aluno.idAluno
LEFT JOIN prof ON emprestimo.prof_idProf = prof.idProf
LEFT JOIN devolucao ON emprestimo.idEmprestimo = devolucao.emprestimo_idEmprestimo
LEFT JOIN livro ON emprestimo.livro_idLivro = livro.idLivro";

if ($usarPeriodo) {
    $sql .= " WHERE DATE(emprestimo.DataEmprestimo) BETWEEN ? AND ?";
} elseif ($dataFiltro !== '') {
    $sql .= " WHERE DATE(emprestimo.DataEmprestimo) = ?";
}

$sql .= " ORDER BY emprestimo.DataEmprestimo DESC";

if ($usarPeriodo) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $dataInicio, $dataFim);
    $stmt->execute();
    $res = $stmt->get_result();
} elseif ($dataFiltro !== '') {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $dataFiltro);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $conn->query($sql);
}

$pdf = new EducaBiblioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Histórico de Circulação';
$pdf->subtituloRodape = 'Relatório Institucional de Histórico';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $pdf->desenharIntro('Histórico completo de todas as movimentações e devoluções efetuadas na biblioteca.');
    $pdf->configurarTabela(
        ['Leitor', 'Livro', 'Empréstimo', 'Devolução Real', 'Situação'],
        [45, 54, 27, 27, 27],
        ['L', 'L', 'C', 'C', 'C']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $leitor = !empty($row->Estudante) ? $row->Estudante : (!empty($row->Professor) ? $row->Professor : '-');
        $pdf->adicionarLinha([
            $leitor,
            $row->NomeLivro,
            $row->DataEmprestimoFormatada,
            $row->DataDevolvidaFormatada,
            $row->Estado
        ], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há movimentações registradas para exibir.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Historico.pdf');
