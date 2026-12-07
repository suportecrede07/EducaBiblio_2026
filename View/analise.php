<?php
include('../Controller/CConexao.php');

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
	header("Location: ../View/login.php");
	exit();
}

$conexao = new CConexao();
$conn = $conexao->getConnection();
include('../Controller/CAnaliseFiltros.php');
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
	<style>
		.analise-card {
			min-width: 0;
			max-width: 100%;
			overflow: hidden;
		}
		.chart-canvas-wrap {
			width: 100%;
			max-width: 100%;
			overflow: hidden;
		}
		.btn-expand-card {
			background: transparent;
			border: 1px solid rgba(148, 163, 184, 0.35);
			color: inherit;
			border-radius: 8px;
			width: 34px;
			height: 34px;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			cursor: pointer;
			transition: background-color 0.2s ease, transform 0.2s ease;
			flex-shrink: 0;
		}
		.btn-expand-card:hover {
			background: rgba(22, 163, 74, 0.12);
			transform: scale(1.05);
		}
		body.dark .btn-expand-card {
			color: #e2e8f0;
			border-color: rgba(148, 163, 184, 0.45);
		}
		.analise-card.card-fullscreen {
			position: fixed !important;
			inset: 0 !important;
			z-index: 9999 !important;
			width: 100vw !important;
			height: 100vh !important;
			max-width: none !important;
			margin: 0 !important;
			border-radius: 0 !important;
			overflow-y: auto !important;
			padding: 24px 32px !important;
			background: #ffffff;
			box-sizing: border-box;
		}
		body.dark .analise-card.card-fullscreen {
			background: #0f172a;
		}
		.analise-card.card-fullscreen > div[style*="max-height"] {
			max-height: calc(100vh - 150px) !important;
		}
		.fullscreen-nav-group {
			display: none;
			align-items: center;
			gap: 6px;
		}
		.analise-card.card-fullscreen .fullscreen-nav-group {
			display: inline-flex;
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
			<li>
				<a href="dados.php">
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
				<?php require_once('../Controller/Utils.php'); ?>
			</a>
		</nav>

		<main>
			<!-- Filtros dos Gráficos Superiores -->
			<div class="analise-filters-bar">
				<select id="filtroGeneroLivros" class="analise-pill-select" aria-label="Filtrar livros por gênero">
					<option value="">Todos os Gêneros</option>
					<?php foreach ($generos as $g): ?>
						<option value="<?= (int)$g['idGenero'] ?>"><?= htmlspecialchars($g['NomeGenero']) ?></option>
					<?php endforeach; ?>
				</select>

				<select id="filtroQtdLivros" class="analise-pill-select" aria-label="Quantidade de livros">
					<option value="5">Exibir Top 5 Livros</option>
					<option value="7" selected>Exibir Top 7 Livros</option>
					<option value="10">Exibir Top 10 Livros</option>
					<option value="15">Exibir Top 15 Livros</option>
					<option value="0">Exibir Todos</option>
				</select>

				<select id="filtroAnoLivros" class="analise-pill-select" aria-label="Filtrar livros por ano">
					<option value="">Todos os Anos</option>
					<?php foreach ($anos as $ano): ?>
						<option value="<?= (int)$ano ?>"><?= (int)$ano ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- Grid Principal: Livros Mais Lidos (Esquerda) + Radar de Gêneros (Direita) -->
			<div class="analise-grid">
				<div class="analise-card">
					<div class="analise-card-head">
						<div>
							<h3 class="analise-card-title">
								Os Livros Mais Lidos
								<span class="analise-badge" id="badgeTotalLivros">Top 7</span>
							</h3>
							<p class="analise-card-sub">Ranking das obras com maior volume de empréstimos</p>
						</div>
						<div style="display: inline-flex; align-items: center; gap: 6px;">
						<span class="fullscreen-nav-group">
							<button type="button" class="btn-expand-card" onclick="navegarCardFullscreen(-1)" title="Anterior"><i class="fas fa-chevron-left"></i></button>
							<button type="button" class="btn-expand-card" onclick="navegarCardFullscreen(1)" title="Próximo"><i class="fas fa-chevron-right"></i></button>
						</span>
						<button type="button" class="btn-expand-card" onclick="toggleCardFullscreen(this)" title="Expandir"><i class="fas fa-expand"></i></button>
					</div>
					</div>
					<div style="max-height: 520px; overflow-y: auto; padding-right: 6px;">
						<div id="wrapGraficoLivros" class="chart-canvas-wrap" style="height: 310px;">
							<canvas id="graficoLivros"></canvas>
						</div>
					</div>
					<div id="wrapCarregarMaisLivros" style="display: none; text-align: center; margin-top: 10px;">
						<button type="button" id="btnCarregarMaisLivros" class="analise-badge" style="cursor: pointer; border: none; padding: 6px 14px;">
							Carregar mais (+50)
						</button>
						<span id="infoCarregarMaisLivros" style="font-size: 12px; margin-left: 8px; opacity: 0.75;"></span>
					</div>
				</div>

				<div class="analise-card">
					<div class="analise-card-head">
						<div>
							<h3 class="analise-card-title">
								Gêneros Mais Requisitados
								<span class="analise-badge" id="badgeQtdGeneros">Radar</span>
							</h3>
							<p class="analise-card-sub">Equilíbrio de procura por categoria literária</p>
						</div>
						<div style="display: inline-flex; align-items: center; gap: 6px;">
						<span class="fullscreen-nav-group">
							<button type="button" class="btn-expand-card" onclick="navegarCardFullscreen(-1)" title="Anterior"><i class="fas fa-chevron-left"></i></button>
							<button type="button" class="btn-expand-card" onclick="navegarCardFullscreen(1)" title="Próximo"><i class="fas fa-chevron-right"></i></button>
						</span>
						<button type="button" class="btn-expand-card" onclick="toggleCardFullscreen(this)" title="Expandir"><i class="fas fa-expand"></i></button>
					</div>
					</div>
					<div style="max-height: 460px; overflow-y: auto; padding-right: 6px;">
						<div id="wrapGraficoGeneros" class="chart-canvas-wrap" style="height: 240px;">
							<canvas id="graficoGenerosRadar"></canvas>
						</div>
					</div>
					<div class="radar-stats">
						<div class="radar-stat-row">
							<span>Gênero Líder:</span>
							<strong class="highlight" id="statGeneroLider">-</strong>
						</div>
						<div class="radar-stat-row">
							<span>Gêneros com Empréstimos:</span>
							<strong id="statGenerosAtivos">0</strong>
						</div>
					</div>
				</div>
			</div>

			<!-- Filtros do Ranking de Alunos -->
			<div class="analise-filters-bar">
				<select id="filtroTurmaRanking" class="analise-pill-select" aria-label="Filtrar ranking por turma">
					<option value="">Todas as Turmas (Ranking)</option>
					<?php foreach ($turmas as $t): ?>
						<option value="<?= (int)$t['IdTurma'] ?>"><?= htmlspecialchars($t['AnoTurma'] . ' - ' . $t['NomeTurma']) ?></option>
					<?php endforeach; ?>
				</select>

				<select id="filtroQtdRanking" class="analise-pill-select" aria-label="Quantidade de alunos no ranking">
					<option value="5">Exibir Top 5 Alunos</option>
					<option value="10" selected>Exibir Top 10 Alunos</option>
					<option value="20">Exibir Top 20 Alunos</option>
					<option value="50">Exibir Top 50 Alunos</option>
					<option value="0">Exibir Todos</option>
				</select>

				<select id="filtroSerieRanking" class="analise-pill-select" aria-label="Filtrar ranking por série">
					<option value="">Todas as Séries</option>
					<?php foreach ($series as $serie): ?>
						<option value="<?= htmlspecialchars($serie) ?>"><?= htmlspecialchars($serie) ?></option>
					<?php endforeach; ?>
				</select>

				<select id="filtroAnoRanking" class="analise-pill-select" aria-label="Filtrar ranking por ano">
					<option value="">Todos os Anos</option>
					<?php foreach ($anos as $ano): ?>
						<option value="<?= (int)$ano ?>"><?= (int)$ano ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<!-- Card de Ranking de Alunos -->
			<div class="analise-card">
				<div class="analise-card-head">
					<div>
						<h3 class="analise-card-title">
							Ranking Geral dos Alunos Leitores
							<span class="analise-badge" id="badgeQtdRanking">10 Alunos</span>
						</h3>
						<p class="analise-card-sub">Classificação dos alunos que mais leem em cada turma</p>
					</div>
					<div style="display: inline-flex; align-items: center; gap: 6px;">
						<span class="fullscreen-nav-group">
							<button type="button" class="btn-expand-card" onclick="navegarCardFullscreen(-1)" title="Anterior"><i class="fas fa-chevron-left"></i></button>
							<button type="button" class="btn-expand-card" onclick="navegarCardFullscreen(1)" title="Próximo"><i class="fas fa-chevron-right"></i></button>
						</span>
						<button type="button" class="btn-expand-card" onclick="toggleCardFullscreen(this)" title="Expandir"><i class="fas fa-expand"></i></button>
					</div>
				</div>

				<div class="ranking-list" id="rankingListContainer">
					<div class="ranking-item">
						<span class="analise-card-sub">Carregando ranking...</span>
					</div>
				</div>
			</div>

			<!-- Filtros do Ranking de Turmas -->
			<div class="analise-filters-bar" style="margin-top: 20px;">
				<select id="filtroSerieTurmas" class="analise-pill-select" aria-label="Filtrar turmas por série">
					<option value="">Todas as Séries</option>
					<?php foreach ($series as $serie): ?>
						<option value="<?= htmlspecialchars($serie) ?>"><?= htmlspecialchars($serie) ?></option>
					<?php endforeach; ?>
				</select>

				<select id="filtroAnoTurmas" class="analise-pill-select" aria-label="Filtrar turmas por ano">
					<option value="">Todos os Anos</option>
					<?php foreach ($anos as $ano): ?>
						<option value="<?= (int)$ano ?>"><?= (int)$ano ?></option>
					<?php endforeach; ?>
				</select>

				<select id="filtroQtdTurmas" class="analise-pill-select" aria-label="Quantidade de turmas no ranking">
					<option value="0" selected>Exibir Todas</option>
					<option value="3">Exibir Top 3 Turmas</option>
					<option value="5">Exibir Top 5 Turmas</option>
					<option value="10">Exibir Top 10 Turmas</option>
				</select>
			</div>

			<!-- Card de Ranking de Turmas -->
			<div class="analise-card" style="margin-top: 20px;">
				<div class="analise-card-head">
					<div>
						<h3 class="analise-card-title">
							Ranking de Turmas
							<span class="analise-badge" id="badgeQtdTurmas">0 Turmas</span>
						</h3>
						<p class="analise-card-sub">Turmas com maior volume de empréstimos</p>
					</div>
					<div style="display: inline-flex; align-items: center; gap: 6px;">
						<span class="fullscreen-nav-group">
							<button type="button" class="btn-expand-card" onclick="navegarCardFullscreen(-1)" title="Anterior"><i class="fas fa-chevron-left"></i></button>
							<button type="button" class="btn-expand-card" onclick="navegarCardFullscreen(1)" title="Próximo"><i class="fas fa-chevron-right"></i></button>
						</span>
						<button type="button" class="btn-expand-card" onclick="toggleCardFullscreen(this)" title="Expandir"><i class="fas fa-expand"></i></button>
					</div>
				</div>
				<div class="ranking-list" id="rankingTurmasContainer">
					<div class="ranking-item">
						<span class="analise-card-sub">Carregando ranking de turmas...</span>
					</div>
				</div>
			</div>

			<footer class="footer">
				© Copyright 2026 por <span>EducaBiblio</span> | Todos os direitos reservados
			</footer>
		</main>
	</section>

	<script src="../JS/script.js"></script>
	<script>
		let chartLivros = null;
		let chartRadar = null;
		let ultimoPayload = null;

		function getThemePalette() {
			const isDark = document.body.classList.contains('dark');
			return {
				text: isDark ? '#E2E8F0' : '#1E293B',
				muted: isDark ? '#94A3B8' : '#475569',
				grid: isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.25)',
				barColor: isDark ? '#32CD32' : '#16A34A',
				radarFill: isDark ? 'rgba(50, 205, 50, 0.22)' : 'rgba(22, 163, 74, 0.22)',
				radarBorder: isDark ? '#32CD32' : '#16A34A'
			};
		}

		function renderAll(data) {
			ultimoPayload = data;
			const pal = getThemePalette();

			// 1. Livros Mais Lidos (Barras Horizontais com carregamento incremental)
			if (chartLivros) chartLivros.destroy();
			const livros = data.livros || [];
			const LIVROS_PAGE_SIZE = 50;
			let livrosVisiveisCount = Math.min(livros.length, LIVROS_PAGE_SIZE);
			const isManyBooks = livros.length > 300;
			const rowHeight = isManyBooks ? 22 : 30;
			const maxCanvasHeight = 15000;

			document.getElementById('badgeTotalLivros').textContent = livros.length + (livros.length === 1 ? ' Livro' : ' Livros');

			const corBaseVerde = { h: 142, s: 72, l: 22 }; // Verde base forte
			function gerarDegradeVerde(index, total) {
				if (total <= 1) return `hsl(${corBaseVerde.h}, ${corBaseVerde.s}%, ${corBaseVerde.l}%)`;
				const t = index / (total - 1);
				const h = Math.round(corBaseVerde.h + t * 8);  // 142 -> 150 (mantém verde puro)
				const s = Math.round(corBaseVerde.s - t * 4);  // 72% -> 68%
				const l = Math.round(corBaseVerde.l + t * 26); // 22% -> 48% (sem ficar neon/menta)
				return `hsl(${h}, ${s}%, ${l}%)`;
			}

			function atualizarBotaoCarregarMais() {
				const wrapBtn = document.getElementById('wrapCarregarMaisLivros');
				const info = document.getElementById('infoCarregarMaisLivros');
				if (livrosVisiveisCount < livros.length) {
					wrapBtn.style.display = 'block';
					info.textContent = `Mostrando ${livrosVisiveisCount} de ${livros.length}`;
				} else {
					wrapBtn.style.display = 'none';
				}
			}

			const livrosIniciais = livros.slice(0, livrosVisiveisCount);
			document.getElementById('wrapGraficoLivros').style.height = Math.min(maxCanvasHeight, Math.max(300, livrosIniciais.length * rowHeight)) + 'px';

			chartLivros = new Chart(document.getElementById('graficoLivros'), {
				type: 'bar',
				data: {
					labels: livrosIniciais.map(l => l.NomeLivro),
					datasets: [{
						label: 'Empréstimos',
						data: livrosIniciais.map(l => parseInt(l.total, 10)),
						backgroundColor: livrosIniciais.map((_, i) => gerarDegradeVerde(i, livrosIniciais.length)),
						borderRadius: 999,
						barThickness: isManyBooks ? 14 : 18
					}]
				},
				options: {
					indexAxis: 'y',
					responsive: true,
					maintainAspectRatio: false,
					animation: livros.length > 50 ? false : undefined,
					devicePixelRatio: isManyBooks ? 1 : (window.devicePixelRatio || 1),
					plugins: {
						legend: { display: false },
						tooltip: {
							padding: 14,
							titleFont: { size: 15, weight: '700' },
							bodyFont: { size: 14 },
							boxWidth: 14,
							boxHeight: 14,
							boxPadding: 6
						}
					},
					scales: {
						x: {
							beginAtZero: true,
							ticks: { precision: 0, color: pal.text },
							grid: { color: pal.grid }
						},
						y: {
							ticks: {
								autoSkip: false,
								color: pal.text,
								font: { weight: '600', size: isManyBooks ? 11 : 12 }
							},
							grid: { display: false }
						}
					}
				}
			});

			atualizarBotaoCarregarMais();
			document.getElementById('btnCarregarMaisLivros').onclick = function () {
				livrosVisiveisCount = Math.min(livros.length, livrosVisiveisCount + LIVROS_PAGE_SIZE);
				const slice = livros.slice(0, livrosVisiveisCount);
				document.getElementById('wrapGraficoLivros').style.height = Math.min(maxCanvasHeight, Math.max(300, slice.length * rowHeight)) + 'px';
				chartLivros.data.labels = slice.map(l => l.NomeLivro);
				chartLivros.data.datasets[0].data = slice.map(l => parseInt(l.total, 10));
				chartLivros.data.datasets[0].backgroundColor = slice.map((_, i) => gerarDegradeVerde(i, slice.length));
				chartLivros.resize();
				chartLivros.update('none');
				atualizarBotaoCarregarMais();
			};

			// 2. Gêneros Mais Requisitados (Radar)
			if (chartRadar) chartRadar.destroy();
			const generos = data.generosRadar || [];
			document.getElementById('badgeQtdGeneros').textContent = generos.length + ' GÊNEROS';
			document.getElementById('wrapGraficoGeneros').style.height = Math.max(240, generos.length * 32) + 'px';
			document.getElementById('statGenerosAtivos').textContent = generos.length;
			document.getElementById('statGeneroLider').textContent = generos.length > 0
				? `${generos[0].NomeGenero} (${generos[0].total})`
				: '-';

			chartRadar = new Chart(document.getElementById('graficoGenerosRadar'), {
				type: 'bar',
				data: {
					labels: generos.map(g => g.NomeGenero),
					datasets: [{
						label: 'Empréstimos',
						data: generos.map(g => parseInt(g.total, 10)),
						backgroundColor: generos.map((_, i) => gerarDegradeVerde(i, generos.length)),
						borderRadius: 999,
						barThickness: 18
					}]
				},
				options: {
					indexAxis: 'y',
					responsive: true,
					maintainAspectRatio: false,
					plugins: {
						legend: { display: false },
						tooltip: {
							padding: 14,
							titleFont: { size: 15, weight: '700' },
							bodyFont: { size: 14 },
							boxWidth: 14,
							boxHeight: 14,
							boxPadding: 6
						}
					},
					scales: {
						x: {
							beginAtZero: true,
							ticks: { precision: 0, color: pal.text },
							grid: { color: pal.grid }
						},
						y: {
							ticks: { color: pal.text, font: { weight: '600', size: 12 } },
							grid: { display: false }
						}
					}
				}
			});

			// 3. Ranking de Alunos
			const ranking = data.ranking || [];
			document.getElementById('badgeQtdRanking').textContent = ranking.length + (ranking.length === 1 ? ' Aluno' : ' Alunos');
			const container = document.getElementById('rankingListContainer');

			if (ranking.length === 0) {
				container.innerHTML = '<div class="ranking-item"><span class="analise-card-sub">Nenhum empréstimo registrado para este filtro.</span></div>';
			} else {
				container.innerHTML = ranking.map((al, idx) => {
					const pos = String(idx + 1).padStart(2, '0');
					const badgeTxt = idx < 3 ? 'Destaque' : 'Leitor Ativo';
					const badgeCls = idx < 3 ? 'badge-devolvido' : 'badge-ativo';
					return `
						<div class="ranking-item">
							<div class="ranking-left">
								<div class="ranking-pos">${pos}</div>
								<div>
									<div class="ranking-info-name">${al.NomeAluno}</div>
									<div class="ranking-info-sub">${al.turmaNome}</div>
								</div>
							</div>
							<div class="ranking-right">
								<div class="ranking-score">${al.total}</div>
								<span class="badge-estado ${badgeCls}">${badgeTxt}</span>
							</div>
						</div>
					`;
				}).join('');
			}

			// 4. Ranking de Turmas
			const turmasData = data.rankingTurmas || [];
			document.getElementById('badgeQtdTurmas').textContent = turmasData.length + (turmasData.length === 1 ? ' Turma' : ' Turmas');
			const turmasContainer = document.getElementById('rankingTurmasContainer');

			if (turmasData.length === 0) {
				turmasContainer.innerHTML = '<div class="ranking-item"><span class="analise-card-sub">Nenhuma turma registrada.</span></div>';
			} else {
				turmasContainer.innerHTML = turmasData.map((t, idx) => {
					const pos = String(idx + 1).padStart(2, '0');
					const badgeTxt = idx < 3 ? 'Destaque' : 'Turma Ativa';
					const badgeCls = idx < 3 ? 'badge-devolvido' : 'badge-ativo';
					return `
						<div class="ranking-item">
							<div class="ranking-left">
								<div class="ranking-pos">${pos}</div>
								<div>
									<div class="ranking-info-name">${t.AnoTurma} - ${t.NomeTurma}</div>
									<div class="ranking-info-sub">${t.total} ${parseInt(t.total, 10) === 1 ? 'empréstimo' : 'empréstimos'}</div>
								</div>
							</div>
							<div class="ranking-right">
								<div class="ranking-score">${t.total}</div>
								<span class="badge-estado ${badgeCls}">${badgeTxt}</span>
							</div>
						</div>
					`;
				}).join('');
			}
		}

		async function carregarAnalise() {
			const genero = document.getElementById('filtroGeneroLivros').value;
			const limiteLivros = document.getElementById('filtroQtdLivros').value;
			const anoLivros = document.getElementById('filtroAnoLivros').value;
			const turma = document.getElementById('filtroTurmaRanking').value;
			const serieRanking = document.getElementById('filtroSerieRanking').value;
			const anoRanking = document.getElementById('filtroAnoRanking').value;
			const limiteRanking = document.getElementById('filtroQtdRanking').value;

			const params = new URLSearchParams({
				genero,
				limite_livros: limiteLivros,
				ano_livros: anoLivros,
				turma,
				serie_ranking: serieRanking,
				ano_ranking: anoRanking,
				limite_ranking: limiteRanking,
				serie_turmas: document.getElementById('filtroSerieTurmas').value,
				ano_turmas: document.getElementById('filtroAnoTurmas').value,
				limite_turmas: document.getElementById('filtroQtdTurmas').value
			});

			try {
				const resp = await fetch('../Controller/CAnalise.php?' + params.toString());
				if (!resp.ok) throw new Error('Falha ao carregar análise');
				const data = await resp.json();
				renderAll(data);
			} catch (err) {
				console.error(err);
			}
		}

		['filtroGeneroLivros', 'filtroQtdLivros', 'filtroAnoLivros', 'filtroTurmaRanking', 'filtroSerieRanking', 'filtroAnoRanking', 'filtroQtdRanking', 'filtroSerieTurmas', 'filtroAnoTurmas', 'filtroQtdTurmas'].forEach(id => {
			document.getElementById(id).addEventListener('change', carregarAnalise);
		});

		const switchEl = document.getElementById('switch-mode');
		if (switchEl) {
			switchEl.addEventListener('change', () => {
				if (ultimoPayload) setTimeout(() => renderAll(ultimoPayload), 50);
			});
		}

		function getFilterBarForCard(card) {
			const cards = Array.from(document.querySelectorAll('.analise-card'));
			const idx = cards.indexOf(card);
			const bars = document.querySelectorAll('.analise-filters-bar');
			if (idx === 0 || idx === 1) return bars[0] || null;
			if (idx === 2) return bars[1] || null;
			if (idx === 3) return bars[2] || null;
			return null;
		}

		function toggleCardFullscreen(btn) {
			const card = btn.closest('.analise-card');
			if (!card) return;
			const isFullscreen = card.classList.toggle('card-fullscreen');
			const icon = btn.querySelector('i');
			if (icon) {
				icon.className = isFullscreen ? 'fas fa-compress' : 'fas fa-expand';
			}
			btn.title = isFullscreen ? 'Fechar tela cheia' : 'Expandir';
			document.body.style.overflow = isFullscreen ? 'hidden' : '';

			const filterBar = card._activeFilterBar || getFilterBarForCard(card);
			if (filterBar) {
				if (isFullscreen) {
					if (!filterBar._placeholder) {
						filterBar._placeholder = document.createComment('filter-bar-placeholder');
						filterBar.parentNode.insertBefore(filterBar._placeholder, filterBar);
					}
					card._activeFilterBar = filterBar;
					const head = card.querySelector('.analise-card-head');
					if (head) head.insertAdjacentElement('afterend', filterBar);
				} else {
					if (filterBar._placeholder && filterBar._placeholder.parentNode) {
						filterBar._placeholder.parentNode.insertBefore(filterBar, filterBar._placeholder);
					}
					card._activeFilterBar = null;
				}
			}

			setTimeout(() => {
				if (!isFullscreen) {
					window.scrollTo({ left: 0 });
					if (ultimoPayload) renderAll(ultimoPayload);
				} else {
					window.dispatchEvent(new Event('resize'));
					if (chartLivros) chartLivros.resize();
					if (chartRadar) chartRadar.resize();
				}
			}, 80);
		}

		function navegarCardFullscreen(dir) {
			const cards = Array.from(document.querySelectorAll('.analise-card'));
			const currentIdx = cards.findIndex(c => c.classList.contains('card-fullscreen'));
			if (currentIdx === -1 || cards.length <= 1) return;

			const currentBtn = cards[currentIdx].querySelector('.btn-expand-card[onclick*="toggleCardFullscreen"]');
			if (currentBtn) toggleCardFullscreen(currentBtn);

			const nextIdx = (currentIdx + dir + cards.length) % cards.length;
			const nextBtn = cards[nextIdx].querySelector('.btn-expand-card[onclick*="toggleCardFullscreen"]');
			if (nextBtn) toggleCardFullscreen(nextBtn);
		}

		document.addEventListener('keydown', (e) => {
			const openCard = document.querySelector('.analise-card.card-fullscreen');
			if (!openCard) return;
			if (e.key === 'Escape') {
				const btn = openCard.querySelector('.btn-expand-card[onclick*="toggleCardFullscreen"]');
				if (btn) toggleCardFullscreen(btn);
			} else if (e.key === 'ArrowRight') {
				navegarCardFullscreen(1);
			} else if (e.key === 'ArrowLeft') {
				navegarCardFullscreen(-1);
			}
		});

		carregarAnalise();
	</script>
</body>

</html>
