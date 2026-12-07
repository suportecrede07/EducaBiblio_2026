<?php
header('Content-Type: application/json; charset=utf-8');
require_once('CConexao.php');

if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

$conexao = new CConexao();
$conn = $conexao->getConnection();

$turmaId = isset($_GET['turma']) && $_GET['turma'] !== '' ? intval($_GET['turma']) : 0;
$serieRanking = isset($_GET['serie_ranking']) ? trim($_GET['serie_ranking']) : '';
$anoRanking = isset($_GET['ano_ranking']) && $_GET['ano_ranking'] !== '' ? intval($_GET['ano_ranking']) : 0;
$limiteRanking = isset($_GET['limite_ranking']) ? intval($_GET['limite_ranking']) : 10;
if ($limiteRanking < 0) $limiteRanking = 10;

$generoId = isset($_GET['genero']) && $_GET['genero'] !== '' ? intval($_GET['genero']) : 0;
$anoLivros = isset($_GET['ano_livros']) && $_GET['ano_livros'] !== '' ? intval($_GET['ano_livros']) : 0;
$limiteLivros = isset($_GET['limite_livros']) ? intval($_GET['limite_livros']) : 7;
if ($limiteLivros < 0) $limiteLivros = 7;

// 1. Ranking geral dos alunos que mais leem em cada turma
$sqlRanking = "
    SELECT a.NomeAluno, CONCAT(t.AnoTurma, ' - ', t.NomeTurma) AS turmaNome, COUNT(e.idEmprestimo) AS total
    FROM emprestimo e
    INNER JOIN aluno a ON e.aluno_idAluno = a.idAluno
    INNER JOIN turma t ON a.Turma_idTurma = t.IdTurma
";
$condRanking = [];
if ($turmaId > 0) {
    $condRanking[] = "t.IdTurma = :turmaId";
}
if ($serieRanking !== '') {
    $condRanking[] = "t.AnoTurma = :serieRanking";
}
if ($anoRanking > 0) {
    $condRanking[] = "YEAR(e.DataEmprestimo) = :anoRanking";
}
if (!empty($condRanking)) {
    $sqlRanking .= " WHERE " . implode(" AND ", $condRanking) . " ";
}
$sqlRanking .= "
    GROUP BY a.idAluno, a.NomeAluno, t.IdTurma, t.AnoTurma, t.NomeTurma
    ORDER BY total DESC, a.NomeAluno ASC
";
if ($limiteRanking > 0) {
    $sqlRanking .= " LIMIT :limite ";
}

$stmtRanking = $conn->prepare($sqlRanking);
if ($turmaId > 0) {
    $stmtRanking->bindValue(':turmaId', $turmaId, PDO::PARAM_INT);
}
if ($serieRanking !== '') {
    $stmtRanking->bindValue(':serieRanking', $serieRanking, PDO::PARAM_STR);
}
if ($anoRanking > 0) {
    $stmtRanking->bindValue(':anoRanking', $anoRanking, PDO::PARAM_INT);
}
if ($limiteRanking > 0) {
    $stmtRanking->bindValue(':limite', $limiteRanking, PDO::PARAM_INT);
}
$stmtRanking->execute();
$ranking = $stmtRanking->fetchAll(PDO::FETCH_ASSOC);

// 2. Livros mais lidos (com filtro por gênero e quantidade)
$sqlLivros = "
    SELECT l.NomeLivro, g.NomeGenero, COUNT(e.idEmprestimo) AS total
    FROM emprestimo e
    INNER JOIN livro l ON e.livro_idLivro = l.idLivro
    INNER JOIN genero g ON l.Genero_idGenero = g.idGenero
";
$condLivros = [];
if ($generoId > 0) {
    $condLivros[] = "g.idGenero = :generoId";
}
if ($anoLivros > 0) {
    $condLivros[] = "YEAR(e.DataEmprestimo) = :anoLivros";
}
if (!empty($condLivros)) {
    $sqlLivros .= " WHERE " . implode(" AND ", $condLivros) . " ";
}
$sqlLivros .= "
    GROUP BY l.idLivro, l.NomeLivro, g.NomeGenero
    ORDER BY total DESC, l.NomeLivro ASC
