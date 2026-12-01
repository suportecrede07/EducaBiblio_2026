
<?php

include_once '../Controller/CConexao.php';
require_once '../Controller/CCad_livro.php';

$conexao = new CConexao();
$conn = $conexao->getConnection();

$dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

if (empty($dados['idLivro'])) {
    $retorna = [
        'status' => false,
        'msg' => 'Tente mais tarde!'
    ];

} elseif (empty($dados['NomeLivro'])) {
    $retorna = [
        'status' => false,
        'msg' => 'Erro: Necessário preencher o campo nome!'
    ];

} elseif (empty($dados['EditoraLivro'])) {
    $retorna = [
        'status' => false,
        'msg' => 'Erro: Necessário preencher o campo editora!'
    ];

} elseif (empty($dados['TomboLivro'])) {
    $retorna = [
        'status' => false,
        'msg' => 'Erro: Necessário preencher o campo tombo!'
    ];

} elseif (empty($dados['generoLivro'])) {
    $retorna = [
        'status' => false,
        'msg' => 'Erro: Necessário selecionar um gênero!'
    ];

} elseif (empty($dados['idiomaLivro'])) {
    $retorna = [
        'status' => false,
        'msg' => 'Erro: Necessário selecionar um idioma!'
    ];

} else {

    try {

        // Inicia a transação
        $conn->beginTransaction();

        // Busca o autor atualmente associado ao livro
        $queryAutor = "SELECT autor_idAutor FROM livro WHERE idLivro = :idLivro";

        $stmtAutor = $conn->prepare($queryAutor);
        $stmtAutor->bindParam(':idLivro', $dados['idLivro']);
        $stmtAutor->execute();

        $idAutor = $stmtAutor->fetchColumn();

        // Verifica se o livro existe
        if ($idAutor === false) {
            throw new Exception("Livro não encontrado.");
        }

        // Se o livro já possui um autor, atualiza seu nome
        if ($idAutor !== null) {

            $queryAtualizaAutor = "
                UPDATE autor
                SET NomeAutor = :NomeAutor
                WHERE idAutor = :idAutor
            ";

            $stmtAtualizaAutor = $conn->prepare($queryAtualizaAutor);
            $stmtAtualizaAutor->bindParam(':NomeAutor', $dados['NomeAutor']);
            $stmtAtualizaAutor->bindParam(':idAutor', $idAutor);
            $stmtAtualizaAutor->execute();

        } else {

            // Se não possui autor, busca ou cadastra um novo
            $livroCtrl = new LivroController();

            $idAutor = $livroCtrl->buscarOuCriarAutor(
                $conn,
                $dados['NomeAutor']
            );
        }

        // Atualiza os dados do livro
        $query_Livros = "
            UPDATE livro
            SET NomeLivro = :NomeLivro,
                EditoraLivro = :EditoraLivro,
                Tombo = :Tombo,
                Genero_idGenero = :GeneroLivro,
                Idioma_idIdioma = :IdiomaLivro,
                autor_idAutor = :idAutor
            WHERE idLivro = :idLivro
        ";

        $edit_Livros = $conn->prepare($query_Livros);

        $edit_Livros->bindParam(':idLivro', $dados['idLivro']);
        $edit_Livros->bindParam(':NomeLivro', $dados['NomeLivro']);
        $edit_Livros->bindParam(':EditoraLivro', $dados['EditoraLivro']);
        $edit_Livros->bindParam(':Tombo', $dados['TomboLivro']);
        $edit_Livros->bindParam(':GeneroLivro', $dados['generoLivro']);
        $edit_Livros->bindParam(':IdiomaLivro', $dados['idiomaLivro']);
        $edit_Livros->bindParam(':idAutor', $idAutor, PDO::PARAM_INT);

        $edit_Livros->execute();

        // Confirma as alterações
        $conn->commit();

        $retorna = [
            'status' => true,
            'msg' => '<div class="alert alert-success" role="alert">Livro e autor editados com sucesso!</div>'
        ];

    } catch (Exception $e) {

        // Desfaz as alterações em caso de erro
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $retorna = [
            'status' => false,
            'msg' => '<div class="alert alert-danger" role="alert">Erro ao editar: ' .
                    htmlspecialchars($e->getMessage()) . '</div>'
        ];
    }
}

echo json_encode($retorna);

?>
