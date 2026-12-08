<?php
require_once __DIR__ . '/CConexao.php';

class GeneroController
{
    private PDO $conn;

    public function __construct(?PDO $conn = null)
    {
        if ($conn !== null) {
            $this->conn = $conn;
        } else {
            $conexao = new CConexao();
            $this->conn = $conexao->getConnection();
        }
    }

    /**
     * Lista todos os gêneros com a contagem de livros vinculados.
     */
    public function listar(): array
    {
        try {
            $sql = "SELECT g.idGenero, g.NomeGenero, COUNT(l.idLivro) AS totalLivros
                    FROM genero g
                    LEFT JOIN livro l ON l.Genero_idGenero = g.idGenero
                    GROUP BY g.idGenero, g.NomeGenero
                    ORDER BY g.NomeGenero ASC";
            $stmt = $this->conn->query($sql);
            $generos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'status' => true,
                'dados' => $generos
            ];
        } catch (PDOException $e) {
            return [
                'status' => false,
                'msg' => 'Erro ao listar gêneros: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cadastra um novo gênero após validar duplicidade e tamanho.
     */
    public function cadastrar(string $nome): array
    {
        $nome = trim($nome);
        $erro = $this->validarNome($nome);
        if ($erro !== null) {
            return ['status' => false, 'msg' => $erro];
        }

        try {
            if ($this->existeNome($nome)) {
                return ['status' => false, 'msg' => 'Já existe um gênero cadastrado com esse nome.'];
            }

            $stmt = $this->conn->prepare("INSERT INTO genero (NomeGenero) VALUES (:nome)");
            $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
            $stmt->execute();

            return [
                'status' => true,
                'msg' => 'Gênero cadastrado com sucesso!',
                'idGenero' => (int) $this->conn->lastInsertId()
            ];
        } catch (PDOException $e) {
            return [
                'status' => false,
                'msg' => 'Erro ao cadastrar gênero: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Atualiza o nome de um gênero existente.
     */
    public function editar(int $idGenero, string $nome): array
    {
        if ($idGenero <= 0) {
            return ['status' => false, 'msg' => 'Gênero inválido.'];
        }

        $nome = trim($nome);
        $erro = $this->validarNome($nome);
        if ($erro !== null) {
            return ['status' => false, 'msg' => $erro];
        }

        try {
            if (!$this->existeId($idGenero)) {
                return ['status' => false, 'msg' => 'Gênero não encontrado.'];
            }

            if ($this->existeNome($nome, $idGenero)) {
                return ['status' => false, 'msg' => 'Já existe outro gênero cadastrado com esse nome.'];
            }

            $stmt = $this->conn->prepare("UPDATE genero SET NomeGenero = :nome WHERE idGenero = :id");
            $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
            $stmt->bindValue(':id', $idGenero, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'status' => true,
                'msg' => 'Gênero atualizado com sucesso!'
            ];
        } catch (PDOException $e) {
            return [
                'status' => false,
                'msg' => 'Erro ao atualizar gênero: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Exclui um gênero caso não possua livros vinculados.
     */
    public function excluir(int $idGenero): array
    {
        if ($idGenero <= 0) {
            return ['status' => false, 'msg' => 'Gênero inválido.'];
        }

        try {
            if (!$this->existeId($idGenero)) {
                return ['status' => false, 'msg' => 'Gênero não encontrado.'];
            }

            $stmtCount = $this->conn->prepare("SELECT COUNT(*) FROM livro WHERE Genero_idGenero = :id");
            $stmtCount->bindValue(':id', $idGenero, PDO::PARAM_INT);
            $stmtCount->execute();
            $totalLivros = (int) $stmtCount->fetchColumn();

            if ($totalLivros > 0) {
                $plural = $totalLivros === 1 ? 'livro vinculado' : 'livros vinculados';
                return [
                    'status' => false,
                    'msg' => "Não é possível excluir este gênero pois há {$totalLivros} {$plural} a ele."
                ];
            }

            $stmt = $this->conn->prepare("DELETE FROM genero WHERE idGenero = :id");
            $stmt->bindValue(':id', $idGenero, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'status' => true,
                'msg' => 'Gênero excluído com sucesso!'
            ];
        } catch (PDOException $e) {
            return [
                'status' => false,
                'msg' => 'Erro ao excluir gênero: ' . $e->getMessage()
            ];
        }
    }

    private function validarNome(string $nome): ?string
    {
        if ($nome === '') {
            return 'Informe o nome do gênero.';
        }
        if (mb_strlen($nome, 'UTF-8') > 50) {
            return 'O nome do gênero deve ter no máximo 50 caracteres.';
        }
        return null;
    }

    private function existeId(int $idGenero): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM genero WHERE idGenero = :id LIMIT 1");
        $stmt->bindValue(':id', $idGenero, PDO::PARAM_INT);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }

    private function existeNome(string $nome, ?int $ignorarId = null): bool
    {
        $sql = "SELECT 1 FROM genero WHERE LOWER(NomeGenero) = LOWER(:nome)";
        if ($ignorarId !== null) {
            $sql .= " AND idGenero != :id";
        }
        $sql .= " LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nome', $nome, PDO::PARAM_STR);
        if ($ignorarId !== null) {
            $stmt->bindValue(':id', $ignorarId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }
}

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
        http_response_code(401);
        echo json_encode(['status' => false, 'msg' => 'Sessão expirada. Faça login novamente.']);
        exit;
    }

    $controller = new GeneroController();
    $action = $_REQUEST['action'] ?? 'listar';

    switch ($action) {
        case 'listar':
            echo json_encode($controller->listar());
            break;

        case 'cadastrar':
            $nome = $_POST['NomeGenero'] ?? '';
            echo json_encode($controller->cadastrar((string) $nome));
            break;

        case 'editar':
            $id = isset($_POST['idGenero']) ? (int) $_POST['idGenero'] : 0;
            $nome = $_POST['NomeGenero'] ?? '';
            echo json_encode($controller->editar($id, (string) $nome));
            break;

        case 'excluir':
            $id = isset($_POST['idGenero']) ? (int) $_POST['idGenero'] : (isset($_GET['idGenero']) ? (int) $_GET['idGenero'] : 0);
            echo json_encode($controller->excluir($id));
            break;

        default:
            http_response_code(400);
            echo json_encode(['status' => false, 'msg' => 'Ação inválida.']);
            break;
    }
    exit;
}
