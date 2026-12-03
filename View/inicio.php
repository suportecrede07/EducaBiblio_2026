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

				#content main .box-info li .card-bottom .card-tag {
					font-size: 15px !important;
					padding: 5px 14px !important;
					font-weight: 700 !important;
				}

				#content main .box-info li .card-bottom .card-subtext {
					font-size: 15px !important;
					font-weight: 500 !important;
				}
			</style>
			<?php
			$anosDisponiveis = $conn->query("SELECT DISTINCT YEAR(DataEmprestimo) AS ano FROM emprestimo WHERE DataEmprestimo IS NOT NULL AND YEAR(DataEmprestimo) >= 2000 ORDER BY ano DESC")->fetchAll(PDO::FETCH_COLUMN);
			?>
			<ul class="box-info" style="margin-bottom: 24px;">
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
						<span class="card-tag" style="visibility: hidden;">&nbsp;</span>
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
					<div class="card-bottom" style="flex-wrap: wrap; gap: 10px;">
						<span style="display: inline-flex; align-items: center; gap: 5px;">
							<span class="card-tag tag-orange" id="cardPendentes"><?php echo $totalAtrasados; ?></span>
							<span class="card-subtext">pendente</span>
						</span>
						<span style="display: inline-flex; align-items: center; gap: 5px;">
							<span class="card-tag tag-purple" id="cardAtivos"><?php echo $totalAtivos; ?></span>
							<span class="card-subtext">ativos</span>
						</span>
						<span style="display: inline-flex; align-items: center; gap: 5px;">
							<span class="card-tag tag-green" id="cardDisponiveis"><?php echo $totalDevolvidos; ?></span>
							<span class="card-subtext">devolvidos</span>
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
						<span class="card-tag" style="visibility: hidden;">&nbsp;</span>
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