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
    $ano = (isset($dados_requisicao['ano']) && $dados_requisicao['ano'] !== '') ? intval($dados_requisicao['ano']) : 0;

    // Mapeamento de colunas para ordenação segura (mesma ordem do <thead> em home.php)
    $colunasOrdenacao = [
        0 => 'id_livro',
        1 => 'nome_livro',
        2 => 'qtd_total',
        3 => 'qtd_disponivel',
        4 => 'qtd_Emprestados'
    ];

    $orderColIndex = intval($dados_requisicao['order'][0]['column'] ?? 1);
    $orderDir = (isset($dados_requisicao['order'][0]['dir']) && strtoupper($dados_requisicao['order'][0]['dir']) === 'DESC') ? 'DESC' : 'ASC';
    $orderBy = $colunasOrdenacao[$orderColIndex] ?? 'nome_livro';

    // Total de títulos únicos (agrupados pela repetição do nome do livro)
    $stmtTotal = $conn->prepare("SELECT COUNT(DISTINCT LOWER(TRIM(NomeLivro))) AS total FROM livro");
    $stmtTotal->execute();
    $recordsTotal = intval($stmtTotal->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    // Filtro de pesquisa
    $where = '';
    if ($busca !== '') {
        $where = " WHERE l.NomeLivro LIKE :busca ";
    }

    // Total de registros filtrados
    $stmtFiltered = $conn->prepare("SELECT COUNT(DISTINCT LOWER(TRIM(l.NomeLivro))) AS total FROM livro l" . $where);
    if ($busca !== '') {
        $valorPesq = "%" . $busca . "%";
        $stmtFiltered->bindValue(':busca', $valorPesq, PDO::PARAM_STR);
    }
    $stmtFiltered->execute();
    $recordsFiltered = intval($stmtFiltered->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $joinCondicao = "l.idLivro = e.livro_idLivro";
    if ($ano > 0) {
        $joinCondicao .= " AND YEAR(e.DataEmprestimo) = :ano";
    }

    // Agrupa os livros pela repetição do NomeLivro na tabela livro:
    // - qtd_total: quantidade de registros (exemplares) com o mesmo nome no banco
    // - qtd_Emprestados: soma dos empréstimos em aberto (StatusEmprestimo <> 2) desses exemplares (filtrado por ano quando selecionado)
    // - qtd_disponivel: qtd_total - qtd_Emprestados
    $sql = "SELECT
                MIN(l.idLivro) AS id_livro,
                MIN(TRIM(l.NomeLivro)) AS nome_livro,
                COUNT(DISTINCT l.idLivro) AS qtd_total,
                COALESCE(SUM(CASE WHEN e.StatusEmprestimo <> 2 THEN e.Quantidade_emp ELSE 0 END), 0) AS qtd_Emprestados,
                GREATEST(
                    0,
                    COUNT(DISTINCT l.idLivro) - COALESCE(SUM(CASE WHEN e.StatusEmprestimo <> 2 THEN e.Quantidade_emp ELSE 0 END), 0)
                ) AS qtd_disponivel
            FROM livro l
            LEFT JOIN emprestimo e ON $joinCondicao
            $where
            GROUP BY LOWER(TRIM(l.NomeLivro))
            ORDER BY $orderBy $orderDir";

    if ($length > 0) {
        $sql .= " LIMIT :inicio, :quantidade";
    }

    $stmt = $conn->prepare($sql);

    if ($ano > 0) {
        $stmt->bindValue(':ano', $ano, PDO::PARAM_INT);
    }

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