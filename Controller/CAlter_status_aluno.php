<?php
include '../Controller/CConexao.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $idAluno = (int) $_GET['id'];

    try {
        $conexao = new CConexao();
        $conn = $conexao->getConnection();

        $stmt = $conn->prepare("UPDATE aluno SET ativo = IF(ativo = 1, 0, 1), alert = IF(ativo = 0, 0, alert) WHERE idAluno = :id");
        $stmt->bindParam(':id', $idAluno, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode(['sucesso' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'ID inválido']);
}
