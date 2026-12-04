<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/CConexao.php';

if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    http_response_code(403);
    echo json_encode(['status' => false, 'msg' => 'Usuário não autenticado.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => false, 'msg' => 'Método não permitido.']);
    exit();
}

$idEmprestimo = isset($_POST['idEmprestimo']) ? (int) $_POST['idEmprestimo'] : 0;
$dataCobranca = trim((string) ($_POST['data_cobranca'] ?? ''));

if ($idEmprestimo <= 0) {
    echo json_encode(['status' => false, 'msg' => 'Empréstimo inválido.']);
    exit();
}

if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dataCobranca, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
    echo json_encode(['status' => false, 'msg' => 'Informe uma data de cobrança válida.']);
    exit();
}

try {
    $conexao = new CConexao();
    $conn = $conexao->getConnection();

    $stmt = $conn->prepare("UPDATE emprestimo SET DataCobranca = :data WHERE idEmprestimo = :id");
    $stmt->bindValue(':data', $dataCobranca, PDO::PARAM_STR);
    $stmt->bindValue(':id', $idEmprestimo, PDO::PARAM_INT);
    $stmt->execute();

    $dataFormatada = $m[3] . '/' . $m[2] . '/' . $m[1];
    echo json_encode([
        'status' => true,
        'msg' => "Cobrança registrada para {$dataFormatada}.",
        'data_cobranca' => $dataCobranca,
        'data_formatada' => $dataFormatada,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => false, 'msg' => 'Erro ao salvar cobrança: ' . $e->getMessage()]);
}
