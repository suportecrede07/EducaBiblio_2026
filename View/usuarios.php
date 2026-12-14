<?php
include('../Controller/CConexao.php');

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
	header("Location: ../View/login.php"); // Redirecionar para a página de login se não estiver logado
	exit();
}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<script src="../ArquivosExternos/icons.js"></script>
	<link rel="shortcut icon" href="../img/icon1.png" type="image/x-icon">
	<link rel="stylesheet" href="../CSS/style.css?v=<?php echo filemtime('../CSS/style.css'); ?>">
	<link rel="stylesheet" href="../CSS/popup.css">
	<link rel="stylesheet" href="../lib/Bootstrap 2/bootstrap.min.css">
	<link rel="stylesheet" href="../CSS/darkPaginacao.css">
	<style>
		/* Padronização do botão de editar em Usuários */
		.btn-outline-warning,
		.edit-button {
			width: 36px !important;
			height: 36px !important;
			min-width: 36px !important;
			max-width: 36px !important;
			padding: 0 !important;
			background-color: transparent !important;
			background-image: none !important;
			border: 1.5px solid #f59e0b !important;
			border-radius: 8px !important;
			color: #f59e0b !important;
			cursor: pointer !important;
			display: inline-flex !important;
			justify-content: center !important;
			align-items: center !important;
			font-size: 14px !important;
			font-weight: 600 !important;
			text-align: center !important;
			margin: 0 4px !important;
			box-shadow: 0 1px 3px rgba(245, 158, 11, 0.1) !important;
			transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
			box-sizing: border-box !important;
		}

		.btn-outline-warning i,
		.btn-outline-warning .fas,
		.edit-button i,
		.edit-button .fas {
			color: #f59e0b !important;
			font-size: 14px !important;
		}

		.btn-outline-warning:hover,
		.edit-button:hover {
			background-color: #f59e0b !important;
			border-color: #f59e0b !important;
			color: #ffffff !important;
			transform: translateY(-2px) !important;
			box-shadow: 0 4px 8px rgba(245, 158, 11, 0.28) !important;
		}

		.btn-outline-warning:hover i,
		.btn-outline-warning:hover .fas,
		.edit-button:hover i,
		.edit-button:hover .fas {
			color: #ffffff !important;
		}

		/* Garante que o aviso de exclusão fique centralizado e acima da tabela */
		#popup {
			position: fixed !important;
			top: 50% !important;
			left: 50% !important;
			right: auto !important;
			transform: translate(-50%, -50%) scale(0.85) !important;
			z-index: 10000 !important;
			pointer-events: none;
			box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35) !important;
		}

		#popup.opened {
			transform: translate(-50%, -50%) scale(1) !important;
			opacity: 1 !important;
			pointer-events: auto;
			z-index: 10000 !important;
		}
	</style>

	<title>EducaBiblio</title>
</head>

<body>

	<section id="sidebar">
	<a href="inicio.php" class="brand">
		<i class="fas fa-book"></i>
		<span class="text">EducaBiblio</span>
	</a>
	<ul class="side-menu top">
				<li>
			<a href="inicio.php">
				<i class="fas fa-home"></i>
				<span class="text">Início</span>
			</a>
		</li>
<li>
			<a href="dados.php">
				<i class='fas fa-database'></i>
				<span class="text">Dados</span>
			</a>
		</li>
		<li>
			<a href="analise.php">
				<i class="fas fa-chart-pie"></i>
				<span class="text">Análise</span>
			</a>
		</li>
		<li>
			<a href="livros.php">
				<i class="fas fa-book"></i>
				<span class="text">Livros</span>
			</a>
		</li>
		<li>
			<a href="emprestimos.php">
				<i class="fas fa-undo"></i>
				<span class="text">Empréstimos</span>
			</a>
		</li>
		<li>
			<a href="devolucao.php">
				<i class="fas fa-arrow-left"></i>
				<span class="text">Devoluções</span>
			</a>
		</li>
		<li>
			<a href="aluno.php">
				<i class="fas fa-graduation-cap"></i>
				<span class="text">Alunos</span>
				<?php require_once('../Controller/Calerta.php'); echo renderIconeAlertaMenu($conn ?? null); ?>
			</a>
		</li>
		<li>
			<a href="prof.php">
				<i class="fas fa-clipboard-list"></i>
				<span class="text">Professores</span>
			</a>
		</li>
		<li>
			<a href="turma.php">
				<i class="fas fa-users"></i>
				<span class="text">Turma</span>
			</a>
		</li>
		<li>
			<a href="recomendacoes.php">
				<i class="fas fa-download"></i>
				<span class="text">Recomendações</span>
			</a>
		</li>
		<li class="active">
			<a href="usuarios.php">
				<i class="fas fa-cogs"></i>
				<span class="text">Usuários</span>
			</a>
		</li>
	</ul>
	<ul class="side-menu">
		<li id="li-toggle-sidebar">
			<a href="#" id="btn-toggle-sidebar" style="cursor: pointer;">
				<i class="fas fa-chevron-left"></i>
				<span class="text">Recolher menu</span>
			</a>
		</li>
		<li>
			<a href="../Controller/CLogout.php" class="logout">
				<i class="fas fa-sign-out-alt"></i>
				<span class="text">Deslogar</span>
			</a>
		</li>
	</ul>
</section>

	<section id="content">
		<nav>
	<form action="#"></form>

	<div class="icons">
		<div id="menu-btn" class="fas fa-question" onclick="abrirPDFEmNovaAba()"></div>
	</div>

	<script>
		function abrirPDFEmNovaAba() {
			var urlDoPDF = "../ArquivosExternos/Manual.pdf";
			window.open(urlDoPDF, '_blank');
		}
	</script>

	<input type="checkbox" id="switch-mode" class="switch-mode-input" aria-label="Tema escuro">
	<label for="switch-mode" class="switch-mode">
		<span class="switch-mode-thumb" aria-hidden="true">
			<i class="fas fa-sun"></i>
			<i class="fas fa-moon"></i>
		</span>
	</label>

	<a href="#" class="profile">
		<?php
		require_once('../Controller/Utils.php');
		if (!isset($conn) || !$conn) {
			$conexao = new CConexao();
			$conn = $conexao->getConnection();
		}
		?>
	</a>
