<?php

//Incluindo arquivo de conexão ao banco de dados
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
	<link rel="stylesheet" href="../lib/Bootstrap 2/bootstrap.min.css">
	<link rel="stylesheet" href="../lib/datatables/dataTables.dataTables.min.css">
	<link rel="stylesheet" href="../CSS/darkPaginacao.css">	

	<style>
		/* Força o cabeçalho e todas as células da tabela a alinharem à esquerda */
		#TableLivros th,
		#TableLivros td {
			text-align: left !important;
			vertical-align: middle !important;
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
			<li class="active">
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

		<style>
			/* Esconde as setas para campos de entrada numérica */
			input[type=number]::-webkit-inner-spin-button,
			input[type=number]::-webkit-outer-spin-button {
				-webkit-appearance: none;
				margin: 0;
			}

			input[type=number] {
				-moz-appearance: textfield;
			}

			.btn-cadastrar-livro {
				background-color: #3BB143;
				color: #fff;
				border: none;
				padding: 10px 20px;
				border-radius: 8px;
				font-weight: 600;
				font-size: 15px;
				display: inline-flex;
				align-items: center;
				gap: 8px;
				transition: background-color 0.2s;
				cursor: pointer;
			}
			.btn-cadastrar-livro:hover {
				background-color: #2e8b34;
				color: #fff;
			}
		</style>
		
		<main>
			<div class="table-data">
				<div class="order">
					<div class="head">
						<h3>Cadastro de Livros</h3>
						<div style="display: flex; align-items: center; gap: 10px; margin-left: auto; flex-wrap: wrap;">
							<button type="button" class="btn-cadastrar-livro" data-bs-toggle="modal" data-bs-target="#cadLivrosModal">
								<i class="fas fa-plus"></i> Cadastrar Livro
							</button>
							<button type="button" class="pdf-button" onclick="abrirAluno()">
								<i class="fas fa-file-pdf"></i> Exportar Relatório PDF
							</button>
						</div>

						<script>
							function abrirAluno() {
								var urlDoPDF = "../pdf/livroPdf.php";
								window.open(urlDoPDF, '_blank');
							}
						</script>
					</div>

					<span id="msgAlerta">
						<?php
						if (isset($_SESSION['msgAlerta'])) {
							echo $_SESSION['msgAlerta'];
							unset($_SESSION['msgAlerta']);
						}
						?>
					</span>

					<table id="TableLivros" style="width:100%">
						<thead>
							<tr>
								<th>ID</th>
								<th>Nome</th>
								<th>Autor</th>
								<th>Editora</th>
								<th>Tombo</th>
								<th>Gênero</th>
								<th>Idioma</th>
								<th>Visualizar</th>
								<th>Editar</th>
								<th>Excluir</th>
							</tr>
						</thead>
					</table>
				</div>
			</div>

			<!-- Criando Modal Cadastrar Livro -->
			<div class="modal fade" id="cadLivrosModal" tabindex="-1" aria-labelledby="cadLivrosModalLabel" aria-hidden="true">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title" id="cadLivrosModalLabel">Cadastro de Livros</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
						</div>
						<div class="modal-body">
							<form action="../Router/livro_rotas.php" method="post" id="form-cad-livros" enctype="multipart/form-data">
								<div class="mb-3">
									<label class="form-label">Nome do Livro:</label>
									<input type="text" placeholder="Nome do Livro" name="NomeLivro" id="cadNomeLivro" required maxlength="100" class="form-control" autocomplete="off">
								</div>

								<div class="mb-3">
									<label class="form-label">Autor:</label>
									<input type="text" placeholder="Nome do Autor" name="NomeAutor" id="cadNomeAutor" required maxlength="100" class="form-control" autocomplete="off">
								</div>

								<div class="mb-3">
									<label class="form-label">Editora:</label>
									<input type="text" placeholder="Editora" name="EditoraLivro" id="cadEditoraLivro" maxlength="50" class="form-control" autocomplete="off">
								</div>

								<div class="mb-3">
									<label class="form-label">Edição:</label>
									<input type="text" placeholder="Edição" name="EdicaoLivro" id="cadEdicaoLivro" maxlength="50" class="form-control" autocomplete="off">
								</div>

								<div class="mb-3">
									<label class="form-label">Tombo:</label>
									<input type="text" placeholder="Tombo" name="Tombo" id="cadTombo" maxlength="50" class="form-control" autocomplete="off">
								</div>

								<div class="mb-3">
									<label class="form-label">Selecione um Gênero:</label>
									<select name="Genero_idGenero" id="cadGenero_idGenero" class="form-control" required>
										<option value="">Selecione um Gênero</option>
										<option value="1">Autoajuda</option>
										<option value="2">Biografia</option>
										<option value="3">Clássico</option>
										<option value="4">Conto</option>
										<option value="5">Fantasia</option>
										<option value="6">Ficção</option>
										<option value="7">Poesia</option>
										<option value="8">Romance</option>
										<option value="9">Outro</option>
										<option value="10">Crônica</option>
										<option value="11">Quadrinhos</option>
										<option value="12">Didático</option>
										<option value="13">Mitologia</option>
										<option value="14">Teatro</option>
									</select>
								</div>

								<div class="mb-3">
									<label class="form-label">Selecione um Idioma:</label>
									<select name="Idioma_idIdioma" id="cadIdioma_idIdioma" class="form-control">
										<option value="1">Português</option>
										<option value="2">Inglês</option>
										<option value="3">Espanhol</option>
									</select>
								</div>
							</form>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
							<button type="submit" form="form-cad-livros" name="action" value="Cadastrar" class="btn btn-success">Cadastrar</button>
						</div>
					</div>
				</div>
			</div>

			<!-- Criando Modal Visualizar -->
			<div class="modal fade" id="visLivrosModal" tabindex="-1" arial-labelledby="visLivrosModalLabel" arial-hidden="true">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title" id="visLivrosModalLabel">Detalhes do Livro</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
						</div>
						<div class="modal-body">
							<dl class="row">
								<dt class="col-sm-3">ID</dt>
								<dd class="col-sm-9"><span id="idLiv"></span></dd>

								<dt class="col-sm-3">Nome</dt>
								<dd class="col-sm-9"><span id="nomeLivro"></span></dd>

								<dt class="col-sm-3">Autor</dt>
								<dd class="col-sm-9"><span id="autorLivro"></span></dd>

								<dt class="col-sm-3">Editora</dt>
								<dd class="col-sm-9"><span id="editoraLivro"></span></dd>

								<dt class="col-sm-3">Tombo</dt>
								<dd class="col-sm-9"><span id="tomboLivro"></span></dd>

								<dt class="col-sm-3">Quantidade</dt>
								<dd class="col-sm-9"><span id="quantLivro"></span></dd>

								<dt class="col-sm-3">Gênero</dt>
								<dd class="col-sm-9"><span id="geLivro"></span></dd>

								<dt class="col-sm-3">Idioma</dt>
								<dd class="col-sm-9"><span id="idiomaLivro"></span></dd>
							</dl>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
						</div>
					</div>
				</div>
			</div>

			<!-- Criando Modal Editar -->
			<div class="modal fade" id="editLivrosModal" tabindex="-1" arial-labelledby="editLivrosModalLabel" arial-hidden="true">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title" id="editLivrosModalLabel">Editar Livros</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
						</div>
						<div class="modal-body">
							<span id="msgAlertErroEdit"></span>
							<form method="POST" id="form-edit-livros" action="../Modais/editarLivro.php">
								<div class="mb-3">
									<input type="text" class="form-control" name="idLivro" id="editId" required autocomplete="off" readonly>
								</div>
								<div class="mb-3">
									<label for="form-control">Nome do Livro:</label>
									<input type="text" class="form-control" name="NomeLivro" id="editNome" required autocomplete="off" >
								</div>
								<div class="mb-3">
									<label for="form-control">Autor:</label>
									<input type="text" class="form-control" name="NomeAutor" id="editAutor" autocomplete="off" >
								</div>
								<div class="mb-3">
									<label for="form-control">Editora:</label>
									<input type="text" class="form-control" name="EditoraLivro" id="editEditora" required autocomplete="off" >
								</div>
								<div class="mb-3">
									<label for="form-control">Tombo:</label>
									<input type="text" class="form-control" name="TomboLivro" id="editTombo" required autocomplete="off" >
								</div>
								<div class="mb-3">
									<label for="form-control">Selecione um Gênero:</label>
									<select name="generoLivro" id="editGenero" class="form-control" required>
										<option value="">Selecione um Gênero</option>
										<option value="1">Autoajuda</option>
										<option value="2">Biografia</option>
										<option value="3">Clássico</option>
										<option value="4">Conto</option>
										<option value="5">Fantasia</option>
										<option value="6">Ficção</option>
										<option value="7">Poesia</option>
										<option value="8">Romance</option>
										<option value="9">Outro</option>
										<option value="10">Crônica</option>
										<option value="11">Quadrinhos</option>
										<option value="12">Didático</option>
										<option value="13">Mitologia</option>
										<option value="14">Teatro</option>
									</select>
								</div>
								<div class="mb-3">
									<label for="form-control">Selecione um Idioma:</label>
									<select name="idiomaLivro" id="Idioma_idIdioma" class="form-control">
										<option value="1">Português</option>
										<option value="2">Inglês</option>
										<option value="3">Espanhol</option>
									</select>
								</div>
							</form>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
							<button type="submit" class="btn btn-warning" form="form-edit-livros" value="Salvar">Salvar Alterações</button>
						</div>
					</div>
				</div>
			</div>

			<footer class="footer">
				© Copyright 2023 por <span>EducaBiblio</span> | Todos os direitos reservados
			</footer>

		</main>
	</section>

	<!-- Modal de Filtro por Data -->
	<div id="modalFiltroData" class="filtro-data-overlay" role="dialog" aria-modal="true" aria-labelledby="tituloFiltroData">
		<div class="filtro-data-box">
			<div class="filtro-data-header">
				<h4 id="tituloFiltroData"><i class="fas fa-calendar-alt" style="color: #228b22;"></i> Filtrar por Data</h4>
				<button type="button" class="filtro-data-fechar" id="btnFecharModalData" aria-label="Fechar">&times;</button>
			</div>

			<div class="filtro-modo-tabs">
				<button type="button" class="filtro-modo-btn ativo" data-modo="especifica">Data específica</button>
				<button type="button" class="filtro-modo-btn" data-modo="periodo">Período</button>
			</div>

			<div id="filtroDataErro" class="filtro-data-erro"></div>

			<div id="grupoDataEspecifica">
				<div class="filtro-campo-grupo">
					<label for="modalDataEspecifica">Selecione o dia:</label>
					<input type="date" id="modalDataEspecifica">
				</div>
			</div>

			<div id="grupoDataPeriodo" style="display: none;">
				<div class="filtro-campo-grupo">
					<label for="modalDataInicio">Data inicial:</label>
					<input type="date" id="modalDataInicio">
				</div>
				<div class="filtro-campo-grupo">
					<label for="modalDataFim">Data final:</label>
					<input type="date" id="modalDataFim">
				</div>
			</div>

			<div class="filtro-data-acoes">
				<button type="button" class="btn-filtro-limpar" id="btnModalLimparData">Limpar filtro</button>
				<div style="display: flex; gap: 8px;">
					<button type="button" class="btn-filtro-limpar" id="btnCancelarModalData">Fechar</button>
					<button type="button" class="btn-filtro-aplicar" id="btnAplicarFiltroData">Aplicar</button>
				</div>
			</div>
		</div>
	</div>

	<style>
		/* Estilos do filtro de data reutilizados */
		.dt-search, .dataTables_filter { display: flex !important; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap; }
		.agenda-filtro-wrapper { position: relative; display: inline-flex; align-items: center; gap: 6px; }
		.btn-agenda-filtro { width: 38px !important; height: 38px !important; min-width: 38px !important; padding: 0 !important; border-radius: 10px !important; border: 1px solid #cbd5e1 !important; background: #ffffff !important; color: #475569 !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; cursor: pointer; font-size: 16px !important; transition: all 0.2s ease; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05); }
		.btn-agenda-filtro:hover, .btn-agenda-filtro.ativo { border-color: #32cd32 !important; color: #15803d !important; background: #f0fdf4 !important; }
		.chip-data-ativa { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 12.5px; font-weight: 600; }
		.chip-data-ativa button { background: none; border: none; color: inherit; font-size: 15px; line-height: 1; cursor: pointer; padding: 0 2px; }
		.filtro-data-overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); display: none; align-items: center; justify-content: center; z-index: 9999; padding: 16px; }
		.filtro-data-overlay.aberto { display: flex; }
		.filtro-data-box { width: 100%; max-width: 480px; background: #ffffff; color: #000000; border-radius: 18px; padding: 28px 30px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25); border: 1px solid #e2e8f0; font-family: 'Poppins', sans-serif; }
		.filtro-data-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
		.filtro-data-header h4 { margin: 0; font-size: 1.35rem; font-weight: 700; color: #000000; display: flex; align-items: center; gap: 10px; }
		.filtro-data-fechar { background: none; border: none; font-size: 26px; line-height: 1; color: #000000; cursor: pointer; }
		.filtro-modo-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; background: #f1f5f9; padding: 5px; border-radius: 12px; margin-bottom: 20px; }
		.filtro-modo-btn { border: none; background: transparent; padding: 10px 14px; border-radius: 9px; font-size: 15px; font-weight: 600; color: #000000; cursor: pointer; transition: all 0.2s ease; }
		.filtro-modo-btn.ativo { background: #ffffff; color: #000000; box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12); }
		.filtro-campo-grupo { margin-bottom: 16px; }
		.filtro-campo-grupo label { display: block; font-size: 15px; font-weight: 600; margin-bottom: 8px; color: #000000; }
		.filtro-campo-grupo input[type="date"] { width: 100% !important; margin: 0 !important; height: 46px; padding: 0 14px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 15.5px; color: #000000; background: #ffffff; box-sizing: border-box; }
		.filtro-data-erro { display: none; margin-bottom: 14px; padding: 10px 14px; border-radius: 10px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 14px; font-weight: 500; }
		.filtro-data-acoes { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 22px; }
		.btn-filtro-limpar { background: transparent; border: 1px solid #cbd5e1; color: #000000; padding: 10px 16px; border-radius: 10px; font-size: 14.5px; font-weight: 600; cursor: pointer; }
		.btn-filtro-aplicar { background: #228b22; border: none; color: #ffffff; padding: 10px 20px; border-radius: 10px; font-size: 14.5px; font-weight: 600; cursor: pointer; }
		.btn-filtro-aplicar:hover { background: #1b6d1b; }
		
		/* Modo Escuro */
		body.dark .filtro-data-box { background: #1e293b; color: #f8fafc; border-color: #334155; }
		body.dark .filtro-data-header h4 { color: #f8fafc; }
		body.dark .filtro-data-fechar { color: #cbd5e1; }
		body.dark .filtro-modo-tabs { background: #0f172a; }
		body.dark .filtro-modo-btn { color: #94a3b8; }
		body.dark .filtro-modo-btn.ativo { background: #334155; color: #4ade80; }
		body.dark .filtro-campo-grupo label { color: #f1f5f9; }
		body.dark .filtro-campo-grupo input[type="date"] { background: #0f172a; border-color: #475569; color: #f8fafc; color-scheme: dark; }
		body.dark .btn-filtro-limpar { border-color: #475569; color: #e2e8f0; }
	</style>

	<script src="../JS/script.js"></script>
	<script src="../lib/jquery/jquery-3.7.1.min.js"></script>
	<script src="../lib/datatables/dataTables.js"></script>
	<script src="../lib/Bootstrap 2/bootstrap.bundle.min.js"></script>

	<!-- Função do Modal Visualizar -->
	<script>
		async function visLivro(idLivro) {
			const dados = await fetch('../Modais/visualizarLivros.php?idLivro=' + idLivro);
			const resposta = await dados.json();

			if(resposta['status']){
				const viewModal = new bootstrap.Modal(document.getElementById('visLivrosModal'));
				viewModal.show();

				document.getElementById("idLiv").innerHTML = resposta['dados'].idLivro;
				document.getElementById("nomeLivro").innerHTML = resposta['dados'].NomeLivro;
				document.getElementById("autorLivro").innerHTML = resposta['dados'].NomeAutor || 'Não informado';
				document.getElementById("editoraLivro").innerHTML = resposta['dados'].EditoraLivro;
				document.getElementById("tomboLivro").innerHTML = resposta['dados'].Tombo;
				document.getElementById("quantLivro").innerHTML = resposta['dados'].QuantidadeLivros;
				document.getElementById("geLivro").innerHTML = resposta['dados'].GeneroLivro;
				document.getElementById("idiomaLivro").innerHTML = resposta['dados'].IdiomaLivro;
			}else{
				alert(resposta['msg']);
			}
		}
	</script>

	<!-- Função do Modal Editar -->
	<script>
		const editModal = new bootstrap.Modal(document.getElementById('editLivrosModal'));
		async function editLivro(idLivro) {
			const dados = await fetch('../Modais/visualizarLivros.php?idLivro=' + idLivro);
			const resposta = await dados.json();

			if(resposta['status']){
				document.getElementById("msgAlerta").innerHTML = "";
				editModal.show();

				document.getElementById("editId").value = resposta['dados'].idLivro;
				document.getElementById("editNome").value = resposta['dados'].NomeLivro;
				document.getElementById("editAutor").value = resposta['dados'].NomeAutor || '';
				document.getElementById("editEditora").value = resposta['dados'].EditoraLivro;
				document.getElementById("editTombo").value = resposta['dados'].Tombo;
			}else{
				alert(resposta['msg']);
			}
		}
	</script>

	<!-- Função do Modal Excluir -->
	<script>
		async function excluirLivro(idLivro) {
			const dados = await fetch("../Controller/CExcluir_livros.php?id=" + idLivro);
			var confirmar = confirm("Você realmente quer apagar o registro selecionado?");

			if(confirmar){
				document.getElementById("msgAlerta").innerHTML = "<div class='alert alert-success' role='alert'>Registro apagado com sucesso!</div>";
				listarDataTables = $('#TableLivros').DataTable();
				listarDataTables.draw();
			}else{
				document.getElementById("msgAlerta").innerHTML = "<div class='alert alert-danger' role='alert'> Erro: Registro não apagado</div>";
			}
		}
	</script>

	<!-- Salvando informações no banco de dados -->
	<script>
		const formEditLivros = document.getElementById("form-edit-livros");
		if(formEditLivros){
			formEditLivros.addEventListener("submit", async(e) => {
				e.preventDefault();
				const dadosForm = new FormData(formEditLivros);

				const dados = await fetch("../Modais/editarLivro.php", {
					method: "POST",
					body: dadosForm
				});

				const resposta = await dados.json();

				if (resposta['status']){
					document.getElementById("msgAlerta").innerHTML = resposta['msg'];
					document.getElementById("msgAlertErroEdit").innerHTML = "";
					formEditLivros.reset();	
					editModal.hide();
					listarDataTables = $('#TableLivros').DataTable();
					listarDataTables.draw();
				}else{
					document.getElementById("msgAlertErroEdit").innerHTML = resposta['msg'];
				}
			});
		}
	</script>

	<script>
		const filtroDataAtivo = { modo: '', data: '', inicio: '', fim: '' };

		function formatarDataBr(iso) {
			if (!iso) return '';
			const p = iso.split('-');
			return p.length === 3 ? (p[2] + '/' + p[1] + '/' + p[0]) : iso;
		}

		function atualizarChipFiltroData() {
			if (filtroDataAtivo.modo === 'especifica' && filtroDataAtivo.data) {
				$('#textoDataAtiva').text(formatarDataBr(filtroDataAtivo.data));
				$('#chipDataAtiva').css('display', 'inline-flex');
				$('#btnAgendaFiltro').addClass('ativo');
			} else if (filtroDataAtivo.modo === 'periodo' && filtroDataAtivo.inicio && filtroDataAtivo.fim) {
				$('#textoDataAtiva').text(formatarDataBr(filtroDataAtivo.inicio) + ' até ' + formatarDataBr(filtroDataAtivo.fim));
				$('#chipDataAtiva').css('display', 'inline-flex');
				$('#btnAgendaFiltro').addClass('ativo');
			} else {
				$('#chipDataAtiva').hide();
				$('#btnAgendaFiltro').removeClass('ativo');
			}
		}

		function definirModoModalData(modo) {
			$('.filtro-modo-btn').removeClass('ativo');
			$('.filtro-modo-btn[data-modo="' + modo + '"]').addClass('ativo');
			$('#filtroDataErro').hide().text('');
			if (modo === 'periodo') {
				$('#grupoDataEspecifica').hide();
				$('#grupoDataPeriodo').show();
			} else {
				$('#grupoDataPeriodo').hide();
				$('#grupoDataEspecifica').show();
			}
		}

		function abrirModalFiltroData() {
			const modoInicial = filtroDataAtivo.modo === 'periodo' ? 'periodo' : 'especifica';
			definirModoModalData(modoInicial);
			$('#modalDataEspecifica').val(filtroDataAtivo.data || '');
			$('#modalDataInicio').val(filtroDataAtivo.inicio || '');
			$('#modalDataFim').val(filtroDataAtivo.fim || '');
			$('#modalFiltroData').addClass('aberto');
		}

		function fecharModalFiltroData() {
			$('#modalFiltroData').removeClass('aberto');
		}

		var listarDataTables = new DataTable('#TableLivros', {	
			ajax: {
				"url": '../View/listarLivros.php',
				"dataType": 'JSON',
				"data": function (d) {
					d.data = (filtroDataAtivo.modo === 'especifica') ? filtroDataAtivo.data : '';
					d.data_inicio = (filtroDataAtivo.modo === 'periodo') ? filtroDataAtivo.inicio : '';
					d.data_fim = (filtroDataAtivo.modo === 'periodo') ? filtroDataAtivo.fim : '';
				},
				"error": function () {
					alert('Não há registros para sua pesquisa');
				}
			},
			processing: true,
			serverSide: true,
			autoWidth: false,
			language: { url: "../lib/pt_br.json" },
			columns: [
				{ visible: false, searchable: false },
				{ width: "22%", className: "text-start" },
				{ width: "18%", className: "text-start" },
				{ width: "12%", className: "text-start" },
				{ width: "8%",  className: "text-start" },
				{ width: "10%", className: "text-start" },
				{ width: "8%",  className: "text-start" },
				{ width: "5%",  className: "text-center" },
				{ width: "5%",  className: "text-center" },
				{ width: "5%",  className: "text-center" }
			],
			columnDefs: [{ "defaultContent": "-", "targets": "_all" }],
			"lengthMenu": [[10, 15, 25, 50, 100, -1], [10, 15, 25, 50, 100, "Tudo"]],
			initComplete: function () {
				const $searchBox = $('#TableLivros_wrapper .dt-search, #TableLivros_wrapper .dataTables_filter').first();
				if ($searchBox.length && !$('#btnAgendaFiltro').length) {
					const $agenda = $(`
						<div class="agenda-filtro-wrapper">
							<button type="button" id="btnAgendaFiltro" class="btn-agenda-filtro" title="Filtrar por data" aria-label="Filtrar por data">
								<i class="fas fa-calendar-alt"></i>
							</button>
							<span id="chipDataAtiva" class="chip-data-ativa" style="display: none;">
								<span id="textoDataAtiva"></span>
								<button type="button" id="btnLimparData" title="Limpar data" aria-label="Limpar filtro de data">&times;</button>
							</span>
						</div>
					`);
					$searchBox.prepend($agenda);

					$('#btnAgendaFiltro').on('click', abrirModalFiltroData);

					$('#btnLimparData').on('click', function () {
						filtroDataAtivo.modo = '';
						filtroDataAtivo.data = '';
						filtroDataAtivo.inicio = '';
						filtroDataAtivo.fim = '';
						atualizarChipFiltroData();
						listarDataTables.ajax.reload();
					});
				}
			}
		});

		// Lógica do Modal
		$('.filtro-modo-btn').on('click', function () { definirModoModalData($(this).data('modo')); });
		$('#btnFecharModalData, #btnCancelarModalData').on('click', fecharModalFiltroData);
		$('#modalFiltroData').on('click', function (e) { if (e.target === this) fecharModalFiltroData(); });

		$('#btnModalLimparData').on('click', function () {
			filtroDataAtivo.modo = '';
			filtroDataAtivo.data = '';
			filtroDataAtivo.inicio = '';
			filtroDataAtivo.fim = '';
			$('#modalDataEspecifica, #modalDataInicio, #modalDataFim').val('');
			atualizarChipFiltroData();
			fecharModalFiltroData();
			listarDataTables.ajax.reload();
		});

		$('#btnAplicarFiltroData').on('click', function () {
			const modo = $('.filtro-modo-btn.ativo').data('modo') || 'especifica';
			if (modo === 'especifica') {
				const data = $('#modalDataEspecifica').val();
				if (!data) { $('#filtroDataErro').text('Selecione uma data específica para filtrar.').show(); return; }
				filtroDataAtivo.modo = 'especifica';
				filtroDataAtivo.data = data;
				filtroDataAtivo.inicio = '';
				filtroDataAtivo.fim = '';
			} else {
				const inicio = $('#modalDataInicio').val();
				const fim = $('#modalDataFim').val();
				if (!inicio || !fim) { $('#filtroDataErro').text('Informe a data inicial e a data final do período.').show(); return; }
				if (inicio > fim) { $('#filtroDataErro').text('A data inicial não pode ser maior que a data final.').show(); return; }
				filtroDataAtivo.modo = 'periodo';
				filtroDataAtivo.data = '';
				filtroDataAtivo.inicio = inicio;
				filtroDataAtivo.fim = fim;
			}
			atualizarChipFiltroData();
			fecharModalFiltroData();
			listarDataTables.ajax.reload();
		});
	</script>
</body>
</html>