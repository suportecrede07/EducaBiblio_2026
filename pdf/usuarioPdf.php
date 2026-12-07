<?php
include 'config.php';
require_once 'fpdf_relatorio.php';
date_default_timezone_set('America/Fortaleza');

$sql = "SELECT
usuario.NomeUsuario,
usuario.idUsuario,
usuario.UserUsuario,
usuario.EmailUsuario,
usuario.camfoto
FROM usuario
ORDER BY TRIM(usuario.NomeUsuario) ASC";

$res = $conn->query($sql);

$pdf = new EducaBiblioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Relatório de Usuários';
$pdf->subtituloRodape = 'Relatório Institucional de Usuários';
$pdf->AddPage();

if ($res && $res->num_rows > 0) {
    $pdf->desenharIntro('Abaixo estão listados todos os operadores e bibliotecários cadastrados com acesso ao sistema.');
    $pdf->configurarTabela(
        ['Nome Completo', 'Login / Usuário', 'E-mail de Contato'],
        [72, 45, 63],
        ['L', 'L', 'L']
    );

    $zebra = false;
    while ($row = $res->fetch_object()) {
        $email = !empty($row->EmailUsuario) ? $row->EmailUsuario : '-';

        $pdf->adicionarLinha([$row->NomeUsuario, $row->UserUsuario, $email], $zebra);
        $zebra = !$zebra;
    }
} else {
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(102, 102, 102);
    $pdf->Cell(0, 15, $pdf->txt('Não há usuários cadastrados a serem exibidos.'), 0, 1, 'C');
}

$pdf->Output('I', 'Relatorio_Usuarios.pdf');
