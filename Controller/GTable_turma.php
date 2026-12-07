<?php
require_once('../Controller/CConexao.php');
header('Content-Type: application/json');

$conexao = new CConexao();
$pdo = $conexao->getConnection();

$query = "SELECT idTurma, AnoTurma, NomeTurma FROM turma";
$stmt = $pdo->query($query);
$result = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

echo json_encode($result);
