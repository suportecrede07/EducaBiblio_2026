<?php
include('../Controller/CConexao.php');
require_once('../Controller/Calerta.php');

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
	header("Location: ../View/login.php"); // Redirecionar para a página de login se não estiver logado
		exit();
}

$turma = [];
$totalAlertasAlunos = 0;
$mostrarColunaAlerta = false;
$conexao = new CConexao();
$conn = $conexao->getConnection();
if ($conn) {
	$stmtTurma = $conn->query("SELECT IdTurma, AnoTurma, NomeTurma FROM turma ORDER BY AnoTurma ASC, NomeTurma ASC");
	if ($stmtTurma) {
		while ($rowTurma = $stmtTurma->fetch(PDO::FETCH_ASSOC)) {
			$turma[$rowTurma['IdTurma']] = $rowTurma['AnoTurma'] . ' - ' . $rowTurma['NomeTurma'];
		}
	}
	$totalAlertasAlunos = contarAlunosComAlerta($conn);
	$mostrarColunaAlerta = deveMostrarColunaAlerta($conn);
}

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
	<meta name="description" content="Página de cadastro de leitores">
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="shortcut icon" href="../img/icon1.png" type="image/x-icon">
	<link rel="stylesheet" href="../CSS/style.css?v=<?php echo filemtime('../CSS/style.css'); ?>">
	<link rel="stylesheet" href="../lib/Bootstrap 2/bootstrap.min.css">
	<link rel="stylesheet" href="../lib/datatables/dataTables.dataTables.min.css">
	<link rel="stylesheet" href="../CSS/popup.css">
	<link rel="stylesheet" href="../CSS/darkPaginacao.css">
	<style>
		/* Alinhamento à esquerda para cabeçalho e corpo da tabela de alunos */
		#TableAlunos th,
		#TableAlunos td {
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
		<li class="active">
			<a href="aluno.php">
				<i class="fas fa-graduation-cap"></i>
				<span class="text">Alunos</span>
				<?php if ($mostrarColunaAlerta): ?>
					<i class="fas fa-exclamation-triangle alerta-menu-aluno" title="Existem alunos pendentes de atualização de ano e turma" style="color: #f59e0b; margin-left: auto; margin-right: 12px; font-size: 14px;"></i>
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

				.btn-cadastrar-aluno {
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
				.btn-cadastrar-aluno:hover {
					background-color: #2e8b34;
					color: #fff;
				}
			</style>
			<main>
				<div class="table-data">
					<div class="order">
						<div class="head">
							<h3>Cadastro de Alunos</h3>
							<div style="display: flex; align-items: center; gap: 10px; margin-left: auto; flex-wrap: wrap;">
								<button type="button" class="btn-cadastrar-aluno" data-bs-toggle="modal" data-bs-target="#cadAlunosModal">
									<i class="fas fa-plus"></i> Cadastrar Aluno
								</button>

								<button class="pdf-button" id="pdf-button" aria-label="botão pdf" onclick="abrirAluno2()">
									<i class="fas fa-file-pdf"></i> Exportar Relatório PDF
								</button>
							</div>

						</div>
						<?php if ($mostrarColunaAlerta): ?>
						<div id="bannerAlertaTurmas" class="alert alert-warning d-flex align-items-center gap-3 mb-2" role="alert">
							<i class="fas fa-exclamation-triangle" style="color: #d97706;"> </i>
							<span><strong> Atenção:</strong> Ainda há <strong id="qtdAlertasPendentes"><?php echo $totalAlertasAlunos; ?></strong> aluno(s) com o ano e a turma pendentes de atualização.</span>
						</div>
						<?php endif; ?>
						<select id="filtroTurma" class="form-control" aria-label="Filtro por turma">
							<option value="" selected>Selecione uma Turma</option>
							<?php foreach ($turma as $idTurma => $nomeTurma) { ?>
								<option value="<?php echo $idTurma; ?>"><?php echo $nomeTurma; ?></option>
								<?php } ?>
						</select>
						<script>
							function abrirAluno2() {
								var urlDoPDF = "../pdf/alunoPdf.php";
								window.open(urlDoPDF, '_blank');
							}
						</script>

						<span id="msgAlerta"></span>

						<table id="TableAlunos" style="width:100%">
							<thead>
								<tr>
									<th>Id</th>
									<th>Nome</th>
									<th>Ano</th>
									<th>Turma</th>
									<th>Número</th>
									<th>E-mail</th>
									<th>Status</th>
									<th>Editar</th>
									<th>Excluir</th>
									<th>Histórico</th>
									<?php if ($mostrarColunaAlerta): ?>
										<th>Alerta</th>
									<?php endif; ?>
								</tr>
							</thead>
						</table>
					</div>
				</div>

				<!-- Criando Modal Cadastrar Aluno -->
				<div class="modal fade" id="cadAlunosModal" tabindex="-1" aria-labelledby="cadAlunosModalLabel" aria-hidden="true">
					<div class="modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="cadAlunosModalLabel">Cadastro de Aluno</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
							</div>
							<div class="modal-body">
								<form action="../Router/alunos_rotas.php" method="post" id="form-cad-aluno">
									<input type="hidden" value="Aluno" id="escolha" name="escolha">

									<div class="mb-3">
										<label class="form-label">Nome do Aluno:</label>
										<input type="text" placeholder="Nome do Aluno" name="NomeAluno" id="NomeAluno" required class="form-control" autocomplete="off">
									</div>

									<div class="mb-3">
										<label class="form-label">Número:</label>
										<input type="text" id="ContatoAluno" name="ContatoAluno" placeholder="Número do Aluno" class="form-control" autocomplete="off">
									</div>

									<div class="mb-3">
										<label class="form-label">E-mail:</label>
										<input type="email" id="EmailAluno" name="EmailAluno" placeholder="E-mail do Aluno" class="form-control" autocomplete="off">
									</div>

									<div class="mb-3">
										<label class="form-label">Turma:</label>
										<select id="Turma_idTurma" name="Turma_idTurma" class="form-control" required>
											<option value="">Selecione uma Turma</option>
											<?php
											if (isset($turma)) {
												foreach ($turma as $idTurma => $nomeTurma) {
													echo "<option value=\"$idTurma\">$nomeTurma</option>";
												}
											}
											?>
										</select>
									</div>
								</form>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
								<button type="submit" form="form-cad-aluno" name="action" value="Enviar" class="btn btn-success">Cadastrar Aluno</button>
							</div>
						</div>
					</div>
				</div>

				<!-- Criando Modal Editar -->
				<div class="modal fade" id="editAlunosModal" tabindex="-1" arial-labelledby="editAlunosModalLabel" arial-hidden="true">
					<div class="modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<h5 class="modal-title" id="editAlunosModalLabel">Editar Alunos</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.2rem; cursor: pointer;">&times;</button>
							</div>
							<div class="modal-body">
								<span id="msgAlertErroEdit"></span>
								<form method="POST" id="form-edit-alunos" action="../Modais/editarAluno.php">
									<div class="mb-3">
										<input type="text" class="form-control" name="idAluno" id="editIdAluno" required autocomplete="off" readonly>
									</div>
									<div class="mb-3">
										<label for="form-control">Nome do Aluno:</label>
										<input type="text" class="form-control" name="NomeAluno" id="editNomeAluno" required autocomplete="off">
									</div>
									<div class="mb-3">
										<label for="form-control">Ano:</label>
										<input type="text" class="form-control" name="AnoTurma" id="editAnoTurma" required autocomplete="off">
									</div>
									<div class="mb-3">
										<label for="form-control">Turma:</label>
										<input type="text" class="form-control" name="nomeTurma" id="editNomeTurma" required autocomplete="off">
									</div>
									<div class="mb-3">
										<label for="form-control">Número:</label>
										<input type="text" class="form-control" name="contatoTurma" id="editContatoTurma"  autocomplete="off">
									</div>
									<div class="mb-3">
										<label for="form-control">E-mail:</label>
										<input type="email" class="form-control" name="emailContato" id="editEmailContato" autocomplete="off">
									</div>

								</form>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
								<button type="submit" class="btn btn-warning" form="form-edit-alunos" value="Salvar">Salvar Alterações</button>
							</div>
						</div>
					</div>
				</div>
				<footer class="footer">
					© Copyright 2023 por <span>EducaBiblio</span> | Todos os direitos reservados
				</footer>
				<style>
					#button-link {
						color: inherit;
						/* Use a cor padrão do texto do pai */
						text-decoration: none;
						/* Remover sublinhado padrão */
					}
				</style>
			</main>
	</section>