";
if ($limiteLivros > 0) {
    $sqlLivros .= " LIMIT :limite ";
}

$stmtLivros = $conn->prepare($sqlLivros);
if ($generoId > 0) {
    $stmtLivros->bindValue(':generoId', $generoId, PDO::PARAM_INT);
}
if ($anoLivros > 0) {
    $stmtLivros->bindValue(':anoLivros', $anoLivros, PDO::PARAM_INT);
}
if ($limiteLivros > 0) {
    $stmtLivros->bindValue(':limite', $limiteLivros, PDO::PARAM_INT);
}
$stmtLivros->execute();
$livros = $stmtLivros->fetchAll(PDO::FETCH_ASSOC);

// 3. Tipo de gênero mais requisitado (Radar)
$joinEmpGeneros = "e.livro_idLivro = l.idLivro";
if ($anoLivros > 0) {
    $joinEmpGeneros .= " AND YEAR(e.DataEmprestimo) = :anoGeneros";
}
$sqlGeneros = "
    SELECT g.NomeGenero, COUNT(e.idEmprestimo) AS total
    FROM genero g
    LEFT JOIN livro l ON l.Genero_idGenero = g.idGenero
    LEFT JOIN emprestimo e ON $joinEmpGeneros
    GROUP BY g.idGenero, g.NomeGenero
    ORDER BY total DESC, g.NomeGenero ASC
";
$stmtGeneros = $conn->prepare($sqlGeneros);
if ($anoLivros > 0) {
    $stmtGeneros->bindValue(':anoGeneros', $anoLivros, PDO::PARAM_INT);
}
$stmtGeneros->execute();
$generosRadar = $stmtGeneros->fetchAll(PDO::FETCH_ASSOC);

// 4. Ranking de turmas que mais leem
$serieTurmas = isset($_GET['serie_turmas']) ? trim($_GET['serie_turmas']) : '';
$anoTurmas = isset($_GET['ano_turmas']) && $_GET['ano_turmas'] !== '' ? intval($_GET['ano_turmas']) : 0;
$limiteTurmas = isset($_GET['limite_turmas']) ? intval($_GET['limite_turmas']) : 0;
if ($limiteTurmas < 0) $limiteTurmas = 0;

$joinEmpTurmas = "e.aluno_idAluno = a.idAluno";
if ($anoTurmas > 0) {
    $joinEmpTurmas .= " AND YEAR(e.DataEmprestimo) = :anoTurmas";
}

$sqlTurmas = "
    SELECT t.IdTurma, t.AnoTurma, t.NomeTurma, COUNT(e.idEmprestimo) AS total
    FROM turma t
    LEFT JOIN aluno a ON a.Turma_idTurma = t.IdTurma
    LEFT JOIN emprestimo e ON $joinEmpTurmas
";
if ($serieTurmas !== '') {
    $sqlTurmas .= " WHERE t.AnoTurma = :serieTurmas ";
}
$sqlTurmas .= "
    GROUP BY t.IdTurma, t.AnoTurma, t.NomeTurma
    ORDER BY total DESC, t.AnoTurma ASC, t.NomeTurma ASC
";
if ($limiteTurmas > 0) {
    $sqlTurmas .= " LIMIT :limiteTurmas ";
}
$stmtTurmas = $conn->prepare($sqlTurmas);
if ($anoTurmas > 0) {
    $stmtTurmas->bindValue(':anoTurmas', $anoTurmas, PDO::PARAM_INT);
}
if ($serieTurmas !== '') {
    $stmtTurmas->bindValue(':serieTurmas', $serieTurmas, PDO::PARAM_STR);
}
if ($limiteTurmas > 0) {
    $stmtTurmas->bindValue(':limiteTurmas', $limiteTurmas, PDO::PARAM_INT);
}
$stmtTurmas->execute();
$rankingTurmas = $stmtTurmas->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'ranking' => $ranking,
    'livros' => $livros,
    'generosRadar' => $generosRadar,
    'rankingTurmas' => $rankingTurmas
], JSON_UNESCAPED_UNICODE);
