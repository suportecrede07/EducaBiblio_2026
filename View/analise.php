<?php
include('../Controller/CConexao.php');

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
	header("Location: ../View/login.php");
	exit();
}

$conexao = new CConexao();
$conn = $conexao->getConnection();

// 1. Totais por Status de Empréstimo (1 = Ativo, 2 = Devolvido, 3 = Pendente)
$ativos = 0;
$devolvidos = 0;
$pendentes = 0;
$totalEmprestimos = 0;

$stmtStatus = $conn->query("SELECT StatusEmprestimo, COUNT(*) AS total FROM emprestimo GROUP BY StatusEmprestimo");
if ($stmtStatus) {
	while ($row = $stmtStatus->fetch(PDO::FETCH_ASSOC)) {
		$st = (int)$row['StatusEmprestimo'];
		$cnt = (int)$row['total'];
		$totalEmprestimos += $cnt;
		if ($st === 1) $ativos = $cnt;
		elseif ($st === 2) $devolvidos = $cnt;
		elseif ($st === 3) $pendentes = $cnt;
	}
}

// 2. Livros mais lidos (Top 6)
$livrosLabels = [];
$livrosData = [];
$stmtLivros = $conn->query("
	SELECT l.NomeLivro, COUNT(e.idEmprestimo) AS total
	FROM emprestimo e
	INNER JOIN livro l ON e.livro_idLivro = l.idLivro
	GROUP BY l.idLivro, l.NomeLivro
	ORDER BY total DESC
	LIMIT 6
");
if ($stmtLivros) {
	while ($row = $stmtLivros->fetch(PDO::FETCH_ASSOC)) {
		$livrosLabels[] = $row['NomeLivro'];
		$livrosData[] = (int)$row['total'];
	}
}

// 3. Turmas que mais leem
$turmasLabels = [];
$turmasData = [];
$stmtTurmas = $conn->query("
	SELECT CONCAT(t.AnoTurma, ' - ', t.NomeTurma) AS turmaNome, COUNT(e.idEmprestimo) AS total
	FROM emprestimo e
	INNER JOIN aluno a ON e.aluno_idAluno = a.idAluno
	INNER JOIN turma t ON a.Turma_idTurma = t.IdTurma
	GROUP BY t.IdTurma, t.AnoTurma, t.NomeTurma
	ORDER BY total DESC
	LIMIT 8
");
if ($stmtTurmas) {
	while ($row = $stmtTurmas->fetch(PDO::FETCH_ASSOC)) {
		$turmasLabels[] = $row['turmaNome'];
		$turmasData[] = (int)$row['total'];
	}
}

// 4. Gêneros mais requisitados nos empréstimos
$generosReqLabels = [];
$generosReqData = [];
$stmtGenReq = $conn->query("
	SELECT g.NomeGenero, COUNT(e.idEmprestimo) AS total
	FROM emprestimo e
	INNER JOIN livro l ON e.livro_idLivro = l.idLivro
	INNER JOIN genero g ON l.Genero_idGenero = g.idGenero
	GROUP BY g.idGenero, g.NomeGenero
	ORDER BY total DESC
	LIMIT 6
");
if ($stmtGenReq) {
	while ($row = $stmtGenReq->fetch(PDO::FETCH_ASSOC)) {
		$generosReqLabels[] = $row['NomeGenero'];
		$generosReqData[] = (int)$row['total'];
	}
}

// 5. Gênero + Livros (Acervo por Gênero)
$acervoGenLabels = [];
$acervoGenData = [];
$stmtAcervoGen = $conn->query("
	SELECT g.NomeGenero, COALESCE(SUM(l.QuantidadeLivros), COUNT(l.idLivro)) AS total
	FROM genero g
	LEFT JOIN livro l ON l.Genero_idGenero = g.idGenero
	GROUP BY g.idGenero, g.NomeGenero
	HAVING total > 0
	ORDER BY total DESC
");
if ($stmtAcervoGen) {
	while ($row = $stmtAcervoGen->fetch(PDO::FETCH_ASSOC)) {
		$acervoGenLabels[] = $row['NomeGenero'];
		$acervoGenData[] = (int)$row['total'];
	}
}

// 6. Ranking dos alunos que mais leem por turma
$rankingAlunos = [];
$listaTurmasFiltro = [];
$stmtRanking = $conn->query("
	SELECT a.NomeAluno, CONCAT(t.AnoTurma, ' - ', t.NomeTurma) AS turmaNome, COUNT(e.idEmprestimo) AS total
	FROM emprestimo e
	INNER JOIN aluno a ON e.aluno_idAluno = a.idAluno
	INNER JOIN turma t ON a.Turma_idTurma = t.IdTurma
	GROUP BY a.idAluno, a.NomeAluno, t.IdTurma, t.AnoTurma, t.NomeTurma
	ORDER BY total DESC, a.NomeAluno ASC
	LIMIT 30
");
if ($stmtRanking) {
	while ($row = $stmtRanking->fetch(PDO::FETCH_ASSOC)) {
		$rankingAlunos[] = $row;
		if (!in_array($row['turmaNome'], $listaTurmasFiltro, true)) {
			$listaTurmasFiltro[] = $row['turmaNome'];
		}
	}
}
sort($listaTurmasFiltro);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
	<title>EducaBiblio - Análise</title>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<script src="../ArquivosExternos/icons.js"></script>
	<link rel="shortcut icon" href="../img/icon1.png" type="image/x-icon">
	<link rel="stylesheet" href="../CSS/style.css?v=<?php echo filemtime('../CSS/style.css'); ?>">
	<script src="../JS/chart.umd.js"></script>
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
<li>
				<a href="inicio.php">
					<i class='fas fa-database'></i>
					<span class="text">Dados</span>
				</a>
			</li>
			<li class="active">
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
				<?php require_once('../Controller/Utils.php'); ?>
			</a>
		</nav>

		<main>
			<div class="head-title">
				<div class="left">
					<h1>Análise do Sistema</h1>
					<p>Indicadores reais de circulação, acervo e engajamento por turma</p>
				</div>
			</div>

			<!-- 4 KPIs Reais -->
			<ul class="box-info">
				<li class="card-alunos" onclick="window.location.href='devolvidos.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">DEVOLVIDOS</span>
							<h3 class="card-number"><?= $devolvidos ?></h3>
						</div>
						<div class="card-icon card-icon-green">
							<i class="fas fa-check-circle"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="card-tag tag-green">Concluídos</span>
						<span class="card-subtext">no sistema</span>
					</div>
				</li>

				<li class="card-emprestimos" onclick="window.location.href='ativos.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">ATIVOS</span>
							<h3 class="card-number"><?= $ativos ?></h3>
						</div>
						<div class="card-icon card-icon-yellow">
							<i class="fas fa-book-reader"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="card-tag tag-green">No prazo</span>
						<span class="card-subtext">em circulação</span>
					</div>
				</li>

				<li class="card-pendencias" onclick="window.location.href='pendentes.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">PENDENTES</span>
							<h3 class="card-number"><?= $pendentes ?></h3>
						</div>
						<div class="card-icon card-icon-orange">
							<i class="fas fa-exclamation-triangle"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="card-tag tag-orange">Atenção</span>
						<span class="card-subtext">aguardando devolução</span>
					</div>
				</li>

				<li class="card-acervo" onclick="window.location.href='emprestimos.php'">
					<div class="card-top">
						<div class="card-title-group">
							<span class="card-label">TOTAL EMPRÉSTIMOS</span>
							<h3 class="card-number"><?= $totalEmprestimos ?></h3>
						</div>
						<div class="card-icon card-icon-purple">
							<i class="fas fa-layer-group"></i>
						</div>
					</div>
					<div class="card-bottom">
						<span class="card-tag tag-purple">Histórico</span>
						<span class="card-subtext">movimentações</span>
					</div>
				</li>
			</ul>

			<!-- Grid de Gráficos -->
			<div class="charts-grid">
				<div class="chart-card">
					<div class="chart-card-header">
						<h3>Situação dos Empréstimos</h3>
						<span>Devolvidos vs. Ativos vs. Pendentes</span>
					</div>
					<div class="chart-canvas-wrap">
						<canvas id="graficoStatus"></canvas>
					</div>
				</div>

				<div class="chart-card">
					<div class="chart-card-header">
						<h3>Os Livros Mais Lidos</h3>
						<span>Top obras mais emprestadas</span>
					</div>
					<div class="chart-canvas-wrap">
						<canvas id="graficoLivros"></canvas>
					</div>
				</div>

				<div class="chart-card">
					<div class="chart-card-header">
						<h3>Turmas que Mais Leem</h3>
						<span>Total de empréstimos por turma</span>
					</div>
					<div class="chart-canvas-wrap">
						<canvas id="graficoTurmas"></canvas>
					</div>
				</div>

				<div class="chart-card">
					<div class="chart-card-header">
						<h3>Gêneros Mais Requisitados</h3>
						<span>Preferência dos leitores</span>
					</div>
					<div class="chart-canvas-wrap">
						<canvas id="graficoGeneros"></canvas>
					</div>
				</div>

				<div class="chart-card full-width">
					<div class="chart-card-header">
						<h3>Gênero + Livros (Acervo por Gênero)</h3>
						<span>Quantidade de exemplares cadastrados por categoria</span>
					</div>
					<div class="chart-canvas-wrap">
						<canvas id="graficoAcervo"></canvas>
					</div>
				</div>
			</div>

			<!-- Ranking dos Alunos que Mais Leem -->
			<div class="table-data" style="margin-top: 24px;">
				<div class="order">
					<div class="head">
						<div>
							<h3>Ranking de Alunos Leitores</h3>
							<p class="table-subtitle">Alunos com maior número de empréstimos por turma</p>
						</div>
						<select id="filtroRankingTurma" class="form-select" style="width: auto; min-width: 220px;">
							<option value="todas">Todas as turmas</option>
							<?php foreach ($listaTurmasFiltro as $tNome): ?>
								<option value="<?= htmlspecialchars($tNome) ?>"><?= htmlspecialchars($tNome) ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<table class="dataTable" id="tabelaRanking" style="width: 100%;">
						<thead>
							<tr>
								<th style="width: 10%;">Posição</th>
								<th style="width: 45%;">Aluno</th>
								<th style="width: 30%;">Turma</th>
								<th style="width: 15%;">Livros Lidos</th>
							</tr>
						</thead>
						<tbody>
							<?php if (count($rankingAlunos) > 0): ?>
								<?php foreach ($rankingAlunos as $idx => $al): ?>
									<tr data-turma="<?= htmlspecialchars($al['turmaNome']) ?>">
										<td><strong>#<?= $idx + 1 ?></strong></td>
										<td><strong><?= htmlspecialchars($al['NomeAluno']) ?></strong></td>
										<td><?= htmlspecialchars($al['turmaNome']) ?></td>
										<td><span class="badge-estado badge-devolvido"><?= (int)$al['total'] ?></span></td>
									</tr>
								<?php endforeach; ?>
							<?php else: ?>
								<tr>
									<td colspan="4" style="text-align: center;">Nenhum empréstimo de aluno registrado ainda.</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

			<footer class="footer">
				© Copyright 2026 por <span>EducaBiblio</span> | Todos os direitos reservados
			</footer>
		</main>
	</section>

	<script src="../JS/script.js"></script>
	<script>
		// Filtro do Ranking por Turma
		document.getElementById('filtroRankingTurma').addEventListener('change', function () {
			const turmaSel = this.value;
			const rows = document.querySelectorAll('#tabelaRanking tbody tr[data-turma]');
			let pos = 1;
			rows.forEach(row => {
				if (turmaSel === 'todas' || row.getAttribute('data-turma') === turmaSel) {
					row.style.display = '';
					row.querySelector('td:first-child strong').textContent = '#' + pos++;
				} else {
					row.style.display = 'none';
				}
			});
		});

		// Dados do PHP
		const dadosStatus = [<?= $devolvidos ?>, <?= $ativos ?>, <?= $pendentes ?>];
		const livrosLabels = <?= json_encode($livrosLabels, JSON_UNESCAPED_UNICODE) ?>;
		const livrosData = <?= json_encode($livrosData) ?>;
		const turmasLabels = <?= json_encode($turmasLabels, JSON_UNESCAPED_UNICODE) ?>;
		const turmasData = <?= json_encode($turmasData) ?>;
		const genReqLabels = <?= json_encode($generosReqLabels, JSON_UNESCAPED_UNICODE) ?>;
		const genReqData = <?= json_encode($generosReqData) ?>;
		const acervoGenLabels = <?= json_encode($acervoGenLabels, JSON_UNESCAPED_UNICODE) ?>;
		const acervoGenData = <?= json_encode($acervoGenData) ?>;

		const charts = [];

		function getThemeColors() {
			const isDark = document.body.classList.contains('dark');
			return {
				text: isDark ? '#E2E8F0' : '#1E293B',
				grid: isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.25)'
			};
		}

		function renderCharts() {
			charts.forEach(c => c.destroy());
			charts.length = 0;

			const theme = getThemeColors();

			// 1. Situação dos Empréstimos (Doughnut)
			charts.push(new Chart(document.getElementById('graficoStatus'), {
				type: 'doughnut',
				data: {
					labels: ['Devolvidos', 'Ativos', 'Pendentes'],
					datasets: [{
						data: dadosStatus,
						backgroundColor: ['#16A34A', '#3B82F6', '#EF4444'],
						borderWidth: 0
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { position: 'bottom', labels: { color: theme.text, padding: 16 } }
					}
				}
			}));

			// 2. Livros Mais Lidos (Horizontal Bar)
			charts.push(new Chart(document.getElementById('graficoLivros'), {
				type: 'bar',
				data: {
					labels: livrosLabels,
					datasets: [{
						label: 'Empréstimos',
						data: livrosData,
						backgroundColor: '#32cd32',
						borderRadius: 6
					}]
				},
				options: {
					indexAxis: 'y',
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { display: false } },
					scales: {
						x: { beginAtZero: true, ticks: { precision: 0, color: theme.text }, grid: { color: theme.grid } },
						y: { ticks: { color: theme.text }, grid: { display: false } }
					}
				}
			}));

			// 3. Turmas que Mais Leem (Bar)
			charts.push(new Chart(document.getElementById('graficoTurmas'), {
				type: 'bar',
				data: {
					labels: turmasLabels,
					datasets: [{
						label: 'Empréstimos',
						data: turmasData,
						backgroundColor: '#3B82F6',
						borderRadius: 6
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { display: false } },
					scales: {
						y: { beginAtZero: true, ticks: { precision: 0, color: theme.text }, grid: { color: theme.grid } },
						x: { ticks: { color: theme.text }, grid: { display: false } }
					}
				}
			}));

			// 4. Gêneros Mais Requisitados (Doughnut)
			charts.push(new Chart(document.getElementById('graficoGeneros'), {
				type: 'doughnut',
				data: {
					labels: genReqLabels,
					datasets: [{
						data: genReqData,
						backgroundColor: ['#16A34A', '#3B82F6', '#F59E0B', '#8B5CF6', '#EC4899', '#14B8A6'],
						borderWidth: 0
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { position: 'bottom', labels: { color: theme.text, padding: 14 } }
					}
				}
			}));

			// 5. Gênero + Livros (Acervo por Gênero)
			charts.push(new Chart(document.getElementById('graficoAcervo'), {
				type: 'bar',
				data: {
					labels: acervoGenLabels,
					datasets: [{
						label: 'Exemplares no Acervo',
						data: acervoGenData,
						backgroundColor: '#6366F1',
						borderRadius: 6
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { display: false } },
					scales: {
						y: { beginAtZero: true, ticks: { precision: 0, color: theme.text }, grid: { color: theme.grid } },
						x: { ticks: { color: theme.text }, grid: { display: false } }
					}
				}
			}));
		}

		renderCharts();

		// Atualiza cores dos gráficos ao alternar Modo Claro/Escuro
		const switchEl = document.getElementById('switch-mode');
		if (switchEl) {
			switchEl.addEventListener('change', function () {
				setTimeout(renderCharts, 50);
			});
		}
	</script>
</body>

</html>
