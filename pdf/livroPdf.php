<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$sql = "SELECT DISTINCT
livro.NomeLivro,
livro.Tombo,
livro.EditoraLivro,
livro.IBSMLivro,
genero.NomeGenero AS GeneroLivro,
livro.QuantidadeLivros,
autor.NomeAutor
FROM livro
LEFT JOIN genero ON livro.Genero_idGenero = genero.idGenero
LEFT JOIN autor ON livro.Autor_idAutor = autor.idAutor
ORDER BY TRIM(livro.NomeLivro) ASC";

$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('L', 'mm', 'A4');
$pdf->tituloRelatorio = 'Relatório de Livros';
$pdf->subtituloRodape = 'Relatório Institucional de Acervo';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $pdf->desenharIntro('Abaixo estão listadas todas as obras cadastradas no acervo, com identificação de autor, tombo, gênero, editora e quantidade disponível.');
    $pdf->configurarTabela(
        ['Título da Obra', 'Autor', 'Tombo', 'Editora', 'ISBN / CDD', 'Gênero', 'Qtd'],
        [72, 48, 25, 42, 32, 33, 15],
        ['L', 'L', 'C', 'L', 'L', 'L', 'C']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $autor = !empty($row->NomeAutor) ? $row->NomeAutor : '-';
        $tombo = !empty($row->Tombo) ? $row->Tombo : '-';
        $editora = !empty($row->EditoraLivro) ? $row->EditoraLivro : '-';
        $isbn = !empty($row->IBSMLivro) ? $row->IBSMLivro : '-';
        $genero = !empty($row->GeneroLivro) ? $row->GeneroLivro : '-';
        $qtd = isset($row->QuantidadeLivros) ? $row->QuantidadeLivros : '0';

        $pdf->adicionarLinha([$row->NomeLivro, $autor, $tombo, $editora, $isbn, $genero, $qtd], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há livros cadastrados a serem exibidos.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Livros.pdf');