</nav>

		</head>

		<body>

			<style>
				/* Esconde as setas para campos de entrada numérica */
				input[type=number]::-webkit-inner-spin-button,
				input[type=number]::-webkit-outer-spin-button {
					-webkit-appearance: none;
					margin: 0;
				}

				input[type=number] {
					-moz-appearance: textfield;
					/* Firefox */
				}

				.searchInput {
					width: 220px !important;
					height: 38px;
					background-color: #f2f2f2;
					border: 1px solid #ccc;
					border-radius: 6px;
					padding: 6px 12px;
					margin: 0;
				}

				.btn-cadastrar-usuario {
					background-color: #28a745;
					color: #fff;
					border: none;
					height: 38px;
					padding: 0 16px;
					border-radius: 6px;
					cursor: pointer;
					font-weight: 600;
					display: inline-flex;
					align-items: center;
					gap: 6px;
					transition: background 0.2s ease;
				}

				.btn-cadastrar-usuario:hover {
					background-color: #218838;
					color: #fff;
				}

				.btn-backup-usuario {
					background-color: #2563eb;
					color: #fff;
					border: none;
					height: 38px;
					padding: 0 16px;
					border-radius: 6px;
					cursor: pointer;
					font-weight: 600;
					display: inline-flex;
					align-items: center;
					gap: 6px;
					transition: background 0.2s ease;
				}

				.btn-backup-usuario:hover {
					background-color: #1d4ed8;
					color: #fff;
				}

				#modalBackup .modal-footer {
					display: flex;
					flex-wrap: wrap;
					align-items: center;
					justify-content: space-between;
					gap: 8px;
				}

				#btnBackupAgora {
					width: auto !important;
					min-width: auto !important;
					max-width: none !important;
					height: 38px !important;
					padding: 0 14px !important;
					border-radius: 6px !important;
					display: inline-flex !important;
					align-items: center !important;
					justify-content: center !important;
					gap: 6px !important;
					white-space: nowrap !important;
					background-color: transparent !important;
					border: 1.5px solid #2563eb !important;
					color: #2563eb !important;
					font-size: 14px !important;
					font-weight: 600 !important;
					box-shadow: none !important;
					transition: all 0.2s ease !important;
				}

				#btnBackupAgora:hover {
					background-color: #2563eb !important;
					color: #ffffff !important;
				}

				body.dark #btnBackupAgora {
					border-color: #60a5fa !important;
					color: #60a5fa !important;
				}

				body.dark #btnBackupAgora:hover {
					background-color: #2563eb !important;
					border-color: #2563eb !important;
					color: #ffffff !important;
				}

				#btnProcurarPasta {
					width: auto !important;
					min-width: auto !important;
					max-width: none !important;
					height: 40px !important;
					padding: 0 14px !important;
					border-radius: 8px !important;
					display: inline-flex !important;
					align-items: center !important;
					gap: 7px !important;
					white-space: nowrap !important;
					font-weight: 600 !important;
					font-size: 13.5px !important;
					background-color: #f8fafc !important;
					border: 1.5px solid #cbd5e1 !important;
					color: #1e293b !important;
					transition: all 0.2s ease !important;
				}

				#btnProcurarPasta:hover {
					background-color: #e2e8f0 !important;
					border-color: #94a3b8 !important;
					color: #0f172a !important;
				}

				#modalBackup .modal-dialog {
					max-width: 720px;
				}

				#modalBackup .modal-content {
					border-radius: 16px;
					border: 1px solid #e2e8f0;
					box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
				}

				#modalBackup .modal-header {
					padding: 18px 24px;
					border-bottom: 1px solid #e2e8f0;
				}

				#modalBackup .modal-title {
					font-size: 1.2rem;
					font-weight: 700;
					display: flex;
					align-items: center;
					gap: 8px;
				}

				#modalBackup .modal-body {
					padding: 20px 24px;
				}

				#modalBackup .backup-card-sec {
					padding: 16px 18px;
					border-radius: 12px;
					border: 1px solid #e2e8f0;
					background-color: #f8fafc;
					margin-bottom: 16px;
				}

				#modalBackup .backup-card-sec.drive-sec {
					background-color: #eff6ff;
					border-color: #bfdbfe;
				}

				#modalBackup .backup-grid-2 {
					display: grid;
					grid-template-columns: 1fr 1fr;
					gap: 12px;
				}

				@media (max-width: 600px) {
					#modalBackup .backup-grid-2 {
						grid-template-columns: 1fr;
					}
				}

				#modalBackup .form-control,
				#modalBackup .form-select {
					height: 40px;
					border-radius: 8px;
					font-size: 14px;
				}

				#modalBackup .modal-footer {
					padding: 16px 24px;
					border-top: 1px solid #e2e8f0;
				}

				body.dark #modalBackup .modal-content {
					background-color: #1e293b;
					color: #f8fafc;
					border-color: #334155;
				}

				body.dark #modalBackup .modal-header,
				body.dark #modalBackup .modal-footer {
					border-color: #334155;
				}

				body.dark #modalBackup .backup-card-sec {
					background-color: #0f172a;
					border-color: #334155;
				}

				body.dark #modalBackup .backup-card-sec.drive-sec {
					background-color: rgba(37, 99, 235, 0.12);
					border-color: rgba(59, 130, 246, 0.35);
				}

				#btnAjudaDrive,
				#btnTestarDrive {
					width: auto !important;
					min-width: auto !important;
					max-width: none !important;
					display: inline-flex !important;
					align-items: center !important;
					justify-content: center !important;
					gap: 6px !important;
					white-space: nowrap !important;
					border-radius: 8px !important;
					font-weight: 600 !important;
					cursor: pointer !important;
					transition: all 0.2s ease !important;
					background-color: #ffffff !important;
					color: #2563eb !important;
					border: 1.5px solid #93c5fd !important;
				}
				#btnAjudaDrive {
					height: 32px !important;
					padding: 0 12px !important;
					font-size: 12.5px !important;
				}
				#btnTestarDrive {
					height: 40px !important;
					padding: 0 14px !important;
					font-size: 13.5px !important;
					flex-shrink: 0 !important;
				}
				#btnAjudaDrive:hover,
				#btnTestarDrive:hover {
					background-color: #dbeafe !important;
					border-color: #60a5fa !important;
					color: #1d4ed8 !important;
				}
				body.dark #btnAjudaDrive,
				body.dark #btnTestarDrive {
					background-color: rgba(37, 99, 235, 0.16) !important;
					color: #60a5fa !important;
					border-color: rgba(96, 165, 250, 0.4) !important;
				}
				body.dark #btnAjudaDrive:hover,
				body.dark #btnTestarDrive:hover {
					background-color: rgba(37, 99, 235, 0.28) !important;
					color: #93c5fd !important;
				}

				.drive-step-list {
					display: flex;
					flex-direction: column;
					gap: 10px;
				}
				.drive-step-item {
					display: flex;
					align-items: flex-start;
					gap: 10px;
				}
				.drive-step-num {
					width: 24px;
					height: 24px;
					min-width: 24px;
					border-radius: 999px;
					background: #2563eb;
					color: #ffffff;
					font-size: 12px;
					font-weight: 700;
					display: inline-flex;
					align-items: center;
					justify-content: center;
					margin-top: 1px;
				}
				.drive-code-box {
					position: relative;
					margin-top: 6px;
				}
				.drive-code-box pre {
					margin: 0;
					padding: 10px 12px;
					padding-right: 90px;
					background: #f8fafc;
					border: 1px solid #e2e8f0;
					border-radius: 8px;
					font-size: 11.5px;
					white-space: pre-wrap;
					word-break: break-word;
					color: #0f172a;
				}
				.btn-copiar-codigo {
					position: absolute;
					top: 6px;
					right: 6px;
					padding: 4px 10px;
					font-size: 11.5px;
					font-weight: 600;
					border-radius: 6px;
					border: 1px solid #cbd5e1;
					background: #ffffff;
					color: #334155;
					cursor: pointer;
				}
				.btn-copiar-codigo:hover {
					background: #f1f5f9;
				}
				body.dark #ajudaDriveBox {
					background: #0f172a !important;
					border-color: #334155 !important;
					color: #e2e8f0 !important;
				}
				body.dark .drive-code-box pre {
					background: #1e293b;
					border-color: #334155;
					color: #e2e8f0;
				}
				body.dark .btn-copiar-codigo {
					background: #334155;
					border-color: #475569;
					color: #f8fafc;
				}

				body.dark #modalBackup .form-control,
				body.dark #modalBackup .form-select {
					background-color: #1e293b;
					border-color: #475569;
					color: #f8fafc;
				}

				body.dark #btnProcurarPasta {
					background-color: #1e293b !important;
					border-color: #475569 !important;
					color: #f1f5f9 !important;
				}

				body.dark #btnProcurarPasta:hover {
					background-color: #334155 !important;
					border-color: #64748b !important;
				}

				.backup-info-box {
					background-color: #f8fafc;
					border: 1px solid #e2e8f0;
					color: #475569;
					border-radius: 10px;
					padding: 12px 14px;
					font-size: 13px;
				}

				body.dark .backup-info-box {
					background-color: #0f172a;
					border-color: #334155;
					color: #cbd5e1;
				}

				#modalSeletorPasta {
					z-index: 1065 !important;
					background: rgba(15, 23, 42, 0.55);
				}

				#modalSeletorPasta .modal-dialog {
					max-width: 600px;
				}

				#modalSeletorPasta .modal-title {
					display: flex;
					align-items: center;
					gap: 8px;
					font-weight: 700;
				}

				#modalSeletorPasta .btn-atalho-pasta {
					width: auto !important;
					min-width: auto !important;
					max-width: none !important;
					height: 32px !important;
					padding: 0 12px !important;
					border-radius: 999px !important;
					display: inline-flex !important;
					align-items: center !important;
					justify-content: center !important;
					gap: 6px !important;
					white-space: nowrap !important;
					font-size: 12.5px !important;
					font-weight: 600 !important;
					box-shadow: none !important;
					background-color: #f1f5f9 !important;
					border: 1px solid #cbd5e1 !important;
					color: #1e293b !important;
					margin: 0 !important;
				}

				#modalSeletorPasta .btn-atalho-pasta:hover {
					background-color: #e2e8f0 !important;
					color: #0f172a !important;
				}

				#modalSeletorPasta #btnPastaVoltar {
					width: 38px !important;
					min-width: 38px !important;
					max-width: 38px !important;
					height: 38px !important;
					padding: 0 !important;
					border-radius: 8px !important;
					display: inline-flex !important;
					align-items: center !important;
					justify-content: center !important;
					box-shadow: none !important;
					background-color: #f8fafc !important;
					border: 1.5px solid #cbd5e1 !important;
					color: #334155 !important;
					margin: 0 !important;
				}

				#modalSeletorPasta #btnCriarNovaPasta {
					width: auto !important;
					min-width: auto !important;
					max-width: none !important;
					height: 38px !important;
					padding: 0 14px !important;
					border-radius: 8px !important;
					display: inline-flex !important;
					align-items: center !important;
					justify-content: center !important;
					gap: 6px !important;
					white-space: nowrap !important;
					font-size: 13px !important;
					font-weight: 600 !important;
					box-shadow: none !important;
					background-color: transparent !important;
					border: 1.5px solid #2563eb !important;
					color: #2563eb !important;
					margin: 0 !important;
				}

				#modalSeletorPasta #btnCriarNovaPasta:hover {
					background-color: #2563eb !important;
					color: #ffffff !important;
				}

				body.dark #modalSeletorPasta .btn-atalho-pasta {
					background-color: #0f172a !important;
					border-color: #475569 !important;
					color: #e2e8f0 !important;
				}

				body.dark #modalSeletorPasta .btn-atalho-pasta:hover {
					background-color: #334155 !important;
					color: #ffffff !important;
				}

				body.dark #modalSeletorPasta #btnPastaVoltar {
					background-color: #0f172a !important;
					border-color: #475569 !important;
					color: #e2e8f0 !important;
				}

				body.dark #modalSeletorPasta #btnCriarNovaPasta {
					border-color: #60a5fa !important;
					color: #60a5fa !important;
				}

				body.dark #modalSeletorPasta #btnCriarNovaPasta:hover {
					background-color: #2563eb !important;
					border-color: #2563eb !important;
					color: #ffffff !important;
				}

				#modalSeletorPasta .lista-pastas-box {
					max-height: 270px;
					overflow-y: auto;
					border: 1px solid #e2e8f0;
					border-radius: 10px;
					background: #ffffff;
				}

				#modalSeletorPasta .pasta-item {
					display: flex;
					align-items: center;
					gap: 10px;
					padding: 10px 14px;
					cursor: pointer;
					border-bottom: 1px solid #f1f5f9;
					font-size: 14px;
					color: #1e293b;
					transition: background 0.15s ease;
				}

				#modalSeletorPasta .pasta-item:hover {
					background: #eff6ff;
				}

				#modalSeletorPasta .pasta-item:last-child {
					border-bottom: none;
				}

				body.dark #modalSeletorPasta .modal-content {
					background-color: #1e293b;
					color: #f8fafc;
					border-color: #334155;
				}

				body.dark #modalSeletorPasta .lista-pastas-box {
					background: #0f172a;
					border-color: #334155;
				}

				body.dark #modalSeletorPasta .pasta-item {
					color: #f1f5f9;
					border-bottom-color: #1e293b;
				}

				body.dark #modalSeletorPasta .pasta-item:hover {
					background: #1e293b;
				}

				.head-acoes {
					display: flex;
					align-items: center;
					gap: 12px;
					flex-wrap: wrap;
				}

				.order table th,
				.order table td {
					text-align: left !important;
					vertical-align: middle !important;
					padding: 14px 16px !important;
				}

				.order table th:nth-child(5),
				.order table td:nth-child(5),
				.order table th:nth-child(6),
				.order table td:nth-child(6),
				.order table th:nth-child(7),
				.order table td:nth-child(7) {
					text-align: center !important;
					width: 80px;
				}

				.order table th:nth-child(1),
				.order table td:nth-child(1) {
					width: 25%;
				}

				.order table th:nth-child(2),
				.order table td:nth-child(2) {
					width: 8%;
				}

				.order table th:nth-child(3),
				.order table td:nth-child(3) {
					width: 15%;
				}

				.order table th:nth-child(4),
				.order table td:nth-child(4) {
					width: 28%;
				}
			</style>
			<main>
				<div class="table-data">
					<div class="order">
						<div class="head">
							<h3>Cadastro de Usuários</h3>
							<div class="head-acoes">
								<button type="button" class="btn-cadastrar-usuario" onclick="abrirNovoUsuario()">
									<i class="fas fa-plus"></i> Cadastrar Usuário
								</button>
								<button type="button" class="btn-backup-usuario" onclick="abrirModalBackup()">
									<i class="fas fa-database"></i> BackUp
								</button>
								<input type="text" id="searchInput" class="searchInput" placeholder="Pesquisar...">
								<button class="pdf-button" id="pdf-button" aria-label="botão pdf" onclick="abrirAluno()">
									<i class="fas fa-file-pdf"></i> Exportar Relatório PDF
								</button>
							</div>

							<script>
								function abrirAluno() {
									var urlDoPDF = "../pdf/usuarioPdf.php";
									window.open(urlDoPDF, '_blank');
								}
							</script>

						</div>

							<?php
							$conexao = new CConexao();
							$conn = $conexao->getConnection();

							// Consulta para obter os dados da tabela de usuários
							$sql = "SELECT
					usuario.NomeUsuario,
					usuario.idUsuario,
					usuario.UserUsuario,
					usuario.EmailUsuario,
					usuario.camfoto
				FROM usuario";

							$result = $conn->query($sql);

							if ($result === false) {
								// Use errorInfo para obter informações sobre o erro
								$errorInfo = $conn->errorInfo();
								echo "Erro na consulta SQL: " . $errorInfo[2];
							} else {
								if ($result->rowCount() > 0) {
									$user = $result->fetchAll(PDO::FETCH_ASSOC);
									$UsuarioPorPagina = 5;
									$paginaAtual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
									$indiceInicial = ($paginaAtual - 1) * $UsuarioPorPagina;
									$UsuarioExibidos = array_slice($user, $indiceInicial, $UsuarioPorPagina);

									// Exibir a tabela de usuários
									echo "<table>";
									echo "<thead>";
									echo "<tr>";
									echo "<th>Nome</th>";
									echo "<th>ID</th>";
									echo "<th>Usuário</th>";
									echo "<th>E-mail</th>";
									echo "<th>Perfil</th>";
									echo "<th>Editar</th>";
									echo "<th>Excluir</th>";
									echo "</tr>";
									echo "</thead>";
									echo "<tbody>";

									foreach ($UsuarioExibidos as $row) {
										echo "<tr>";
										echo "<td>" . htmlspecialchars($row["NomeUsuario"]) . "</td>";
										echo "<td>" . htmlspecialchars($row["idUsuario"]) . "</td>";
										echo "<td>" . htmlspecialchars($row["UserUsuario"]) . "</td>";
										echo "<td>" . htmlspecialchars($row["EmailUsuario"]) . "</td>";
										echo "<td><img src='" . htmlspecialchars($row["camfoto"]) . "' alt='Imagem do usuário' /></td>";
										echo "<td><button class='btn btn-outline-warning edit-button' data-id='$row[idUsuario]'><i class='fas fa-pen'></i></button></td>";

										echo "<td><button class='delete-button' type='button' aria-label='botão excluir'><i class='fas fa-trash-alt'></i></button></td>";
										echo "</tr>";
									}

									echo "</tbody>";
									echo "</table>";

									// Adiciona links de paginação
									echo "<div class='pagination'>";
									$totalUser = count($user);
									$totalPaginas = ceil($totalUser / $UsuarioPorPagina);
									for ($i = 1; $i <= $totalPaginas; $i++) {
										$classeAtiva = ($i === $paginaAtual) ? "active" : "";
										echo "<a class='page-link $classeAtiva' href='usuarios.php?pagina=$i'>$i</a>";
									}
									echo "</div>";

									// Botão Fechar do popup fora da tabela

								} else {
									echo "<p><center>enhum usuário encontrado.</center></p>";
								}
							}

							$conn = null; // Fecha a conexão
							?>

						</table>
					</div>

				</div>

				<footer class="footer">

					© Copyright 2023 por <span>EducaBiblio</span> | Todos os direitos reservados

				</footer>

			</main>
	</section>

	<!-- Modal de Cadastro / Edição de Usuário (Vertical) -->
	<div class="modal fade" id="modalUsuario" tabindex="-1" aria-labelledby="modalUsuarioLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="modalUsuarioLabel">Cadastrar Usuário</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
				</div>
				<form id="formUsuario" action="../Router/cad_rotas.php" method="post" enctype="multipart/form-data">
					<div class="modal-body">
						<input type="hidden" name="idUsuario" id="idUsuario">

						<div class="mb-3">
							<label for="NomeUsuario" class="form-label">Nome Completo</label>
							<input type="text" class="form-control" name="NomeUsuario" id="NomeUsuario" placeholder="Digite o nome completo" required autocomplete="off">
						</div>

						<div class="mb-3">
							<label for="UserUsuario" class="form-label">Nome de Usuário (Login)</label>
							<input type="text" class="form-control" name="UserUsuario" id="UserUsuario" placeholder="Digite o usuário de login" required autocomplete="off">
						</div>

						<div class="mb-3">
							<label for="SenhaUsuario" class="form-label">Senha</label>
							<div class="position-relative">
								<input type="password" class="form-control" name="SenhaUsuario" id="SenhaUsuario" placeholder="Digite a senha" required autocomplete="off" style="padding-right: 40px;">
								<i class="fas fa-eye toggle-password-modal" onclick="toggleSenhaModal('SenhaUsuario', this)" aria-label="Mostrar ou ocultar senha" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #6c757d; z-index: 5;"></i>
							</div>
							<small id="senhaHelp" class="text-muted" style="display:none; font-size: 12px;">Preencha a senha para atualizar.</small>
						</div>

						<div class="mb-3">
							<label for="ConfirmarSenhaUsuario" class="form-label">Confirmar Senha</label>
							<div class="position-relative">
								<input type="password" class="form-control" name="ConfirmarSenha" id="ConfirmarSenhaUsuario" placeholder="Confirme a senha" required autocomplete="off" style="padding-right: 40px;">
								<i class="fas fa-eye toggle-password-modal" onclick="toggleSenhaModal('ConfirmarSenhaUsuario', this)" aria-label="Mostrar ou ocultar confirmação de senha" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #6c757d; z-index: 5;"></i>
							</div>
						</div>

						<div class="mb-3">
							<label for="EmailUsuario" class="form-label">E-mail</label>
							<input type="email" class="form-control" name="EmailUsuario" id="EmailUsuario" placeholder="Digite o e-mail" required autocomplete="off">
						</div>

						<div class="mb-3">
							<label for="FotoUsuario" class="form-label">Foto de Perfil</label>
							<input type="file" class="form-control" name="FotoUsuario" id="FotoUsuario">
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
						<button type="submit" id="btnSalvarUsuario" class="btn btn-success" name="action" value="Cadastrar">Cadastrar</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<!-- Modal de Configuração de BackUp do Banco de Dados -->
	<div class="modal fade" id="modalBackup" tabindex="-1" aria-labelledby="modalBackupLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="modalBackupLabel"><i class="fas fa-database text-primary"></i> Configurar BackUp do Banco</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
				</div>
				<form id="formBackup">
					<div class="modal-body">
						<div id="msgBackupModal"></div>

						<div class="backup-card-sec">
							<label for="backupCaminhoDestino" class="form-label fw-semibold mb-2">
								<i class="fas fa-desktop me-1"></i> Pasta no Computador (.sql)
							</label>
							<div style="display: flex; gap: 8px; align-items: center;">
								<input type="text" class="form-control" id="backupCaminhoDestino" name="caminho_destino" placeholder="Ex: C:\xampp\htdocs\EducaBiblio\backups ou G:\Meu Drive\Backups" required style="flex: 1;">
								<button type="button" id="btnProcurarPasta" title="Selecionar pasta no computador ou Google Drive Desktop">
									<i class="fas fa-folder-open"></i> Selecionar Pasta
								</button>
							</div>
							<small class="text-muted d-block mt-2">Clique no ícone de pasta para escolher uma pasta no PC (ou a pasta do Google Drive Desktop, ex: <code>G:\Meu Drive\...</code>).</small>
						</div>

						<div class="backup-card-sec drive-sec">
							<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; gap: 8px; flex-wrap: wrap;">
								<label class="form-label m-0 fw-semibold">
									<i class="fab fa-google-drive text-primary me-1"></i> Enviar para o Google Drive (Opcional)
								</label>
								<button type="button" id="btnAjudaDrive">
									<i class="fas fa-book-open"></i> Passo a passo (3 passos)
								</button>
							</div>

							<div class="mb-2">
								<label for="backupDriveWebhookUrl" class="form-label small fw-semibold mb-1">1. URL do Web App (Google Apps Script)</label>
								<div style="display: flex; gap: 8px; align-items: center;">
									<input type="url" class="form-control" id="backupDriveWebhookUrl" name="drive_webhook_url" placeholder="https://script.google.com/macros/s/.../exec" style="flex: 1;">
									<button type="button" id="btnTestarDrive">
										<i class="fas fa-plug"></i> Testar
									</button>
								</div>
								<div id="statusTesteDrive" class="mt-1 small" style="display: none;"></div>
							</div>

							<div>
								<label for="backupDrivePastaId" class="form-label small fw-semibold mb-1">2. Pasta do Google Drive (Opcional)</label>
								<input type="text" class="form-control" id="backupDrivePastaId" name="drive_pasta_id" placeholder="https://drive.google.com/drive/folders/... (ou deixe vazio)">
								<small class="text-muted d-block mt-1">Cole o link da pasta onde quer salvar. Se deixar vazio, salva direto na raiz do seu <strong>Meu Drive</strong>.</small>
							</div>

							<div id="ajudaDriveBox" class="mt-3 p-3 rounded bg-white border small text-dark" style="display: none; font-size: 12.5px;">
								<div class="fw-bold mb-2">Configure em 3 passos simples (só precisa fazer 1 vez):</div>
								<div class="drive-step-list">
									<div class="drive-step-item">
										<span class="drive-step-num">1</span>
										<div>
											Abra o Google Apps Script clicando aqui:
											<a href="https://script.google.com/home/start" target="_blank" rel="noopener" class="fw-semibold text-primary">Abrir script.google.com <i class="fas fa-external-link-alt" style="font-size: 11px;"></i></a>
											e clique em <strong>Novo projeto</strong>.
										</div>
									</div>
									<div class="drive-step-item">
										<span class="drive-step-num">2</span>
										<div style="flex: 1; min-width: 0;">
											Apague tudo que estiver no editor, cole o código abaixo e salve (<code>Ctrl+S</code>):
											<div class="drive-code-box">
												<button type="button" class="btn-copiar-codigo" id="btnCopiarCodigoDrive">
													<i class="fas fa-copy"></i> Copiar
												</button>
												<pre id="codigoAppsScriptDrive">function doPost(e){
  var d = JSON.parse(e.postData.contents);
  var folder = d.folderId ? DriveApp.getFolderById(d.folderId) : DriveApp.getRootFolder();
  if (d.test) return ContentService.createTextOutput(JSON.stringify({status:true, msg:'OK'})).setMimeType(ContentService.MimeType.JSON);
  var blob = Utilities.newBlob(Utilities.base64Decode(d.content), d.mimeType || 'application/sql', d.filename);
  folder.createFile(blob);
  return ContentService.createTextOutput(JSON.stringify({status:true})).setMimeType(ContentService.MimeType.JSON);
}</pre>
											</div>
										</div>
									</div>
									<div class="drive-step-item">
										<span class="drive-step-num">3</span>
										<div>
											Clique em <strong>Implantar &rarr; Nova implantação &rarr; Tipo: App da Web</strong>.<br>
											Em <strong>Executar como</strong> deixe <em>Eu</em>, e em <strong>Quem pode acessar</strong> escolha <strong>Qualquer pessoa</strong>.<br>
											Clique em <strong>Implantar</strong>, autorize sua conta Google e cole a <strong>URL do app da Web</strong> (termina em <code>/exec</code>) no campo <strong>1</strong> acima. Depois clique em <strong>Testar</strong>.
										</div>
									</div>
								</div>
							</div>
						</div>

						<div class="backup-card-sec mb-0">
							<div class="backup-grid-2" style="align-items: center;">
								<div>
									<label for="backupPeriodo" class="form-label fw-semibold mb-1">Período do BackUp automático</label>
									<select class="form-select form-control" id="backupPeriodo" name="periodo" required>
										<option value="1h">A cada 1 hora</option>
										<option value="6h">A cada 6 horas</option>
										<option value="12h">A cada 12 horas</option>
										<option value="diario" selected>Diário (a cada 24 horas)</option>
										<option value="semanal">Semanal (a cada 7 dias)</option>
										<option value="mensal">Mensal (a cada 30 dias)</option>
									</select>
								</div>
								<div class="form-check pt-3">
									<input class="form-check-input" type="checkbox" id="backupAtivo" checked>
									<label class="form-check-label fw-semibold" for="backupAtivo">
										Ativar backup automático periódico
									</label>
								</div>
							</div>
						</div>

						<div id="infoUltimoBackup" class="mt-3 backup-info-box" style="display: none;"></div>
					</div>
					<div class="modal-footer" style="justify-content: space-between;">
						<button type="button" class="btn btn-outline-primary" id="btnBackupAgora">
							<i class="fas fa-download"></i> Fazer BackUp Agora
						</button>
						<div style="display: flex; gap: 8px;">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
							<button type="submit" class="btn btn-primary" id="btnSalvarBackup">Salvar Configuração</button>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>

	<!-- Modal Navegador de Pastas do Computador -->
	<div class="modal fade" id="modalSeletorPasta" tabindex="-1" aria-labelledby="modalSeletorPastaLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="modalSeletorPastaLabel"><i class="fas fa-folder-open text-primary me-2"></i>Selecionar Pasta no Computador</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
				</div>
				<div class="modal-body">
					<div id="atalhosPastas" class="d-flex flex-wrap gap-2 mb-2"></div>
					<div class="d-flex gap-2 align-items-center mb-2">
						<button type="button" class="btn btn-sm btn-outline-secondary" id="btnPastaVoltar" title="Subir um nível" style="width:auto!important;height:36px!important;padding:0 10px!important;">
							<i class="fas fa-arrow-up"></i>
						</button>
						<input type="text" class="form-control form-control-sm" id="caminhoPastaAtual" readonly style="flex:1;height:36px;">
						<button type="button" class="btn btn-sm btn-outline-primary" id="btnCriarNovaPasta" title="Criar nova pasta aqui" style="width:auto!important;height:36px!important;padding:0 10px!important;white-space:nowrap;">
							<i class="fas fa-folder-plus"></i> Nova
						</button>
					</div>
					<div id="listaPastasContainer" class="lista-pastas-box"></div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
					<button type="button" class="btn btn-primary" id="btnConfirmarPasta">Selecionar Esta Pasta</button>
				</div>
			</div>
		</div>
	</div>

	<!-- Aviso de confirmação de exclusão fora da tabela para não ser cortado/sobreposto -->
	<div class="popup" id="popup">
		<img src="../img/decisao.png" alt="Aviso" aria-label="popup decisão">
		<h2 class="title">Aviso!</h2>
		<p class="desc">Deseja mesmo excluir?</p>
		<button class="close-popup-button" type="button" onclick="handlePopup(false)">Fechar</button>
		<a href="#"><button class="close-popup-button" type="button">Excluir</button></a>
	</div>

