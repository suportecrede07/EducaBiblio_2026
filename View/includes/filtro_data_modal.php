<style>
	.dt-search,
	.dataTables_filter {
		display: flex !important;
		align-items: center;
		justify-content: flex-end;
		gap: 10px;
		flex-wrap: wrap;
	}

	.agenda-filtro-wrapper {
		position: relative;
		display: inline-flex;
		align-items: center;
		gap: 6px;
	}

	.btn-agenda-filtro {
		width: 38px !important;
		height: 38px !important;
		min-width: 38px !important;
		padding: 0 !important;
		border-radius: 10px !important;
		border: 1px solid #cbd5e1 !important;
		background: #ffffff !important;
		color: #475569 !important;
		display: inline-flex !important;
		align-items: center !important;
		justify-content: center !important;
		cursor: pointer;
		font-size: 16px !important;
		transition: all 0.2s ease;
		box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
	}

	.btn-agenda-filtro:hover,
	.btn-agenda-filtro.ativo {
		border-color: #32cd32 !important;
		color: #15803d !important;
		background: #f0fdf4 !important;
	}

	.chip-data-ativa {
		display: inline-flex;
		align-items: center;
		gap: 6px;
		padding: 4px 10px;
		border-radius: 999px;
		background: #ecfdf5;
		color: #047857;
		border: 1px solid #a7f3d0;
		font-size: 12.5px;
		font-weight: 600;
	}

	.chip-data-ativa button {
		background: none;
		border: none;
		color: inherit;
		font-size: 15px;
		line-height: 1;
		cursor: pointer;
		padding: 0 2px;
	}

	body.dark .btn-agenda-filtro {
		background: #1e293b !important;
		border-color: #334155 !important;
		color: #cbd5e1 !important;
	}

	body.dark .btn-agenda-filtro:hover,
	body.dark .btn-agenda-filtro.ativo {
		border-color: #22c55e !important;
		color: #4ade80 !important;
		background: rgba(34, 197, 94, 0.14) !important;
	}

	body.dark .chip-data-ativa {
		background: rgba(16, 185, 129, 0.16);
		color: #6ee7b7;
		border-color: rgba(16, 185, 129, 0.35);
	}

	.filtro-data-overlay {
		position: fixed;
		inset: 0;
		background: rgba(15, 23, 42, 0.55);
		display: none;
		align-items: center;
		justify-content: center;
		z-index: 9999;
		padding: 16px;
	}

	.filtro-data-overlay.aberto {
		display: flex;
	}

	.filtro-data-box {
		width: 100%;
		max-width: 480px;
		background: #ffffff;
		color: #000000;
		border-radius: 18px;
		padding: 28px 30px;
		box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
		border: 1px solid #e2e8f0;
		font-family: 'Poppins', 'Segoe UI', system-ui, -apple-system, sans-serif;
	}

	.filtro-data-header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		margin-bottom: 20px;
	}

	.filtro-data-header h4 {
		margin: 0;
		font-size: 1.35rem;
		font-weight: 700;
		color: #000000;
		display: flex;
		align-items: center;
		gap: 10px;
	}

	.filtro-data-fechar {
		background: none;
		border: none;
		font-size: 26px;
		line-height: 1;
		color: #000000;
		cursor: pointer;
	}

	.filtro-modo-tabs {
		display: grid;
		grid-template-columns: 1fr 1fr;
		gap: 8px;
		background: #f1f5f9;
		padding: 5px;
		border-radius: 12px;
		margin-bottom: 20px;
	}

	.filtro-modo-btn {
		border: none;
		background: transparent;
		padding: 10px 14px;
		border-radius: 9px;
		font-family: inherit;
		font-size: 15px;
		font-weight: 600;
		color: #000000;
		cursor: pointer;
		transition: all 0.2s ease;
	}

	.filtro-modo-btn.ativo {
		background: #ffffff;
		color: #000000;
		box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12);
	}

	.filtro-campo-grupo {
		margin-bottom: 16px;
	}

	.filtro-campo-grupo label {
		display: block;
		font-size: 15px;
		font-weight: 600;
		margin-bottom: 8px;
		color: #000000;
	}

	.filtro-campo-grupo input[type="date"] {
		width: 100% !important;
		margin: 0 !important;
		height: 46px;
		padding: 0 14px;
		border-radius: 10px;
		border: 1px solid #cbd5e1;
		font-family: inherit;
		font-size: 15.5px;
		color: #000000;
		background: #ffffff;
		box-sizing: border-box;
	}

	.filtro-data-erro {
		display: none;
		margin-bottom: 14px;
		padding: 10px 14px;
		border-radius: 10px;
		background: #fef2f2;
		color: #b91c1c;
		border: 1px solid #fecaca;
		font-size: 14px;
		font-weight: 500;
	}

	.filtro-data-acoes {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 10px;
		margin-top: 22px;
	}

	.btn-filtro-limpar {
		background: transparent;
		border: 1px solid #cbd5e1;
		color: #000000;
		padding: 10px 16px;
		border-radius: 10px;
		font-family: inherit;
		font-size: 14.5px;
		font-weight: 600;
		cursor: pointer;
	}

	.btn-filtro-aplicar {
		background: #228b22;
		border: none;
		color: #ffffff;
		padding: 10px 20px;
		border-radius: 10px;
		font-family: inherit;
		font-size: 14.5px;
		font-weight: 600;
		cursor: pointer;
	}

	.btn-filtro-aplicar:hover {
		background: #1b6d1b;
	}

	body.dark .filtro-data-box {
		background: #1e293b;
		color: #f8fafc;
		border-color: #334155;
	}

	body.dark .filtro-data-header h4 {
		color: #f8fafc;
	}

	body.dark .filtro-data-fechar {
		color: #cbd5e1;
	}

	body.dark .filtro-data-fechar:hover {
		color: #ffffff;
	}

	body.dark .filtro-modo-tabs {
		background: #0f172a;
	}

	body.dark .filtro-modo-btn {
		color: #94a3b8;
	}

	body.dark .filtro-modo-btn.ativo {
		background: #334155;
		color: #4ade80;
	}

	body.dark .filtro-campo-grupo label {
		color: #f1f5f9;
	}

	body.dark .filtro-campo-grupo input[type="date"] {
		background: #0f172a;
		border-color: #475569;
		color: #f8fafc;
		color-scheme: dark;
	}

	body.dark .btn-filtro-limpar {
		border-color: #475569;
		color: #e2e8f0;
	}

	body.dark .btn-filtro-limpar:hover {
		background: #334155;
		color: #ffffff;
	}
