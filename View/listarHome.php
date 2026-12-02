<?php
header('Content-Type: application/json; charset=utf-8');

include_once '../Controller/CConexao.php';

try {
    $conexao = new CConexao();
    $conn = $conexao->getConnection();

    // Recebendo os dados da requisição do DataTables
    $dados_requisicao = $_REQUEST;

    $draw = intval($dados_requisicao['draw'] ?? 1);
    $start = max(0, intval($dados_requisicao['start'] ?? 0));
    $length = intval($dados_requisicao['length'] ?? 10);
    $busca = trim($dados_requisicao['search']['value'] ?? '');

    // Mapeamento de colunas para ordenação segura (mesma ordem do <thead> em home.php)
    $colunasOrdenacao = [
        0 => 'l.idLivro',
        1 => 'l.NomeLivro',
        2 => 'l.Quantidadelivros',
        3 => 'qtd_disponivel',
        4 => 'qtd_Emprestados'
    ];

    $orderColIndex = intval($dados_requisicao['order'][0]['column'] ?? 1);
    $orderDir = (isset($dados_requisicao['order'][0]['dir']) && strtoupper($dados_requisicao['order'][0]['dir']) === 'DESC') ? 'DESC' : 'ASC';
    $orderBy = $colunasOrdenacao[$orderColIndex] ?? 'l.NomeLivro';

    // Total de livros cadastrados no sistema
    $stmtTotal = $conn->prepare("SELECT COUNT(idLivro) AS total FROM livro");
    $stmtTotal->execute();
    $recordsTotal = intval($stmtTotal->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    // Filtro de pesquisa
    $where = '';
    if ($busca !== '') {
        $where = " WHERE l.NomeLivro LIKE :busca ";
    }

    // Total de registros filtrados
    $stmtFiltered = $conn->prepare("SELECT COUNT(l.idLivro) AS total FROM livro l" . $where);
    if ($busca !== '') {
        $valorPesq = "%" . $busca . "%";
        $stmtFiltered->bindValue(':busca', $valorPesq, PDO::PARAM_STR);
    }
    $stmtFiltered->execute();
    $recordsFiltered = intval($stmtFiltered->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    // Lista todos os livros do sistema, calcula quantos estão emprestados/pendentes de devolução (StatusEmprestimo <> 2)
    // e quantos ainda podem ser emprestados (Quantidade total - Quantidade emprestada em aberto)
    $sql = "SELECT
                l.idLivro AS id_livro,
                l.NomeLivro AS nome_livro,
                COALESCE(l.Quantidadelivros, 0) AS qtd_total,
                GREATEST(
                    0,
                    COALESCE(l.Quantidadelivros, 0) - COALESCE(SUM(CASE WHEN e.StatusEmprestimo <> 2 THEN e.Quantidade_emp ELSE 0 END), 0)
                ) AS qtd_disponivel,
                COALESCE(SUM(CASE WHEN e.StatusEmprestimo <> 2 THEN e.Quantidade_emp ELSE 0 END), 0) AS qtd_Emprestados
            FROM livro l
            LEFT JOIN emprestimo e ON l.idLivro = e.livro_idLivro
            $where
            GROUP BY l.idLivro, l.NomeLivro, l.Quantidadelivros
            ORDER BY $orderBy $orderDir";

    if ($length > 0) {
        $sql .= " LIMIT :inicio, :quantidade";
    }

    $stmt = $conn->prepare($sql);

    if ($busca !== '') {
        $valorPesq = "%" . $busca . "%";
        $stmt->bindValue(':busca', $valorPesq, PDO::PARAM_STR);
    }

    if ($length > 0) {
        $stmt->bindValue(':inicio', $start, PDO::PARAM_INT);
        $stmt->bindValue(':quantidade', $length, PDO::PARAM_INT);
    }

    $stmt->execute();

    $dados = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $dados[] = [
            intval($row['id_livro']),
            $row['nome_livro'],
            intval($row['qtd_total']),
            intval($row['qtd_disponivel']),
            intval($row['qtd_Emprestados'])
        ];
    }

    echo json_encode([
        "draw" => $draw,
        "recordsTotal" => $recordsTotal,
        "recordsFiltered" => $recordsFiltered,
        "data" => $dados
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "draw" => intval($_REQUEST['draw'] ?? 1),
        "recordsTotal" => 0,
        "recordsFiltered" => 0,
        "data" => [],
        "error" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}