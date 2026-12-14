<?php
    //Incluindo conexao com banco de dados
    include_once '../Controller/CConexao.php';

    $conexao = new CConexao();
    $conn = $conexao->getConnection();

    //Recebendo os dados da requisição
    $dados_requisicao = $_REQUEST;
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

    //Obtendo registros
    $query_Quantidade_Emp = "SELECT COUNT(idEmprestimo) AS Quantidade_emp FROM emprestimo";
    $result_Quantidade_Emp = $conn->prepare($query_Quantidade_Emp);
    $result_Quantidade_Emp->execute();
    $row_Quantidade_Emp = $result_Quantidade_Emp->fetch(PDO::FETCH_ASSOC);
    //var_dump($row_Quantidade_Emp); 
    
    
    $fromJoins = " FROM emprestimo e
    LEFT JOIN aluno a ON e.aluno_idAluno = a.idAluno
    LEFT JOIN prof p ON e.prof_idprof = p.idprof
    LEFT JOIN livro l ON e.livro_idLivro = l.idLivro
    LEFT JOIN turma ta ON Turma_idTurma = ta.IdTurma
    LEFT JOIN turma tp ON Turma_idTurma = tp.IdTurma
    LEFT JOIN devolucao d ON e.idEmprestimo = d.emprestimo_idEmprestimo ";

    $whereSql = " WHERE e.StatusEmprestimo = 3 ";
    if(!empty($dados_requisicao['search']['value'])){
        $whereSql .= " AND l.NomeLivro like :livro ";
    }
    if ($usarPeriodo) {
        $whereSql .= " AND DATE(d.DataDevolucao) BETWEEN :dataInicio AND :dataFim ";
    } elseif ($dataFiltro !== '') {
        $whereSql .= " AND DATE(d.DataDevolucao) = :dataFiltro ";
    }

    $sqlCountFiltered = "SELECT COUNT(*) AS total" . $fromJoins . $whereSql;
    $stmtCountFiltered = $conn->prepare($sqlCountFiltered);
    if(!empty($dados_requisicao['search']['value'])){
        $valor_pesq = "%" . $dados_requisicao['search']['value'] . "%";
        $stmtCountFiltered->bindValue(':livro', $valor_pesq, PDO::PARAM_STR);
    }
    if ($usarPeriodo) {
        $stmtCountFiltered->bindValue(':dataInicio', $dataInicio, PDO::PARAM_STR);
        $stmtCountFiltered->bindValue(':dataFim', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $stmtCountFiltered->bindValue(':dataFiltro', $dataFiltro, PDO::PARAM_STR);
    }
    $stmtCountFiltered->execute();
    $recordsFiltered = intval($stmtCountFiltered->fetchColumn());

    $sqlAlunos = "SELECT e.idEmprestimo AS ID, 
    COALESCE(a.NomeAluno, p.Nomeprof) AS Leitor, 
    COALESCE(a.ContatoAluno, p.EmailProf) AS Contato,
    COALESCE(a.EmailAluno, p.EmailProf) AS Email,
    COALESCE(a.idAluno, p.idprof) AS idLeitor,
    COALESCE(ta.NomeTurma, tp.NomeTurma) AS Turma, 
    ta.AnoTurma AS Ano,
    l.NomeLivro AS Livro, 
    l.Tombo as Tombo,
    DATE_FORMAT(e.DataEmprestimo, '%d/%m/%Y') AS DataEmprestimoFormatada,
    IFNULL(DATE_FORMAT(d.DataDevolucao, '%d/%m/%Y'), '--/--/----') AS DataDevolucaoFormatada,
    IFNULL(DATE_FORMAT(d.DataDevolvida, '%d/%m/%Y'), '--/--/----') AS DataDevolvidaFormatada,
    e.StatusEmprestimo as Estado,
    DATE_FORMAT(e.DataCobranca, '%d/%m/%Y') AS DataCobrancaFormatada,
    CASE
        WHEN e.DataCobranca IS NOT NULL AND DATEDIFF(CURDATE(), e.DataCobranca) < 7 THEN 1
        ELSE 0
    END AS CobrancaAtiva" . $fromJoins . $whereSql;

    $sqlAlunos .= " ORDER BY ID desc LIMIT :inicio , :quantidade";


    $result_Emprestimos = $conn->prepare($sqlAlunos);

    $result_Emprestimos->bindParam(':inicio',$dados_requisicao['start'],PDO::PARAM_INT);
    $result_Emprestimos->bindParam(':quantidade',$dados_requisicao['length'],PDO::PARAM_INT);

    if(!empty($dados_requisicao['search']['value'])){
        $valor_pesq = "%" . $dados_requisicao['search']['value'] . "%";
        $result_Emprestimos->bindParam(':livro', $valor_pesq, PDO::PARAM_STR);
    }
    if ($usarPeriodo) {
        $result_Emprestimos->bindValue(':dataInicio', $dataInicio, PDO::PARAM_STR);
        $result_Emprestimos->bindValue(':dataFim', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $result_Emprestimos->bindValue(':dataFiltro', $dataFiltro, PDO::PARAM_STR);
    }

    $result_Emprestimos->execute();
    $dados = [];

    while($row_Emp = $result_Emprestimos->fetch(PDO::FETCH_ASSOC)) {
        $estado = "";
        $classeCSS = "";

        // Lógica para definir o estado e a classe CSS
        switch ($row_Emp['Estado']) {
            case 1:
                $estado = "Ativo";
                $classeCSS = "status process";
                break;
            case 3:
                $estado = "Pendente";
                $classeCSS = "status pending";
                break;
            case 2:
                $estado = "Devolvido";
                $classeCSS = "status completed";
                break;
        }

        //var_dump($row_Emp);
        extract($row_Emp);
        $registro = [];
        $registro[] = $ID;
        $registro[] = $Tombo;
        $registro[] = $Leitor;
        $registro[] = !empty($Contato) ? $Contato : '-';
        $registro[] = !empty($Email) ? $Email : '-';
        $registro[] = $Ano;
        $registro[] = $Turma;
        $registro[] = $Livro;
        $registro[] = $DataDevolucaoFormatada;
        $registro[] = $DataDevolvidaFormatada;
        $registro[] = "<span class='$classeCSS'> $estado </span>";
        if (intval($CobrancaAtiva) === 1 && !empty($DataCobrancaFormatada)) {
            $registro[] = "<span class='badge-cobrado' title='Cobrança ativa por 7 dias'><i class='fas fa-check-circle'></i> Cobrado em $DataCobrancaFormatada</span>";
        } else {
            $registro[] = "<button type='button' class='btn-cobrar' onclick='abrirModalCobranca($ID)' title='Registrar cobrança'><i class='fas fa-bell'></i> Cobrar</button>";
        }
        $registro[] = "<button class='btn btn-outline-primary' onclick='devolver($ID)' id='$ID'><i class='fa fa-check' aria-hidden='true'></i></button>";

        
        $dados[] = $registro;
    }
    //var_dump($dados);

    //Criando array de informações a serem retornadas para o JavaScript
    $resultado =[
        "draw" => intval($dados_requisicao['draw'] ?? 1),
        "recordsTotal" => intval($row_Quantidade_Emp['Quantidade_emp']), //Quantidade de registros
        "recordsFiltered" => $recordsFiltered, //Total de registros filtrados
        "data" => $dados //Array de dados com o registro
    ];
    //var_dump($resultado);

    $var = json_encode($resultado);
    echo $var;
?>