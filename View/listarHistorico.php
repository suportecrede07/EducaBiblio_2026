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
        0 => 'e.idEmprestimo',
        1 => 'l.NomeLivro',
        2 => 'NomeLeitor',
        3 => 'e.DataEmprestimo',
        4 => 'd.DataDevolvida',
        5 => 'Estado'
    ];

    $orderColIndex = intval($dados_requisicao['order'][0]['column'] ?? 0);
    $orderDir = (isset($dados_requisicao['order'][0]['dir']) && strtoupper($dados_requisicao['order'][0]['dir']) === 'ASC') ? 'ASC' : 'DESC';
    $orderBy = $colunasOrdenacao[$orderColIndex] ?? 'e.idEmprestimo';

    // Total de empréstimos registrados
    $stmtTotal = $conn->prepare("SELECT COUNT(idEmprestimo) AS total FROM emprestimo");
    $stmtTotal->execute();
    $recordsTotal = intval($stmtTotal->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $estadoExpr = "CASE
        WHEN e.StatusEmprestimo = 1 THEN 'Ativo'
        WHEN e.StatusEmprestimo = 2 THEN 'Devolvido'
        WHEN e.StatusEmprestimo = 3 THEN 'Atrasado'
        ELSE 'Ativo'
    END";

    // Condições de filtro (data exata ou período e pesquisa textual)
    $condicoes = [];
    if ($usarPeriodo) {
        $condicoes[] = "DATE(e.DataEmprestimo) BETWEEN :dataInicio AND :dataFim";
    } elseif ($dataFiltro !== '') {
        $condicoes[] = "DATE(e.DataEmprestimo) = :dataFiltro";
    }
    if ($busca !== '') {
        $condicoes[] = "(
            l.NomeLivro LIKE :buscaLivro
            OR a.NomeAluno LIKE :buscaAluno
            OR p.NomeProf LIKE :buscaProf
            OR ($estadoExpr) LIKE :buscaEstado
        )";
    }
    $where = !empty($condicoes) ? (' WHERE ' . implode(' AND ', $condicoes)) : '';

    // Total de registros filtrados
    $sqlFiltered = "SELECT COUNT(e.idEmprestimo) AS total
                    FROM emprestimo e
                    LEFT JOIN aluno a ON e.aluno_idAluno = a.idAluno
                    INNER JOIN livro l ON e.livro_idLivro = l.idLivro
                    LEFT JOIN prof p ON e.prof_idProf = p.idProf
                    $where";

    $stmtFiltered = $conn->prepare($sqlFiltered);
    if ($usarPeriodo) {
        $stmtFiltered->bindValue(':dataInicio', $dataInicio, PDO::PARAM_STR);
        $stmtFiltered->bindValue(':dataFim', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $stmtFiltered->bindValue(':dataFiltro', $dataFiltro, PDO::PARAM_STR);
    }
    if ($busca !== '') {
        $valorPesq = "%" . $busca . "%";
        $stmtFiltered->bindValue(':buscaLivro', $valorPesq, PDO::PARAM_STR);
        $stmtFiltered->bindValue(':buscaAluno', $valorPesq, PDO::PARAM_STR);
        $stmtFiltered->bindValue(':buscaProf', $valorPesq, PDO::PARAM_STR);
        $stmtFiltered->bindValue(':buscaEstado', $valorPesq, PDO::PARAM_STR);
    }
    $stmtFiltered->execute();
    $recordsFiltered = intval($stmtFiltered->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    // Consulta principal
    $sql = "SELECT
                e.idEmprestimo,
                l.NomeLivro AS TituloLivro,
                COALESCE(NULLIF(TRIM(a.NomeAluno), ''), NULLIF(TRIM(p.NomeProf), ''), '-') AS NomeLeitor,
                DATE_FORMAT(e.DataEmprestimo, '%d/%m/%Y') AS DataEmprestimoFormatada,
                IFNULL(DATE_FORMAT(d.DataDevolvida, '%d/%m/%Y'), '--/--/----') AS DataDevolvidaFormatada,
                ($estadoExpr) AS Estado
            FROM emprestimo e
            LEFT JOIN aluno a ON e.aluno_idAluno = a.idAluno
            INNER JOIN livro l ON e.livro_idLivro = l.idLivro
            LEFT JOIN prof p ON e.prof_idProf = p.idProf
            LEFT JOIN devolucao d ON e.idEmprestimo = d.emprestimo_idEmprestimo
            $where
            ORDER BY $orderBy $orderDir";

    if ($length > 0) {
        $sql .= " LIMIT :inicio, :quantidade";
    }

    $stmt = $conn->prepare($sql);
    if ($usarPeriodo) {
        $stmt->bindValue(':dataInicio', $dataInicio, PDO::PARAM_STR);
        $stmt->bindValue(':dataFim', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $stmt->bindValue(':dataFiltro', $dataFiltro, PDO::PARAM_STR);
    }
    if ($busca !== '') {
        $valorPesq = "%" . $busca . "%";
        $stmt->bindValue(':buscaLivro', $valorPesq, PDO::PARAM_STR);
        $stmt->bindValue(':buscaAluno', $valorPesq, PDO::PARAM_STR);
        $stmt->bindValue(':buscaProf', $valorPesq, PDO::PARAM_STR);
        $stmt->bindValue(':buscaEstado', $valorPesq, PDO::PARAM_STR);
    }
    if ($length > 0) {
        $stmt->bindValue(':inicio', $start, PDO::PARAM_INT);
        $stmt->bindValue(':quantidade', $length, PDO::PARAM_INT);
    }

    $stmt->execute();

    $dados = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $dados[] = [
            intval($row['idEmprestimo']),
            $row['TituloLivro'],
            $row['NomeLeitor'],
            $row['DataEmprestimoFormatada'],
            $row['DataDevolvidaFormatada'],
            $row['Estado']
        ];
    }

    // Totais para os cards de dados.php filtrados por data exata ou período
    $whereDataCards = '';
    if ($usarPeriodo) {
        $whereDataCards = " WHERE DATE(DataEmprestimo) BETWEEN :dataInicio AND :dataFim";
    } elseif ($dataFiltro !== '') {
        $whereDataCards = " WHERE DATE(DataEmprestimo) = :dataFiltro";
    }
    $sqlCards = "SELECT
                    COUNT(*) AS totalEmprestimos,
                    COALESCE(SUM(CASE WHEN StatusEmprestimo = 2 THEN 1 ELSE 0 END), 0) AS totalDevolvidos,
                    COALESCE(SUM(CASE WHEN StatusEmprestimo IN (1, 3) THEN 1 ELSE 0 END), 0) AS totalPendencias,
                    COALESCE(SUM(CASE WHEN StatusEmprestimo = 3 THEN 1 ELSE 0 END), 0) AS totalAtrasados
                FROM emprestimo" . $whereDataCards;
    $stmtCards = $conn->prepare($sqlCards);
    if ($usarPeriodo) {
        $stmtCards->bindValue(':dataInicio', $dataInicio, PDO::PARAM_STR);
        $stmtCards->bindValue(':dataFim', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $stmtCards->bindValue(':dataFiltro', $dataFiltro, PDO::PARAM_STR);
    }
    $stmtCards->execute();
    $cardsRow = $stmtCards->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "draw" => $draw,
        "recordsTotal" => $recordsTotal,
        "recordsFiltered" => $recordsFiltered,
        "data" => $dados,
        "cards" => [
            "totalEmprestimos" => intval($cardsRow['totalEmprestimos'] ?? 0),
            "totalDevolvidos" => intval($cardsRow['totalDevolvidos'] ?? 0),
            "totalPendencias" => intval($cardsRow['totalPendencias'] ?? 0),
            "totalAtrasados" => intval($cardsRow['totalAtrasados'] ?? 0)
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
