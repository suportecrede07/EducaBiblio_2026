<?php
include('../Controller/CConexao.php');
include('../Controller/CLog_usu.php');
require '../Controller/CGet_rec.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
	header("Location: login.php"); // Redirecionar para a página de login se não estiver logado
	exit();
}


$conexao = new CConexao();
$conn = $conexao->getConnection();
$getlivro = new GetLivro($conn);
$livrosRecomendados = $getlivro->obterLivrosRecomendados();
include('../Controller/CPendencias.php'); // Inclua o arquivo CPendencias.php aqui
require_once('../Controller/Calerta.php');
include('../Controller/CInicio.php');

$mostrarAlertaAlunosMenu = $conn ? deveMostrarColunaAlerta($conn) : false;

$mostrarAlertaJaneiro = false;
if (!empty($_SESSION['mostrar_alerta_janeiro'])) {
	$mostrarAlertaJaneiro = true;
	unset($_SESSION['mostrar_alerta_janeiro']);
}
?>


<!DOCTYPE html>
<html lang="pt-br">

<head>
	<title>EducaBiblio</title>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<script src="../ArquivosExternos/icons.js"></script>
	<link rel="shortcut icon" href="../img/icon1.png" type="image/x-icon">
	<link rel="stylesheet" href="../CSS/style.css?v=<?php echo filemtime('../CSS/style.css'); ?>">
	<link rel="stylesheet" href="../lib/datatables/dataTables.dataTables.min.css">
	<link rel="stylesheet" href="../CSS/darkPaginacao.css">
	<style>
		/* Alinhamento à esquerda e espaçamento harmonioso sem linhas visíveis */
		#TableHistorico th,
		#TableHistorico td {
			text-align: center !important;
			vertical-align: middle !important;
			padding: 10px 14px !important;
			border: none !important;
		}

		#TableHistorico thead th {
			text-align: left !important;
		}

		#TableHistorico tbody tr {
			border: none !important;
		}

		#TableHistorico tbody tr:hover {
			background-color: transparent !important;
		}
	</style>
</head>

