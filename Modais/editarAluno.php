<?php

include_once '../Controller/CConexao.php';

$conexao = new CConexao();
$conn = $conexao->getConnection();

$dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

if (empty($dados['idAluno'])) {
    $retorna = ['status' => false, 'msg' => 'Tente mais tarde!'];
} elseif (empty($dados['NomeAluno'])) {
    $retorna = ['status' => false, 'msg' => 'Erro: Necessário preencher o campo nome aluno!'];
}elseif (empty($dados['AnoTurma'])) {
    $retorna = ['status' => false, 'msg' => 'Erro: Necessário preencher o campo nome!'];
}elseif (empty($dados['nomeTurma'])) {
    $retorna = ['status' => false, 'msg' => 'Erro: Necessário preencher o campo nome turma!'];
} else {
    // Busca turma atual do aluno para detectar se houve mudança de turma
    $stmtAtual = $conn->prepare("
        SELECT a.Turma_idTurma, t.AnoTurma, t.NomeTurma AS nomeTurma
        FROM aluno a
        LEFT JOIN turma t ON a.Turma_idTurma = t.IdTurma
        WHERE a.idAluno = :idAluno
        LIMIT 1
    ");
    $stmtAtual->bindParam(':idAluno', $dados['idAluno'], PDO::PARAM_INT);
    $stmtAtual->execute();
    $atual = $stmtAtual->fetch(PDO::FETCH_ASSOC);

    $novoAno = trim($dados['AnoTurma']);
    $novaTurma = trim($dados['nomeTurma']);
    $turmaMudou = !$atual || trim((string) ($atual['AnoTurma'] ?? '')) !== $novoAno || strcasecmp(trim((string) ($atual['nomeTurma'] ?? '')), $novaTurma) !== 0;

    // Se a turma mudou, verifica se já existe uma turma com esse AnoTurma e NomeTurma para vincular o aluno
    $novoIdTurma = null;
    if ($turmaMudou) {
        $stmtTurma = $conn->prepare("SELECT IdTurma FROM turma WHERE TRIM(AnoTurma) = :ano AND LOWER(TRIM(NomeTurma)) = LOWER(:nome) LIMIT 1");
        $stmtTurma->bindParam(':ano', $novoAno);
        $stmtTurma->bindParam(':nome', $novaTurma);
        $stmtTurma->execute();
        $turmaEncontrada = $stmtTurma->fetchColumn();
        if ($turmaEncontrada) {
            $novoIdTurma = (int) $turmaEncontrada;
        }
    }

    if ($novoIdTurma !== null) {
        $query_Alunos = "UPDATE aluno
                         SET NomeAluno = :NomeAluno,
                             ContatoAluno = :contatoTurma,
                             EmailAluno = :emailContato,
                             Turma_idTurma = :novoIdTurma,
                             alert = 0
                         WHERE idAluno = :idAluno";
        $edit_Alunos = $conn->prepare($query_Alunos);
        $edit_Alunos->bindParam(':idAluno', $dados['idAluno'], PDO::PARAM_INT);
        $edit_Alunos->bindParam(':NomeAluno', $dados['NomeAluno']);
        $edit_Alunos->bindParam(':contatoTurma', $dados['contatoTurma']);
        $emailContato = $dados['emailContato'] ?? null;
        $edit_Alunos->bindParam(':emailContato', $emailContato);
        $edit_Alunos->bindParam(':novoIdTurma', $novoIdTurma, PDO::PARAM_INT);
    } else {
        $setAlert = $turmaMudou ? ", aluno.alert = 0" : "";
        $query_Alunos = "UPDATE aluno
                         LEFT JOIN turma ON aluno.Turma_idTurma = turma.IdTurma
                         SET aluno.NomeAluno = :NomeAluno,
                             turma.AnoTurma = :AnoTurma,
                             turma.NomeTurma = :nomeTurma,
                             aluno.ContatoAluno = :contatoTurma,
                             aluno.EmailAluno = :emailContato
                             $setAlert
                         WHERE aluno.idAluno = :idAluno";
        $edit_Alunos = $conn->prepare($query_Alunos);
        $edit_Alunos->bindParam(':idAluno', $dados['idAluno'], PDO::PARAM_INT);
        $edit_Alunos->bindParam(':NomeAluno', $dados['NomeAluno']);
        $edit_Alunos->bindParam(':AnoTurma', $novoAno);
        $edit_Alunos->bindParam(':nomeTurma', $novaTurma);
        $edit_Alunos->bindParam(':contatoTurma', $dados['contatoTurma']);
        $emailContato = $dados['emailContato'] ?? null;
        $edit_Alunos->bindParam(':emailContato', $emailContato);
    }

    if ($edit_Alunos->execute()) {
        require_once '../Controller/Calerta.php';
        $alertasRestantes = contarAlunosComAlerta($conn);
        $retorna = [
            'status' => true,
            'msg' => '<div class="alert alert-success" role="alert">Aluno editado com sucesso</div>',
            'alertas_restantes' => $alertasRestantes
        ];
    } else {
        $retorna = ['status' => false, 'msg' =>'<div class="alert alert-danger" role="alert">Erro: Aluno não editado com sucesso</div>'];
    }
}

$var = json_encode($retorna);
echo $var;

?>