<?php
require_once __DIR__ . '/CConexao.php';

$isCli = (php_sapi_name() === 'cli');

if (!$isCli) {
    if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
        http_response_code(403);
        exit('Acesso negado. Faça login ou execute via terminal (php Controller/CCriptografar_usuarios.php).');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

try {
    $conexao = new CConexao();
    $conn = $conexao->getConnection();

    $stmtSelect = $conn->query("SELECT idUsuario, UserUsuario, SenhaUsuario FROM usuario ORDER BY idUsuario ASC");
    $usuarios = $stmtSelect ? $stmtSelect->fetchAll(PDO::FETCH_ASSOC) : [];

    $total = count($usuarios);
    $criptografados = 0;
    $jaCriptografados = 0;
    $vazios = 0;

    $conn->beginTransaction();
    $stmtUpdate = $conn->prepare("UPDATE usuario SET SenhaUsuario = :hash WHERE idUsuario = :id");

    foreach ($usuarios as $u) {
        $id = (int) $u['idUsuario'];
        $user = (string) $u['UserUsuario'];
        $senhaAtual = (string) ($u['SenhaUsuario'] ?? '');

        if ($senhaAtual === '') {
            $vazios++;
            echo "[IGNORADO] ID {$id} ({$user}): senha vazia.\n";
            continue;
        }

        $info = password_get_info($senhaAtual);
        if (!empty($info['algo'])) {
            $jaCriptografados++;
            echo "[OK] ID {$id} ({$user}): já está criptografada.\n";
            continue;
        }

        $novoHash = password_hash($senhaAtual, PASSWORD_DEFAULT);
        $stmtUpdate->bindValue(':hash', $novoHash, PDO::PARAM_STR);
        $stmtUpdate->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtUpdate->execute();

        $criptografados++;
        echo "[CRIPTOGRAFADO] ID {$id} ({$user}): senha atualizada para hash.\n";
    }

    $conn->commit();

    echo "\nResumo:\n";
    echo "- Total de usuários: {$total}\n";
    echo "- Criptografados agora: {$criptografados}\n";
    echo "- Já estavam criptografados: {$jaCriptografados}\n";
    echo "- Senha vazia (ignorados): {$vazios}\n";
} catch (Throwable $e) {
    if (isset($conn) && $conn instanceof PDO && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo "Erro ao criptografar usuários: " . $e->getMessage() . "\n";
    exit(1);
}
