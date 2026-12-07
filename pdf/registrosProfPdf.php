<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$idProf = isset($_GET['idProf']) ? intval($_GET['idProf']) : 0;
$where = $idProf > 0 ? "WHERE prof.idProf = $idProf" : "";

$sql = "SELECT
    emprestimo.idEmprestimo,
    prof.NomeProf AS Professor,
    DATE_FORMAT(emprestimo.DataEmprestimo, '%d/%m/%Y') AS DataEmprestimoFormatada,
    IFNULL(DATE_FORMAT(devolucao.DataDevolucao, '%d/%m/%Y'), '-') AS DataDevolucaoFormatada,
    IFNULL(DATE_FORMAT(devolucao.DataDevolvida, '%d/%m/%Y'), '-') AS DataDevolvidaFormatada,
    CASE
        WHEN emprestimo.StatusEmprestimo = 1 THEN 'A prazo'
        WHEN emprestimo.StatusEmprestimo = 2 THEN 'Devolvido'
        WHEN emprestimo.StatusEmprestimo = 3 THEN 'Pendente'
        WHEN emprestimo.StatusEmprestimo = 4 THEN 'Extraviado'
        ELSE 'Não definido'
    END AS Estado,
    livro.NomeLivro,
    livro.Tombo
FROM emprestimo
LEFT JOIN prof ON emprestimo.prof_idProf = prof.idProf
LEFT JOIN devolucao ON emprestimo.idEmprestimo = devolucao.emprestimo_idEmprestimo
LEFT JOIN livro ON emprestimo.livro_idLivro = livro.idLivro
$where
ORDER BY emprestimo.DataEmprestimo DESC";

$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Histórico de Leitura';
$pdf->subtituloRodape = 'Relatório Institucional de Histórico do Professor';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $firstRow = $res->fetch_object();
    $nomeProf = !empty($firstRow->Professor) ? $firstRow->Professor : 'Todos os Professores';
    $res->data_seek(0);

    if ($idProf > 0) {
        $pdf->desenharIntro('Professor(a): ' . $nomeProf);
    }

    $pdf->configurarTabela(
        ['Título da Obra', 'Tombo', 'Data Empréstimo', 'Data Devolução', 'Situação'],
        [58, 22, 32, 32, 36],
        ['L', 'C', 'C', 'C', 'C']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $tombo = !empty($row->Tombo) ? $row->Tombo : '-';
        $pdf->adicionarLinha([
            $row->NomeLivro,
            $tombo,
            $row->DataEmprestimoFormatada,
            $row->DataDevolvidaFormatada,
            $row->Estado
        ], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há registros de leitura para exibir.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Registros_Professor.pdf');
