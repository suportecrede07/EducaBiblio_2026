<?php
include '../Controller/CConexao.php';
session_start();

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $idEmprestimo = (int) $_GET['id'];

    try {
        $conexao = new CConexao();
        $conn = $conexao->getConnection();

        $sql = "UPDATE emprestimo SET StatusEmprestimo = 4 WHERE idEmprestimo = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $idEmprestimo, PDO::PARAM_INT);
        $stmt->execute();

        header("Location: ../View/devolucao.php");
        exit();
    } catch (PDOException $e) {
        echo "Erro ao marcar livro como extraviado: " . $e->getMessage();
    }
} else {
    header("Location: ../View/devolucao.php");
    exit();
}
