<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$aluno_id = isset($_GET['aluno']) ? intval($_GET['aluno']) : 0;
$sql = "
SELECT
    a.NomeAluno AS Estudante,
    l.NomeLivro,
    l.EditoraLivro,
    l.Tombo,
    l.IBSMLivro,
    g.NomeGenero AS GeneroLivro,
    i.Idioma AS IdiomaLivro,
    au.NomeAutor,
    DATE_FORMAT(e.DataEmprestimo, '%d/%m/%Y') AS DataEmprestimoFormatada,
    IFNULL(DATE_FORMAT(d.DataDevolvida, '%d/%m/%Y'), '-') AS DataDevolvidaFormatada,
    CASE
        WHEN e.StatusEmprestimo = 1 THEN 'A prazo'
        WHEN e.StatusEmprestimo = 2 THEN 'Devolvido'
        WHEN e.StatusEmprestimo = 3 THEN 'Pendente'
        WHEN e.StatusEmprestimo = 4 THEN 'Extraviado'
        ELSE 'Não definido'
    END AS Estado
FROM emprestimo e
JOIN aluno a ON e.aluno_idAluno = a.idAluno
JOIN livro l ON e.livro_idLivro = l.idLivro
LEFT JOIN devolucao d ON e.idEmprestimo = d.emprestimo_idEmprestimo
LEFT JOIN genero g ON l.Genero_idGenero = g.idGenero
LEFT JOIN autor au ON l.autor_idAutor = au.idAutor
LEFT JOIN idioma i ON l.Idioma_idIdioma = i.idIdioma
WHERE e.aluno_idAluno = $aluno_id
ORDER BY e.DataEmprestimo DESC
";

$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Histórico Individual';
$pdf->subtituloRodape = 'Relatório Institucional de Leitura';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $dadosAluno = $res->fetch_object();
    $nomeAluno = $dadosAluno->Estudante;
    $res->data_seek(0);

    $pdf->desenharIntro('Aluno(a): ' . $nomeAluno);
    $pdf->configurarTabela(
        ['Livro', 'Autor', 'Gênero', 'Empréstimo', 'Devolvido', 'Status'],
        [54, 36, 27, 22, 22, 19],
        ['L', 'L', 'L', 'C', 'C', 'C']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $autor = !empty($row->NomeAutor) ? $row->NomeAutor : '-';
        $genero = !empty($row->GeneroLivro) ? $row->GeneroLivro : '-';
        $pdf->adicionarLinha([
            $row->NomeLivro,
            $autor,
            $genero,
            $row->DataEmprestimoFormatada,
            $row->DataDevolvidaFormatada,
            $row->Estado
        ], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há histórico de leitura para este aluno.'), 0, 1, 'C');
}

$pdf->Output('I', 'Historico_Leitura.pdf');
