<style>
	.btn-cobrar {
		width: auto !important;
		min-width: auto !important;
		max-width: none !important;
		height: 32px !important;
		padding: 0 12px !important;
		border-radius: 8px !important;
		border: 1.5px solid #f59e0b !important;
		background: transparent !important;
		color: #d97706 !important;
		font-size: 12.5px !important;
		font-weight: 600 !important;
		display: inline-flex !important;
		align-items: center !important;
		justify-content: center !important;
		gap: 5px !important;
		white-space: nowrap !important;
		cursor: pointer;
		transition: all 0.2s ease !important;
	}

	.btn-cobrar:hover {
		background: #f59e0b !important;
		color: #ffffff !important;
	}

	body.dark .btn-cobrar {
		border-color: #fbbf24 !important;
		color: #fbbf24 !important;
	}

	body.dark .btn-cobrar:hover {
		background: #f59e0b !important;
		border-color: #f59e0b !important;
		color: #0f172a !important;
	}

	.badge-cobrado {
		display: inline-flex;
		align-items: center;
		gap: 5px;
		padding: 5px 10px;
		border-radius: 999px;
		background: #fef3c7;
		color: #92400e;
		border: 1px solid #fcd34d;
		font-size: 12px;
		font-weight: 600;
		white-space: nowrap;
	}

	body.dark .badge-cobrado {
		background: rgba(245, 158, 11, 0.18);
		color: #fcd34d;
		border-color: rgba(245, 158, 11, 0.4);
	}

	.cobranca-overlay {
		position: fixed;
		inset: 0;
		background: rgba(15, 23, 42, 0.55);
		display: none;
		align-items: center;
		justify-content: center;
		z-index: 10000;
		padding: 16px;
	}

	.cobranca-overlay.aberto {
		display: flex;
	}

	.cobranca-box {
		width: 100%;
		max-width: 440px;
		background: #ffffff;
		color: #000000;
		border-radius: 18px;
		padding: 26px 28px;
		box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
		border: 1px solid #e2e8f0;
		font-family: 'Poppins', 'Segoe UI', system-ui, -apple-system, sans-serif;
	}

	.cobranca-header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		margin-bottom: 16px;
	}

	.cobranca-header h4 {
		margin: 0;
		font-size: 1.25rem;
		font-weight: 700;
		color: #000000;
		display: flex;
		align-items: center;
		gap: 8px;
	}

	.cobranca-fechar {
		background: none;
		border: none;
		font-size: 24px;
		line-height: 1;
		color: #000000;
		cursor: pointer;
	}

	.cobranca-box label {
		display: block;
		font-size: 14.5px;
		font-weight: 600;
		margin-bottom: 8px;
		color: #000000;
	}

	.cobranca-box input[type="date"] {
		width: 100% !important;
		margin: 0 !important;
		height: 44px;
		padding: 0 14px;
		border-radius: 10px;
		border: 1px solid #cbd5e1;
		font-family: inherit;
		font-size: 15px;
		color: #000000;
		background: #ffffff;
		box-sizing: border-box;
	}

	.cobranca-info {
		margin-top: 8px;
		font-size: 12.5px;
		color: #475569;
	}

	.cobranca-erro {
		display: none;
		margin-bottom: 12px;
		padding: 10px 12px;
		border-radius: 8px;
		background: #fef2f2;
		color: #b91c1c;
		border: 1px solid #fecaca;
		font-size: 13.5px;
		font-weight: 500;
	}

	.cobranca-acoes {
		display: flex;
		justify-content: flex-end;
		gap: 10px;
		margin-top: 20px;
	}

	.btn-cobranca-cancelar {
		background: transparent;
		border: 1px solid #cbd5e1;
		color: #000000;
		padding: 9px 16px;
		border-radius: 10px;
		font-family: inherit;
		font-size: 14px;
		font-weight: 600;
		cursor: pointer;
	}

	.btn-cobranca-salvar {
		background: #f59e0b;
		border: none;
		color: #ffffff;
		padding: 9px 18px;
		border-radius: 10px;
		font-family: inherit;
		font-size: 14px;
		font-weight: 600;
		cursor: pointer;
	}

	.btn-cobranca-salvar:hover {
		background: #d97706;
	}

	body.dark .cobranca-box {
		background: #1e293b;
		color: #f8fafc;
		border-color: #334155;
	}

	body.dark .cobranca-header h4,
	body.dark .cobranca-box label {
		color: #f8fafc;
	}

	body.dark .cobranca-fechar {
		color: #cbd5e1;
	}

	body.dark .cobranca-fechar:hover {
		color: #ffffff;
	}

	body.dark .cobranca-box input[type="date"] {
		background: #0f172a;
		border-color: #475569;
		color: #f8fafc;
		color-scheme: dark;
	}

	body.dark .cobranca-info {
		color: #94a3b8;
	}

	body.dark .btn-cobranca-cancelar {
		border-color: #475569;
		color: #e2e8f0;
	}

	body.dark .btn-cobranca-cancelar:hover {
		background: #334155;
		color: #ffffff;
	}
