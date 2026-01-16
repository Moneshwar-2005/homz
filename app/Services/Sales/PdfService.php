<?php

class PdfService extends FPDF
{
    private $fmt;
    private $project;
    private $estimate;
    private $items;
    private $complimentaries;

    public function __construct()
    {
        parent::__construct('P', 'mm', 'A4');
        $this->fmt = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
        $this->fmt->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);
    }

    public function Header()
    {
        // Logo
        $logoPath = __DIR__ . '/../../../public/assets/img/logo/hzi.png';
        if (file_exists($logoPath)) {
            $this->Image($logoPath, 150, 5, 40);
        }

        $this->SetDrawColor(251, 173, 24);
        $this->SetLineWidth(0.25);
        $this->Line(10, 20, 200, 20);
        $this->Ln(13);
    }

    public function Footer()
    {
        $this->SetY(-15);
        $this->SetDrawColor(251, 173, 24);
        $this->SetLineWidth(0.25);
        $this->Line(10, $this->GetY(), 200, $this->GetY());

        $this->SetY(-12);
        $this->SetFont('Arial', 'I', 10);
        $this->SetTextColor(0, 0, 0);
        $this->SetX(($this->w - 50) / 2);
        $this->Write(10, 'www.homzinterio.in', 'https://www.homzinterio.in');
    }

    public function generateProposalPdf($project, $estimate, $items, $complimentaries = [])
    {
        $this->project = $project;
        $this->estimate = $estimate;
        $this->items = $items;
        $this->complimentaries = $complimentaries;

        $this->AddPage();
        $this->drawTitlePage();

        $this->AddPage();
        $this->drawSummaryTable();

        if (!empty($this->complimentaries)) {
            $this->drawComplimentaries();
        }

        // Return the binary content
        return $this->Output('S');
    }

    private function drawTitlePage()
    {
        $this->SetFont('Arial', 'B', 16);
        $this->Ln(10);

        $this->SetFillColor(251, 173, 24);
        $this->SetTextColor(0, 0, 0);
        $title = 'Home Interior Proposal';
        $w = $this->GetStringWidth($title) + 10;
        $this->SetX((210 - $w) / 2);
        $this->Cell($w, 12, $title, 0, 1, 'C', true);

        $this->Ln(10);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 7, 'Dear ' . ($this->project['name'] ?? 'Customer'), 0, 1, 'L');
        $this->Ln(5);

        $this->SetFont('Arial', '', 11);
        $text = "At Homzinterio, we believe that your home should be the reverberation of your dreams and inspiration. With over 9+ years of experience, we have dedicated ourselves to transform more than 3000+ home interior designs and have satisfied customers. We are committed to crafting spaces that are not only aesthetically pleasing but also an abode of coziness, practicality, efficiently functional and exclusively yours.";
        $this->MultiCell(0, 6, $text);

        $this->Ln(10);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 7, 'Project Reference: ' . ($this->project['project_name'] ?? 'N/A'), 0, 1, 'L');
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 7, 'Proposal Date: ' . date('d-M-Y'), 0, 1, 'L');
    }

    private function drawSummaryTable()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'Project Summary', 0, 1, 'C');
        $this->Ln(5);

        // Header
        $this->SetFillColor(251, 173, 24);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(80, 10, 'ROOM / AREA', 1, 0, 'C', true);
        $this->Cell(35, 10, 'PRICE (Rs)', 1, 0, 'C', true);
        $this->Cell(30, 10, 'DISCOUNT', 1, 0, 'C', true);
        $this->Cell(45, 10, 'FINAL PRICE (Rs)', 1, 1, 'C', true);

        $this->SetFont('Arial', '', 10);

        // Group items by room
        $rooms = [];
        foreach ($this->items as $item) {
            $roomName = $item['room_name'] ?: 'General';
            if (!isset($rooms[$roomName])) {
                $rooms[$roomName] = ['actual' => 0, 'offer' => 0];
            }
            $rooms[$roomName]['actual'] += (float)$item['actual_price'];
            $rooms[$roomName]['offer'] += (float)$item['offer_price'];
        }

        $totalActual = 0;
        $totalOffer = 0;

        foreach ($rooms as $name => $vals) {
            $disc = ($vals['actual'] > 0) ? round((($vals['actual'] - $vals['offer']) / $vals['actual']) * 100) . '%' : '-';

            $this->Cell(80, 8, $name, 1, 0, 'L');
            $this->Cell(35, 8, $this->fmt->format($vals['actual']), 1, 0, 'R');
            $this->Cell(30, 8, $disc, 1, 0, 'C');
            $this->Cell(45, 8, $this->fmt->format($vals['offer']), 1, 1, 'R');

            $totalActual += $vals['actual'];
            $totalOffer += $vals['offer'];
        }

        // Totals
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(80, 8, 'Total Cost', 1, 0, 'L', true);
        $this->Cell(35, 8, $this->fmt->format($totalActual), 1, 0, 'R', true);
        $this->Cell(30, 8, '-', 1, 0, 'C', true);
        $this->Cell(45, 8, $this->fmt->format($totalOffer), 1, 1, 'R', true);

        // Additional Logic (GST etc)
        $gstPercent = $this->estimate['gst_percentage'] ?? 18;
        $gstAmount = $totalOffer * ($gstPercent / 100);
        $totalProjectCost = $totalOffer + $gstAmount;

        $this->Ln(5);
        $this->Cell(145, 8, 'GST @ ' . $gstPercent . '%', 0, 0, 'R');
        $this->Cell(45, 8, $this->fmt->format($gstAmount), 1, 1, 'R');

        $this->SetFillColor(230, 230, 230);
        $this->Cell(145, 10, 'Total Project Cost (Incl. GST)', 0, 0, 'R', true);
        $this->Cell(45, 10, $this->fmt->format($totalProjectCost), 1, 1, 'R', true);
    }

    private function drawComplimentaries()
    {
        $this->Ln(10);
        $this->SetFont('Arial', 'B', 12);
        $this->SetFillColor(251, 173, 24);
        $this->Cell(0, 10, 'Complimentaries / Inclusions', 0, 1, 'L', true);
        $this->Ln(2);

        $this->SetFont('Arial', '', 10);
        foreach ($this->complimentaries as $comp) {
            $this->Cell(5);
            $this->Cell(0, 7, chr(149) . ' ' . ($comp['name'] ?? $comp), 0, 1, 'L');
        }
    }

    public function generateBookingFormPdf($project, $estimate, $items, $complimentaries = [])
    {
        $this->project = $project;
        $this->estimate = $estimate;
        $this->items = $items;
        $this->complimentaries = $complimentaries;

        $this->AddPage();
        $this->drawTitlePage();

        $this->AddPage();
        $this->drawSummaryTable();

        if (!empty($this->complimentaries)) {
            $this->drawComplimentaries();
        }

        // Add Signature and Details Page
        $this->AddPage();
        $this->drawSignoffDetails();

        return $this->Output('S');
    }

    private function drawSignoffDetails()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'Booking Confirmation & Terms', 0, 1, 'C');
        $this->Ln(5);

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(40, 8, 'PAN Number:', 0, 0);
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 8, strtoupper($this->project['pan_number'] ?? 'N/A'), 0, 1);

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(40, 8, 'GST Number:', 0, 0);
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 8, strtoupper($this->project['gst_number'] ?? 'N/A'), 0, 1);

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(40, 8, 'Sign-off Date:', 0, 0);
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 8, ($this->project['signoff_date'] && $this->project['signoff_date'] !== '0000-00-00') ? date('d-M-Y', strtotime($this->project['signoff_date'])) : date('d-M-Y'), 0, 1);

        $this->Ln(15);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'Customer Signature:', 0, 1);

        $sigPath = $this->project['client_signature_path'] ?? null;
        if ($sigPath && file_exists(__DIR__ . '/../../../' . $sigPath)) {
            $this->Image(__DIR__ . '/../../../' . $sigPath, $this->GetX(), $this->GetY(), 60);
        } else {
            $this->SetFont('Arial', 'I', 10);
            $this->Cell(0, 10, '(Digitally Signed)', 0, 1);
        }

        $this->Ln(40);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 8, 'For Homzinterio Design Pvt Ltd', 0, 1, 'R');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'Authorized Signatory', 0, 1, 'R');
    }
}
