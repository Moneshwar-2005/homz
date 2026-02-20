<?php

class EstimatePdfGenerator extends FPDF
{
    public $customTitle = '';
    public $pageCount = 0;
    public $bgCoverImage = '';
    public $assetsPath = '';

    public function __construct()
    {
        parent::__construct();
        $this->assetsPath = __DIR__ . '/../../../public/assets';
    }

    function Header()
    {
        $this->pageCount++;

        // Skip header for first page (cover)
        if ($this->pageCount == 1 && !empty($this->bgCoverImage)) {
            return;
        }

        // Header Background Image
        $headerPath = $this->assetsPath . '/img/header-1.png';
        if (file_exists($headerPath)) {
            $this->Image($headerPath, 0, 0, 210, 42);
        }

        // HZI Logo Image
        $hziLogo = $this->assetsPath . '/img/hzi.png';
        if (file_exists($hziLogo)) {
            $this->Image($hziLogo, 10, 10, 59);
        } else {
            // Fallback logo
            $logoPath = $this->assetsPath . '/img/homz_logo.png';
            if (file_exists($logoPath)) {
                $this->Image($logoPath, 10, 5, 50);
            }
        }

        $this->SetFont('Arial', 'B', 20);
        $this->SetTextColor(33, 33, 33);
        $this->SetXY(140, 10);
        $this->MultiCell(50, 8, $this->customTitle, 0, 'C');
        $this->Ln(15);
    }

    function Footer()
    {
        // Skip footer for first page
        if ($this->pageCount == 1 && !empty($this->bgCoverImage)) {
            return;
        }

        $footerPath = $this->assetsPath . '/img/footer.png';
        if (file_exists($footerPath)) {
            $this->Image($footerPath, 0, 256, 210, 42);
        }

        // Main footer text
        $this->SetXY(15, -15);
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(255, 255, 255);
        // If footer image exists, text might be white, else black
        if (!file_exists($footerPath)) {
            $this->SetTextColor(0, 0, 0);
        }

        $this->Cell(55, 4, 'www.homzinterio.in', 0, 1, 'C');
        $this->Cell(55, 4, 'Bengaluru | Hyderabad | Chennai | Pune', 0, 1, 'C');

        // Social Icons
        // Left part
        $this->SetXY(125, -9);
        $this->Cell(100, 5, 'Follow us on:', 0, 0, 'L');

        $this->SetY(-9);
        $this->SetX(146);

        $iconSize = 4;
        $spacing = 6;
        $icons = [
            'insta.png',
            'fb.png',
            'linkedin.png',
            'pinterest.png',
            'YT.png',
            'twitter.png'
        ];

        foreach ($icons as $iconName) {
            $iconPath = $this->assetsPath . '/icons/white/' . $iconName;
            // Fallback to normal icons if white not found
            if (!file_exists($iconPath)) {
                $iconPath = $this->assetsPath . '/icons/' . $iconName;
            }

            if (file_exists($iconPath)) {
                $this->Image($iconPath, $this->GetX(), $this->GetY(), $iconSize);
                $this->SetX($this->GetX() + $spacing);
            }
        }
    }

