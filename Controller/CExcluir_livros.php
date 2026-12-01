<?php
// excluir_livro.php

// Verifica se o ID do livro foi enviado via parâmetro GET
if (isset($_GET['id'])) {
    $idLivro = $_GET['id'];

    // Inclui o arquivo que contém a classe de conexão
    require_once('CConexao.php');

    try {
        // Cria uma instância da classe de conexão
        $conexao = new CConexao();
        $conn = $conexao->getConnection();

        // Exclui os registros de devolucao associados aos empréstimos relacionados ao livro
        $deleteDevolucaoQuery = "DELETE FROM devolucao WHERE emprestimo_idEmprestimo IN (SELECT idEmprestimo FROM emprestimo WHERE livro_idLivro = :idLivro)";
        $stmtDeleteDevolucao = $conn->prepare($deleteDevolucaoQuery);
        $stmtDeleteDevolucao->bindParam(':idLivro', $idLivro);
        $stmtDeleteDevolucao->execute();

        // Exclui os registros de emprestimo relacionados ao livro
        $deleteEmprestimoQuery = "DELETE FROM emprestimo WHERE livro_idLivro = :idLivro";
        $stmtDeleteEmprestimo = $conn->prepare($deleteEmprestimoQuery);
        $stmtDeleteEmprestimo->bindParam(':idLivro', $idLivro);
        $stmtDeleteEmprestimo->execute();

        // Busca o ID do autor
        $queryAutor = "SELECT autor_idAutor FROM livro WHERE idLivro = :idLivro";
        $stmtAutor = $conn->prepare($queryAutor);
        $stmtAutor->bindParam(':idLivro', $idLivro);
        $stmtAutor->execute();

        $idAutor = $stmtAutor->fetchColumn();

        // Exclui o livro
        $deleteLivroQuery = "DELETE FROM livro WHERE idLivro = :idLivro";
        $stmtDeleteLivro = $conn->prepare($deleteLivroQuery);
        $stmtDeleteLivro->bindParam(':idLivro', $idLivro);
        $stmtDeleteLivro->execute();

        // Verifica se o autor ainda possui livros
        $verificaAutor = "SELECT COUNT(*) FROM livro WHERE autor_idAutor = :idAutor";
        $stmtAutor = $conn->prepare($verificaAutor);
        $stmtAutor->bindParam(':idAutor', $idAutor);
        $stmtAutor->execute();

        $quantidadeLivros = $stmtAutor->fetchColumn();

        // 4. Exclui o autor se não possuir outros livros
        if ($quantidadeLivros == 0 && $idAutor !== false) {
            $deleteAutor = "DELETE FROM autor WHERE idAutor = :idAutor";
            $stmtAutor = $conn->prepare($deleteAutor);
            $stmtAutor->bindParam(':idAutor', $idAutor);
            $stmtAutor->execute();
        }

        // Verifica se a exclusão do livro foi bem-sucedida
        if ($stmtDeleteLivro->rowCount() > 0) {
            // Redireciona de volta para a página de livros após a exclusão
            header("Location: ../View/livros.php");
            exit();
        } else {
            // Se não houve exclusão, redireciona com mensagem de falha
            header("Location: ../View/livros.php?error=Falha ao excluir o livro.");
            exit();
        }
    } catch (PDOException $e) {
        // Em caso de erro na exclusão, exibe mensagem de erro
        echo "Erro na exclusão do livro: " . $e->getMessage();
    }
} else {
    // Se o ID não foi fornecido, exibe uma mensagem de erro
    echo "ID do livro não fornecido.";
    exit();
}
?>