</style>

<!-- Modal de Filtro por Data Específica ou Período -->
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

<script>
	window.filtroDataAtivo = {
		modo: '',
		data: '',
		inicio: '',
		fim: ''
	};

	function formatarDataBrFiltro(iso) {
		if (!iso) return '';
		const p = iso.split('-');
		return p.length === 3 ? (p[2] + '/' + p[1] + '/' + p[0]) : iso;
	}

	function atualizarChipFiltroData() {
		if (window.filtroDataAtivo.modo === 'especifica' && window.filtroDataAtivo.data) {
			$('#textoDataAtiva').text(formatarDataBrFiltro(window.filtroDataAtivo.data));
			$('#chipDataAtiva').css('display', 'inline-flex');
			$('#btnAgendaFiltro').addClass('ativo');
		} else if (window.filtroDataAtivo.modo === 'periodo' && window.filtroDataAtivo.inicio && window.filtroDataAtivo.fim) {
			$('#textoDataAtiva').text(formatarDataBrFiltro(window.filtroDataAtivo.inicio) + ' até ' + formatarDataBrFiltro(window.filtroDataAtivo.fim));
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
		const modoInicial = window.filtroDataAtivo.modo === 'periodo' ? 'periodo' : 'especifica';
		definirModoModalData(modoInicial);
		$('#modalDataEspecifica').val(window.filtroDataAtivo.data || '');
		$('#modalDataInicio').val(window.filtroDataAtivo.inicio || '');
		$('#modalDataFim').val(window.filtroDataAtivo.fim || '');
		$('#modalFiltroData').addClass('aberto');
	}

	function fecharModalFiltroData() {
		$('#modalFiltroData').removeClass('aberto');
	}

	window.inicializarFiltroDataTabela = function(tabelaInstancia, wrapperSelector) {
		const $searchBox = $(wrapperSelector + ' .dt-search, ' + wrapperSelector + ' .dataTables_filter').first();
		if ($searchBox.length && !$('#btnAgendaFiltro').length) {
			const $agenda = $(`
				<div class="agenda-filtro-wrapper">
					<button type="button" id="btnAgendaFiltro" class="btn-agenda-filtro" title="Filtrar por data ou período" aria-label="Filtrar por data ou período">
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

			$('#btnLimparData').on('click', function() {
				window.filtroDataAtivo.modo = '';
				window.filtroDataAtivo.data = '';
				window.filtroDataAtivo.inicio = '';
				window.filtroDataAtivo.fim = '';
				atualizarChipFiltroData();
				tabelaInstancia.ajax.reload();
			});
		}

		$('.filtro-modo-btn').off('click.filtroData').on('click.filtroData', function() {
			definirModoModalData($(this).data('modo'));
		});

		$('#btnFecharModalData, #btnCancelarModalData').off('click.filtroData').on('click.filtroData', fecharModalFiltroData);

		$('#modalFiltroData').off('click.filtroData').on('click.filtroData', function(e) {
			if (e.target === this) {
				fecharModalFiltroData();
			}
		});

		$('#btnModalLimparData').off('click.filtroData').on('click.filtroData', function() {
			window.filtroDataAtivo.modo = '';
			window.filtroDataAtivo.data = '';
			window.filtroDataAtivo.inicio = '';
			window.filtroDataAtivo.fim = '';
			$('#modalDataEspecifica, #modalDataInicio, #modalDataFim').val('');
			atualizarChipFiltroData();
			fecharModalFiltroData();
			tabelaInstancia.ajax.reload();
		});

		$('#btnAplicarFiltroData').off('click.filtroData').on('click.filtroData', function() {
			const modo = $('.filtro-modo-btn.ativo').data('modo') || 'especifica';
			if (modo === 'especifica') {
				const data = $('#modalDataEspecifica').val();
				if (!data) {
					$('#filtroDataErro').text('Selecione uma data específica para filtrar.').show();
					return;
				}
				window.filtroDataAtivo.modo = 'especifica';
				window.filtroDataAtivo.data = data;
				window.filtroDataAtivo.inicio = '';
				window.filtroDataAtivo.fim = '';
			} else {
				const inicio = $('#modalDataInicio').val();
				const fim = $('#modalDataFim').val();
				if (!inicio || !fim) {
					$('#filtroDataErro').text('Informe a data inicial e a data final do período.').show();
					return;
				}
				if (inicio > fim) {
					$('#filtroDataErro').text('A data inicial não pode ser maior que a data final.').show();
					return;
				}
				window.filtroDataAtivo.modo = 'periodo';
				window.filtroDataAtivo.data = '';
				window.filtroDataAtivo.inicio = inicio;
				window.filtroDataAtivo.fim = fim;
			}
			atualizarChipFiltroData();
			fecharModalFiltroData();
			tabelaInstancia.ajax.reload();
		});
	};
</script>