<body>
	<section id="sidebar">
		<a href="inicio.php" class="brand">
			<i class="fas fa-book"></i>
			<span class="text">EducaBiblio</span>
		</a>
		<ul class="side-menu top">
			<li class="active">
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
					<?php if ($mostrarAlertaAlunosMenu): ?>
						<i class="fas fa-exclamation-triangle" title="Existem alunos pendentes de atualização de ano e turma" style="color: #f59e0b; margin-left: auto; margin-right: 12px; font-size: 14px;"></i>
					<?php endif; ?>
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
			<li>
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
		<main>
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
					width: 20% !important;
					height: 30px;
					background-color: #f2f2f2;
					border: 1px solid #ccc;
					border-radius: 5px;
					padding: 5px;
				}

				.filtro-ano-wrapper {
					display: flex;
					align-items: center;
					gap: 10px;
					flex-wrap: wrap;
				}

				.filtro-ano-select {
					padding: 7px 12px;
					border: 1px solid #cbd5e1;
					border-radius: 8px;
					background-color: #ffffff;
					color: #1e293b;
					font-size: 0.9rem;
					font-weight: 500;
					cursor: pointer;
					outline: none;
				}

				.filtro-ano-select:focus {
					border-color: #32cd32;
				}

				body.dark .filtro-ano-select {
					background-color: #1e293b;
					color: #f1f5f9;
					border-color: #334155;
				}

				#content main .box-info.box-info-inicio {
					display: grid;
					grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
					gap: 20px;
					margin-bottom: 24px;
				}

				#content main .box-info.box-info-inicio li {
					position: relative;
					overflow: hidden;
					padding: 22px 24px;
					min-height: 168px;
					border-radius: 16px;
					background: #ffffff;
					border: 1px solid #e2e8f0;
					box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
					transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
					cursor: pointer;
				}

				#content main .box-info.box-info-inicio li::before {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					height: 4px;
				}

				#content main .box-info.box-info-inicio li.card-acervo::before {
					background: linear-gradient(90deg, #6366f1, #818cf8);
				}

				#content main .box-info.box-info-inicio li.card-pendencias::before {
					background: linear-gradient(90deg, #f97316, #fb923c);
				}

				#content main .box-info.box-info-inicio li.card-alunos::before {
					background: linear-gradient(90deg, #10b981, #34d399);
				}

				#content main .box-info.box-info-inicio li:hover {
					transform: translateY(-3px);
					box-shadow: 0 10px 24px rgba(15, 23, 42, 0.1);
					border-color: #cbd5e1;
				}

				#content main .box-info.box-info-inicio li .card-top {
					display: flex;
					align-items: center;
					justify-content: space-between;
					gap: 16px;
				}

				#content main .box-info.box-info-inicio li .card-label {
					display: block;
					font-size: 12px;
					font-weight: 700;
					letter-spacing: 0.06em;
					color: #64748b;
					text-transform: uppercase;
					margin-bottom: 8px;
				}

				#content main .box-info.box-info-inicio li .card-number {
					font-size: 40px;
					font-weight: 800;
					line-height: 1.05;
					letter-spacing: -0.02em;
					font-variant-numeric: tabular-nums;
					color: #0f172a;
					margin: 0;
				}

				#content main .box-info.box-info-inicio li .card-icon {
					width: 58px;
					height: 58px;
					border-radius: 16px;
					font-size: 24px;
					margin-top: 0;
					flex-shrink: 0;
					display: flex;
					align-items: center;
					justify-content: center;
				}

				#content main .box-info.box-info-inicio li .card-bottom {
					margin-top: 18px;
					padding-top: 14px;
					border-top: 1px solid #f1f5f9;
					display: flex;
					align-items: center;
					justify-content: space-between;
					flex-wrap: wrap;
					gap: 8px;
				}

				#content main .box-info.box-info-inicio li .card-footer-hint {
					display: inline-flex;
					align-items: center;
					justify-content: space-between;
					width: 100%;
					font-size: 13px;
					font-weight: 600;
					color: #64748b;
					transition: color 0.2s ease;
				}

				#content main .box-info.box-info-inicio li:hover .card-footer-hint {
					color: #0f172a;
				}

				#content main .box-info.box-info-inicio li .status-pill {
					display: inline-flex;
					align-items: center;
					gap: 6px;
					padding: 5px 11px;
					border-radius: 999px;
					font-size: 13px;
					font-weight: 600;
					line-height: 1.2;
				}

				#content main .box-info.box-info-inicio li .status-pill .pill-count {
					font-weight: 800;
					font-variant-numeric: tabular-nums;
				}

				#content main .box-info.box-info-inicio li .status-pill.pill-pendente {
					background: #fef2f2;
					color: #b91c1c;
					border: 1px solid #fecaca;
				}

				#content main .box-info.box-info-inicio li .status-pill.pill-ativos {
					background: #eef2ff;
					color: #4338ca;
					border: 1px solid #c7d2fe;
				}

				#content main .box-info.box-info-inicio li .status-pill.pill-devolvidos {
					background: #ecfdf5;
					color: #047857;
					border: 1px solid #a7f3d0;
				}

				body.dark #content main .box-info.box-info-inicio li {
					background: #1e293b;
					border-color: #334155;
					box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
				}

				body.dark #content main .box-info.box-info-inicio li:hover {
					border-color: #475569;
					box-shadow: 0 12px 26px rgba(0, 0, 0, 0.35);
				}

				body.dark #content main .box-info.box-info-inicio li .card-label {
					color: #94a3b8;
				}

				body.dark #content main .box-info.box-info-inicio li .card-number {
					color: #f8fafc;
				}

				body.dark #content main .box-info.box-info-inicio li .card-bottom {
					border-top-color: #334155;
				}

				body.dark #content main .box-info.box-info-inicio li .card-footer-hint {
					color: #94a3b8;
				}

				body.dark #content main .box-info.box-info-inicio li:hover .card-footer-hint {
					color: #f8fafc;
				}

				body.dark #content main .box-info.box-info-inicio li .status-pill.pill-pendente {
					background: rgba(239, 68, 68, 0.16);
					color: #fca5a5;
					border-color: rgba(239, 68, 68, 0.35);
				}

				body.dark #content main .box-info.box-info-inicio li .status-pill.pill-ativos {
					background: rgba(99, 102, 241, 0.18);
					color: #a5b4fc;
					border-color: rgba(99, 102, 241, 0.35);
				}

				body.dark #content main .box-info.box-info-inicio li .status-pill.pill-devolvidos {
					background: rgba(16, 185, 129, 0.16);
					color: #6ee7b7;
					border-color: rgba(16, 185, 129, 0.35);
				}
			</style>
			<?php
			$anosDisponiveis = $conn->query("SELECT DISTINCT YEAR(DataEmprestimo) AS ano FROM emprestimo WHERE DataEmprestimo IS NOT NULL AND YEAR(DataEmprestimo) >= 2000 ORDER BY ano DESC")->fetchAll(PDO::FETCH_COLUMN);
			?>
			<ul class="box-info box-info-inicio">
				<li class="card-acervo" onclick="window.location.href='livros.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">TOTAL DE LIVROS</span>
							<h3 class="card-number" id="cardQtdTotal"><?php echo $totalExemplares; ?></h3>
						</div>
						<div class="card-icon card-icon-purple">
							<i class="fas fa-book"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="card-footer-hint">
							<span>Exemplares no acervo</span>
							<i class="fas fa-arrow-right"></i>
						</span>
					</div>
				</li>
				<li class="card-pendencias" onclick="window.location.href='pendentes.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">TOTAL DE EMPRÉSTIMOS</span>
							<h3 class="card-number" id="cardEmprestimosAno"><?php echo $totalEmprestimos; ?></h3>
						</div>
						<div class="card-icon card-icon-orange">
							<i class="fas fa-book-reader"></i>
						</div>
					</div>
					<div class="card-bottom" style="justify-content: flex-start;">
						<span class="status-pill pill-pendente">
							<span class="pill-count" id="cardPendentes"><?php echo $totalAtrasados; ?></span>
							<span>pendente</span>
						</span>
						<span class="status-pill pill-ativos">
							<span class="pill-count" id="cardAtivos"><?php echo $totalAtivos; ?></span>
							<span>ativos</span>
						</span>
						<span class="status-pill pill-devolvidos">
							<span class="pill-count" id="cardDisponiveis"><?php echo $totalDevolvidos; ?></span>
							<span>devolvidos</span>
						</span>
					</div>
				</li>
				<li class="card-alunos" onclick="window.location.href='emprestimos.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">LIVROS DISPONIVEIS</span>
							<h3 class="card-number" id="cardPodeSerEmprestado"><?php echo $totalPodeSerEmprestado; ?></h3>
						</div>
						<div class="card-icon card-icon-green">
							<i class="fas fa-book-open"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="card-footer-hint">
							<span>Prontos para empréstimo</span>
							<i class="fas fa-arrow-right"></i>
						</span>
					</div>
				</li>
			</ul>

			<div class="table-data">
				<div class="order">
					<div class="head">
						<div>
							<h3>Inicio</h3>
						</div>

						<div class="filtro-ano-wrapper">
							<label for="filtroAno" style="font-size: 0.9rem; font-weight: 600; margin: 0;">Ano:</label>
							<select id="filtroAno" class="filtro-ano-select" aria-label="Filtrar por ano">
								<option value="">Todos os anos</option>
								<?php foreach ($anosDisponiveis as $ano): ?>
									<option value="<?php echo (int) $ano; ?>"><?php echo (int) $ano; ?></option>
								<?php endforeach; ?>
							</select>
						</div>

					</div>
					<table id="TableHistorico" style="width:100%">
						<thead>
							<tr>
								<th>Id</th>
								<th>Nome</th>
								<th>TOTAL DE LIVROS</th>
								<th>Quantos estão emprestados</th>
								<th>Quantidade que pode ser emprestado</th>
							</tr>
						</thead>
					</table>

				</div>

			</div>
			<footer class="footer">

				© Copyright 2026 por <span>EducaBiblio</span> | Todos os direitos reservados

			</footer>
		</main>
	</section>

	<?php if ($mostrarAlertaJaneiro): ?>
	<div id="modalAlertaJaneiro" class="alerta-janeiro-overlay" role="dialog" aria-modal="true" aria-labelledby="tituloAlertaJaneiro">
		<div class="alerta-janeiro-box">
			<div class="alerta-janeiro-icone">
				<i class="fas fa-exclamation-triangle"></i>
			</div>
			<h3 id="tituloAlertaJaneiro">Atenção: Atualização de Turmas</h3>
			<p>
				Início de ano letivo (Janeiro)! É necessário modificar as turmas de cada aluno no sistema antes de realizar novos empréstimos.
			</p>
			<div class="alerta-janeiro-acoes">
				<button type="button" class="btn-alerta-fechar" onclick="document.getElementById('modalAlertaJaneiro').style.display='none'">Entendi</button>
				<a href="aluno.php" class="btn-alerta-ir">Ir para Alunos</a>
			</div>
		</div>
	</div>
	<style>
		.alerta-janeiro-overlay {
			position: fixed;
			inset: 0;
			background: rgba(15, 23, 42, 0.65);
			display: flex;
			align-items: center;
			justify-content: center;
			z-index: 9999;
			padding: 16px;
		}
		.alerta-janeiro-box {
			background: #ffffff;
			color: #1e293b;
			max-width: 440px;
			width: 100%;
			border-radius: 16px;
			padding: 28px 24px;
			text-align: center;
			box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
			border-top: 5px solid #f59e0b;
		}
		body.dark .alerta-janeiro-box {
			background: #0f172a;
			color: #f1f5f9;
		}
		.alerta-janeiro-icone {
			width: 60px;
			height: 60px;
			margin: 0 auto 14px;
			border-radius: 50%;
			background: #fef3c7;
			color: #d97706;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 28px;
		}
		.alerta-janeiro-box h3 {
			margin: 0 0 10px;
			font-size: 1.25rem;
			font-weight: 700;
		}
		.alerta-janeiro-box p {
			margin: 0 0 22px;
			font-size: 0.95rem;
			line-height: 1.5;
			color: #475569;
		}
		body.dark .alerta-janeiro-box p {
			color: #cbd5e1;
		}
		.alerta-janeiro-acoes {
			display: flex;
			justify-content: center;
			gap: 12px;
			flex-wrap: wrap;
		}
		.btn-alerta-fechar {
			padding: 9px 18px;
			border-radius: 8px;
			border: 1px solid #cbd5e1;
			background: transparent;
			color: inherit;
			font-weight: 600;
			cursor: pointer;
		}
		.btn-alerta-ir {
			padding: 9px 20px;
			border-radius: 8px;
			background: #32cd32;
			color: #ffffff !important;
			font-weight: 600;
			text-decoration: none;
		}
		.btn-alerta-ir:hover {
			background: #28a428;
		}
	</style>
	<?php endif; ?>

	<script src="../JS/script.js"></script>
	<script src="../lib/jquery/jquery-3.7.1.min.js"></script>
	<script src="../lib/datatables/dataTables.js"></script>
	<script src="../lib/Bootstrap 2/bootstrap.bundle.min.js"></script>


	<script>
		const tableHome = new DataTable('#TableHistorico', {
			ajax: {
				"url": '../View/listarHome.php',
				"dataType": 'JSON',
				"data": function(d) {
					d.ano = $('#filtroAno').val();
				},
				"error": function() {
					alert('Não há registros para sua pesquisa');
				}
			},
			processing: true,
			serverSide: true,
			autoWidth: false,
			language: {
				url: "../lib/pt_br.json",
				searchPlaceholder: "Buscar livro..."
			},
			order: [
				[1, 'asc']
			],
			columns: [{
					visible: false
				}, // Id (oculto)
				{
					width: "40%",
					className: "text-start"
				}, // Nome do livro
				{
					width: "20%",
					className: "text-start"
				}, // Quantidade total
				{
					width: "20%",
					className: "text-start"
				}, // Quantos estão emprestados
				{
					width: "20%",
					className: "text-start"
				} // Quantidade que pode ser emprestado
			],
			columnDefs: [{
				"defaultContent": "-",
				"targets": "_all"
			}],
			"lengthMenu": [
				[10, 15, 25, 50, 100, -1],
				[10, 15, 25, 50, 100, "Tudo"]
			],
		});

		$('#TableHistorico').on('xhr.dt', function(e, settings, json) {
			if (json && json.cards) {
				$('#cardEmprestimosAno').text(json.cards.totalEmprestimos);
				$('#cardPendentes').text(json.cards.totalPendentes);
				$('#cardAtivos').text(json.cards.totalAtivos);
				$('#cardDisponiveis').text(json.cards.totalDisponiveis);
				$('#cardPodeSerEmprestado').text(json.cards.totalPodeSerEmprestado);
				$('#cardTotalExemplaresRodape').text(json.cards.totalExemplares);
			}
		});

		$('#filtroAno').on('change', function() {
			tableHome.ajax.reload();
		});
	</script>
	<script>
		$('#searchInput').on('keyup', function() {
			const value = $(this).val().toLowerCase();

			$('table tbody tr').filter(function() {
				$(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
			});
		});
	</script>
</body>

</html>