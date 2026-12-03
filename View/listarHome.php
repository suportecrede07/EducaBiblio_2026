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

    // Mapeamento de colunas para ordenação segura (mesma ordem do <thead> em inicio.php)
    $colunasOrdenacao = [
        0 => 'id_livro',
        1 => 'nome_livro',
        2 => 'qtd_total',
        3 => 'qtd_Emprestados',
        4 => 'qtd_disponivel'
    ];

    $orderColIndex = intval($dados_requisicao['order'][0]['column'] ?? 1);
    $orderDir = (isset($dados_requisicao['order'][0]['dir']) && strtoupper($dados_requisicao['order'][0]['dir']) === 'DESC') ? 'DESC' : 'ASC';
    $orderBy = $colunasOrdenacao[$orderColIndex] ?? 'nome_livro';

    // Total de títulos únicos (agrupados pela repetição do nome do livro)
    $stmtTotal = $conn->prepare("SELECT COUNT(DISTINCT LOWER(TRIM(NomeLivro))) AS total FROM livro");
    $stmtTotal->execute();
    $recordsTotal = intval($stmtTotal->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    // Condições de filtro (busca textual e ano)
    $condicoes = [];
    if ($busca !== '') {
        $condicoes[] = "l.NomeLivro LIKE :busca";
    }
    if ($ano > 0) {
        $condicoes[] = "EXISTS (
            SELECT 1
            FROM livro l2
            INNER JOIN emprestimo e2 ON l2.idLivro = e2.livro_idLivro
            WHERE LOWER(TRIM(l2.NomeLivro)) = LOWER(TRIM(l.NomeLivro))
              AND YEAR(e2.DataEmprestimo) = :anoWhere
        )";
    }
    $where = !empty($condicoes) ? (' WHERE ' . implode(' AND ', $condicoes)) : '';

    // Total de registros filtrados
    $stmtFiltered = $conn->prepare("SELECT COUNT(DISTINCT LOWER(TRIM(l.NomeLivro))) AS total FROM livro l" . $where);
    if ($busca !== '') {
        $valorPesq = "%" . $busca . "%";
        $stmtFiltered->bindValue(':busca', $valorPesq, PDO::PARAM_STR);
    }
    if ($ano > 0) {
        $stmtFiltered->bindValue(':anoWhere', $ano, PDO::PARAM_INT);
    }
    $stmtFiltered->execute();
    $recordsFiltered = intval($stmtFiltered->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $joinCondicao = "l.idLivro = e.livro_idLivro";
    if ($ano > 0) {
        $joinCondicao .= " AND YEAR(e.DataEmprestimo) = :anoJoin";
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
        $stmt->bindValue(':anoJoin', $ano, PDO::PARAM_INT);
        $stmt->bindValue(':anoWhere', $ano, PDO::PARAM_INT);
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
            intval($row['qtd_Emprestados']),
            intval($row['qtd_disponivel'])
        ];
    }

    // Calcula os totais para os cards de inicio.php respeitando o filtro de ano
    $whereAnoOnly = '';
    if ($ano > 0) {
        $whereAnoOnly = " WHERE EXISTS (
            SELECT 1
            FROM livro l2
            INNER JOIN emprestimo e2 ON l2.idLivro = e2.livro_idLivro
            WHERE LOWER(TRIM(l2.NomeLivro)) = LOWER(TRIM(l.NomeLivro))
              AND YEAR(e2.DataEmprestimo) = :anoWhere
        )";
    }

    $sqlCards = "SELECT
                    COUNT(*) AS totalLivros,
                    COALESCE(SUM(qtd_total), 0) AS totalExemplares,
                    COALESCE(SUM(qtd_Emprestados), 0) AS totalEmprestadosAgora,
                    COALESCE(SUM(qtd_atrasados), 0) AS totalAtrasados,
                    COALESCE(SUM(qtd_disponivel), 0) AS totalPodeSerEmprestado
                FROM (
                    SELECT
                        COUNT(DISTINCT l.idLivro) AS qtd_total,
                        COALESCE(SUM(CASE WHEN e.StatusEmprestimo <> 2 THEN e.Quantidade_emp ELSE 0 END), 0) AS qtd_Emprestados,
                        COALESCE(SUM(CASE WHEN e.StatusEmprestimo = 3 THEN e.Quantidade_emp ELSE 0 END), 0) AS qtd_atrasados,
                        GREATEST(
                            0,
                            COUNT(DISTINCT l.idLivro) - COALESCE(SUM(CASE WHEN e.StatusEmprestimo <> 2 THEN e.Quantidade_emp ELSE 0 END), 0)
                        ) AS qtd_disponivel
                    FROM livro l
                    LEFT JOIN emprestimo e ON $joinCondicao
                    $whereAnoOnly
                    GROUP BY LOWER(TRIM(l.NomeLivro))
                ) AS resumo";

    $stmtCards = $conn->prepare($sqlCards);
    if ($ano > 0) {
        $stmtCards->bindValue(':anoJoin', $ano, PDO::PARAM_INT);
        $stmtCards->bindValue(':anoWhere', $ano, PDO::PARAM_INT);
    }
    $stmtCards->execute();
    $cardsRow = $stmtCards->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "draw" => $draw,
        "recordsTotal" => $recordsTotal,
        "recordsFiltered" => $recordsFiltered,
        "data" => $dados,
        "cards" => [
            "totalLivros" => intval($cardsRow['totalLivros'] ?? 0),
            "totalExemplares" => intval($cardsRow['totalExemplares'] ?? 0),
            "totalEmprestadosAgora" => intval($cardsRow['totalEmprestadosAgora'] ?? 0),
            "totalAtrasados" => intval($cardsRow['totalAtrasados'] ?? 0),
            "totalPodeSerEmprestado" => intval($cardsRow['totalPodeSerEmprestado'] ?? 0)
        ]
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