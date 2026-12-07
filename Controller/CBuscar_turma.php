<?php
include '../Controller/CConexao.php';

$conexao = new CConexao();
$conn = $conexao->getConnection();

$sql = "SELECT * FROM turma";
$stmt = $conn->query($sql);
$data = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

header('Content-Type: application/json');
echo json_encode($data);
