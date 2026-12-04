<?php

require_once __DIR__ . '/../lib/PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer-master/src/SMTP.php';
require_once __DIR__ . '/../lib/PHPMailer-master/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Cria e configura uma instância padrão do PHPMailer para o EducaBiblio.
 */
function criarMailerEducaBiblio(): PHPMailer
{
    $mail = new PHPMailer(true);
    $config = require __DIR__ . '/../View/config/segredos.php';

    $mail->isSMTP();
    $mail->Host       = 'smtp-relay.brevo.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'c56fd3001@smtp-brevo.com';
    $mail->Password   = $config['brevo_smtp_password'] ?? '';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->SMTPDebug  = 0;
    $mail->Timeout    = 5;
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom('admineducbibriosuporte@gmail.com', 'EducaBiblio');

    return $mail;
}

/**
 * Função responsável por enviar o e-mail de confirmação de senha redefinida.
 *
 * @param string $destinatarioEmail E-mail do usuário
 * @param string $destinatarioNome Nome ou identificador do usuário (opcional)
 * @return array ['sucesso' => bool, 'erro' => string|null]
 */
function enviarEmailSenhaRedefinida($destinatarioEmail, $destinatarioNome = '')
{
    if (!filter_var($destinatarioEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sucesso' => false, 'erro' => 'E-mail inválido.'];
    }

    try {
        $mail = criarMailerEducaBiblio();
        $mail->addAddress($destinatarioEmail, $destinatarioNome);

        $mail->isHTML(true);
        $mail->Subject = 'Sua senha foi redefinida com sucesso - EducaBiblio';

        $cumprimento = !empty($destinatarioNome) ? htmlspecialchars($destinatarioNome) : 'Usuário';

        $mail->Body = '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px;">
                <div style="text-align: center; margin-bottom: 20px;">
                    <h2 style="color: #228b22; margin: 0;">EducaBiblio</h2>
                    <p style="color: #666; font-size: 14px;">Sistema de Gestão Bibliotecária</p>
                </div>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="font-size: 16px; color: #333;">Olá, <strong>' . $cumprimento . '</strong>!</p>
                <p style="font-size: 15px; color: #555; line-height: 1.5;">
                    Informamos que a senha da sua conta no <strong>EducaBiblio</strong> foi redefinida recentemente com sucesso.
                </p>
                <div style="background-color: #f7f9fa; border-left: 4px solid #228b22; padding: 12px 16px; margin: 20px 0; font-size: 14px; color: #555;">
                    Se foi você quem fez essa alteração, nenhuma ação adicional é necessária. Você já pode acessar o sistema normalmente com sua nova senha.
                </div>
                <p style="font-size: 14px; color: #888; margin-top: 25px;">
                    Caso você não tenha solicitado essa alteração, entre em contato imediatamente com a administração da biblioteca.
                </p>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="font-size: 12px; color: #aaa; text-align: center;">
                    © ' . date('Y') . ' EducaBiblio - Todos os direitos reservados.
                </p>
            </div>
        ';

        $mail->AltBody = "Olá!\n\nA senha da sua conta no EducaBiblio foi redefinida com sucesso.\nSe foi você quem fez a alteração, nenhuma ação adicional é necessária.\nCaso não tenha sido você, entre em contato imediatamente com a administração.";

        $mail->send();
        return ['sucesso' => true, 'erro' => null];
    } catch (Exception $e) {
        error_log("Erro ao enviar email pelo EnvioEmail.php: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => $e->getMessage()];
    }
}

/**
 * Envia o e-mail com botão de confirmação para liberar a redefinição de senha.
 *
 * @param string $destinatarioEmail
 * @param string $destinatarioNome
 * @param string $linkConfirmacao
 * @return array ['sucesso' => bool, 'erro' => string|null]
 */
function enviarEmailConfirmacaoRecuperacao(string $destinatarioEmail, string $destinatarioNome, string $linkConfirmacao): array
{
    if (!filter_var($destinatarioEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sucesso' => false, 'erro' => 'E-mail inválido.'];
    }

    try {
        $mail = criarMailerEducaBiblio();
        $mail->addAddress($destinatarioEmail, $destinatarioNome);

        $mail->isHTML(true);
        $mail->Subject = 'Confirme a redefinição de senha - EducaBiblio';

        $cumprimento = !empty($destinatarioNome) ? htmlspecialchars($destinatarioNome) : 'Usuário';
        $linkEscapado = htmlspecialchars($linkConfirmacao, ENT_QUOTES, 'UTF-8');

        $mail->Body = '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 24px; border: 1px solid #e0e0e0; border-radius: 10px; background-color: #ffffff;">
                <div style="text-align: center; margin-bottom: 20px;">
                    <h2 style="color: #228b22; margin: 0;">EducaBiblio</h2>
                    <p style="color: #666; font-size: 14px; margin-top: 4px;">Sistema de Gestão Bibliotecária</p>
                </div>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="font-size: 16px; color: #333;">Olá, <strong>' . $cumprimento . '</strong>!</p>
                <p style="font-size: 15px; color: #555; line-height: 1.6;">
                    Recebemos uma solicitação para redefinir a senha da sua conta no <strong>EducaBiblio</strong>.
                    Para continuar e cadastrar uma nova senha, clique no botão abaixo:
                </p>
                <div style="text-align: center; margin: 28px 0;">
                    <a href="' . $linkEscapado . '" style="display: inline-block; background-color: #228b22; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 16px; padding: 14px 32px; border-radius: 8px;">
                        Confirmar
                    </a>
                </div>
                <p style="font-size: 13px; color: #777; line-height: 1.5;">
                    Este link é válido por <strong>30 minutos</strong>. Se o botão não funcionar, copie e cole o endereço abaixo no seu navegador:<br>
                    <a href="' . $linkEscapado . '" style="color: #228b22; word-break: break-all;">' . $linkEscapado . '</a>
                </p>
                <p style="font-size: 13px; color: #888; margin-top: 20px;">
                    Se você não solicitou a alteração de senha, ignore este e-mail. Sua senha atual permanecerá a mesma.
                </p>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="font-size: 12px; color: #aaa; text-align: center; margin: 0;">
                    © ' . date('Y') . ' EducaBiblio - Todos os direitos reservados.
                </p>
            </div>
        ';

        $mail->AltBody = "Olá, {$cumprimento}!\n\nRecebemos uma solicitação para redefinir sua senha no EducaBiblio.\nAcesse o link abaixo para confirmar e liberar a redefinição (válido por 30 minutos):\n{$linkConfirmacao}\n\nSe não foi você, ignore este e-mail.";

        $mail->send();
        return ['sucesso' => true, 'erro' => null];
    } catch (Exception $e) {
        error_log("Erro ao enviar e-mail de confirmação pelo EnvioEmail.php: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => $e->getMessage()];
    }
}

/**
 * Envia um e-mail informando ao aluno que ele possui empréstimo(s) pendente(s) e quais livros são.
 *
 * @param string $destinatarioEmail
 * @param string $nomeAluno
 * @param array $livrosPendentes Lista de ['titulo' => string, 'data_devolucao' => string]
 * @return array ['sucesso' => bool, 'erro' => string|null]
 */
function enviarEmailLivroPendente(string $destinatarioEmail, string $nomeAluno, array $livrosPendentes): array
{
    if (!filter_var($destinatarioEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sucesso' => false, 'erro' => 'E-mail inválido.'];
    }

    if (empty($livrosPendentes)) {
        return ['sucesso' => false, 'erro' => 'Nenhum livro pendente informado.'];
    }

    try {
        $mail = criarMailerEducaBiblio();
        $mail->addAddress($destinatarioEmail, $nomeAluno);

        $mail->isHTML(true);
        $mail->Subject = 'Aviso de Empréstimo Pendente - EducaBiblio';

        $nomeEscapado = htmlspecialchars(trim($nomeAluno) ?: 'Aluno');
        $itensHtml = '';
        $itensTexto = '';

        foreach ($livrosPendentes as $livro) {
            $titulo = htmlspecialchars(trim((string) ($livro['titulo'] ?? 'Livro não identificado')));
            $dataDev = !empty($livro['data_devolucao']) ? htmlspecialchars((string) $livro['data_devolucao']) : 'não informada';
            $itensHtml .= '<li style="margin-bottom: 6px;"><strong>' . $titulo . '</strong> (Previsão de devolução: ' . $dataDev . ')</li>';
            $itensTexto .= "- " . trim((string) ($livro['titulo'] ?? 'Livro')) . " (Previsão de devolução: " . ($livro['data_devolucao'] ?? 'não informada') . ")\n";
        }

        $mail->Body = '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px;">
                <div style="text-align: center; margin-bottom: 20px;">
                    <h2 style="color: #d97706; margin: 0;">EducaBiblio</h2>
                    <p style="color: #666; font-size: 14px;">Aviso de Empréstimo Pendente</p>
                </div>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="font-size: 16px; color: #333;">Olá, <strong>' . $nomeEscapado . '</strong>!</p>
                <p style="font-size: 15px; color: #555; line-height: 1.5;">
                    Informamos que você possui empréstimo(s) no estado <strong>PENDENTE</strong> na biblioteca <strong>EducaBiblio</strong> referente ao(s) seguinte(s) livro(s):
                </p>
                <div style="background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 12px 16px; margin: 20px 0; font-size: 14px; color: #333;">
                    <ul style="margin: 0; padding-left: 18px;">
                        ' . $itensHtml . '
                    </ul>
                </div>
                <p style="font-size: 14px; color: #555;">
                    Por favor, compareça à biblioteca para regularizar e realizar a devolução o quanto antes.
                </p>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="font-size: 12px; color: #aaa; text-align: center;">
                    © ' . date('Y') . ' EducaBiblio - Todos os direitos reservados.
                </p>
            </div>
        ';

        $mail->AltBody = "Olá, " . (trim($nomeAluno) ?: 'Aluno') . "!\n\nInformamos que você está com empréstimo(s) no estado PENDENTE na biblioteca EducaBiblio:\n\n" . $itensTexto . "\nPor favor, compareça à biblioteca para realizar a devolução.";

        $mail->send();
        return ['sucesso' => true, 'erro' => null];
    } catch (Exception $e) {
        error_log("Erro ao enviar e-mail de pendência pelo EnvioEmail.php: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => $e->getMessage()];
    }
}

/**
 * Busca alunos com empréstimos pendentes (StatusEmprestimo = 3) ainda não notificados por e-mail,
 * agrupa os livros por aluno e envia a notificação um por vez (por padrão 1 por execução)
 * para evitar sobrecarga no servidor SMTP.
 */
function notificarAlunosPendentesPorEmail(PDO $conn, array $idsEmprestimo = [], int $limitePorExecucao = 1): int
{
    $enviados = 0;
    $lockAdquirido = false;
    $limitePorExecucao = max(1, $limitePorExecucao);

    try {
        // Evita disparos simultâneos caso mais de uma página carregue ao mesmo tempo
        $stmtLock = $conn->query("SELECT GET_LOCK('educabiblio_envio_pendente', 0)");
        $lockAdquirido = ((int) $stmtLock->fetchColumn()) === 1;
        if (!$lockAdquirido) {
            return 0;
        }

        $conn->exec("
            CREATE TABLE IF NOT EXISTS email_pendencia_notificacoes (
                emprestimo_id INT NOT NULL PRIMARY KEY,
                enviado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci
        ");

        $filtroIds = '';
        $idsLimpos = array_values(array_unique(array_filter(array_map('intval', $idsEmprestimo), fn($v) => $v > 0)));
        if (!empty($idsLimpos)) {
            $placeholders = implode(',', array_fill(0, count($idsLimpos), '?'));
            $filtroIds = " AND e.idEmprestimo IN ($placeholders)";
        }

        $sql = "SELECT
                    e.idEmprestimo,
                    a.idAluno,
                    a.NomeAluno,
                    a.EmailAluno,
                    l.NomeLivro,
                    DATE_FORMAT(d.DataDevolucao, '%d/%m/%Y') AS DataDevolucaoFormatada
                FROM emprestimo e
                INNER JOIN aluno a ON e.aluno_idAluno = a.idAluno
                INNER JOIN livro l ON e.livro_idLivro = l.idLivro
                LEFT JOIN devolucao d ON e.idEmprestimo = d.emprestimo_idEmprestimo
                LEFT JOIN email_pendencia_notificacoes n ON e.idEmprestimo = n.emprestimo_id
                WHERE e.StatusEmprestimo = 3
                  AND n.emprestimo_id IS NULL
                  AND a.EmailAluno LIKE '%@%'
                  $filtroIds
                ORDER BY a.idAluno ASC, e.idEmprestimo ASC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($idsLimpos);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return 0;
        }

        // Agrupa os livros pendentes por aluno para enviar um único e-mail listando todos os livros
        $porAluno = [];
        foreach ($rows as $row) {
            $email = trim((string) ($row['EmailAluno'] ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $idAluno = (int) $row['idAluno'];
            if (!isset($porAluno[$idAluno])) {
                if (count($porAluno) >= $limitePorExecucao) {
                    continue;
                }
                $porAluno[$idAluno] = [
                    'email' => $email,
                    'nome' => trim((string) $row['NomeAluno']),
                    'emprestimos' => [],
                    'livros' => []
                ];
            }
            $porAluno[$idAluno]['emprestimos'][] = (int) $row['idEmprestimo'];
            $porAluno[$idAluno]['livros'][] = [
                'titulo' => (string) $row['NomeLivro'],
                'data_devolucao' => (string) ($row['DataDevolucaoFormatada'] ?? '')
            ];
        }

        $stmtReg = $conn->prepare("INSERT IGNORE INTO email_pendencia_notificacoes (emprestimo_id) VALUES (:id)");

        foreach ($porAluno as $dadosAluno) {
            if ($enviados >= $limitePorExecucao) {
                break;
            }
            $res = enviarEmailLivroPendente($dadosAluno['email'], $dadosAluno['nome'], $dadosAluno['livros']);
            if ($res['sucesso']) {
                foreach ($dadosAluno['emprestimos'] as $idEmp) {
                    $stmtReg->bindValue(':id', $idEmp, PDO::PARAM_INT);
                    $stmtReg->execute();
                }
                $enviados++;
            } else {
                break;
            }
        }
    } catch (Throwable $e) {
        error_log("Erro ao processar notificações de pendência por e-mail: " . $e->getMessage());
    } finally {
        if ($lockAdquirido) {
            try {
                $conn->query("SELECT RELEASE_LOCK('educabiblio_envio_pendente')");
            } catch (Throwable $ignored) {
            }
        }
    }

    return $enviados;
}

// Suporte para requisição direta via POST (se chamado diretamente pelo formulário de solicitação)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'SolicitarRecuperacao') {
    $EmailUser = trim($_POST['EmailUsuario'] ?? '');
    $res = enviarEmailSenhaRedefinida($EmailUser);

    if ($res['sucesso']) {
        echo '<h3>E-mail enviado com sucesso!</h3>';
    } else {
        echo '<h3>Erro ao enviar e-mail:</h3>';
        echo htmlspecialchars($res['erro']);
    }
}
