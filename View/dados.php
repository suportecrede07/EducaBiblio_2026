<?php
include('../Controller/CConexao.php');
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
include('../Controller/CInicio.php');
require_once('../Controller/Calerta.php');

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
			text-align: left !important;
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
				<li>
			<a href="inicio.php">
				<i class="fas fa-home"></i>
				<span class="text">Início</span>
			</a>
		</li>
<li class="active">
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
			<div class="head-title">
				<div class="left"></div>
				<a href="emprestimos.php" class="btn-cta-principal">
					<i class="fas fa-plus"></i> Novo Empréstimo
				</a>
			</div>

			<style>
				#content main .box-info.box-info-dados {
					display: grid;
					grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
					gap: 20px;
					margin-bottom: 24px;
				}

				#content main .box-info.box-info-dados li {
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

				#content main .box-info.box-info-dados li::before {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					height: 4px;
				}

				#content main .box-info.box-info-dados li.card-alunos::before {
					background: linear-gradient(90deg, #10b981, #34d399);
				}

				#content main .box-info.box-info-dados li.card-emprestimos::before {
					background: linear-gradient(90deg, #eab308, #facc15);
				}

				#content main .box-info.box-info-dados li.card-pendencias::before {
					background: linear-gradient(90deg, #f97316, #fb923c);
				}

				#content main .box-info.box-info-dados li.card-acervo::before {
					background: linear-gradient(90deg, #6366f1, #818cf8);
				}

				#content main .box-info.box-info-dados li:hover {
					transform: translateY(-3px);
					box-shadow: 0 10px 24px rgba(15, 23, 42, 0.1);
					border-color: #cbd5e1;
				}

				#content main .box-info.box-info-dados li .card-top {
					display: flex;
					align-items: center;
					justify-content: space-between;
					gap: 16px;
				}

				#content main .box-info.box-info-dados li .card-label {
					display: block;
					font-size: 12px;
					font-weight: 700;
					letter-spacing: 0.06em;
					color: #64748b;
					text-transform: uppercase;
					margin-bottom: 8px;
				}

				#content main .box-info.box-info-dados li .card-number {
					font-size: 40px;
					font-weight: 800;
					line-height: 1.05;
					letter-spacing: -0.02em;
					font-variant-numeric: tabular-nums;
					color: #0f172a;
					margin: 0;
				}

				#content main .box-info.box-info-dados li .card-icon {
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

				#content main .box-info.box-info-dados li .card-bottom {
					margin-top: 18px;
					padding-top: 14px;
					border-top: 1px solid #f1f5f9;
					display: flex;
					align-items: center;
					justify-content: space-between;
					flex-wrap: wrap;
					gap: 8px;
				}

				#content main .box-info.box-info-dados li .card-arrow-hint {
					font-size: 13px;
					color: #94a3b8;
					transition: color 0.2s ease, transform 0.2s ease;
				}

				#content main .box-info.box-info-dados li:hover .card-arrow-hint {
					color: #0f172a;
					transform: translateX(2px);
				}

				#content main .box-info.box-info-dados li .status-pill {
					display: inline-flex;
					align-items: center;
					gap: 6px;
					padding: 5px 11px;
					border-radius: 999px;
					font-size: 13px;
					font-weight: 600;
					line-height: 1.2;
				}

				#content main .box-info.box-info-dados li .status-pill .pill-count {
					font-weight: 800;
					font-variant-numeric: tabular-nums;
				}

				#content main .box-info.box-info-dados li .status-pill.pill-green {
					background: #ecfdf5;
					color: #047857;
					border: 1px solid #a7f3d0;
				}

				#content main .box-info.box-info-dados li .status-pill.pill-orange {
					background: #fef2f2;
					color: #b91c1c;
					border: 1px solid #fecaca;
				}

				#content main .box-info.box-info-dados li .status-pill.pill-purple {
					background: #eef2ff;
					color: #4338ca;
					border: 1px solid #c7d2fe;
				}

				body.dark #content main .box-info.box-info-dados li {
					background: #1e293b;
					border-color: #334155;
					box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
				}

				body.dark #content main .box-info.box-info-dados li:hover {
					border-color: #475569;
					box-shadow: 0 12px 26px rgba(0, 0, 0, 0.35);
				}

				body.dark #content main .box-info.box-info-dados li .card-label {
					color: #94a3b8;
				}

				body.dark #content main .box-info.box-info-dados li .card-number {
					color: #f8fafc;
				}

				body.dark #content main .box-info.box-info-dados li .card-bottom {
					border-top-color: #334155;
				}

				body.dark #content main .box-info.box-info-dados li .card-arrow-hint {
					color: #64748b;
				}

				body.dark #content main .box-info.box-info-dados li:hover .card-arrow-hint {
					color: #f8fafc;
				}

				body.dark #content main .box-info.box-info-dados li .status-pill.pill-green {
					background: rgba(16, 185, 129, 0.16);
					color: #6ee7b7;
					border-color: rgba(16, 185, 129, 0.35);
				}

				body.dark #content main .box-info.box-info-dados li .status-pill.pill-orange {
					background: rgba(239, 68, 68, 0.16);
					color: #fca5a5;
					border-color: rgba(239, 68, 68, 0.35);
				}

				body.dark #content main .box-info.box-info-dados li .status-pill.pill-purple {
					background: rgba(99, 102, 241, 0.18);
					color: #a5b4fc;
					border-color: rgba(99, 102, 241, 0.35);
				}
			</style>

			<ul class="box-info box-info-dados">
				<li class="card-alunos" onclick="window.location.href='aluno.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">ALUNOS</span>
							<h3 class="card-number"><?php echo $totalAlunos; ?></h3>
						</div>
						<div class="card-icon card-icon-green">
							<i class="fas fa-graduation-cap"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="status-pill pill-green">
							<span class="pill-count"><?php echo $totalAlunos; ?></span>
							<span>cadastrados</span>
						</span>
						<i class="fas fa-arrow-right card-arrow-hint"></i>
					</div>
				</li>
				<li class="card-emprestimos" onclick="window.location.href='emprestimos.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">EMPRÉSTIMOS</span>
							<h3 class="card-number" id="cardDadosEmprestimos"><?php echo $totalEmprestimos; ?></h3>
						</div>
						<div class="card-icon card-icon-yellow">
							<i class="fas fa-address-book"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="status-pill pill-green">
							<span class="pill-count" id="cardDadosDevolvidos"><?php echo $totalDevolvidos; ?></span>
							<span>devolvidos</span>
						</span>
						<i class="fas fa-arrow-right card-arrow-hint"></i>
					</div>
				</li>
				<li class="card-pendencias" onclick="window.location.href='pendentes.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">PENDÊNCIAS</span>
							<h3 class="card-number" id="cardDadosPendencias"><?php echo $totalPendencias; ?></h3>
						</div>
						<div class="card-icon card-icon-orange">
							<i class="fas fa-users"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="status-pill pill-orange">
							<span class="pill-count" id="cardDadosAtrasados"><?php echo $totalAtrasados; ?></span>
							<span>em atraso</span>
						</span>
						<i class="fas fa-arrow-right card-arrow-hint"></i>
					</div>
				</li>
				<li class="card-acervo" onclick="window.location.href='livros.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">ACERVO</span>
							<h3 class="card-number"><?php echo $totalLivros; ?></h3>
						</div>
						<div class="card-icon card-icon-purple">
							<i class="fas fa-book"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="status-pill pill-purple">
							<span class="pill-count"><?php echo $totalExemplares; ?></span>
							<span>exemplares</span>
						</span>
						<i class="fas fa-arrow-right card-arrow-hint"></i>
					</div>
				</li>
			</ul>
			<br>
			<br>

			<style>
				/* Esconde as setas para campos de entrada numérica */
				input[type=number]::-webkit-inner-spin-button,
				input[type=number]::-webkit-outer-spin-button {
					-webkit-appearance: none;
					margin: 0;
				}

				input[type=number] {
					-moz-appearance: textfield;
					appearance: textfield;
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
			</style>
			<?php
			$anosDisponiveis = $conn->query("SELECT DISTINCT YEAR(DataEmprestimo) AS ano FROM emprestimo WHERE DataEmprestimo IS NOT NULL AND YEAR(DataEmprestimo) >= 2000 ORDER BY ano DESC")->fetchAll(PDO::FETCH_COLUMN);
			?>
			<div class="table-data">
				<div class="order">
					<div class="head">
						<div>
							<h3>Histórico de Empréstimos</h3>
							<p class="table-subtitle">Últimas movimentações registradas no acervo</p>
						</div>

						<div class="filtro-ano-wrapper">
							<label for="filtroAno" style="font-size: 0.9rem; font-weight: 600; margin: 0;">Ano:</label>
							<select id="filtroAno" class="filtro-ano-select" aria-label="Filtrar por ano">
								<option value="">Todos os anos</option>
								<?php foreach ($anosDisponiveis as $ano): ?>
									<option value="<?php echo (int) $ano; ?>"><?php echo (int) $ano; ?></option>
								<?php endforeach; ?>
							</select>

							<button class="pdf-button" id="pdf-button" aria-label="botão pdf" onclick="abrirAluno()">
								<i class="fas fa-file-pdf"></i> Exportar Relatório PDF
							</button>
						</div>

						<script>
							function abrirAluno() {
								var ano = document.getElementById('filtroAno')?.value || '';
								var urlDoPDF = "../pdf/historicoPdf.php" + (ano ? "?ano=" + encodeURIComponent(ano) : "");
								window.open(urlDoPDF, '_blank');
							}
						</script>

					</div>
					<table id="TableHistorico" style="width:100%">
						<thead>
							<tr>
								<th>Id</th>
								<th>Livro</th>
								<th>Nome</th>
								<th>Data de empréstimo</th>
								<th>Data de devolução</th>
								<th>Estado</th>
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
		const tableHistorico = new DataTable('#TableHistorico', {
			ajax: {
				"url": '../View/listarHistorico.php',
				"dataType": 'JSON',
				"data": function (d) {
					d.ano = $('#filtroAno').val();
				},
				"error": function () {
					alert('Não há registros para sua pesquisa');
				}
			},
			processing: true,
			serverSide: true,
			autoWidth: false,
			order: [[0, 'desc']],
			language: {
				url: "../lib/pt_br.json",
				searchPlaceholder: "Buscar livro, aluno ou estado..."
			},
			columns: [
				{ visible: false },                       // Id (oculto)
				{ width: "30%", className: "text-start" }, // Livro
				{ width: "26%", className: "text-start" }, // Nome do Leitor
				{ width: "16%", className: "text-start" }, // Data de empréstimo
				{
					width: "16%",
					className: "text-center",
					render: function (data) {
						if (!data || String(data).trim() === '' || String(data).trim() === '--/--/----' || String(data).trim() === '-') {
							return '<span class="text-em-aberto">Em aberto</span>';
						}
						return data;
					}
				}, // Data de devolução
				{
					width: "12%",
					className: "text-center",
					render: function (data) {
						var texto = data ? String(data).trim() : '';
						if (!texto || texto === '-') {
							return '<span class="badge-estado badge-atrasado">Atrasado</span>';
						}
						var lower = texto.toLowerCase();
						var cls = 'badge-ativo';
						if (lower.indexOf('devolvido') !== -1) cls = 'badge-devolvido';
						else if (lower.indexOf('pendente') !== -1) cls = 'badge-pendente';
						else if (lower.indexOf('atrasado') !== -1) cls = 'badge-atrasado';
						return '<span class="badge-estado ' + cls + '">' + texto + '</span>';
					}
				}  // Estado
			],
			columnDefs: [{
				"defaultContent": "-",
				"targets": "_all"
			}],
			"lengthMenu": [[10, 15, 25, 50, 100, -1], [10, 15, 25, 50, 100, "Tudo"]],
		});

		$('#TableHistorico').on('xhr.dt', function (e, settings, json) {
			if (json && json.cards) {
				$('#cardDadosEmprestimos').text(json.cards.totalEmprestimos);
				$('#cardDadosDevolvidos').text(json.cards.totalDevolvidos);
				$('#cardDadosPendencias').text(json.cards.totalPendencias);
				$('#cardDadosAtrasados').text(json.cards.totalAtrasados);
			}
		});

		$('#filtroAno').on('change', function () {
			tableHistorico.ajax.reload();
		});
	</script>
</body>

</html>