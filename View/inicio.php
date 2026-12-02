<?php
include('../Controller/CConexao.php');
include('../Controller/CLog_usu.php');
require '../Controller/CGet_rec.php';

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
	header("Location: ../login.php"); // Redirecionar para a página de login se não estiver logado
	exit();
}


$conexao = new CConexao();
$conn = $conexao->getConnection();
$getlivro = new GetLivro($conn);
$livrosRecomendados = $getlivro->obterLivrosRecomendados();
include('../Controller/CPendencias.php'); // Inclua o arquivo CPendencias.php aqui
include('../Controller/CInicio.php');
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
			<a href="home.php">
				<i class="fas fa-home"></i>
				<span class="text">Início</span>
			</a>
		</li>
<li class="active">
			<a href="inicio.php">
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
				<div class="left">
					<h1>Olá, <b><?php
								if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true) {
									$nomeDoUsuario = $_SESSION['nomeDoUsuario'];
									echo $nomeDoUsuario; // Exibe o nome do usuário
								} else {
									// Usuário não está logado, redireciona ou exibe uma mensagem de erro
								}
								?> 👋</b>!</h1>
					<style type="text/css">
						b {
							color: #32CD32;
						}
					</style>
					<p>Seja bem-vindo(a) ao EducaBiblio!</p>
				</div>
				<a href="emprestimos.php" class="btn-cta-principal">
					<i class="fas fa-plus"></i> Novo Empréstimo
				</a>
			</div>

			<ul class="box-info">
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
						<span class="card-tag tag-green"><?php echo $totalAlunos; ?></span>
						<span class="card-subtext">cadastrados</span>
					</div>
				</li>
				<li class="card-emprestimos" onclick="window.location.href='emprestimos.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">EMPRÉSTIMOS</span>
							<h3 class="card-number"><?php echo $totalEmprestimos; ?></h3>
						</div>
						<div class="card-icon card-icon-yellow">
							<i class="fas fa-address-book"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="card-tag <?php echo $varEmprestimos['direcao'] === 'desceu' ? 'tag-orange' : 'tag-green'; ?>"><?php echo $varEmprestimos['texto']; ?></span>
						<span class="card-subtext">vs mês anterior</span>
					</div>
				</li>
				<li class="card-pendencias" onclick="window.location.href='pendentes.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">PENDÊNCIAS</span>
							<h3 class="card-number"><?php echo $totalPendencias; ?></h3>
						</div>
						<div class="card-icon card-icon-orange">
							<i class="fas fa-users"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="card-tag <?php echo $varPendencias['direcao'] === 'desceu' ? 'tag-green' : 'tag-orange'; ?>"><?php echo $varPendencias['texto']; ?></span>
						<span class="card-subtext">vs mês anterior</span>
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
						<span class="card-tag tag-purple"><?php echo $totalExemplares; ?></span>
						<span class="card-subtext">exemplares</span>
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
			</style>
			<div class="table-data">
				<div class="order">
					<div class="head">
						<div>
							<h3>Histórico de Empréstimos</h3>
							<p class="table-subtitle">Últimas movimentações registradas no acervo</p>
						</div>

						<button class="pdf-button" id="pdf-button" aria-label="botão pdf" onclick="abrirAluno()">
							<i class="fas fa-file-pdf"></i> Exportar Relatório PDF
						</button>

						<script>
							function abrirAluno() {
								var urlDoPDF = "../pdf/historicoPdf.php";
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

	<script src="../JS/script.js"></script>
	<script src="../lib/jquery/jquery-3.7.1.min.js"></script>
	<script src="../lib/datatables/dataTables.js"></script>
	<script src="../lib/Bootstrap 2/bootstrap.bundle.min.js"></script>


	<script>
		new DataTable('#TableHistorico', {
			ajax: {
				"url": '../View/listarHistorico.php',
				"dataType": 'JSON',
				"error": function () {
					alert('Não há registros para sua pesquisa');
				}
			},
			processing: true,
			serverSide: true,
			autoWidth: false,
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