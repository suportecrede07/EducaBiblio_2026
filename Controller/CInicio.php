<?php
// Dados dinâmicos dos cards da página inicial
$totalAlunos = (int) $conn->query("SELECT COUNT(*) FROM aluno")->fetchColumn();
$totalEmprestimos = (int) $conn->query("SELECT COUNT(*) FROM emprestimo")->fetchColumn();
$totalDevolvidos = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE StatusEmprestimo = 2")->fetchColumn();
$totalAtivos = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE StatusEmprestimo IN (0, 1)")->fetchColumn();
$totalPendencias = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE StatusEmprestimo IN (1, 3)")->fetchColumn();
$totalAtrasados = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE StatusEmprestimo = 3")->fetchColumn();
$totalExtraviados = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE StatusEmprestimo = 4")->fetchColumn();
$totalLivros = (int) $conn->query("SELECT COUNT(DISTINCT LOWER(TRIM(NomeLivro))) FROM livro")->fetchColumn();
$totalExemplares = (int) $conn->query("SELECT COUNT(*) FROM livro")->fetchColumn();
$totalPodeSerEmprestado = max(0, $totalExemplares - (int) $conn->query("
	SELECT COALESCE(SUM(Quantidade_emp), 0)
	FROM emprestimo
	WHERE StatusEmprestimo IN (0, 1, 3, 4)
")->fetchColumn());

$empMesAtual = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE YEAR(DataEmprestimo) = YEAR(CURDATE()) AND MONTH(DataEmprestimo) = MONTH(CURDATE())")->fetchColumn();
$empMesAnterior = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE YEAR(DataEmprestimo) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND MONTH(DataEmprestimo) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))")->fetchColumn();

$pendMesAtual = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE StatusEmprestimo IN (1, 3) AND YEAR(DataEmprestimo) = YEAR(CURDATE()) AND MONTH(DataEmprestimo) = MONTH(CURDATE())")->fetchColumn();
$pendMesAnterior = (int) $conn->query("SELECT COUNT(*) FROM emprestimo WHERE StatusEmprestimo IN (1, 3) AND YEAR(DataEmprestimo) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND MONTH(DataEmprestimo) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))")->fetchColumn();

if (!function_exists('calcularVariacaoPercentual')) {
	function calcularVariacaoPercentual(int $atual, int $anterior): array {
		if ($anterior === 0) {
			if ($atual === 0) {
				return ['texto' => '0%', 'direcao' => 'neutro'];
			}
			return ['texto' => '↑ +100%', 'direcao' => 'subiu'];
		}
		$diff = (($atual - $anterior) / $anterior) * 100;
		$formatado = number_format(abs($diff), 1, '.', '');
		if ($diff > 0) {
			return ['texto' => "↑ +{$formatado}%", 'direcao' => 'subiu'];
		} elseif ($diff < 0) {
			return ['texto' => "↓ -{$formatado}%", 'direcao' => 'desceu'];
		}
		return ['texto' => '0%', 'direcao' => 'neutro'];
	}
}

$varEmprestimos = calcularVariacaoPercentual($empMesAtual, $empMesAnterior);
$varPendencias = calcularVariacaoPercentual($pendMesAtual, $pendMesAnterior);
