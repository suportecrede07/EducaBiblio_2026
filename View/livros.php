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
			.btn-configurar-genero {
				background-color: #ecfdf5;
				color: #15803d;
				border: 1.5px solid #a7f3d0;
				padding: 8.5px 18px;
				border-radius: 8px;
				font-weight: 600;
				font-size: 15px;
				display: inline-flex;
				align-items: center;
				gap: 8px;
				transition: all 0.2s;
				cursor: pointer;
			}
			.btn-configurar-genero:hover {
				background-color: #d1fae5;
				color: #166534;
				border-color: #6ee7b7;
			}
			body.dark .btn-configurar-genero {
				background-color: rgba(34, 197, 94, 0.14);
				color: #4ade80;
				border-color: rgba(74, 222, 128, 0.35);
			}
			body.dark .btn-configurar-genero:hover {
				background-color: rgba(34, 197, 94, 0.24);
				color: #86efac;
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
							<button type="button" class="btn-configurar-genero" data-bs-toggle="modal" data-bs-target="#cadgeneroModal">
								<i class="fas fa-cog"></i> Configurar Gênero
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

			<!-- Modal Configurar Gêneros -->
			<div class="modal fade" id="cadgeneroModal" tabindex="-1" aria-labelledby="cadgeneroModalLabel" aria-hidden="true">
				<div class="modal-dialog modal-lg">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title genero-modal-title" id="cadgeneroModalLabel">
								<i class="fas fa-tags genero-modal-icon"></i>
								<span>Configurar Gêneros</span>
							</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
						</div>
						<div class="modal-body">
							<div id="msgAlertaGenero"></div>

							<form id="form-cad-genero" class="mb-3">
								<label for="cadNomeGenero" class="form-label fw-semibold">Novo Gênero</label>
								<div class="genero-add-row">
									<input type="text" placeholder="Digite o nome do gênero..." name="NomeGenero" id="cadNomeGenero" required maxlength="50" class="form-control" autocomplete="off">
									<button type="submit" class="btn-cadastrar-livro genero-btn-add" id="btnAdicionarGenero">
										<i class="fas fa-plus"></i> Adicionar
									</button>
								</div>
							</form>

							<div class="genero-search-wrapper mb-3">
								<i class="fas fa-search genero-search-icon"></i>
								<input type="text" id="filtroGeneroModal" class="form-control form-control-sm genero-search-input" placeholder="Buscar gênero cadastrado..." autocomplete="off">
							</div>

							<div class="genero-table-wrapper">
								<table class="table align-middle mb-0" id="tabelaGenerosModal">
									<thead>
										<tr>
											<th class="col-genero">Gênero</th>
											<th class="col-livros">Livros</th>
											<th class="col-acoes">Ações</th>
										</tr>
									</thead>
									<tbody id="listaGenerosBody">
										<tr>
											<td colspan="3" class="text-center py-3">Carregando gêneros...</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
						</div>
					</div>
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
										<?php
										$stmtGenCad = $conn->query("SELECT idGenero, NomeGenero FROM genero ORDER BY NomeGenero ASC");
										if ($stmtGenCad) {
											while ($genRow = $stmtGenCad->fetch(PDO::FETCH_ASSOC)) {
												echo '<option value="' . (int)$genRow['idGenero'] . '">' . htmlspecialchars($genRow['NomeGenero'], ENT_QUOTES, 'UTF-8') . '</option>';
											}
										}
										?>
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
										<?php
										$stmtGenEdit = $conn->query("SELECT idGenero, NomeGenero FROM genero ORDER BY NomeGenero ASC");
										if ($stmtGenEdit) {
											while ($genRow = $stmtGenEdit->fetch(PDO::FETCH_ASSOC)) {
												echo '<option value="' . (int)$genRow['idGenero'] . '">' . htmlspecialchars($genRow['NomeGenero'], ENT_QUOTES, 'UTF-8') . '</option>';
											}
										}
										?>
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

		/* Modal Configurar Gêneros */
		.genero-modal-title {
			display: inline-flex;
			align-items: center;
			gap: 10px;
		}
		.genero-modal-icon {
			color: #000000;
		}
		body.dark .genero-modal-icon {
			color: #f8fafc;
		}
		.genero-add-row {
			display: flex;
			align-items: center;
			gap: 10px;
		}
		.genero-add-row .form-control {
			height: 42px;
			border-radius: 8px;
			border-color: #cbd5e1;
		}
		.genero-add-row .form-control:focus {
			border-color: #3BB143;
			box-shadow: 0 0 0 3px rgba(59, 177, 67, 0.15);
		}
		.genero-btn-add {
			height: 42px;
			padding: 0 18px;
			white-space: nowrap;
			flex-shrink: 0;
		}
		.genero-search-wrapper {
			position: relative;
		}
		.genero-search-icon {
			position: absolute;
			left: 12px;
			top: 50%;
			transform: translateY(-50%);
			color: #94a3b8;
			font-size: 0.85rem;
			pointer-events: none;
		}
		.genero-search-input {
			padding-left: 34px !important;
			height: 38px;
			border-radius: 8px !important;
			border-color: #e2e8f0;
		}
		.genero-search-input:focus {
			border-color: #3BB143;
			box-shadow: 0 0 0 3px rgba(59, 177, 67, 0.12);
		}
		.genero-table-wrapper {
			max-height: 340px;
			overflow-y: auto;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
		}
		#tabelaGenerosModal thead th {
			position: sticky;
			top: 0;
			background: #f8fafc;
			z-index: 1;
			font-size: 0.82rem;
			text-transform: uppercase;
			letter-spacing: 0.03em;
			color: #475569;
			font-weight: 700;
			padding: 11px 14px;
			border-bottom: 1px solid #e2e8f0;
		}
		#tabelaGenerosModal th.col-genero,
		#tabelaGenerosModal td.col-genero {
			text-align: left !important;
		}
		#tabelaGenerosModal th.col-livros,
		#tabelaGenerosModal td.col-livros {
			width: 110px;
			text-align: center !important;
		}
		#tabelaGenerosModal th.col-acoes,
		#tabelaGenerosModal td.col-acoes {
			width: 130px;
			text-align: right !important;
		}
		#tabelaGenerosModal td {
			vertical-align: middle;
			padding: 10px 14px;
			border-color: #f1f5f9;
			color: #1e293b;
			font-weight: 500;
		}
		#tabelaGenerosModal tbody tr:hover td {
			background-color: #f0fdf4;
		}
		.badge-genero-livros {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			min-width: 42px;
			padding: 4px 11px;
			border-radius: 999px;
			font-size: 0.8rem;
			font-weight: 700;
			background: #ecfdf5;
			color: #15803d;
			border: 1px solid #a7f3d0;
		}
		.badge-genero-livros.vazio {
			background: #f1f5f9;
			color: #64748b;
			border-color: #e2e8f0;
		}
		.genero-acoes-wrap {
			display: inline-flex;
			align-items: center;
			justify-content: flex-end;
			gap: 6px;
		}
		.genero-btn-acao {
			width: 32px;
			height: 32px;
			padding: 0;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			font-size: 0.85rem;
			border-radius: 8px;
			border: 1px solid transparent;
			cursor: pointer;
			transition: all 0.18s ease;
		}
		.btn-editar-genero {
			background: #fef3c7;
			color: #b45309;
			border-color: #fde68a;
		}
		.btn-editar-genero:hover {
			background: #fde68a;
			color: #92400e;
		}
		.btn-excluir-genero {
			background: #fee2e2;
			color: #b91c1c;
			border-color: #fecaca;
		}
		.btn-excluir-genero:hover {
			background: #fecaca;
			color: #991b1b;
		}
		.btn-salvar-genero {
			background: #3BB143;
			color: #ffffff;
			border-color: #3BB143;
		}
		.btn-salvar-genero:hover {
			background: #2e8b34;
			color: #ffffff;
		}
		.btn-cancelar-genero {
			background: #f1f5f9;
			color: #475569;
			border-color: #cbd5e1;
		}
		.btn-cancelar-genero:hover {
			background: #e2e8f0;
			color: #1e293b;
		}

		/* Modo Escuro - Modal Configurar Gêneros */
		body.dark .genero-table-wrapper {
			border-color: #1e293b;
		}
		body.dark #tabelaGenerosModal {
			color: #f8fafc;
		}
		body.dark #tabelaGenerosModal thead th {
			background: #131a2c;
			color: #94a3b8;
			border-bottom-color: #1e293b;
		}
		body.dark #tabelaGenerosModal td {
			border-color: #1e293b;
			color: #f8fafc;
			background-color: transparent;
		}
		body.dark #tabelaGenerosModal tbody tr:hover td {
			background-color: rgba(59, 177, 67, 0.08);
		}
		body.dark .badge-genero-livros {
			background: rgba(34, 197, 94, 0.16);
			color: #4ade80;
			border-color: rgba(74, 222, 128, 0.35);
		}
		body.dark .badge-genero-livros.vazio {
			background: rgba(148, 163, 184, 0.12);
			color: #94a3b8;
			border-color: rgba(148, 163, 184, 0.25);
		}
		body.dark .btn-editar-genero {
			background: rgba(245, 158, 11, 0.18);
			color: #fbbf24;
			border-color: rgba(251, 191, 36, 0.35);
		}
		body.dark .btn-editar-genero:hover {
			background: rgba(245, 158, 11, 0.3);
		}
		body.dark .btn-excluir-genero {
			background: rgba(239, 68, 68, 0.18);
			color: #f87171;
			border-color: rgba(248, 113, 113, 0.35);
		}
		body.dark .btn-excluir-genero:hover {
			background: rgba(239, 68, 68, 0.3);
		}
		body.dark .btn-cancelar-genero {
			background: #1e293b;
			color: #cbd5e1;
			border-color: #334155;
		}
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
			"lengthMenu": [[10, 15, 25, 50, 100, -1], [10, 15, 25, 50, 100, "Tudo"]]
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

	<!-- Lógica do Modal Configurar Gêneros -->
	<script>
		(function () {
			const modalGeneroEl = document.getElementById('cadgeneroModal');
			const formCadGenero = document.getElementById('form-cad-genero');
			const inputNovoGenero = document.getElementById('cadNomeGenero');
			const filtroGeneroInput = document.getElementById('filtroGeneroModal');
			const listaGenerosBody = document.getElementById('listaGenerosBody');
			const msgAlertaGenero = document.getElementById('msgAlertaGenero');

			let generosCache = [];
			let editandoId = null;

			function escaparHtml(texto) {
				const div = document.createElement('div');
				div.textContent = texto ?? '';
				return div.innerHTML;
			}

			function mostrarAlertaGenero(sucesso, mensagem) {
				const tipo = sucesso ? 'alert-success' : 'alert-danger';
				msgAlertaGenero.innerHTML = `
					<div class="alert ${tipo} fade show py-2 px-3 d-flex align-items-center justify-content-between gap-2" role="alert">
						<span>${escaparHtml(mensagem)}</span>
						<button type="button" data-bs-dismiss="alert" aria-label="Fechar" style="background: none; border: none; color: inherit; font-size: 1.25rem; line-height: 1; cursor: pointer; padding: 0 4px;">&times;</button>
					</div>`;
			}

			function atualizarSelectsGenero(generos) {
				const idsSelects = ['cadGenero_idGenero', 'editGenero'];
				idsSelects.forEach(selectId => {
					const selectEl = document.getElementById(selectId);
					if (!selectEl) return;
					const valorAtual = selectEl.value;
					selectEl.innerHTML = '<option value="">Selecione um Gênero</option>';
					generos.forEach(g => {
						const opt = document.createElement('option');
						opt.value = g.idGenero;
						opt.textContent = g.NomeGenero;
						selectEl.appendChild(opt);
					});
					if (valorAtual && Array.from(selectEl.options).some(o => o.value === valorAtual)) {
						selectEl.value = valorAtual;
					}
				});
			}

			function renderizarTabelaGeneros() {
				const termo = (filtroGeneroInput.value || '').trim().toLowerCase();
				const filtrados = generosCache.filter(g => g.NomeGenero.toLowerCase().includes(termo));

				if (filtrados.length === 0) {
					listaGenerosBody.innerHTML = '<tr><td colspan="3" class="text-center py-3 text-muted">Nenhum gênero encontrado.</td></tr>';
					return;
				}

				listaGenerosBody.innerHTML = filtrados.map(g => {
					const id = Number(g.idGenero);
					const total = Number(g.totalLivros || 0);

					if (editandoId === id) {
						return `
							<tr data-id="${id}">
								<td class="col-genero">
									<input type="text" class="form-control form-control-sm input-edit-genero" value="${escaparHtml(g.NomeGenero)}" maxlength="50" autocomplete="off">
								</td>
								<td class="col-livros">
									<span class="badge-genero-livros ${total === 0 ? 'vazio' : ''}">${total}</span>
								</td>
								<td class="col-acoes">
									<div class="genero-acoes-wrap">
										<button type="button" class="genero-btn-acao btn-salvar-genero" title="Salvar">
											<i class="fas fa-check"></i>
										</button>
										<button type="button" class="genero-btn-acao btn-cancelar-genero" title="Cancelar">
											<i class="fas fa-times"></i>
										</button>
									</div>
								</td>
							</tr>
						`;
					}

					return `
						<tr data-id="${id}">
							<td class="col-genero">${escaparHtml(g.NomeGenero)}</td>
							<td class="col-livros">
								<span class="badge-genero-livros ${total === 0 ? 'vazio' : ''}">${total}</span>
							</td>
							<td class="col-acoes">
								<div class="genero-acoes-wrap">
									<button type="button" class="genero-btn-acao btn-editar-genero" title="Editar gênero">
										<i class="fas fa-edit"></i>
									</button>
									<button type="button" class="genero-btn-acao btn-excluir-genero" title="Excluir gênero">
										<i class="fas fa-trash"></i>
									</button>
								</div>
							</td>
						</tr>
					`;
				}).join('');

				if (editandoId !== null) {
					const inputEdit = listaGenerosBody.querySelector('.input-edit-genero');
					if (inputEdit) {
						inputEdit.focus();
						inputEdit.select();
					}
				}
			}

			async function carregarGeneros(atualizarTabelaLivros = false) {
				try {
					const resp = await fetch('../Controller/CGenero.php?action=listar');
					const json = await resp.json();
					if (json.status) {
						generosCache = json.dados || [];
						renderizarTabelaGeneros();
						atualizarSelectsGenero(generosCache);
						if (atualizarTabelaLivros && typeof listarDataTables !== 'undefined') {
							listarDataTables.ajax.reload(null, false);
						}
					} else {
						mostrarAlertaGenero(false, json.msg || 'Não foi possível carregar os gêneros.');
					}
				} catch (err) {
					mostrarAlertaGenero(false, 'Erro de comunicação ao carregar os gêneros.');
				}
			}

			if (modalGeneroEl) {
				modalGeneroEl.addEventListener('show.bs.modal', function () {
					msgAlertaGenero.innerHTML = '';
					filtroGeneroInput.value = '';
					editandoId = null;
					carregarGeneros();
				});
			}

			if (filtroGeneroInput) {
				filtroGeneroInput.addEventListener('input', renderizarTabelaGeneros);
			}

			if (formCadGenero) {
				formCadGenero.addEventListener('submit', async function (e) {
					e.preventDefault();
					const nome = inputNovoGenero.value.trim();
					if (!nome) {
						mostrarAlertaGenero(false, 'Informe o nome do gênero.');
						return;
					}

					const formData = new FormData();
					formData.append('action', 'cadastrar');
					formData.append('NomeGenero', nome);

					try {
						const resp = await fetch('../Controller/CGenero.php', { method: 'POST', body: formData });
						const json = await resp.json();
						mostrarAlertaGenero(json.status, json.msg);
						if (json.status) {
							inputNovoGenero.value = '';
							await carregarGeneros();
						}
					} catch (err) {
						mostrarAlertaGenero(false, 'Erro de comunicação ao cadastrar o gênero.');
					}
				});
			}

			if (listaGenerosBody) {
				listaGenerosBody.addEventListener('click', async function (e) {
					const btnEditar = e.target.closest('.btn-editar-genero');
					const btnCancelar = e.target.closest('.btn-cancelar-genero');
					const btnSalvar = e.target.closest('.btn-salvar-genero');
					const btnExcluir = e.target.closest('.btn-excluir-genero');
					const row = e.target.closest('tr[data-id]');
					if (!row) return;

					const id = Number(row.dataset.id);

					if (btnEditar) {
						editandoId = id;
						renderizarTabelaGeneros();
						return;
					}

					if (btnCancelar) {
						editandoId = null;
						renderizarTabelaGeneros();
						return;
					}

					if (btnSalvar) {
						const input = row.querySelector('.input-edit-genero');
						const novoNome = input ? input.value.trim() : '';
						if (!novoNome) {
							mostrarAlertaGenero(false, 'Informe o nome do gênero.');
							return;
						}

						const formData = new FormData();
						formData.append('action', 'editar');
						formData.append('idGenero', id);
						formData.append('NomeGenero', novoNome);

						try {
							const resp = await fetch('../Controller/CGenero.php', { method: 'POST', body: formData });
							const json = await resp.json();
							mostrarAlertaGenero(json.status, json.msg);
							if (json.status) {
								editandoId = null;
								await carregarGeneros(true);
							}
						} catch (err) {
							mostrarAlertaGenero(false, 'Erro de comunicação ao atualizar o gênero.');
						}
						return;
					}

					if (btnExcluir) {
						const genero = generosCache.find(g => Number(g.idGenero) === id);
						const nomeGenero = genero ? genero.NomeGenero : 'selecionado';
						if (!confirm(`Deseja realmente excluir o gênero "${nomeGenero}"?`)) {
							return;
						}

						const formData = new FormData();
						formData.append('action', 'excluir');
						formData.append('idGenero', id);

						try {
							const resp = await fetch('../Controller/CGenero.php', { method: 'POST', body: formData });
							const json = await resp.json();
							mostrarAlertaGenero(json.status, json.msg);
							if (json.status) {
								if (editandoId === id) editandoId = null;
								await carregarGeneros(true);
							}
						} catch (err) {
							mostrarAlertaGenero(false, 'Erro de comunicação ao excluir o gênero.');
						}
					}
				});

				listaGenerosBody.addEventListener('keydown', function (e) {
					if (e.target.classList.contains('input-edit-genero')) {
						if (e.key === 'Enter') {
							e.preventDefault();
							const btnSalvar = e.target.closest('tr')?.querySelector('.btn-salvar-genero');
							if (btnSalvar) btnSalvar.click();
						} else if (e.key === 'Escape') {
							e.preventDefault();
							editandoId = null;
							renderizarTabelaGeneros();
						}
					}
				});
			}
		})();
	</script>
</body>
</html>