</body>

</html>

<script src="../JS/script.js"></script>
<script src="../JS/popup.js"></script>
<script src="../ArquivosExternos/icons.js"></script>
<script src="../JS/alunos_prof.js"></script>
<script src="../lib/jquery/jquery-3.7.1.min.js"></script>
<script src="../lib/datatables/dataTables.js"></script>
<script src="../lib/Bootstrap 2/bootstrap.bundle.min.js"></script>

<script>
	function abrirAluno() {
		var urlDoPDF = "../pdf/registrosAluPdf.php";
		window.open(urlDoPDF, '_blank');
	}
</script>

<!-- Função do Modal Editar -->
<script>
	const editModal = new bootstrap.Modal(document.getElementById('editAlunosModal'));
	async function editAluno(idAluno) {
		//console.log(idEmprestimo);
		const dados = await fetch('../Modais/visualizarAlunos.php?idAluno=' + idAluno);
		const resposta = await dados.json();
		//console.log(resposta);

		if (resposta['status']) {
			document.getElementById("msgAlerta").innerHTML = "";
			editModal.show();

			document.getElementById("editIdAluno").value = resposta['dados'].idAluno;
			document.getElementById("editNomeAluno").value = resposta['dados'].NomeAluno;
			document.getElementById("editAnoTurma").value = resposta['dados'].AnoTurma;
			document.getElementById("editNomeTurma").value = resposta['dados'].nomeTurma;
			document.getElementById("editContatoTurma").value = resposta['dados'].ContatoAluno || '';
			document.getElementById("editEmailContato").value = resposta['dados'].EmailAluno || '';
		} else {
			alert(resposta['msg']);
		}
	}

	<?php if (isset($_GET['editar_alerta']) && intval($_GET['editar_alerta']) > 0): ?>
	(function() {
		var abrirEdicaoAlerta = function() {
			editAluno(<?php echo intval($_GET['editar_alerta']); ?>);
			var msgEl = document.getElementById('msgAlertErroEdit');
			if (msgEl) {
				msgEl.innerHTML = '<div class="alert alert-warning" role="alert">Empréstimo bloqueado: atualize o ano e a turma deste aluno antes de realizar um empréstimo.</div>';
			}
		};
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', abrirEdicaoAlerta);
		} else {
			abrirEdicaoAlerta();
		}
	})();
	<?php endif; ?>
