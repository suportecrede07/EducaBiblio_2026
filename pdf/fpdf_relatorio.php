<?php
require_once __DIR__ . '/fpdf/fpdf.php';

class EducaBiblioPDF extends FPDF
{
    public $tituloRelatorio = 'Relatório';
    public $subtituloRodape = 'Relatório Institucional';
    public $dataHora = '';
    public $colunas = [];
    public $larguras = [];
    public $alinhamentos = [];

    public function __construct($orientation = 'P', $unit = 'mm', $size = 'A4')
    {
        parent::__construct($orientation, $unit, $size);
        $this->AliasNbPages();
        $this->SetMargins(15, 30, 15);
        $this->SetAutoPageBreak(true, 18);
        $this->dataHora = date('d/m/Y H:i');
    }

    public function txt($str)
    {
        if ($str === null) {
            return '';
        }
        $str = (string)$str;
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $str);
        return $converted !== false ? $converted : utf8_decode($str);
    }

    public function Header()
    {
        $pageWidth = $this->GetPageWidth() - 30;

        // Título do sistema à esquerda
        $this->SetXY(15, 10);
        $this->SetFont('Helvetica', 'B', 18);
        $this->SetTextColor(34, 139, 34);
        $this->Cell($pageWidth * 0.55, 7, $this->txt('EDUCABIBLIO'), 0, 2, 'L');

        $this->SetFont('Helvetica', '', 9.5);
        $this->SetTextColor(0, 0, 0);
        $this->Cell($pageWidth * 0.55, 5, $this->txt('Sistema de Gestão Bibliotecária e Leitura'), 0, 0, 'L');

        // Badge do relatório à direita
        $badgeText = $this->txt(mb_strtoupper($this->tituloRelatorio, 'UTF-8'));
        $this->SetFont('Helvetica', 'B', 9.5);
        $badgeW = max(55, $this->GetStringWidth($badgeText) + 12);
        $badgeX = $this->GetPageWidth() - 15 - $badgeW;

        $this->SetFillColor(224, 253, 207);
        $this->SetDrawColor(187, 247, 163);
        $this->SetTextColor(34, 139, 34);
        $this->SetXY($badgeX, 10);
        $this->Cell($badgeW, 7, $badgeText, 1, 2, 'C', true);

        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(0, 0, 0);
        $this->SetX($badgeX);
        $this->Cell($badgeW, 5, $this->txt('Emitido em: ' . $this->dataHora), 0, 0, 'R');

        // Linha verde inferior do cabeçalho
        $this->SetDrawColor(50, 205, 50);
        $this->SetLineWidth(0.6);
        $this->Line(15, 25, $this->GetPageWidth() - 15, 25);
        $this->SetLineWidth(0.2);
        $this->SetY(29);

        // Repete o cabeçalho da tabela automaticamente nas páginas seguintes
        if (!empty($this->colunas) && $this->PageNo() > 1) {
            $this->desenharCabecalhoTabela();
        }
    }

    public function Footer()
    {
        $this->SetY(-13);
        $this->SetDrawColor(220, 220, 220);
        $this->Line(15, $this->GetY(), $this->GetPageWidth() - 15, $this->GetY());
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(100, 100, 100);

        $pageWidth = $this->GetPageWidth() - 30;
        $this->Cell($pageWidth * 0.6, 6, $this->txt('Governo do Estado do Ceará • Secretaria da Educação • EducaBiblio'), 0, 0, 'L');
        $this->Cell($pageWidth * 0.4, 6, $this->txt($this->subtituloRodape . ' | Pág. ' . $this->PageNo() . '/{nb}'), 0, 0, 'R');
    }

    public function desenharIntro($texto)
    {
        $pageWidth = $this->GetPageWidth() - 30;
        $this->SetFillColor(246, 250, 246);
        $this->SetDrawColor(50, 205, 50);
        $this->SetTextColor(44, 62, 80);
        $this->SetFont('Helvetica', '', 9.5);

        $x = $this->GetX();
        $y = $this->GetY();
        $this->MultiCell($pageWidth, 5.5, $this->txt($texto), 0, 'L', true);
        $endY = $this->GetY();

        $this->SetLineWidth(0.8);
        $this->Line($x, $y, $x, $endY);
        $this->SetLineWidth(0.2);
        $this->Ln(4);
    }

    public function configurarTabela($colunas, $larguras, $alinhamentos)
    {
        $this->colunas = $colunas;
        $this->larguras = $larguras;
        $this->alinhamentos = $alinhamentos;
        $this->desenharCabecalhoTabela();
    }

    public function desenharCabecalhoTabela()
    {
        $this->SetFillColor(224, 253, 207);
        $this->SetTextColor(34, 139, 34);
        $this->SetDrawColor(210, 230, 210);
        $this->SetFont('Helvetica', 'B', 8.5);

        foreach ($this->colunas as $i => $col) {
            $align = isset($this->alinhamentos[$i]) ? $this->alinhamentos[$i] : 'L';
            $this->Cell($this->larguras[$i], 7, $this->txt($col), 1, 0, $align, true);
        }
        $this->Ln();
    }

    public function adicionarLinha($dados, $zebra = false)
    {
        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(44, 62, 80);
        $this->SetDrawColor(230, 235, 230);
        if ($zebra) {
            $this->SetFillColor(248, 252, 248);
        } else {
            $this->SetFillColor(255, 255, 255);
        }

        // Calcula altura necessária baseada na maior célula
        $nb = 1;
        foreach ($dados as $i => $val) {
            $nb = max($nb, $this->nbLines($this->larguras[$i], $this->txt($val)));
        }
        $h = 5.2 * $nb + 1.5;

        // Quebra de página se necessário
        if ($this->GetY() + $h > $this->PageBreakTrigger) {
            $this->AddPage($this->CurOrientation);
        }

        $x = $this->GetX();
        $y = $this->GetY();

        foreach ($dados as $i => $val) {
            $w = $this->larguras[$i];
            $align = isset($this->alinhamentos[$i]) ? $this->alinhamentos[$i] : 'L';
            $this->Rect($x, $y, $w, $h, 'DF');
            $this->SetXY($x, $y + 0.8);
            $this->MultiCell($w, 5.2, $this->txt($val), 0, $align);
            $x += $w;
        }
        $this->SetXY(15, $y + $h);
    }

    protected function nbLines($w, $txt)
    {
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0) {
            $w = $this->w - $this->rMargin - $this->x;
        }
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n") {
            $nb--;
        }
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if ($c == ' ') {
                $sep = $i;
            }
            $l += isset($cw[$c]) ? $cw[$c] : 500;
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j) {
                        $i++;
                    }
                } else {
                    $i = $sep + 1;
                }
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else {
                $i++;
            }
        }
        return $nl;
    }
}