    function RoundedRect($x, $y, $w, $h, $r, $style = '')
    {
        $k = $this->k;
        $hp = $this->h;
        if ($style == 'F')
            $op = 'f';
        elseif ($style == 'FD' || $style == 'DF')
            $op = 'B';
        else
            $op = 'S';

        $MyArc = 4 / 3 * (sqrt(2) - 1);

        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));

        $xc = $x + $w - $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);

        $xc = $x + $w - $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);

        $xc = $x + $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);

        $xc = $x + $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
        $this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);

        $this->_out($op);
    }

    function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c ',
            $x1 * $this->k,
            ($h - $y1) * $this->k,
            $x2 * $this->k,
            ($h - $y2) * $this->k,
            $x3 * $this->k,
            ($h - $y3) * $this->k
        ));
    }

    function DrawPageTotalBox($total, $actualTotal)
    {
        $padding = 3;
        $spacing = 8;
        $label = ' Total:';

        $fmt = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
        $fmt->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);

        $totalStr = $fmt->format((float) $total);
        $actualStr = $actualTotal !== null ? $fmt->format((float) $actualTotal) : '';

        $valueWidth = $this->GetStringWidth($totalStr);
        $showTwoValues = $actualTotal !== null && (float) $actualTotal !== (float) $total;
        if ($showTwoValues) {
            $valueWidth = max($valueWidth, $this->GetStringWidth($actualStr));
        }
        $labelWidth = $this->GetStringWidth($label);

        $boxHeight = $showTwoValues ? 18 : 15;
        $boxWidth = $padding * 2 + $labelWidth + $spacing + $valueWidth + 8;

        $x = $this->w - $this->rMargin - $boxWidth;
        // Draw at current Y
        $y = $this->GetY() + 5;

        // Ensure we don't go off page
        if ($y + $boxHeight > 280) {
            $this->AddPage();
            $y = $this->GetY() + 5;
        }

        $this->SetFillColor(255, 165, 0); // Orange
        $this->SetDrawColor(255, 165, 0);
        $this->RoundedRect($x, $y, $boxWidth, $boxHeight, 7, 'DF');

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(0);

        $labelX = $x + $padding;
        $valueX = $labelX + $labelWidth + $spacing + 8;

        $this->SetXY($labelX, $y + ($boxHeight / 2) - 2.5);
        $this->Cell($labelWidth, 5, $label, 0, 0, 'L');

        if ($showTwoValues) {
            $this->SetXY($valueX, $y + 2);
            $this->Cell($valueWidth, 5, $totalStr, 0, 0, 'R');

            $this->SetFont('Arial', '', 10);
            $this->SetXY($valueX, $y + 9);
            $this->Cell($valueWidth, 5, $actualStr, 0, 0, 'R');

            $strikeY = $y + 11.5;
            $this->SetDrawColor(0);
            $this->Line(
                $valueX + $valueWidth - $this->GetStringWidth($actualStr),
                $strikeY,
                $valueX + $valueWidth,
                $strikeY
            );
        } else {
            $this->SetXY($valueX, $y + ($boxHeight / 2) - 2.5);
            $this->Cell($valueWidth, 5, $totalStr, 0, 0, 'R');
        }

        $this->Ln($boxHeight + 2);
    }

    // Staging Table Helper methods
    protected $widths;
    protected $aligns;

    function SetWidths($w)
    {
        $this->widths = $w;
    }

    function SetAligns($a)
    {
        $this->aligns = $a;
    }



    function CheckPageBreak($h)
    {
        if ($this->GetY() + $h > $this->PageBreakTrigger)
            $this->AddPage($this->CurOrientation);
    }

    function checkPageSpace($requiredHeight)
    {
        $pageHeight = 297; // A4 in mm
        $bottomMargin = 10;
        if ($this->GetY() + $requiredHeight > $pageHeight - $bottomMargin) {
            $this->AddPage();
        }
    }

    function NbLines($w, $txt)
    {
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0)
            $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', (string) $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n")
            $nb--;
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
            if ($c == ' ')
                $sep = $i;
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j)
                        $i++;
                } else
                    $i = $sep + 1;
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

    function Row($data)
    {
        $nb = 0;
        for ($i = 0; $i < count($data); $i++) {
            $cellData = $data[$i] ?? '';

            if (is_array($cellData) && isset($cellData['name'], $cellData['description'])) {
                // Merge both text parts for line height calculation
                $text = $cellData['name'] . "\n" . $cellData['description'];
            } else {
                $text = $cellData;
            }

            // Clean whitespace/newlines
            $text = preg_replace('/\n(\s+)?/', "\n", $text);

            $data[$i] = $cellData; // keep original structure
            $nb = max($nb, $this->NbLines($this->widths[$i], $text));
        }

        $h = 5 * $nb;
        $this->CheckPageBreak($h);

        for ($i = 0; $i < count($data); $i++) {
            $w = $this->widths[$i];
            $a = isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';

            $x = $this->GetX();
            $y = $this->GetY();

            if (is_array($data[$i]) && isset($data[$i]['name'], $data[$i]['description'])) {
                // Product Name (bold)
                $this->SetFont('Arial', 'B', 8);
                $this->MultiCell($w, 5, $data[$i]['name'], 0, 'L');
                $this->SetX($x);

                // Product Description (normal)
                $this->SetFont('Arial', '', 8);
                $this->MultiCell($w, 5, $data[$i]['description'], 0, 'L');

                // Move cursor to next cell (ensure we jump down past the description)
                // Actually staging just sets to next cell X,Y. The Y should be top of row.
                // But wait, if description is long, we need to be careful.
                // Staging code: $this->SetXY($x + $w, $y + 2); 
                // Wait, staging code at 534: $this->SetXY($x + $w, $y + 2);
                // This seems to imply it moves to the right for the next column, but slightly down?
                // Actually, if we look at loop: the Y is saved at start of loop $y = $this->GetY().
                // So for next column i+1, we want back to top Y.

                $this->SetXY($x + $w, $y);
            } else {
                // Normal cell - Round float values to nearest integer
                $displayValue = $data[$i];
                if (is_float($displayValue) || (is_numeric($displayValue) && strpos($displayValue, '.') !== false)) {
                    $displayValue = round((float) $displayValue);
                }

                $this->SetFont('Arial', '', 8);
                $this->MultiCell($w, 5, $displayValue, 0, $a);
                $this->SetXY($x + $w, $y);
            }
        }

        $this->Ln($h + 2); // Add a little breathing room after row
        $this->SetDrawColor(200, 200, 200); // Light grey line
        $this->SetLineWidth(0.5);
        $this->Line($this->lMargin - 5, $this->GetY(), $this->w - $this->rMargin, $this->GetY());
        $this->SetLineWidth(0.2); // Reset
    }
}
