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
 * agrupa os livros por aluno e envia a notificação quando o aluno possui e-mail válido.
 */
function notificarAlunosPendentesPorEmail(PDO $conn, array $idsEmprestimo = []): int
{
    $enviados = 0;

    try {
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
                  $filtroIds";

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
            $res = enviarEmailLivroPendente($dadosAluno['email'], $dadosAluno['nome'], $dadosAluno['livros']);
            if ($res['sucesso']) {
                foreach ($dadosAluno['emprestimos'] as $idEmp) {
                    $stmtReg->bindValue(':id', $idEmp, PDO::PARAM_INT);
                    $stmtReg->execute();
                }
                $enviados++;
            }
        }
    } catch (Throwable $e) {
        error_log("Erro ao processar notificações de pendência por e-mail: " . $e->getMessage());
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
