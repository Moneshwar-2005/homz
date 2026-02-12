<?php

class PdfService extends FPDF
{
    private $fmt;
    private $project;
    private $estimate;
    private $items;
    private $complimentaries;
    private $docType = 'proposal';

    public function __construct()
    {
        parent::__construct('P', 'mm', 'A4');
        if (class_exists('NumberFormatter')) {
            $this->fmt = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
            $this->fmt->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);
        } else {
            $this->fmt = null;
        }
    }

    public function Header()
    {
        if ($this->docType === 'proposal') {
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
    }

    public function Footer()
    {
        if ($this->docType === 'proposal') {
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
    }

    public function generateProposalPdf($project, $estimate, $items, $complimentaries = [])
    {
        $this->docType = 'proposal';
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
            $rooms[$roomName]['actual'] += (float) $item['actual_price'];
            $rooms[$roomName]['offer'] += (float) $item['offer_price'];
        }

        $totalActual = 0;
        $totalOffer = 0;

        foreach ($rooms as $name => $vals) {
            $disc = ($vals['actual'] > 0) ? round((($vals['actual'] - $vals['offer']) / $vals['actual']) * 100) . '%' : '-';

            $this->Cell(80, 8, $name, 1, 0, 'L');
            $this->Cell(35, 8, $this->formatNumber($vals['actual']), 1, 0, 'R');
            $this->Cell(30, 8, $disc, 1, 0, 'C');
            $this->Cell(45, 8, $this->formatNumber($vals['offer']), 1, 1, 'R');

            $totalActual += $vals['actual'];
            $totalOffer += $vals['offer'];
        }

        // Totals
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(80, 8, 'Total Cost', 1, 0, 'L', true);
        $this->Cell(35, 8, $this->formatNumber($totalActual), 1, 0, 'R', true);
        $this->Cell(30, 8, '-', 1, 0, 'C', true);
        $this->Cell(45, 8, $this->formatNumber($totalOffer), 1, 1, 'R', true);

        // Additional Logic (GST etc)
        $gstPercent = $this->estimate['gst_percentage'] ?? 18;
        $gstAmount = $totalOffer * ($gstPercent / 100);
        $totalProjectCost = $totalOffer + $gstAmount;

        $this->Ln(5);
        $this->Cell(145, 8, 'GST @ ' . $gstPercent . '%', 0, 0, 'R');
        $this->Cell(45, 8, $this->formatNumber($gstAmount), 1, 1, 'R');

        $this->SetFillColor(230, 230, 230);
        $this->Cell(145, 10, 'Total Project Cost (Incl. GST)', 0, 0, 'R', true);
        $this->Cell(45, 10, $this->formatNumber($totalProjectCost), 1, 1, 'R', true);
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
        $this->docType = 'booking';
        $this->project = $project;
        $this->estimate = $estimate;
        $this->items = $items;
        $this->complimentaries = $complimentaries;

        // 1. Booking Form Page
        $this->AddPage();
        $this->drawPageBorder();
        $this->drawBookingFormLayout();

        // 2. Terms and Signature Page
        $this->AddPage();
        $this->drawPageBorder();
        $this->drawTermsAndSignature();

        // 3. Project Summary Page (Annexure)
        $this->AddPage();
        $this->drawPageBorder();
        $this->drawSummaryTable();
        if (!empty($this->complimentaries)) {
            $this->drawComplimentaries();
        }

        return $this->Output('S');
    }

    private function drawPageBorder()
    {
        $this->SetLineWidth(0.5);
        $this->Rect(5, 5, 200, 287);
    }

    private function drawBookingFormLayout()
    {
        // Logo - Centered
        $logoPath = __DIR__ . '/../../../public/assets/img/logo/hzi.png';
        if (file_exists($logoPath)) {
            $this->Image($logoPath, 85, 10, 40);
        }
        $this->Ln(20);

        // 1. Header Title
        $this->SetFillColor(255, 255, 0); // Yellow highlight
        $this->SetFont('Arial', 'B', 10);
        $title = "CLIENT BOOKING FORM - PREMIUM";
        $w = $this->GetStringWidth($title) + 10;
        $this->SetX((210 - $w) / 2);
        $this->Cell($w, 7, $title, 0, 1, 'C', true);

        $this->SetFont('Arial', '', 10);
        $bDate = ($this->project['booking_date'] && $this->project['booking_date'] !== '0000-00-00')
            ? date('d-m-Y', strtotime($this->project['booking_date']))
            : date('d-m-Y');
        $this->Cell(0, 8, 'Date: ' . $bDate, 0, 1, 'R');
        $this->Ln(2);

        // 2. Client Info Section
        $lineHeight = 7;

        $fields = [
            'LEAD ID' => $this->project['id'],
            'FULL NAME' => strtoupper($this->project['name']),
            'EMAIL_ID' => $this->project['email'],
            'PAN NUMBER' => strtoupper($this->project['pan_number'] ?? ''),
        ];

        foreach ($fields as $label => $val) {
            $this->Cell(40, $lineHeight, $label, 0, 0);
            $this->Cell(5, $lineHeight, ':', 0, 0);
            $this->Cell(0, $lineHeight, $val, 'B', 1);
            $this->Ln(1.5);
        }

        // Double fields line
        $this->Cell(40, $lineHeight, 'CONTACT NO', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(50, $lineHeight, $this->project['contact_no'], 'B', 0);
        $this->Cell(40, $lineHeight, '  ALTERNATE NO :', 0, 0);
        $this->Cell(0, $lineHeight, $this->project['alternate_no'] ?? '', 'B', 1);
        $this->Ln(1.5);

        $this->Cell(40, $lineHeight, 'PRESENT ADDRESS', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, $this->project['present_address'] ?? '', 'B', 1);
        $this->Ln(1.5);

        $this->Cell(40, $lineHeight, 'BRANCH', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, $this->project['branch_name'] ?? 'MAIN', 'B', 1);
        $this->Ln(5);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Ln(5);

        // 3. Project Details Header
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 8, 'PROJECT DETAILS', 0, 1, 'C');
        $this->SetFont('Arial', '', 9);

        // Project Fields
        $this->Cell(40, $lineHeight, 'PROJECT TYPE', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, strtoupper($this->project['project_type'] ?? ''), 'B', 1);
        $this->Ln(1.5);

        $this->Cell(40, $lineHeight, 'PROJECT NAME', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, strtoupper($this->project['project_name'] ?? ''), 'B', 1);
        $this->Ln(1.5);

        // BHK/Flat double
        $this->Cell(40, $lineHeight, 'FLAT NO', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(50, $lineHeight, strtoupper($this->project['flat_no'] ?? ''), 'B', 0);
        $this->Cell(15, $lineHeight, '  BHK :', 0, 0);
        $this->Cell(0, $lineHeight, strtoupper($this->project['bhk_type'] ?? ''), 'B', 1);
        $this->Ln(1.5);

        // Calculate Project Cost
        $totalActual = 0;
        foreach ($this->items as $item)
            $totalActual += (float) $item['offer_price'];
        $gstAmount = $totalActual * (($this->estimate['gst_percentage'] ?? 18) / 100);
        $totalCost = $totalActual + $gstAmount;

        $this->Cell(40, $lineHeight, 'PROJECT VALUE', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, $this->formatNumber($totalCost), 'B', 1);
        $this->Ln(1.5);

        $this->Cell(40, $lineHeight, 'PROJECT ADDRESS', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, $this->project['project_address'] ?? '', 'B', 1);
        $this->Ln(5);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Ln(5);

        // 4. Payment/Booking Section
        $this->Cell(40, $lineHeight, 'PAYMENT MODE', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(50, $lineHeight, 'ONLINE', 'B', 0);
        $this->Cell(40, $lineHeight, '  If Cheque, Cheque No :', 0, 0);
        $this->Cell(0, $lineHeight, '-', 'B', 1);
        $this->Ln(1.5);

        $this->Cell(40, $lineHeight, 'BOOKING AMOUNT', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(50, $lineHeight, '10,000', 'B', 0);
        $this->Cell(40, $lineHeight, '  BOOKING VALUE :', 0, 0);
        $this->Cell(0, $lineHeight, $this->formatNumber($totalCost), 'B', 1);
        $this->Ln(1.5);

        $this->Cell(40, $lineHeight, 'RELATIONSHIP MANAGER', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, strtoupper($this->project['rm_name'] ?? 'NOT ASSIGNED'), 'B', 1);
        $this->Ln(1.5);

        $this->Cell(40, $lineHeight, 'OFFERS IF ANY', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, '-', 'B', 1);
        $this->Ln(1.5);

        $this->Cell(40, $lineHeight, 'LEAD SOURCE', 0, 0);
        $this->Cell(5, $lineHeight, ':', 0, 0);
        $this->Cell(0, $lineHeight, strtoupper($this->project['lead_source'] ?? 'ADS/REFERENCE'), 'B', 1);
        $this->Ln(10);

        // Footer Statement
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 8, 'I have read and understood below mentioned terms and conditions', 0, 1, 'L');
    }

    private function drawTermsAndSignature()
    {
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 10, 'General Terms & Conditions', 0, 1, 'L');
        $this->Ln(2);

        $this->SetFont('Arial', '', 9);
        $terms = [
            "1. The booking amount of Rs. 10,000/- is non-refundable but can be adjusted in the final project value.",
            "2. All prices mentioned in the estimate are valid for 15 days from the date of proposal.",
            "3. Project execution will begin only after receipt of 50% of the total project value.",
            "4. Design changes requested after the initiation of execution may affect the project timeline and cost.",
            "5. GST will be applicable on all project services as per government norms.",
            "6. Homzinterio is not responsible for any delays caused by third-party vendors or external factors beyond our control.",
            "7. The client is responsible for providing necessary site access and permissions during the project phase.",
            "8. Any disputes arising out of this agreement shall be subject to the jurisdiction of the courts in [Registered City]."
        ];

        foreach ($terms as $term) {
            $this->MultiCell(0, 6, $term);
            $this->Ln(1);
        }

        $this->Ln(15);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 8, 'CUSTOMER SIGNATURE:', 0, 1, 'L');

        $sigPath = $this->project['client_signature_path'] ?? null;
        if ($sigPath && file_exists(__DIR__ . '/../../../' . $sigPath)) {
            $this->Image(__DIR__ . '/../../../' . $sigPath, $this->GetX(), $this->GetY(), 50);
            $this->Ln(25);
        } else {
            $this->Ln(15);
            $this->Cell(0, 8, '________________________', 0, 1);
            $this->SetFont('Arial', 'I', 8);
            $this->Cell(0, 5, '(Digitally Signed)', 0, 1);
        }

        $this->Ln(10);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 8, 'For Homzinterio Design Pvt Ltd', 0, 1, 'R');
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 6, 'Authorized Signatory', 0, 1, 'R');
    }

    private function formatNumber($value)
    {
        if ($this->fmt) {
            return $this->fmt->format($value);
        }
        return number_format((float) $value, 0, '.', ',');
    }
}