</script>

<!-- Salvando informações no banco de dados -->
<script>
	const formEditAlunos = document.getElementById("form-edit-alunos");
	if (formEditAlunos) {
		formEditAlunos.addEventListener("submit", async (e) => {
			e.preventDefault();
			const dadosForm = new FormData(formEditAlunos);

			const dados = await fetch("../Modais/editarAluno.php", {
				method: "POST",
				body: dadosForm
			});

			const resposta = await dados.json();

			if (resposta['status']) {
				//document.getElementById("msgAlertErroEdit").innerHTML = resposta['msg'];

				document.getElementById("msgAlerta").innerHTML = resposta['msg'];
				document.getElementById("msgAlertErroEdit").innerHTML = "";
				formEditAlunos.reset();
				editModal.hide();
				if (typeof resposta['alertas_restantes'] !== 'undefined') {
					if (resposta['alertas_restantes'] <= 0) {
						location.reload();
						return;
					}
					const elQtd = document.getElementById("qtdAlertasPendentes");
					if (elQtd) {
						elQtd.textContent = resposta['alertas_restantes'];
					}
				}
				listarDataTables = $('#TableAlunos').DataTable();
				listarDataTables.draw();
			} else {
				document.getElementById("msgAlertErroEdit").innerHTML = resposta['msg'];
			}

		});
	}
</script>

<script>
	async function excluirAluno(idAluno) {
		//console.log(idLivro);

		const dados = await fetch("../Controller/CExcluir_aluno.php?id=" + idAluno);
		var confirmar = confirm("Você realmente quer apagar o registro selecionado?");

		//console.log(resposta);
		if (confirmar) {
			document.getElementById("msgAlerta").innerHTML = "<div class='alert alert-success' role='alert'>Registro apagado com sucesso!</div>";

			listarDataTables = $('#TableAlunos').DataTable();
			listarDataTables.draw();
		} else {
			document.getElementById("msgAlerta").innerHTML = "<div class='alert alert-danger' role='alert'> Erro: Registro não apagado</div>";
		}
	}
</script>
<script>
	async function pdfHistoricoAluno(idAluno){
		// função que gera o Histórico de leitura do alunp
		if(idAluno){
			window.open('../pdf/historico_leitura.php?aluno=' + idAluno, '_blank');
		}else{
			alert('ID do aluno não encontrado.');
		}
	}
</script>

<script>
	var tabelaAlunos = new DataTable('#TableAlunos', {
		ajax: {
			url: '../View/listarAlunos.php',
			type: 'GET',
			data: function(d) {
				d.turma = $('#filtroTurma').val(); // envia a turma selecionada
			},
			dataType: 'json',
			error: function() {
				alert('Não há registros para sua pesquisa');
			}
		},
		processing: true,
		serverSide: true,
		language: {
			url: "../lib/pt_br.json"
		},
		columnDefs: [
			{
				"targets": 0, // Oculta coluna Id
				"visible": false,
				"searchable": false
			},
			{
				"defaultContent": "-",
				"targets": "_all",
				"className": "text-center"
			}
		],
		"lengthMenu": [
			[10, 15, 25, 50, 100, -1],
			[10, 15, 25, 50, 100, "Tudo"]
		]
	});
	$('#filtroTurma').on('change', function() {
		tabelaAlunos.ajax.reload(); // recarrega os dados conforme a turma
	});

	async function alternarStatusAluno(id, statusAtual) {
		const acao = statusAtual === 1 ? 'inativar (saiu da escola)' : 'reativar';
		if (!confirm(`Deseja realmente ${acao} este aluno?`)) {
			return;
		}
		try {
			const resp = await fetch(`../Controller/CAlter_status_aluno.php?id=${id}`);
			const json = await resp.json();
			if (json && json.sucesso) {
				tabelaAlunos.ajax.reload(null, false);
			} else {
				alert('Não foi possível alterar o status do aluno.');
			}
		} catch (e) {
			alert('Erro ao alterar o status do aluno.');
		}
	}
</script>

</body>

</html>