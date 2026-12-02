<?php
// Carregar turmas para o filtro do ranking
$turmas = [];
$stmtTurmas = $conn->query("SELECT IdTurma, AnoTurma, NomeTurma FROM turma ORDER BY AnoTurma ASC, NomeTurma ASC");
if ($stmtTurmas) {
	$turmas = $stmtTurmas->fetchAll(PDO::FETCH_ASSOC);
}

// Carregar gêneros para o filtro de livros mais lidos
$generos = [];
$stmtGeneros = $conn->query("SELECT idGenero, NomeGenero FROM genero ORDER BY NomeGenero ASC");
if ($stmtGeneros) {
	$generos = $stmtGeneros->fetchAll(PDO::FETCH_ASSOC);
}

// Carregar anos dos empréstimos para os filtros (ignorando anos inválidos)
$anos = [];
$stmtAnos = $conn->query("SELECT DISTINCT YEAR(DataEmprestimo) AS ano FROM emprestimo WHERE YEAR(DataEmprestimo) >= 1900 ORDER BY ano DESC");
if ($stmtAnos) {
	$anos = $stmtAnos->fetchAll(PDO::FETCH_COLUMN);
}

// Carregar séries (AnoTurma) para o filtro do ranking
$series = [];
$stmtSeries = $conn->query("SELECT DISTINCT AnoTurma FROM turma ORDER BY AnoTurma ASC");
if ($stmtSeries) {
	$series = $stmtSeries->fetchAll(PDO::FETCH_COLUMN);
}