</body>

<script src="../lib/jquery/jquery-3.7.1.min.js"></script>
<script src="../lib/Bootstrap 2/bootstrap.bundle.min.js"></script>
<script src="../JS/script.js"></script>
<script src="../JS/popup.js"></script>

<script>
	var modalUsuarioInstancia = null;
	var modalBackupInstancia = null;

	function getModalUsuario() {
		if (!modalUsuarioInstancia && typeof bootstrap !== 'undefined') {
			var modalEl = document.getElementById('modalUsuario');
			modalUsuarioInstancia = new bootstrap.Modal(modalEl);
		}
		return modalUsuarioInstancia;
	}

	function getModalBackup() {
		if (!modalBackupInstancia && typeof bootstrap !== 'undefined') {
			var modalEl = document.getElementById('modalBackup');
			modalBackupInstancia = new bootstrap.Modal(modalEl);
		}
		return modalBackupInstancia;
	}

	function atualizarInfoUltimoBackup(dados) {
		var box = $('#infoUltimoBackup');
		if (!dados || !dados.ultimo_backup) {
			box.hide().html('');
			return;
		}
		var html = '<strong>Último backup:</strong> ' + $('<div>').text(dados.ultimo_backup).html();
		if (dados.ultimo_arquivo) {
			html += '<br><strong>Arquivo:</strong> ' + $('<div>').text(dados.ultimo_arquivo).html();
		}
		if (dados.ultimo_status) {
			html += '<br><strong>Status local:</strong> ' + $('<div>').text(dados.ultimo_status).html();
		}
		if (dados.ultimo_drive_status) {
			html += '<br><strong>Google Drive:</strong> ' + $('<div>').text(dados.ultimo_drive_status).html();
		}
		box.html(html).show();
	}

	function abrirModalBackup() {
		$('#msgBackupModal').html('');
		$('#ajudaDriveBox').hide();
		$('#statusTesteDrive').hide().text('');
		$.getJSON('../Controller/CBackup.php', { acao: 'obter' }, function(resp) {
			if (resp && resp.status && resp.dados) {
				$('#backupCaminhoDestino').val(resp.dados.caminho_destino || '');
				$('#backupDrivePastaId').val(resp.dados.drive_pasta_id || '');
				$('#backupDriveWebhookUrl').val(resp.dados.drive_webhook_url || '');
				$('#backupPeriodo').val(resp.dados.periodo || 'diario');
				$('#backupAtivo').prop('checked', String(resp.dados.ativo) !== '0');
				atualizarInfoUltimoBackup(resp.dados);
			}
			var modal = getModalBackup();
			if (modal) {
				modal.show();
			} else {
				$('#modalBackup').modal('show');
			}
		}).fail(function() {
			var modal = getModalBackup();
			if (modal) {
				modal.show();
			} else {
				$('#modalBackup').modal('show');
			}
		});
	}

	function toggleSenhaModal(inputId, icon) {
		var input = document.getElementById(inputId);
		if (!input) return;
		if (input.type === 'password') {
			input.type = 'text';
			if (icon) {
				icon.classList.remove('fa-eye');
				icon.classList.add('fa-eye-slash');
			}
		} else {
			input.type = 'password';
			if (icon) {
				icon.classList.remove('fa-eye-slash');
				icon.classList.add('fa-eye');
			}
		}
	}

	function resetarCamposSenhaModal() {
		$('#SenhaUsuario, #ConfirmarSenhaUsuario').each(function() {
			this.type = 'password';
		});
		$('#modalUsuario .toggle-password-modal').removeClass('fa-eye-slash').addClass('fa-eye');
	}

	function abrirNovoUsuario() {
		$('#modalUsuarioLabel').text('Cadastrar Usuário');
		$('#formUsuario').attr('action', '../Router/cad_rotas.php');
		$('#idUsuario').val('');
		$('#NomeUsuario').val('');
		$('#UserUsuario').val('');
		$('#SenhaUsuario').val('').attr('required', true);
		$('#ConfirmarSenhaUsuario').val('').attr('required', true);
		resetarCamposSenhaModal();
		$('#senhaHelp').hide();
		$('#EmailUsuario').val('');
		$('#FotoUsuario').val('');
		$('#btnSalvarUsuario').attr('name', 'action').val('Cadastrar').text('Cadastrar').removeClass('btn-primary').addClass('btn-success');
		
		var modal = getModalUsuario();
		if (modal) {
			modal.show();
		} else {
			$('#modalUsuario').modal('show');
		}
	}

	$(document).ready(function() {
		// Capturar clique no botão de exclusão
		$('.delete-button').click(function() {
			var id = $(this).closest('tr').find('td:eq(1)').text().trim();
			handlePopup(true);
			var linkExclusao = '../Controller/CExcluir_usuario.php?id=' + id;
			$('#popup a').attr('href', linkExclusao);
		});

		// Capturar clique no botão de edição
		$('.edit-button').click(function() {
			var id = $(this).data('id');
			var $linha = $(this).closest('tr');
			var nome = $linha.find('td:eq(0)').text().trim();
			var usuario = $linha.find('td:eq(2)').text().trim();
			var email = $linha.find('td:eq(3)').text().trim();

			$('#modalUsuarioLabel').text('Editar Usuário');
			$('#formUsuario').attr('action', '../Router/usu_rotas.php');
			$('#idUsuario').val(id);
			$('#NomeUsuario').val(nome);
			$('#UserUsuario').val(usuario);
			$('#EmailUsuario').val(email);
			$('#SenhaUsuario').val('').attr('required', true);
			$('#ConfirmarSenhaUsuario').val('').attr('required', true);
			resetarCamposSenhaModal();
			$('#senhaHelp').show();
			$('#FotoUsuario').val('');
			$('#btnSalvarUsuario').attr('name', 'Editar').val('Editar').text('Salvar Alterações').removeClass('btn-success').addClass('btn-primary');

			var modal = getModalUsuario();
			if (modal) {
				modal.show();
			} else {
				$('#modalUsuario').modal('show');
			}
		});

		// Validação de confirmação de senha no modal
		$('#formUsuario').on('submit', function(e) {
			var senha = $('#SenhaUsuario').val();
			var confirma = $('#ConfirmarSenhaUsuario').val();
			if (senha.length < 4) {
				alert('A senha deve ter no mínimo 4 caracteres.');
				e.preventDefault();
				return false;
			}
			if (senha !== confirma) {
				alert('As senhas não coincidem. Digite novamente.');
				e.preventDefault();
				return false;
			}
		});

		// Mostrar/ocultar ajuda do Google Drive
		$('#btnAjudaDrive').on('click', function() {
			$('#ajudaDriveBox').slideToggle(150);
		});

		// Copiar código do Google Apps Script
		$('#btnCopiarCodigoDrive').on('click', function() {
			var btn = $(this);
			var codigo = $('#codigoAppsScriptDrive').text();
			var concluirCopia = function() {
				btn.html('<i class="fas fa-check text-success"></i> Copiado!');
				setTimeout(function() {
					btn.html('<i class="fas fa-copy"></i> Copiar');
				}, 2000);
			};
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(codigo).then(concluirCopia);
			} else {
				var temp = $('<textarea>').val(codigo).appendTo('body').select();
				document.execCommand('copy');
				temp.remove();
				concluirCopia();
			}
		});

		// Testar conexão com o Google Drive
		$('#btnTestarDrive').on('click', function() {
			var btn = $(this);
			var statusEl = $('#statusTesteDrive');
			var url = $('#backupDriveWebhookUrl').val().trim();
			var pasta = $('#backupDrivePastaId').val().trim();

			btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Testando...');
			statusEl.hide().removeClass('text-success text-danger');

			$.post('../Controller/CBackup.php', {
				acao: 'testar_drive',
				drive_webhook_url: url,
				drive_pasta_id: pasta
			}, function(resp) {
				if (resp && resp.status) {
					statusEl.addClass('text-success fw-semibold').html('<i class="fas fa-check-circle me-1"></i>' + $('<div>').text(resp.msg).html()).show();
				} else {
					var erro = (resp && resp.msg) ? resp.msg : 'Não foi possível conectar ao Google Drive.';
					statusEl.addClass('text-danger fw-semibold').html('<i class="fas fa-exclamation-circle me-1"></i>' + $('<div>').text(erro).html()).show();
				}
			}, 'json').fail(function() {
				statusEl.addClass('text-danger fw-semibold').html('<i class="fas fa-exclamation-circle me-1"></i>Erro de comunicação ao testar conexão.').show();
			}).always(function() {
				btn.prop('disabled', false).html('<i class="fas fa-plug me-1"></i> Testar');
			});
		});

		// Abrir navegador de pastas do computador no modal
		var modalSeletorPastaInst = null;
		var pastaAtualNavegacao = '';
		var pastaPaiNavegacao = '';

		function carregarPastasNavegacao(caminho) {
			$('#listaPastasContainer').html('<div class="p-3 text-center text-muted">Carregando pastas...</div>');
			$.getJSON('../Controller/CBackup.php', { acao: 'listar_pastas', caminho: caminho || '' }, function(resp) {
				if (!resp || !resp.status) {
					$('#listaPastasContainer').html('<div class="p-3 text-center text-danger">Não foi possível listar as pastas.</div>');
					return;
				}
				pastaAtualNavegacao = resp.caminho || '';
				pastaPaiNavegacao = resp.pai || '';
				$('#caminhoPastaAtual').val(pastaAtualNavegacao);
				$('#btnPastaVoltar').prop('disabled', !pastaPaiNavegacao);

				var atalhosHtml = '';
				if (Array.isArray(resp.unidades)) {
					resp.unidades.forEach(function(u) {
						atalhosHtml += '<button type="button" class="btn-atalho-pasta" data-caminho="' + $('<div>').text(u).html() + '"><i class="fas fa-hdd"></i> ' + $('<div>').text(u).html() + '</button>';
					});
				}
				if (Array.isArray(resp.atalhos)) {
					resp.atalhos.forEach(function(a) {
						atalhosHtml += '<button type="button" class="btn-atalho-pasta" data-caminho="' + $('<div>').text(a.caminho).html() + '"><i class="fas fa-folder"></i> ' + $('<div>').text(a.nome).html() + '</button>';
					});
				}
				$('#atalhosPastas').html(atalhosHtml);

				if (!resp.pastas || resp.pastas.length === 0) {
					$('#listaPastasContainer').html('<div class="p-3 text-center text-muted">Nenhuma subpasta aqui. Você pode selecionar esta pasta ou criar uma nova.</div>');
					return;
				}

				var html = '';
				resp.pastas.forEach(function(p) {
					html += '<div class="pasta-item" data-caminho="' + $('<div>').text(p.caminho).html() + '"><i class="fas fa-folder text-warning"></i><span>' + $('<div>').text(p.nome).html() + '</span></div>';
				});
				$('#listaPastasContainer').html(html);
			}).fail(function() {
				$('#listaPastasContainer').html('<div class="p-3 text-center text-danger">Erro ao acessar pastas do computador.</div>');
			});
		}

		$('#btnProcurarPasta').on('click', function() {
			var caminhoInicial = $('#backupCaminhoDestino').val().trim();
			if (!modalSeletorPastaInst && typeof bootstrap !== 'undefined') {
				modalSeletorPastaInst = new bootstrap.Modal(document.getElementById('modalSeletorPasta'));
			}
			carregarPastasNavegacao(caminhoInicial);
			if (modalSeletorPastaInst) {
				modalSeletorPastaInst.show();
			} else {
				$('#modalSeletorPasta').modal('show');
			}
		});

		$(document).on('click', '#listaPastasContainer .pasta-item, #atalhosPastas .btn-atalho-pasta', function() {
			carregarPastasNavegacao($(this).data('caminho'));
		});

		$('#btnPastaVoltar').on('click', function() {
			if (pastaPaiNavegacao) {
				carregarPastasNavegacao(pastaPaiNavegacao);
			}
		});

		$('#btnCriarNovaPasta').on('click', function() {
			var nome = prompt('Digite o nome da nova pasta:');
			if (!nome || !nome.trim()) return;
			$.post('../Controller/CBackup.php', {
				acao: 'criar_pasta',
				caminho_pai: pastaAtualNavegacao,
				nome_pasta: nome.trim()
			}, function(resp) {
				if (resp && resp.status && resp.caminho) {
					carregarPastasNavegacao(resp.caminho);
				} else {
					alert((resp && resp.msg) ? resp.msg : 'Erro ao criar pasta.');
				}
			}, 'json');
		});

		$('#btnConfirmarPasta').on('click', function() {
			if (pastaAtualNavegacao) {
				$('#backupCaminhoDestino').val(pastaAtualNavegacao);
			}
			if (modalSeletorPastaInst) {
				modalSeletorPastaInst.hide();
			} else {
				$('#modalSeletorPasta').modal('hide');
			}
		});

		// Salvar configuração do BackUp automático
		$('#formBackup').on('submit', function(e) {
			e.preventDefault();
			var btn = $('#btnSalvarBackup');
			btn.prop('disabled', true).text('Salvando...');
			$('#msgBackupModal').html('');

			$.post('../Controller/CBackup.php', {
				acao: 'salvar',
				caminho_destino: $('#backupCaminhoDestino').val().trim(),
				drive_pasta_id: $('#backupDrivePastaId').val().trim(),
				drive_webhook_url: $('#backupDriveWebhookUrl').val().trim(),
				periodo: $('#backupPeriodo').val(),
				ativo: $('#backupAtivo').is(':checked') ? 1 : 0
			}, function(resp) {
				if (resp && resp.status) {
					$('#msgBackupModal').html('<div class="alert alert-success">' + $('<div>').text(resp.msg).html() + '</div>');
					atualizarInfoUltimoBackup(resp.dados);
				} else {
					var erro = (resp && resp.msg) ? resp.msg : 'Erro ao salvar configuração de backup.';
					$('#msgBackupModal').html('<div class="alert alert-danger">' + $('<div>').text(erro).html() + '</div>');
				}
			}, 'json').fail(function() {
				$('#msgBackupModal').html('<div class="alert alert-danger">Erro de comunicação ao salvar configuração.</div>');
			}).always(function() {
				btn.prop('disabled', false).text('Salvar Configuração');
			});
		});

		// Executar BackUp imediato
		$('#btnBackupAgora').on('click', function() {
			var btn = $(this);
			btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Gerando...');
			$('#msgBackupModal').html('');

			$.post('../Controller/CBackup.php', {
				acao: 'executar_agora',
				caminho_destino: $('#backupCaminhoDestino').val().trim(),
				drive_pasta_id: $('#backupDrivePastaId').val().trim(),
				drive_webhook_url: $('#backupDriveWebhookUrl').val().trim()
			}, function(resp) {
				if (resp && resp.status) {
					$('#msgBackupModal').html('<div class="alert alert-success">' + $('<div>').text(resp.msg).html() + '</div>');
					atualizarInfoUltimoBackup(resp.dados);
				} else {
					var erro = (resp && resp.msg) ? resp.msg : 'Erro ao gerar backup.';
					$('#msgBackupModal').html('<div class="alert alert-danger">' + $('<div>').text(erro).html() + '</div>');
				}
			}, 'json').fail(function() {
				$('#msgBackupModal').html('<div class="alert alert-danger">Erro de comunicação ao gerar backup.</div>');
			}).always(function() {
				btn.prop('disabled', false).html('<i class="fas fa-download"></i> Fazer BackUp Agora');
			});
		});

		// Pesquisa na tabela
		$('#searchInput').on('keyup', function() {
			const value = $(this).val().toLowerCase();
			$('table tbody tr').filter(function() {
				$(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
			});
		});
	});
</script>

</html>