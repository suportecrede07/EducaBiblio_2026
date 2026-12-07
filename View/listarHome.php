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
    $dataRaw = trim((string) ($dados_requisicao['data'] ?? ''));
    $dataFiltro = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataRaw) ? $dataRaw : '';
    $dataInicioRaw = trim((string) ($dados_requisicao['data_inicio'] ?? ''));
    $dataFimRaw = trim((string) ($dados_requisicao['data_fim'] ?? ''));
    $dataInicio = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicioRaw) ? $dataInicioRaw : '';
    $dataFim = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFimRaw) ? $dataFimRaw : '';
    $usarPeriodo = ($dataInicio !== '' && $dataFim !== '');
    if ($usarPeriodo && $dataInicio > $dataFim) {
        [$dataInicio, $dataFim] = [$dataFim, $dataInicio];
    }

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

    // Condições de filtro (busca textual e data exata ou período)
    $condicoes = [];
    if ($busca !== '') {
        $condicoes[] = "l.NomeLivro LIKE :busca";
    }
    if ($usarPeriodo) {
        $condicoes[] = "EXISTS (
            SELECT 1
            FROM livro l2
            INNER JOIN emprestimo e2 ON l2.idLivro = e2.livro_idLivro
            WHERE LOWER(TRIM(l2.NomeLivro)) = LOWER(TRIM(l.NomeLivro))
              AND DATE(e2.DataEmprestimo) BETWEEN :dataInicioWhere AND :dataFimWhere
        )";
    } elseif ($dataFiltro !== '') {
        $condicoes[] = "EXISTS (
            SELECT 1
            FROM livro l2
            INNER JOIN emprestimo e2 ON l2.idLivro = e2.livro_idLivro
            WHERE LOWER(TRIM(l2.NomeLivro)) = LOWER(TRIM(l.NomeLivro))
              AND DATE(e2.DataEmprestimo) = :dataWhere
        )";
    }
    $where = !empty($condicoes) ? (' WHERE ' . implode(' AND ', $condicoes)) : '';

    // Total de registros filtrados
    $stmtFiltered = $conn->prepare("SELECT COUNT(DISTINCT LOWER(TRIM(l.NomeLivro))) AS total FROM livro l" . $where);
    if ($busca !== '') {
        $valorPesq = "%" . $busca . "%";
        $stmtFiltered->bindValue(':busca', $valorPesq, PDO::PARAM_STR);
    }
    if ($usarPeriodo) {
        $stmtFiltered->bindValue(':dataInicioWhere', $dataInicio, PDO::PARAM_STR);
        $stmtFiltered->bindValue(':dataFimWhere', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $stmtFiltered->bindValue(':dataWhere', $dataFiltro, PDO::PARAM_STR);
    }
    $stmtFiltered->execute();
    $recordsFiltered = intval($stmtFiltered->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $joinCondicao = "l.idLivro = e.livro_idLivro";
    if ($usarPeriodo) {
        $joinCondicao .= " AND DATE(e.DataEmprestimo) BETWEEN :dataInicioJoin AND :dataFimJoin";
    } elseif ($dataFiltro !== '') {
        $joinCondicao .= " AND DATE(e.DataEmprestimo) = :dataJoin";
    }

    // Agrupa os livros pela repetição do NomeLivro na tabela livro:
    // - qtd_total: quantidade de registros (exemplares) com o mesmo nome no banco
    // - qtd_Emprestados: soma dos empréstimos pendentes e ativos (StatusEmprestimo IN (0, 1, 3))
    // - qtd_disponivel: qtd_total - qtd_Emprestados (subtraindo somente pendentes e ativos)
    $sql = "SELECT
                MIN(l.idLivro) AS id_livro,
                MIN(TRIM(l.NomeLivro)) AS nome_livro,
                COUNT(DISTINCT l.idLivro) AS qtd_total,
                COALESCE(SUM(CASE WHEN e.StatusEmprestimo IN (0, 1, 3) THEN e.Quantidade_emp ELSE 0 END), 0) AS qtd_Emprestados,
                GREATEST(
                    0,
                    COUNT(DISTINCT l.idLivro) - COALESCE(SUM(CASE WHEN e.StatusEmprestimo IN (0, 1, 3, 4) THEN e.Quantidade_emp ELSE 0 END), 0)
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

    if ($usarPeriodo) {
        $stmt->bindValue(':dataInicioJoin', $dataInicio, PDO::PARAM_STR);
        $stmt->bindValue(':dataFimJoin', $dataFim, PDO::PARAM_STR);
        $stmt->bindValue(':dataInicioWhere', $dataInicio, PDO::PARAM_STR);
        $stmt->bindValue(':dataFimWhere', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $stmt->bindValue(':dataJoin', $dataFiltro, PDO::PARAM_STR);
        $stmt->bindValue(':dataWhere', $dataFiltro, PDO::PARAM_STR);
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

    // Valor fixo do 1º card (total de exemplares cadastrados no sistema)
    $totalFixoCard1 = intval($conn->query("SELECT COUNT(*) FROM livro")->fetchColumn() ?? 0);

    // Totais de empréstimos da data ou período selecionado para o 2º e 3º cards
    $whereCardEmp = '';
    if ($usarPeriodo) {
        $whereCardEmp = " WHERE DATE(DataEmprestimo) BETWEEN :dataInicioEmp AND :dataFimEmp";
    } elseif ($dataFiltro !== '') {
        $whereCardEmp = " WHERE DATE(DataEmprestimo) = :dataEmp";
    }
    $sqlCardEmp = "SELECT
                        COUNT(*) AS totalEmprestimos,
                        COALESCE(SUM(CASE WHEN StatusEmprestimo = 3 THEN 1 ELSE 0 END), 0) AS totalPendentes,
                        COALESCE(SUM(CASE WHEN StatusEmprestimo IN (0, 1) THEN 1 ELSE 0 END), 0) AS totalAtivos,
                        COALESCE(SUM(CASE WHEN StatusEmprestimo = 2 THEN 1 ELSE 0 END), 0) AS totalDisponiveis,
                        COALESCE(SUM(CASE WHEN StatusEmprestimo = 4 THEN 1 ELSE 0 END), 0) AS totalExtraviados,
                        COALESCE(SUM(CASE WHEN StatusEmprestimo IN (0, 1, 3, 4) THEN Quantidade_emp ELSE 0 END), 0) AS qtdEmprestadaAberta
                   FROM emprestimo" . $whereCardEmp;
    $stmtCardEmp = $conn->prepare($sqlCardEmp);
    if ($usarPeriodo) {
        $stmtCardEmp->bindValue(':dataInicioEmp', $dataInicio, PDO::PARAM_STR);
        $stmtCardEmp->bindValue(':dataFimEmp', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $stmtCardEmp->bindValue(':dataEmp', $dataFiltro, PDO::PARAM_STR);
    }
    $stmtCardEmp->execute();
    $cardEmpRow = $stmtCardEmp->fetch(PDO::FETCH_ASSOC);

    $totalPodeSerEmprestadoCard3 = max(0, $totalFixoCard1 - intval($cardEmpRow['qtdEmprestadaAberta'] ?? 0));

    echo json_encode([
        "draw" => $draw,
        "recordsTotal" => $recordsTotal,
        "recordsFiltered" => $recordsFiltered,
        "data" => $dados,
        "cards" => [
            "totalEmprestimos" => intval($cardEmpRow['totalEmprestimos'] ?? 0),
            "totalPendentes" => intval($cardEmpRow['totalPendentes'] ?? 0),
            "totalAtivos" => intval($cardEmpRow['totalAtivos'] ?? 0),
            "totalDisponiveis" => intval($cardEmpRow['totalDisponiveis'] ?? 0),
            "totalExtraviados" => intval($cardEmpRow['totalExtraviados'] ?? 0),
            "totalExemplares" => $totalFixoCard1,
            "totalPodeSerEmprestado" => $totalPodeSerEmprestadoCard3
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