</style>

<!-- Modal de Cobrança Manual -->
<div id="modalCobranca" class="cobranca-overlay" role="dialog" aria-modal="true" aria-labelledby="tituloModalCobranca">
	<div class="cobranca-box">
		<div class="cobranca-header">
			<h4 id="tituloModalCobranca"><i class="fas fa-bell" style="color: #f59e0b;"></i> Registrar Cobrança</h4>
			<button type="button" class="cobranca-fechar" id="btnFecharModalCobranca" aria-label="Fechar">&times;</button>
		</div>

		<form id="formCobrancaManual">
			<input type="hidden" id="cobrancaIdEmprestimo" value="">
			<div id="cobrancaErro" class="cobranca-erro"></div>

			<label for="cobrancaData">Data em que foi cobrado:</label>
			<input type="date" id="cobrancaData" required>
			<div class="cobranca-info">
				O status de cobrança ficará visível por <strong>7 dias</strong> a partir desta data.
			</div>

			<div class="cobranca-acoes">
				<button type="button" class="btn-cobranca-cancelar" id="btnCancelarModalCobranca">Fechar</button>
				<button type="submit" class="btn-cobranca-salvar" id="btnSalvarCobranca">Confirmar Cobrança</button>
			</div>
		</form>
	</div>
</div>

<script>
	function abrirModalCobranca(idEmprestimo) {
		const hoje = new Date();
		const yyyy = hoje.getFullYear();
		const mm = String(hoje.getMonth() + 1).padStart(2, '0');
		const dd = String(hoje.getDate()).padStart(2, '0');

		document.getElementById('cobrancaIdEmprestimo').value = idEmprestimo;
		document.getElementById('cobrancaData').value = yyyy + '-' + mm + '-' + dd;
		const erroEl = document.getElementById('cobrancaErro');
		if (erroEl) {
			erroEl.style.display = 'none';
			erroEl.textContent = '';
		}
		document.getElementById('modalCobranca').classList.add('aberto');
	}

	function fecharModalCobranca() {
		document.getElementById('modalCobranca').classList.remove('aberto');
	}

	(function() {
		const modalEl = document.getElementById('modalCobranca');
		const btnFechar = document.getElementById('btnFecharModalCobranca');
		const btnCancelar = document.getElementById('btnCancelarModalCobranca');
		const formEl = document.getElementById('formCobrancaManual');

		if (btnFechar) btnFechar.addEventListener('click', fecharModalCobranca);
		if (btnCancelar) btnCancelar.addEventListener('click', fecharModalCobranca);
		if (modalEl) {
			modalEl.addEventListener('click', function(e) {
				if (e.target === modalEl) fecharModalCobranca();
			});
		}

		if (formEl) {
			formEl.addEventListener('submit', async function(e) {
				e.preventDefault();
				const idEmp = document.getElementById('cobrancaIdEmprestimo').value;
				const dataCob = document.getElementById('cobrancaData').value;
				const erroEl = document.getElementById('cobrancaErro');
				const btnSalvar = document.getElementById('btnSalvarCobranca');

				if (!dataCob) {
					erroEl.textContent = 'Selecione a data em que a cobrança foi realizada.';
					erroEl.style.display = 'block';
					return;
				}

				btnSalvar.disabled = true;
				btnSalvar.textContent = 'Salvando...';

				try {
					const formData = new FormData();
					formData.append('idEmprestimo', idEmp);
					formData.append('data_cobranca', dataCob);

					const resp = await fetch('../Controller/CCobranca.php', {
						method: 'POST',
						body: formData
					});
					const json = await resp.json();

					if (json && json.status) {
						fecharModalCobranca();
						const msgAlerta = document.getElementById('msgAlerta');
						if (msgAlerta) {
							msgAlerta.innerHTML = "<div class='alert alert-success' role='alert'>" + json.msg + "</div>";
						}
						if (typeof $ !== 'undefined' && $('#TableDev').length) {
							$('#TableDev').DataTable().ajax.reload(null, false);
						}
					} else {
						erroEl.textContent = (json && json.msg) ? json.msg : 'Erro ao registrar cobrança.';
						erroEl.style.display = 'block';
					}
				} catch (err) {
					erroEl.textContent = 'Erro de comunicação ao salvar cobrança.';
					erroEl.style.display = 'block';
				} finally {
					btnSalvar.disabled = false;
					btnSalvar.textContent = 'Confirmar Cobrança';
				}
			});
		}
	})();
</script>
