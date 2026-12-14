<?php
require_once __DIR__ . '/CConexao.php';

/**
 * Garante que a tabela de configuração de backup exista no banco.
 */
function garantirTabelaBackupConfig(PDO $conn): void
{
    $conn->exec("
        CREATE TABLE IF NOT EXISTS backup_config (
            id INT NOT NULL PRIMARY KEY,
            caminho_destino VARCHAR(500) NOT NULL,
            periodo VARCHAR(30) NOT NULL DEFAULT 'diario',
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            drive_pasta_id VARCHAR(255) NULL,
            drive_webhook_url VARCHAR(500) NULL,
            ultimo_backup DATETIME NULL,
            ultimo_arquivo VARCHAR(500) NULL,
            ultimo_status VARCHAR(255) NULL,
            ultimo_drive_status VARCHAR(255) NULL,
            atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci
    ");

    $colunasExtras = [
        'drive_pasta_id'      => "ALTER TABLE backup_config ADD COLUMN drive_pasta_id VARCHAR(255) NULL AFTER ativo",
        'drive_webhook_url'   => "ALTER TABLE backup_config ADD COLUMN drive_webhook_url VARCHAR(500) NULL AFTER drive_pasta_id",
        'ultimo_drive_status' => "ALTER TABLE backup_config ADD COLUMN ultimo_drive_status VARCHAR(255) NULL AFTER ultimo_status",
    ];
    foreach ($colunasExtras as $coluna => $sqlAlter) {
        $existe = $conn->query("SHOW COLUMNS FROM backup_config LIKE " . $conn->quote($coluna))->fetch();
        if (!$existe) {
            $conn->exec($sqlAlter);
        }
    }
}

/**
 * Converte a chave de período selecionada pelo usuário em segundos.
 */
function obterIntervaloBackupSegundos(string $periodo): int
{
    $mapa = [
        '1h'      => 3600,
        '6h'      => 21600,
        '12h'     => 43200,
        'diario'  => 86400,
        'semanal' => 604800,
        'mensal'  => 2592000,
    ];

    return $mapa[$periodo] ?? 86400;
}

/**
 * Retorna a configuração atual de backup (ou valores padrão).
 */
function obterConfiguracaoBackup(PDO $conn): array
{
    garantirTabelaBackupConfig($conn);
    $stmt = $conn->query("SELECT * FROM backup_config WHERE id = 1 LIMIT 1");
    $config = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

    if ($config) {
        return $config;
    }

    return [
        'id'                  => 1,
        'caminho_destino'     => realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'backups',
        'periodo'             => 'diario',
        'ativo'               => 1,
        'drive_pasta_id'      => '',
        'drive_webhook_url'   => '',
        'ultimo_backup'       => null,
        'ultimo_arquivo'      => null,
        'ultimo_status'       => null,
        'ultimo_drive_status' => null,
    ];
}

/**
 * Extrai o ID da pasta do Google Drive caso o usuário cole o link completo.
 */
function extrairIdPastaDrive(string $entrada): string
{
    $entrada = trim($entrada);
    if ($entrada === '') {
        return '';
    }
    if (preg_match('~/folders/([a-zA-Z0-9_-]+)~', $entrada, $m)) {
        return $m[1];
    }
    if (preg_match('~[?&]id=([a-zA-Z0-9_-]+)~', $entrada, $m)) {
        return $m[1];
    }
    return $entrada;
}

/**
 * Valida os campos de configuração do Google Drive e retorna mensagem de erro ou null.
 */
function validarConfigDrive(string $webhookUrl, string $pastaId): ?string
{
    $webhookUrl = trim($webhookUrl);
    $pastaId = trim($pastaId);

    if ($pastaId !== '' && stripos($pastaId, 'AKfycb') === 0) {
        return 'O campo da pasta contém um ID do Apps Script (AKfycb...). Cole o link da pasta do Google Drive (drive.google.com/drive/folders/...) ou deixe em branco.';
    }

    if ($webhookUrl !== '') {
        if (!filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            return 'A URL do Web App do Google Drive informada é inválida.';
        }
        if (strpos($webhookUrl, 'script.google.com/macros/s/') === false) {
            return 'A URL do Web App deve começar com https://script.google.com/macros/s/...';
        }
    }

    return null;
}

/**
 * Testa a conexão com o Web App do Google Apps Script sem gerar arquivo no Drive.
 */
function testarConexaoDrive(string $webhookUrl, string $pastaId = ''): array
{
    $erro = validarConfigDrive($webhookUrl, $pastaId);
    if ($erro !== null) {
        return ['sucesso' => false, 'msg' => $erro];
    }

    $webhookUrl = trim($webhookUrl);
    if ($webhookUrl === '') {
        return ['sucesso' => false, 'msg' => 'Cole a URL do Web App do Google Apps Script para testar.'];
    }
    if (!function_exists('curl_init')) {
        return ['sucesso' => false, 'msg' => 'Extensão cURL do PHP não habilitada.'];
    }

    $payload = json_encode([
        'test'     => true,
        'folderId' => extrairIdPastaDrive($pastaId),
    ]);

    $ch = curl_init($webhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $resposta = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErro = curl_error($ch);
    curl_close($ch);

    if ($curlErro !== '') {
        return ['sucesso' => false, 'msg' => 'Erro de conexão com o Drive: ' . $curlErro];
    }

    $json = json_decode((string) $resposta, true);
    if ($httpCode >= 200 && $httpCode < 300 && is_array($json) && !empty($json['status'])) {
        return ['sucesso' => true, 'msg' => 'Conexão com o Google Drive funcionando!'];
    }

    if (is_array($json) && !empty($json['msg'])) {
        return ['sucesso' => false, 'msg' => 'Falha no teste: ' . $json['msg']];
    }

    $textoLimpo = trim(preg_replace('/\s+/', ' ', strip_tags((string) $resposta)));
    if (stripos($resposta, 'accounts.google.com') !== false || stripos($textoLimpo, 'Fazer login') !== false || stripos($textoLimpo, 'Sign in') !== false) {
        return ['sucesso' => false, 'msg' => 'O Google pediu login: na implantação do Apps Script, altere "Quem pode acessar" para "Qualquer pessoa" e faça uma Nova implantação.'];
    }

    $detalhe = $textoLimpo !== '' ? mb_substr($textoLimpo, 0, 160, 'UTF-8') : ('HTTP ' . $httpCode);
    return ['sucesso' => false, 'msg' => 'Falha no teste (' . $detalhe . ')'];
}

/**
 * Envia o arquivo .sql gerado para uma pasta do Google Drive via Google Apps Script Web App.
 */
function enviarBackupParaDrive(string $caminhoArquivo, string $webhookUrl, string $pastaId = ''): array
{
    $webhookUrl = trim($webhookUrl);
    if ($webhookUrl === '' || !filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
        return ['sucesso' => false, 'msg' => 'URL do Web App do Google Drive inválida.'];
    }
    if (!file_exists($caminhoArquivo)) {
        return ['sucesso' => false, 'msg' => 'Arquivo de backup não encontrado para envio.'];
    }
    if (!function_exists('curl_init')) {
        return ['sucesso' => false, 'msg' => 'Extensão cURL do PHP não habilitada.'];
    }

    $conteudo = @file_get_contents($caminhoArquivo);
    if ($conteudo === false) {
        return ['sucesso' => false, 'msg' => 'Não foi possível ler o arquivo de backup.'];
    }

    $payload = json_encode([
        'filename' => basename($caminhoArquivo),
        'folderId' => extrairIdPastaDrive($pastaId),
        'mimeType' => 'application/sql',
        'content'  => base64_encode($conteudo),
    ]);

    $ch = curl_init($webhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $resposta = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErro = curl_error($ch);
    curl_close($ch);

    if ($curlErro !== '') {
        return ['sucesso' => false, 'msg' => 'Erro de conexão com Drive: ' . $curlErro];
    }

    $json = json_decode((string) $resposta, true);
    if ($httpCode >= 200 && $httpCode < 300 && is_array($json) && !empty($json['status'])) {
        return ['sucesso' => true, 'msg' => 'Enviado ao Google Drive'];
    }

    $erroMsg = is_array($json) && !empty($json['msg']) ? $json['msg'] : ('HTTP ' . $httpCode);
    return ['sucesso' => false, 'msg' => 'Falha no envio ao Drive: ' . $erroMsg];
}

/**
 * Gera o arquivo .sql completo do banco de dados na pasta informada.
 *
 * @return array ['sucesso' => bool, 'arquivo' => string|null, 'erro' => string|null]
 */
function executarBackupBanco(PDO $conn, string $caminhoDestino): array
{
    $caminhoDestino = trim($caminhoDestino);
    if ($caminhoDestino === '') {
        return ['sucesso' => false, 'arquivo' => null, 'erro' => 'Informe um caminho de destino válido.'];
    }

    if (!is_dir($caminhoDestino)) {
        if (!@mkdir($caminhoDestino, 0777, true) && !is_dir($caminhoDestino)) {
            return ['sucesso' => false, 'arquivo' => null, 'erro' => 'Não foi possível criar ou acessar a pasta de destino: ' . $caminhoDestino];
        }
    }

    if (!is_writable($caminhoDestino)) {
        return ['sucesso' => false, 'arquivo' => null, 'erro' => 'Sem permissão de escrita na pasta: ' . $caminhoDestino];
    }

    date_default_timezone_set('America/Fortaleza');
    $nomeArquivo = 'backup_biblioteca_' . date('Y-m-d_H-i-s') . '.sql';
    $caminhoCompleto = rtrim($caminhoDestino, "/\\") . DIRECTORY_SEPARATOR . $nomeArquivo;

    $handle = @fopen($caminhoCompleto, 'wb');
    if (!$handle) {
        return ['sucesso' => false, 'arquivo' => null, 'erro' => 'Não foi possível criar o arquivo de backup.'];
    }

    try {
        fwrite($handle, "-- Backup automático EducaBiblio\n");
        fwrite($handle, "-- Gerado em: " . date('Y-m-d H:i:s') . "\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

        $tabelas = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);

        foreach ($tabelas as $tabelaRow) {
            $tabela = $tabelaRow[0];
            $tabelaEscapada = '`' . str_replace('`', '``', $tabela) . '`';

            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "-- Estrutura da tabela {$tabelaEscapada}\n");
            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "DROP TABLE IF EXISTS {$tabelaEscapada};\n");

            $createStmt = $conn->query("SHOW CREATE TABLE {$tabelaEscapada}")->fetch(PDO::FETCH_ASSOC);
            $createSql = $createStmt['Create Table'] ?? '';
            if ($createSql !== '') {
                fwrite($handle, $createSql . ";\n\n");
            }

            $selectStmt = $conn->query("SELECT * FROM {$tabelaEscapada}");
            $colunas = [];
            $linhasLote = [];

            while ($row = $selectStmt->fetch(PDO::FETCH_ASSOC)) {
                if (empty($colunas)) {
                    $colunas = array_map(
                        fn($col) => '`' . str_replace('`', '``', $col) . '`',
                        array_keys($row)
                    );
                }

                $valores = [];
                foreach ($row as $valor) {
                    if ($valor === null) {
                        $valores[] = 'NULL';
                    } else {
                        $valores[] = $conn->quote((string) $valor);
                    }
                }
                $linhasLote[] = '(' . implode(', ', $valores) . ')';

                if (count($linhasLote) >= 100) {
                    fwrite($handle, "INSERT INTO {$tabelaEscapada} (" . implode(', ', $colunas) . ") VALUES\n" . implode(",\n", $linhasLote) . ";\n");
                    $linhasLote = [];
                }
            }

            if (!empty($linhasLote)) {
                fwrite($handle, "INSERT INTO {$tabelaEscapada} (" . implode(', ', $colunas) . ") VALUES\n" . implode(",\n", $linhasLote) . ";\n");
            }

            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        $agora = date('Y-m-d H:i:s');
        $configAtual = obterConfiguracaoBackup($conn);
        $driveWebhook = trim((string) ($configAtual['drive_webhook_url'] ?? ''));
        $drivePasta = trim((string) ($configAtual['drive_pasta_id'] ?? ''));
        $driveStatus = null;

        if ($driveWebhook !== '') {
            $resDrive = enviarBackupParaDrive($caminhoCompleto, $driveWebhook, $drivePasta);
            $driveStatus = $resDrive['msg'];
        }

        $stmtUpd = $conn->prepare("
            UPDATE backup_config
            SET ultimo_backup = :ultimo_backup,
                ultimo_arquivo = :ultimo_arquivo,
                ultimo_status = 'Sucesso',
                ultimo_drive_status = :ultimo_drive_status
            WHERE id = 1
        ");
        $stmtUpd->bindValue(':ultimo_backup', $agora);
        $stmtUpd->bindValue(':ultimo_arquivo', $caminhoCompleto);
        $stmtUpd->bindValue(':ultimo_drive_status', $driveStatus);
        $stmtUpd->execute();

        return ['sucesso' => true, 'arquivo' => $caminhoCompleto, 'drive_status' => $driveStatus, 'erro' => null];
    } catch (Throwable $e) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        @unlink($caminhoCompleto);

        try {
            $stmtErro = $conn->prepare("UPDATE backup_config SET ultimo_status = :status WHERE id = 1");
            $stmtErro->bindValue(':status', 'Erro: ' . substr($e->getMessage(), 0, 200));
            $stmtErro->execute();
        } catch (Throwable $ignored) {
        }

        return ['sucesso' => false, 'arquivo' => null, 'erro' => $e->getMessage()];
    }
}

/**
 * Verifica se o backup periódico está vencido e executa automaticamente quando necessário.
 */
function processarBackupAutomatico(PDO $conn): void
{
    $lockAdquirido = false;
    try {
        $stmtLock = $conn->query("SELECT GET_LOCK('educabiblio_backup_auto', 0)");
        $lockAdquirido = ((int) $stmtLock->fetchColumn()) === 1;
        if (!$lockAdquirido) {
            return;
        }

        garantirTabelaBackupConfig($conn);
        $stmt = $conn->query("SELECT * FROM backup_config WHERE id = 1 LIMIT 1");
        $config = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

        if (!$config || (int) $config['ativo'] !== 1 || empty(trim((string) $config['caminho_destino']))) {
            return;
        }

        $intervalo = obterIntervaloBackupSegundos((string) $config['periodo']);
        $ultimoTimestamp = !empty($config['ultimo_backup']) ? strtotime((string) $config['ultimo_backup']) : 0;

        if ($ultimoTimestamp === 0 || (time() - $ultimoTimestamp) >= $intervalo) {
            executarBackupBanco($conn, (string) $config['caminho_destino']);
        }
    } catch (Throwable $e) {
        error_log("Erro no backup automático: " . $e->getMessage());
    } finally {
        if ($lockAdquirido) {
            try {
                $conn->query("SELECT RELEASE_LOCK('educabiblio_backup_auto')");
            } catch (Throwable $ignored) {
            }
        }
    }
}

// Endpoint HTTP para salvar configuração ou executar backup imediato via AJAX/POST
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'CBackup.php') {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
        http_response_code(403);
        echo json_encode(['status' => false, 'msg' => 'Usuário não autenticado.']);
        exit();
    }

    $conexao = new CConexao();
    $conn = $conexao->getConnection();
    $acao = $_POST['acao'] ?? ($_GET['acao'] ?? '');

    if ($acao === 'obter') {
        $config = obterConfiguracaoBackup($conn);
        echo json_encode(['status' => true, 'dados' => $config]);
        exit();
    }

    if ($acao === 'listar_pastas') {
        $caminho = trim((string) ($_GET['caminho'] ?? ($_POST['caminho'] ?? '')));

        // Atalhos rápidos úteis no Windows
        $atalhos = [];
        $userProfile = getenv('USERPROFILE') ?: '';
        if ($userProfile !== '' && is_dir($userProfile . DIRECTORY_SEPARATOR . 'Desktop')) {
            $atalhos[] = ['nome' => 'Área de Trabalho', 'caminho' => $userProfile . DIRECTORY_SEPARATOR . 'Desktop'];
        }
        if ($userProfile !== '' && is_dir($userProfile . DIRECTORY_SEPARATOR . 'Documents')) {
            $atalhos[] = ['nome' => 'Documentos', 'caminho' => $userProfile . DIRECTORY_SEPARATOR . 'Documents'];
        }
        $padraoSistema = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'backups';
        $atalhos[] = ['nome' => 'Pasta EducaBiblio', 'caminho' => realpath(__DIR__ . '/..')];

        $unidades = [];
        foreach (range('C', 'Z') as $letra) {
            $drive = $letra . ':\\';
            if (@is_dir($drive)) {
                $unidades[] = $drive;
                if ($letra !== 'C' && $letra !== 'D') {
                    $atalhos[] = ['nome' => "Unidade ({$letra}:)", 'caminho' => $drive];
                }
            }
        }

        if ($caminho === '' || !@is_dir($caminho)) {
            $caminho = $unidades[0] ?? 'C:\\';
        }

        $caminhoReal = realpath($caminho) ?: $caminho;
        if (strlen($caminhoReal) === 2 && $caminhoReal[1] === ':') {
            $caminhoReal .= '\\';
        }

        $pastas = [];
        $itens = @scandir($caminhoReal);
        if (is_array($itens)) {
            foreach ($itens as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $full = rtrim($caminhoReal, "/\\") . DIRECTORY_SEPARATOR . $item;
                if (@is_dir($full)) {
                    $pastas[] = [
                        'nome' => $item,
                        'caminho' => $full,
                    ];
                }
            }
            usort($pastas, fn($a, $b) => strcasecmp($a['nome'], $b['nome']));
        }

        $pai = dirname($caminhoReal);
        if ($pai === $caminhoReal) {
            $pai = '';
        }

        echo json_encode([
            'status'    => true,
            'caminho'   => $caminhoReal,
            'pai'       => $pai,
            'pastas'    => $pastas,
            'unidades'  => $unidades,
            'atalhos'   => $atalhos,
        ]);
        exit();
    }

    if ($acao === 'criar_pasta') {
        $caminhoPai = trim((string) ($_POST['caminho_pai'] ?? ''));
        $nomePasta = trim((string) ($_POST['nome_pasta'] ?? ''));
        $nomePasta = preg_replace('/[<>:"\/\\\\|?*]/', '', $nomePasta);

        if ($caminhoPai === '' || !@is_dir($caminhoPai) || $nomePasta === '') {
            echo json_encode(['status' => false, 'msg' => 'Informe um nome de pasta válido.']);
            exit();
        }

        $novaPasta = rtrim($caminhoPai, "/\\") . DIRECTORY_SEPARATOR . $nomePasta;
        if (!@is_dir($novaPasta) && !@mkdir($novaPasta, 0777, true)) {
            echo json_encode(['status' => false, 'msg' => 'Não foi possível criar a pasta (verifique permissões).']);
            exit();
        }

        echo json_encode(['status' => true, 'caminho' => $novaPasta]);
        exit();
    }

    if ($acao === 'salvar') {
        $caminho = trim((string) ($_POST['caminho_destino'] ?? ''));
        $periodo = trim((string) ($_POST['periodo'] ?? 'diario'));
        $ativo = isset($_POST['ativo']) && $_POST['ativo'] == '0' ? 0 : 1;
        $drivePastaId = trim((string) ($_POST['drive_pasta_id'] ?? ''));
        $driveWebhookUrl = trim((string) ($_POST['drive_webhook_url'] ?? ''));
        $executarAgora = !empty($_POST['executar_agora']);

        $periodosValidos = ['1h', '6h', '12h', 'diario', 'semanal', 'mensal'];
        if (!in_array($periodo, $periodosValidos, true)) {
            $periodo = 'diario';
        }

        if ($caminho === '') {
            echo json_encode(['status' => false, 'msg' => 'Informe o caminho onde deseja salvar o backup.']);
            exit();
        }

        $erroDrive = validarConfigDrive($driveWebhookUrl, $drivePastaId);
        if ($erroDrive !== null) {
            echo json_encode(['status' => false, 'msg' => $erroDrive]);
            exit();
        }

        if (!is_dir($caminho) && !@mkdir($caminho, 0777, true) && !is_dir($caminho)) {
            echo json_encode(['status' => false, 'msg' => 'Não foi possível criar ou acessar a pasta informada: ' . $caminho]);
            exit();
        }

        garantirTabelaBackupConfig($conn);
        $stmt = $conn->prepare("
            INSERT INTO backup_config (id, caminho_destino, periodo, ativo, drive_pasta_id, drive_webhook_url)
            VALUES (1, :caminho, :periodo, :ativo, :drive_pasta_id, :drive_webhook_url)
            ON DUPLICATE KEY UPDATE
                caminho_destino = VALUES(caminho_destino),
                periodo = VALUES(periodo),
                ativo = VALUES(ativo),
                drive_pasta_id = VALUES(drive_pasta_id),
                drive_webhook_url = VALUES(drive_webhook_url)
        ");
        $stmt->bindValue(':caminho', $caminho);
        $stmt->bindValue(':periodo', $periodo);
        $stmt->bindValue(':ativo', $ativo, PDO::PARAM_INT);
        $stmt->bindValue(':drive_pasta_id', $drivePastaId !== '' ? $drivePastaId : null);
        $stmt->bindValue(':drive_webhook_url', $driveWebhookUrl !== '' ? $driveWebhookUrl : null);
        $stmt->execute();

        $msg = 'Configuração de backup salva com sucesso!';
        $arquivo = null;
        if ($executarAgora) {
            $res = executarBackupBanco($conn, $caminho);
            if (!$res['sucesso']) {
                echo json_encode(['status' => false, 'msg' => 'Configuração salva, mas houve erro ao gerar backup agora: ' . $res['erro']]);
                exit();
            }
            $arquivo = $res['arquivo'];
            $msg = 'Configuração salva e backup gerado em: ' . $arquivo;
        }

        echo json_encode([
            'status' => true,
            'msg' => $msg,
            'dados' => obterConfiguracaoBackup($conn),
        ]);
        exit();
    }

    if ($acao === 'testar_drive') {
        $drivePastaId = trim((string) ($_POST['drive_pasta_id'] ?? ''));
        $driveWebhookUrl = trim((string) ($_POST['drive_webhook_url'] ?? ''));
        $res = testarConexaoDrive($driveWebhookUrl, $drivePastaId);
        echo json_encode([
            'status' => $res['sucesso'],
            'msg' => $res['msg'],
        ]);
        exit();
    }

    if ($acao === 'executar_agora') {
        $caminho = trim((string) ($_POST['caminho_destino'] ?? ''));
        $drivePastaId = trim((string) ($_POST['drive_pasta_id'] ?? ''));
        $driveWebhookUrl = trim((string) ($_POST['drive_webhook_url'] ?? ''));

        garantirTabelaBackupConfig($conn);
        if ($caminho === '') {
            $config = obterConfiguracaoBackup($conn);
            $caminho = (string) ($config['caminho_destino'] ?? '');
        }
        // Se o usuário digitou valores no modal antes de clicar em "Fazer BackUp Agora", persiste Drive se informado
        if ($driveWebhookUrl !== '' || $drivePastaId !== '') {
            $stmtTmp = $conn->prepare("
                INSERT INTO backup_config (id, caminho_destino, drive_pasta_id, drive_webhook_url)
                VALUES (1, :caminho, :drive_pasta_id, :drive_webhook_url)
                ON DUPLICATE KEY UPDATE
                    drive_pasta_id = VALUES(drive_pasta_id),
                    drive_webhook_url = VALUES(drive_webhook_url)
            ");
            $stmtTmp->bindValue(':caminho', $caminho);
            $stmtTmp->bindValue(':drive_pasta_id', $drivePastaId !== '' ? $drivePastaId : null);
            $stmtTmp->bindValue(':drive_webhook_url', $driveWebhookUrl !== '' ? $driveWebhookUrl : null);
            $stmtTmp->execute();
        }

        $res = executarBackupBanco($conn, $caminho);
        if ($res['sucesso']) {
            $msgFinal = 'BackUp gerado com sucesso em: ' . $res['arquivo'];
            if (!empty($res['drive_status'])) {
                $msgFinal .= ' | Drive: ' . $res['drive_status'];
            }
            echo json_encode([
                'status' => true,
                'msg' => $msgFinal,
                'dados' => obterConfiguracaoBackup($conn),
            ]);
        } else {
            echo json_encode(['status' => false, 'msg' => 'Erro ao gerar backup: ' . $res['erro']]);
        }
        exit();
    }

    echo json_encode(['status' => false, 'msg' => 'Ação inválida.']);
    exit();
}
