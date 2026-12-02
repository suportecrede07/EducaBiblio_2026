<?php

date_default_timezone_set('America/Fortaleza');

/**
 * Verifica se estamos no mês de janeiro.
 */
function VerificarAlerta(): bool
{
    return date('m') === '12';
}

/**
 * Garante a existência da tabela de controle anual de alerta e,
 * no primeiro login do mês de janeiro do ano corrente, ativa o alerta
 * nos alunos (alert = 1) e sinaliza que o modal deve ser exibido.
 */
function processarAlertaLoginJaneiro(PDO $conn): bool
{
    if (!VerificarAlerta()) {
        return false;
    }

    $anoAtual = (int) date('Y');

    try {
        $stmt = $conn->prepare("SELECT exibido_login, ativado_alunos FROM alerta_anual WHERE ano = :ano LIMIT 1");
        $stmt->bindValue(':ano', $anoAtual, PDO::PARAM_INT);
        $stmt->execute();
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$registro) {
            // Primeiro acesso em janeiro deste ano: marca todos os alunos com alert = 1 e registra exibição
            $conn->exec("UPDATE aluno SET alert = 1");

            $ins = $conn->prepare("INSERT INTO alerta_anual (ano, exibido_login, ativado_alunos) VALUES (:ano, 1, 1)");
            $ins->bindValue(':ano', $anoAtual, PDO::PARAM_INT);
            $ins->execute();

            return true;
        }

        if (intval($registro['ativado_alunos']) === 0) {
            $conn->exec("UPDATE aluno SET alert = 1");
            $updAtiv = $conn->prepare("UPDATE alerta_anual SET ativado_alunos = 1 WHERE ano = :ano");
            $updAtiv->bindValue(':ano', $anoAtual, PDO::PARAM_INT);
            $updAtiv->execute();
        }

        if (intval($registro['exibido_login']) === 0) {
            $upd = $conn->prepare("UPDATE alerta_anual SET exibido_login = 1 WHERE ano = :ano");
            $upd->bindValue(':ano', $anoAtual, PDO::PARAM_INT);
            $upd->execute();

            return true;
        }

        return false;
    } catch (PDOException $e) {
        error_log("Erro ao processar alerta de janeiro: " . $e->getMessage());
        return false;
    }
}
