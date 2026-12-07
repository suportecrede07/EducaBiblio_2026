<?php
    // Incluindo conexao com banco de dados
    include_once '../Controller/CConexao.php';
    $conexao = new CConexao();
    $conn = $conexao->getConnection();

    // Recebendo os dados da requisição
    $dados_requisicao = $_REQUEST;

    // Recebendo e validando os dados do filtro de data
    $dataRaw = trim((string) ($dados_requisicao['data'] ?? ''));
    $dataFiltro = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataRaw) ? $dataRaw : '';
    
    $dataInicioRaw = trim((string) ($dados_requisicao['data_inicio'] ?? ''));
    $dataFimRaw = trim((string) ($dados_requisicao['data_fim'] ?? ''));
    $dataInicio = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicioRaw) ? $dataInicioRaw : '';
    $dataFim = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFimRaw) ? $dataFimRaw : '';
    
    $usarPeriodo = ($dataInicio !== '' && $dataFim !== '');
    if ($usarPeriodo && $dataInicio > $dataFim) {
        [$dataInicio, $dataFim] = [$dataFim, $dataInicio]; // Inverte se as datas estiverem erradas
    }

    // Condições de data (Atenção: Confirme se a coluna se chama mesmo "DataCadastro" na tabela 'livro')
    $condicoes = [];
    if ($usarPeriodo) {
        $condicoes[] = "DATE(livro.DataCadastro) BETWEEN :dataInicio AND :dataFim";
    } elseif ($dataFiltro !== '') {
        $condicoes[] = "DATE(livro.DataCadastro) = :dataFiltro";
    }

    // Condição de busca de texto
    $busca_value = $dados_requisicao['search']['value'] ?? '';
    if (!empty($busca_value)) {
        $condicoes[] = "(livro.NomeLivro LIKE :busca OR livro.Tombo LIKE :busca OR genero.NomeGenero LIKE :busca OR idioma.Idioma LIKE :busca OR autor.NomeAutor LIKE :busca)";
    }

    $where = !empty($condicoes) ? (' WHERE ' . implode(' AND ', $condicoes)) : '';

    // Obtendo registros totais (com filtro aplicado, se houver)
    $query_Quantidade_Livros = "SELECT COUNT(livro.idLivro) AS Quantidade_li 
                                FROM livro 
                                LEFT JOIN genero ON livro.Genero_idGenero = genero.idGenero
                                LEFT JOIN autor ON livro.autor_idAutor = autor.idAutor
                                LEFT JOIN idioma ON livro.Idioma_idIdioma = idioma.idIdioma
                                $where";
                                
    $result_Quantidade_Livros = $conn->prepare($query_Quantidade_Livros);
    
    if ($usarPeriodo) {
        $result_Quantidade_Livros->bindValue(':dataInicio', $dataInicio, PDO::PARAM_STR);
        $result_Quantidade_Livros->bindValue(':dataFim', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $result_Quantidade_Livros->bindValue(':dataFiltro', $dataFiltro, PDO::PARAM_STR);
    }
    
    if (!empty($busca_value)) {
        // CORREÇÃO: Utilizando "%" no lugar de "\%"
        $valor_pesq = "%" . $busca_value . "%";
        $result_Quantidade_Livros->bindValue(':busca', $valor_pesq, PDO::PARAM_STR);
    }
    
    $result_Quantidade_Livros->execute();
    $row_Quantidade_Livros = $result_Quantidade_Livros->fetch(PDO::FETCH_ASSOC);

    // CORREÇÃO: Extraindo e forçando as variáveis para números inteiros (Segurança e Validação)
    $inicio = isset($dados_requisicao['start']) ? intval($dados_requisicao['start']) : 0;
    $quantidade = isset($dados_requisicao['length']) ? intval($dados_requisicao['length']) : 10;

    // Consulta principal
    $sqlLivros = "SELECT
        livro.idLivro,
        livro.NomeLivro,
        livro.EditoraLivro,
        livro.Tombo,
        livro.IBSMLivro,
        livro.QuantidadeLivros,
        genero.NomeGenero AS GeneroLivro,
        idioma.Idioma AS IdiomaLivro,
        autor.NomeAutor
    FROM
        livro
    LEFT JOIN genero ON livro.Genero_idGenero = genero.idGenero
    LEFT JOIN autor ON livro.autor_idAutor = autor.idAutor
    LEFT JOIN idioma ON livro.Idioma_idIdioma = idioma.idIdioma
    $where";
    
    // CORREÇÃO: O MySQL não aceita LIMIT -1 (quando escolhemos ver "Tudo" no DataTables)
    if ($quantidade != -1) {
        $sqlLivros .= " LIMIT :inicio, :quantidade";
    }
        
    $result_Livros = $conn->prepare($sqlLivros);

    // Aplicando os bindings corretamente no MySQL
    if ($quantidade != -1) {
        $result_Livros->bindValue(':inicio', $inicio, PDO::PARAM_INT); 
        $result_Livros->bindValue(':quantidade', $quantidade, PDO::PARAM_INT);
    }

    if ($usarPeriodo) {
        $result_Livros->bindValue(':dataInicio', $dataInicio, PDO::PARAM_STR);
        $result_Livros->bindValue(':dataFim', $dataFim, PDO::PARAM_STR);
    } elseif ($dataFiltro !== '') {
        $result_Livros->bindValue(':dataFiltro', $dataFiltro, PDO::PARAM_STR);
    }
    
    if (!empty($busca_value)) {
        $result_Livros->bindValue(':busca', $valor_pesq, PDO::PARAM_STR);
    }

    // Executar a Query
    $result_Livros->execute();

    $dados = [];
    while($row_Li = $result_Livros->fetch(PDO::FETCH_ASSOC)) {
        extract($row_Li);
        
        $registro = [];
        $registro[] = $idLivro;
        $registro[] = $NomeLivro;
        $registro[] = !empty($NomeAutor) ? $NomeAutor : '-';
        $registro[] = $EditoraLivro;
        $registro[] = $Tombo;
        $registro[] = $GeneroLivro;
        $registro[] = $IdiomaLivro;
        $registro[] = "<button type='button' class='btn btn-outline-primary' id='$idLivro' onclick='visLivro($idLivro)'><i class='fas fa-eye'></i></button>";
        $registro[] = "<button type='button' class='btn btn-outline-warning' id='$idLivro' onclick='editLivro($idLivro)'><i class='fas fa-pen'></i></button>";
        $registro[] = "<button type='button' class='btn btn-outline-danger' id='$idLivro' onclick='excluirLivro($idLivro)'><i class='fas fa-trash-alt'></i></button>";
        $dados[] = $registro;
    }

    $resultado = [
        "draw" => intval($dados_requisicao['draw'] ?? 1),
        "recordsTotal" => intval($row_Quantidade_Livros['Quantidade_li'] ?? 0),
        "recordsFiltered" => intval($row_Quantidade_Livros['Quantidade_li'] ?? 0),
        "data" => $dados
    ];

    echo json_encode($resultado);
?>