<?php
require_once('CConexao.php');

class CAlter_usu
{
    public function atualizarUsuario($idUsuario, $UserUsuario, $NomeUsuario, $EmailUsuario, $SenhaUsuario, $FotoUsuario, $caminhoFoto)
    {
        try {
            // Crie uma instância da classe de conexão
            $conexao = new CConexao();
            $conn = $conexao->getConnection();

            if (!empty($SenhaUsuario)) {
                $senhaHash = (password_get_info($SenhaUsuario)['algo'] === null)
                    ? password_hash($SenhaUsuario, PASSWORD_DEFAULT)
                    : $SenhaUsuario;
                $sql = "UPDATE usuario SET UserUsuario = :UserUsuario, NomeUsuario = :NomeUsuario, EmailUsuario = :EmailUsuario, SenhaUsuario = :SenhaUsuario, FotoUsuario = :FotoUsuario, camfoto = :caminhoFoto WHERE idUsuario = :idUsuario";
            } else {
                $sql = "UPDATE usuario SET UserUsuario = :UserUsuario, NomeUsuario = :NomeUsuario, EmailUsuario = :EmailUsuario, FotoUsuario = :FotoUsuario, camfoto = :caminhoFoto WHERE idUsuario = :idUsuario";
            }

            // Prepare a consulta
            $stmt = $conn->prepare($sql);

            // Associe os valores aos parâmetros da consulta
            $stmt->bindParam(':UserUsuario', $UserUsuario);
            $stmt->bindParam(':NomeUsuario', $NomeUsuario);
            $stmt->bindParam(':EmailUsuario', $EmailUsuario);
            if (!empty($SenhaUsuario)) {
                $stmt->bindParam(':SenhaUsuario', $senhaHash);
            }
            $stmt->bindParam(':FotoUsuario', $FotoUsuario);
            $stmt->bindParam(':caminhoFoto', $caminhoFoto);
            $stmt->bindParam(':idUsuario', $idUsuario);

            // Execute a consulta
            $stmt->execute();

            // Verifique se a atualização foi bem-sucedida ou se nenhum dado foi modificado
            if ($stmt->rowCount() >= 0) {
                return true; // Atualização bem-sucedida ou nenhum dado foi modificado
            } else {
                return false; // Falha na atualização
            }
        } catch (PDOException $e) {
            echo "Erro na atualização do usuário: " . $e->getMessage();
            return false; // Falha na atualização
        }
    }
}
?>
