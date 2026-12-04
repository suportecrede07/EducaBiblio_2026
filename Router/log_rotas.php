<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once('../Controller/CConexao.php'); // Verifique o caminho correto do arquivo

    if (isset($_POST['action']) && $_POST['action'] === 'Cadastrar') {
        include('../Controller/CCad_usu.php'); // Verifique o caminho correto do arquivo
        $usuarioController = new UsuarioController();
        $usuarioController->salvarUsuario($_POST);
        header("Location: ../View/login.php");
        exit();
    } elseif (isset($_POST['action']) && $_POST['action'] === 'Entrar') {
        // Obtenha os dados do formulário
        $username = $_POST['UserUsuario'];
        $password = $_POST['SenhaUsuario'];

        $conexaoObj = new CConexao();
        $conn = $conexaoObj->getConnection();

        if ($conn) {
            if (verificarCredenciais($conn, $username, $password)) {
                $_SESSION['usuario_logado'] = true;

                // Recupere o nome do usuário do banco de dados (substitua com sua consulta SQL)
                $nomeDoUsuario = obterNomeDoUsuario($conn, $username);
                $_SESSION['nomeDoUsuario'] = $nomeDoUsuario;

                // Recupere o ID do usuário do banco de dados (substitua com sua consulta SQL)
                $idUsuario = obterIdDoUsuario($conn, $username);
                $_SESSION['id_usuario'] = $idUsuario;

                // Verifica primeiro login em janeiro para exibir modal e ativar alertas dos alunos
                require_once('../Controller/Calerta.php');
                if (processarAlertaLoginJaneiro($conn)) {
                    $_SESSION['mostrar_alerta_janeiro'] = true;
                }

                header("Location: ../View/inicio.php");
                exit();
            } else {
                $_SESSION['erro_login'] = "Nome de usuário ou senha incorretos.";
                header("Location: ../View/login.php?erro=1");
                exit();
            }
        } else {
            echo "Não foi possível conectar ao banco de dados.";
            // Você pode redirecionar para uma página de erro se preferir
            exit();
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'VerificarEmailRecuperacao') {
        $email = trim($_POST['EmailUsuario'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['msg_erro'] = "Por favor, informe um endereço de e-mail válido.";
            header("Location: ../View/recuperarLogin.php");
            exit();
        }

        $conexaoObj = new CConexao();
        $conn = $conexaoObj->getConnection();

        try {
            $sql = "SELECT idUsuario, EmailUsuario, NomeUsuario, UserUsuario FROM usuario WHERE EmailUsuario = :email LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario) {
                $conn->exec("
                    CREATE TABLE IF NOT EXISTS recuperacao_senha_tokens (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        id_usuario INT NOT NULL,
                        email VARCHAR(255) NOT NULL,
                        token VARCHAR(64) NOT NULL UNIQUE,
                        expira_em DATETIME NOT NULL,
                        usado TINYINT(1) NOT NULL DEFAULT 0,
                        criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci
                ");

                // Invalida tokens anteriores ainda não utilizados para este e-mail
                $stmtInvalida = $conn->prepare("UPDATE recuperacao_senha_tokens SET usado = 1 WHERE email = :email AND usado = 0");
                $stmtInvalida->bindParam(':email', $usuario['EmailUsuario']);
                $stmtInvalida->execute();

                $token = bin2hex(random_bytes(32));
                $expiraEm = date('Y-m-d H:i:s', time() + 1800);

                $stmtToken = $conn->prepare("
                    INSERT INTO recuperacao_senha_tokens (id_usuario, email, token, expira_em)
                    VALUES (:id_usuario, :email, :token, :expira_em)
                ");
                $stmtToken->bindValue(':id_usuario', (int) $usuario['idUsuario'], PDO::PARAM_INT);
                $stmtToken->bindValue(':email', $usuario['EmailUsuario']);
                $stmtToken->bindValue(':token', $token);
                $stmtToken->bindValue(':expira_em', $expiraEm);
                $stmtToken->execute();

                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/Router/log_rotas.php')), '/\\');
                $linkConfirmacao = $scheme . '://' . $host . $basePath . '/View/recuperarLogin.php?token=' . urlencode($token);

                $nomeDestinatario = $usuario['NomeUsuario'] ?? ($usuario['UserUsuario'] ?? '');
                require_once __DIR__ . '/EnvioEmail.php';
                $resEnvio = enviarEmailConfirmacaoRecuperacao($usuario['EmailUsuario'], $nomeDestinatario, $linkConfirmacao);

                if ($resEnvio['sucesso']) {
                    unset($_SESSION['recuperar_token']);
                    $_SESSION['recuperar_email'] = $usuario['EmailUsuario'];
                    $_SESSION['recuperar_etapa'] = 'aguardando_confirmacao';
                    $_SESSION['msg_sucesso'] = "Enviamos um e-mail com o botão de confirmação para " . htmlspecialchars($usuario['EmailUsuario']) . ". Clique em \"Confirmar\" no e-mail para liberar a redefinição de senha.";
                } else {
                    $_SESSION['msg_erro'] = "Não foi possível enviar o e-mail de confirmação. Tente novamente em instantes.";
                }

                header("Location: ../View/recuperarLogin.php");
                exit();
            } else {
                // E-mail não encontrado no banco: barra e exibe erro
                $_SESSION['msg_erro'] = "O e-mail informado não foi encontrado em nosso sistema.";
                header("Location: ../View/recuperarLogin.php");
                exit();
            }
        } catch (PDOException $e) {
            $_SESSION['msg_erro'] = "Erro ao consultar o banco de dados: " . $e->getMessage();
            header("Location: ../View/recuperarLogin.php");
            exit();
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'SalvarNovaSenha') {
        $email = $_SESSION['recuperar_email'] ?? '';
        $token = $_SESSION['recuperar_token'] ?? '';
        $etapaAtual = $_SESSION['recuperar_etapa'] ?? '';
        $novaSenha = $_POST['NovaSenhaUsuario'] ?? '';
        $confirmaSenha = $_POST['ConfirmarSenha'] ?? '';

        if (empty($email) || empty($token) || $etapaAtual !== 'redefinir') {
            unset($_SESSION['recuperar_email'], $_SESSION['recuperar_etapa'], $_SESSION['recuperar_token']);
            $_SESSION['msg_erro'] = "Confirmação por e-mail obrigatória. Solicite um novo link de confirmação.";
            header("Location: ../View/recuperarLogin.php");
            exit();
        }

        if (empty($novaSenha) || strlen($novaSenha) < 4) {
            $_SESSION['msg_erro'] = "A nova senha deve ter no mínimo 4 caracteres.";
            header("Location: ../View/recuperarLogin.php");
            exit();
        }

        if ($novaSenha !== $confirmaSenha) {
            $_SESSION['msg_erro'] = "As senhas não coincidem.";
            header("Location: ../View/recuperarLogin.php");
            exit();
        }

        $conexaoObj = new CConexao();
        $conn = $conexaoObj->getConnection();

        try {
            // Valida se o token confirmado continua válido e não utilizado
            $stmtValida = $conn->prepare("
                SELECT id FROM recuperacao_senha_tokens
                WHERE token = :token AND email = :email AND usado = 0 AND expira_em >= NOW()
                LIMIT 1
            ");
            $stmtValida->bindParam(':token', $token);
            $stmtValida->bindParam(':email', $email);
            $stmtValida->execute();
            $tokenValido = $stmtValida->fetch(PDO::FETCH_ASSOC);

            if (!$tokenValido) {
                unset($_SESSION['recuperar_email'], $_SESSION['recuperar_etapa'], $_SESSION['recuperar_token']);
                $_SESSION['msg_erro'] = "O link de confirmação expirou ou já foi utilizado. Solicite um novo e-mail.";
                header("Location: ../View/recuperarLogin.php");
                exit();
            }

            // Obtém o nome do usuário antes de atualizar para personalizar o e-mail
            $stmtUser = $conn->prepare("SELECT NomeUsuario, UserUsuario FROM usuario WHERE EmailUsuario = :email LIMIT 1");
            $stmtUser->bindParam(':email', $email);
            $stmtUser->execute();
            $dadosUsuario = $stmtUser->fetch(PDO::FETCH_ASSOC);
            $nomeDestinatario = $dadosUsuario['NomeUsuario'] ?? ($dadosUsuario['UserUsuario'] ?? '');

            $senhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);

            $sql = "UPDATE usuario SET SenhaUsuario = :senha WHERE EmailUsuario = :email";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':senha', $senhaHash);
            $stmt->bindParam(':email', $email);

            if ($stmt->execute()) {
                $stmtUsaToken = $conn->prepare("UPDATE recuperacao_senha_tokens SET usado = 1 WHERE token = :token");
                $stmtUsaToken->bindParam(':token', $token);
                $stmtUsaToken->execute();

                // Envia o e-mail de confirmação usando EnvioEmail.php
                require_once __DIR__ . '/EnvioEmail.php';
                enviarEmailSenhaRedefinida($email, $nomeDestinatario);

                // Limpa os dados de recuperação da sessão
                unset($_SESSION['recuperar_email']);
                unset($_SESSION['recuperar_etapa']);
                unset($_SESSION['recuperar_token']);

                $_SESSION['sucesso_login'] = "Senha redefinida com sucesso! Um e-mail de confirmação foi enviado para sua caixa de entrada.";
                header("Location: ../View/login.php?redefinido=1");
                exit();
            } else {
                $_SESSION['msg_erro'] = "Erro ao atualizar a senha. Tente novamente.";
                header("Location: ../View/recuperarLogin.php");
                exit();
            }
        } catch (PDOException $e) {
            $_SESSION['msg_erro'] = "Erro no banco de dados: " . $e->getMessage();
            header("Location: ../View/recuperarLogin.php");
            exit();
        }
    }
}

// Função para verificar as credenciais do usuário (baseada no seu banco de dados)
function verificarCredenciais($conn, $username, $password)
{
    try {
        // Consulta SQL para verificar as credenciais
        $sql = "SELECT SenhaUsuario FROM usuario WHERE UserUsuario = :username";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $storedPassword = $stmt->fetch(PDO::FETCH_COLUMN);

        if (!$storedPassword) {
            return false;
        }

        if (password_verify($password, $storedPassword)) {
            return true;
        }

        // Compatibilidade caso haja senha antiga sem hash: valida e atualiza para hash
        if (password_get_info($storedPassword)['algo'] === null && hash_equals($storedPassword, $password)) {
            $novoHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $conn->prepare("UPDATE usuario SET SenhaUsuario = :hash WHERE UserUsuario = :username");
            $upd->bindParam(':hash', $novoHash);
            $upd->bindParam(':username', $username);
            $upd->execute();
            return true;
        }

        return false;
    } catch (PDOException $e) {
        // Erro na conexão ou consulta SQL
        echo "Erro: " . $e->getMessage();
        return false;
    }
}

// Função para obter o nome do usuário a partir do banco de dados
function obterNomeDoUsuario($conn, $username)
{
    try {
        $sql = "SELECT UserUsuario FROM usuario WHERE UserUsuario = :username";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            return $user['UserUsuario'];
        } else {
            return "";
        }
    } catch (PDOException $e) {
        // Erro na conexão ou consulta SQL
        echo "Erro: " . $e->getMessage();
        return "";
    }
}

// Função para obter o ID do usuário a partir do banco de dados
function obterIdDoUsuario($conn, $username)
{
    try {
        $sql = "SELECT idUsuario FROM usuario WHERE UserUsuario = :username";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            return $user['idUsuario'];
        } else {
            return null; // Ou outra indicação de que o usuário não foi encontrado
        }
    } catch (PDOException $e) {
        // Erro na conexão ou consulta SQL
        echo "Erro: " . $e->getMessage();
        return null; // Ou outra indicação de erro, se necessário
    }
}
