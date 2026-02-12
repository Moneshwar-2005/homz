<?php

require_once __DIR__ . '/EstimatePdfGenerator.php';

class EstimatePdfService
{
    private EstimateRepository $repo;
    private EmployeeRepository $empRepo;

    public function __construct(EstimateRepository $repo, EmployeeRepository $empRepo)
    {
        $this->repo = $repo;
        $this->empRepo = $empRepo;
    }

    public function generatePdf($estimateToken)
    {
        // 1. Fetch Data
        $estimate = $this->repo->getEstimateByToken($estimateToken);
        if (!$estimate) {
            throw new \Exception("Estimate not found");
        }

        $estimateId = $estimate['id'];
        $customerId = $estimate['customer_id'];

        $items = $this->repo->getEstimateItems($estimateId);
        // Complimentaries by customer ID (Project ID)
        $projectComplimentaries = $this->repo->getProjectComplimentaries($customerId);

        // Fetch full employee details for RM
        $rm = null;
        if (!empty($estimate['relationship_manager'])) {
            $rm = $this->empRepo->findByEmployeeId($estimate['relationship_manager']);
        }

        // Group items logic
        $groupedData = $this->groupItems($items);
        $groupedFloors = $groupedData['floors'];
        $otherCharges = $groupedData['other_charges'];
        $globalHardware = $groupedData['hardware_total'];
        $globalServices = $groupedData['services_total'];

        // Calculate Totals
        // $grandTotal = $totals['total_project_cost'];
        $totals = $this->calculateTotals($items, $estimate);

        // 2. Initialize PDF
        $pdf = new EstimatePdfGenerator();
        $pdf->assetsPath = __DIR__ . '/../../../public/assets';
        $pdf->bgCoverImage = $pdf->assetsPath . '/img/pdf_bg.jpg';
        // Staging sets margins 15,15,15
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);

        // 3. Cover Page
        $pdf->AddPage();
        if (file_exists($pdf->bgCoverImage)) {
            $pdf->Image($pdf->bgCoverImage, 0, 0, $pdf->GetPageWidth(), $pdf->GetPageHeight());
        }

        // 4. Intro Page ("Why Homzinterio")
        $this->addIntroPage($pdf, $estimate);

        // 5. Summary Page
        $this->addSummaryPage($pdf, $estimate, $groupedFloors, $globalHardware, $globalServices, $rm, $totals);



        // 9. Payment Plan
        $this->addPaymentPlan($pdf, $estimate, $projectComplimentaries, $totals['total_offer']); // Pass total offer for split calc

        // 10. Detailed Tables (Rooms)
        $this->addDetailedTables($pdf, $estimate, $groupedFloors);

        // 11. Other Charges Detailed
        // Staging does `foreach ($data['other_charges'] as $charge)` at line 1473 (after detailed items).
        $this->addOtherChargesDetailed($pdf, $otherCharges);

        // 12. Terms & Conditions
        $this->addTermsPage($pdf, $estimate);

        // Output
        return $pdf->Output('S', 'Estimate_' . $estimate['id'] . '.pdf');
    }

    // ... Helper Methods ...

    private function groupItems($items)
    {
        $groupedFloors = [];
        $otherCharges = [
            'hardware' => ['room_name' => 'Hardware', 'products' => [], 'total_actual' => 0, 'total_offer' => 0],
            'services' => ['room_name' => 'Services', 'products' => [], 'total_actual' => 0, 'total_offer' => 0]
        ];

        $hardwareTotal = ['actual' => 0, 'offer' => 0];
        $servicesTotal = ['actual' => 0, 'offer' => 0];

        foreach ($items as $item) {
            $cat = strtolower($item['category'] ?? '');

            if ($cat === 'hardware') {
                $otherCharges['hardware']['products'][] = $item;
                $otherCharges['hardware']['total_actual'] += (float)$item['actual_price'];
                $otherCharges['hardware']['total_offer'] += (float)$item['offer_price'];
                $hardwareTotal['actual'] += (float)$item['actual_price'];
                $hardwareTotal['offer'] += (float)$item['offer_price'];
                continue;
            }
            if ($cat === 'services' || $cat === 'other services' || strpos($cat, 'service') !== false) {
                $otherCharges['services']['products'][] = $item;
                $otherCharges['services']['total_actual'] += (float)$item['actual_price'];
                $otherCharges['services']['total_offer'] += (float)$item['offer_price'];
                $servicesTotal['actual'] += (float)$item['actual_price'];
                $servicesTotal['offer'] += (float)$item['offer_price'];
                continue;
            }

            // Normal Grouping
            $floorId = $item['floor_id'] ?? 0;
            $floorName = $item['floor'] ?: 'Ground Floor';
            $roomId = $item['room_id'] ?? 0;
            $roomName = $item['room_name'] ?: 'General';

            if (!isset($groupedFloors[$floorId])) {
                $groupedFloors[$floorId] = ['floor_name' => $floorName, 'rooms' => []];
            }
            if (!isset($groupedFloors[$floorId]['rooms'][$roomId])) {
                $groupedFloors[$floorId]['rooms'][$roomId] = [
                    'room_name' => $roomName,
                    'products' => [],
                    'total_actual' => 0,
                    'total_offer' => 0
                ];
            }

            $groupedFloors[$floorId]['rooms'][$roomId]['products'][] = $item;
            $groupedFloors[$floorId]['rooms'][$roomId]['total_actual'] += (float)$item['actual_price'];
            $groupedFloors[$floorId]['rooms'][$roomId]['total_offer'] += (float)$item['offer_price'];
        }

        return [
            'floors' => $groupedFloors,
            'other_charges' => $otherCharges,
            'hardware_total' => $hardwareTotal,
            'services_total' => $servicesTotal
        ];
    }

    private function calculateTotals($items, $estimate)
    {
        $totalPrice = 0;
        $totalFinalPrice = 0;

        foreach ($items as $item) {
            if (($item['active_status'] ?? 'active') === 'inactive') continue;
            $totalPrice += (float)$item['actual_price'];
            $totalFinalPrice += (float)$item['offer_price'];
        }

        $addDisc = ($estimate['additional_discount'] ?? 0);
        $specialDisc = ($estimate['special_discount'] ?? 0);
        $festiveDisc = ($estimate['festive_discount'] ?? 0);
        $gstPercent = ($estimate['gst_percentage'] ?? 18);

        // Sequence matches view.php
        $afterAdd = $totalFinalPrice - ($totalFinalPrice * ($addDisc / 100));
        $afterAdditionalTotal = $afterAdd;

        $afterSpecial = $afterAdd - ($afterAdd * ($specialDisc / 100));
        $afterSpecialTotal = $afterSpecial;

        $finalCostBeforeGST = $afterSpecial - ($afterSpecial * ($festiveDisc / 100));

        $finalCost = $finalCostBeforeGST;
        $gstAmount = $finalCost * ($gstPercent / 100);
        $totalProjectCost = $finalCost + $gstAmount;

        // Calculations for individual discount amounts for display
        $addDiscAmount = $totalFinalPrice * ($addDisc / 100);
        $specialDiscAmount = $afterAdditionalTotal * ($specialDisc / 100);
        $festiveDiscAmount = $afterSpecialTotal * ($festiveDisc / 100);

        return [
            'total_actual' => $totalPrice,
            'total_offer' => $totalFinalPrice,
            'additional_discount_percent' => $addDisc,
            'additional_discount_amount' => $addDiscAmount,
            'special_discount_percent' => $specialDisc,
            'special_discount_amount' => $specialDiscAmount,
            'festive_discount_percent' => $festiveDisc,
            'festive_discount_amount' => $festiveDiscAmount,
            'final_cost' => $finalCost,
            'gst_percent' => $gstPercent,
            'gst_amount' => $gstAmount,
            'total_project_cost' => $totalProjectCost,
            'festive_discount_name' => $estimate['festive_discount_name'] ?? ''
        ];
    }

    private function addIntroPage($pdf, $estimate)
    {
        $pdf->customTitle = 'Why Homzinterio';
        $pdf->AddPage();
        $pdf->SetTextColor(0);

        $customerName = $estimate['customer_name'] ?? 'Information';
        $projectName = $estimate['project_name'] ?? '';

        $pdf->SetX(10);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 5, 'Dear ' . $customerName . ' - ' . $projectName, 0, 1, 'L');
        $pdf->Ln(2);

        $pdf->SetX(10);
        $pdf->Cell(0, 5, 'Greetings from Homzinterio!', 0, 1, 'L');
        $pdf->Ln(2);

        $pdf->SetX(10);
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(190, 5, "At Homzinterio, we believe that your home should be the resonance of your dreams and inspiration. With over 9+ years of experience, we have dedicated ourselves to transform more than 5091+ home interior designs and have satisfied happy clients. The cornerstone of our success is addressed to our 250+ dedicated staff, with whose unmatched knowledge, there is a touch of originality in each project. They enhance the value of every project with their skills, professionalism and strategic thinking. We are committed to crafting spaces that are not only aesthetically pleasing but also cozy, practical, efficiently functional and exclusively yours.");
        $pdf->Ln(10);

        // Icons
        $icons = [
            ['extensive.png', 'EXTENSIVE EXPERIENCE'],
            ['budget.png', 'VARIETY BUDGET'],
            ['45days.png', '45* DAYS DELIVERY'],
            ['10years.png', '10 YEARS WARRANTY'],
            ['resolution.png', 'TAILORED RESOULTIONS'],
            ['satisfaction.png', 'PROVEN SATISFACTION'],
            ['quality.png', 'UNWAVERING QUALITY'],
            ['team.png', 'EXPERT TEAM']
        ];

        $startY = $pdf->GetY();
        $iconSize = 30;
        $colWidth = 50;
        $rowHeight = 45;
        $pdf->SetFont('Arial', '', 8);

        $rowY = $startY;
        $startX = 35;
        for ($i = 0; $i < 3; $i++) {
            $x = $startX + ($i * $colWidth);
            $path = $pdf->assetsPath . '/icons/' . $icons[$i][0];
            if (file_exists($path)) $pdf->Image($path, $x, $rowY, $iconSize, $iconSize);
            $pdf->SetXY($x - 10, $rowY + $iconSize + 2);
            $pdf->MultiCell(50, 5, $icons[$i][1], 0, 'C');
        }

        $rowY += $rowHeight;
        for ($i = 3; $i < 6; $i++) {
            $x = $startX + (($i - 3) * $colWidth);
            $path = $pdf->assetsPath . '/icons/' . $icons[$i][0];
            if (file_exists($path)) $pdf->Image($path, $x, $rowY, $iconSize, $iconSize);
            $pdf->SetXY($x - 10, $rowY + $iconSize + 2);
            $pdf->MultiCell(50, 5, $icons[$i][1], 0, 'C');
        }

        $rowY += $rowHeight;
        $startX = 65;
        for ($i = 6; $i < 8; $i++) {
            $x = $startX + (($i - 6) * $colWidth);
            $path = $pdf->assetsPath . '/icons/' . $icons[$i][0];
            if (file_exists($path)) $pdf->Image($path, $x, $rowY, $iconSize, $iconSize);
            $pdf->SetXY($x - 10, $rowY + $iconSize + 2);
            $pdf->MultiCell(50, 5, $icons[$i][1], 0, 'C');
        }

        $pdf->SetXY(10, $rowY + $rowHeight - 6);
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(190, 5, "Choosing Homzinterio means partnering with a team devoted to excellence and trust. We bring forth the maximised quality of standards in design and craftsmanship execution with our uncompromised initiative to deliver the dream home on time. We can assure you that our team will deliver 100% support and coordination to meet your requirements. In case of any doubt, please feel free to contact us. Thank you and we look forward to working with you to build your dream home.\n\nTeam Homzinterio");
    }

    private function addSummaryPage($pdf, $estimate, $groupedFloors, $gh, $gs, $rm, $totals)
    {
        $pdf->customTitle = 'Summary';
        $pdf->AddPage();

        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, $estimate['customer_name'], 0, 1, 'C');

        $pdf->SetFont('Arial', '', 9);
        $proposalDate = date('d-M-Y');
        if (!empty($estimate['proposal_date'])) $proposalDate = date('d-M-Y', strtotime($estimate['proposal_date']));
        else if (!empty($estimate['created_at'])) $proposalDate = date('d-M-Y', strtotime($estimate['created_at']));

        $expiryDate = date('d-M-Y', strtotime('+7 days'));

        $rmName = $rm['full_name'] ?? 'N/A';
        $rmEmail = $rm['official_email'] ?? 'N/A';

        // Header Info Table style
        $pdf->Cell(40, 7, 'Proposal Date', 0, 0);
        $pdf->Cell(50, 7, ': ' . $proposalDate, 0, 0);
        $pdf->Cell(40, 7, 'Project Name', 0, 0);
        $pdf->Cell(50, 7, ': ' . $estimate['project_name'], 0, 1);

        $pdf->Cell(40, 7, 'Expiry Date', 0, 0);
        $pdf->Cell(50, 7, ': ' . $expiryDate, 0, 0);
        $pdf->Cell(40, 7, 'Relationship Manager', 0, 0);
        $pdf->Cell(50, 7, ': ' . $rmName, 0, 1);

        $pdf->Cell(40, 7, 'Project Reference No', 0, 0);
        $pdf->Cell(50, 7, ': ' . $estimate['id'], 0, 0);
        $pdf->Cell(40, 7, 'Relationship Manager Email', 0, 0);
        $pdf->Cell(50, 7, ': ' . $rmEmail, 0, 1);

        $pdf->Ln(5);

        // Summary Table
        $col1 = 90;
        $col2 = 35;
        $col3 = 30;
        $col4 = 35;
        $totalW = $col1 + $col2 + $col3 + $col4;
        $startX = (210 - $totalW) / 2;

        $pdf->SetFillColor(255, 165, 0);
        $pdf->SetDrawColor(255, 165, 0);
        $pdf->SetTextColor(0);
        $pdf->RoundedRect(9, $pdf->GetY(), 190, 10, 5, 'F');
        $pdf->SetXY(10, $pdf->GetY());
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell($col1, 10, 'SUMMARY BY ROOM', 0, 0, 'L');
        $pdf->Cell($col2, 10, 'PRICE (Rs)', 0, 0, 'L');
        $pdf->Cell($col3, 10, 'DISCOUNT', 0, 0, 'L');
        $pdf->Cell($col4, 10, 'FINAL PRICE (Rs)', 0, 1, 'L');
        $pdf->Ln(12);

        $fmt = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
        $fmt->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);

        foreach ($groupedFloors as $floor) {
            // Floor Header
            $y = $pdf->GetY();
            $pdf->SetFillColor(200, 200, 200);
            $pdf->SetDrawColor(200, 200, 200);
            $pdf->RoundedRect(9, $y, 190, 10, 5, 'F');
            $pdf->SetXY(10, $y);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetTextColor(0);
            $pdf->Cell(190, 10, strtoupper($floor['floor_name']), 0, 1, 'C');
            $pdf->Ln(2); // Slightly down for rooms? Staging doesn't seem to Ln here inside loop for rooms but after.

            // Rooms
            $pdf->SetFont('Arial', '', 9);
            foreach ($floor['rooms'] as $room) {
                $price = $room['total_actual'];
                $offer = $room['total_offer'];
                $discount = ($price > 0) ? round((($price - $offer) / $price) * 100) . '%' : '-';
                if ($discount === '0%') $discount = '-';

                $pdf->SetX($startX);
                $pdf->Cell($col1, 8, $room['room_name'], 0, 0, 'L');
                $pdf->Cell($col2, 8, $fmt->format($price), 0, 0, 'L');
                $pdf->Cell($col3, 8, $discount, 0, 0, 'L');
                $pdf->Cell($col4, 8, $fmt->format($offer), 0, 1, 'L');
            }
            $pdf->checkPageSpace(40);
        }

        // Other Charges in Summary
        if ($gh['actual'] > 0 || $gs['actual'] > 0) {
            $y = $pdf->GetY();
            $pdf->SetFillColor(200, 200, 200);
            $pdf->SetDrawColor(200, 200, 200);
            $pdf->RoundedRect(9, $y, 190, 10, 5, 'F');
            $pdf->SetXY(10, $y);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(190, 10, 'OTHER CHARGES', 0, 1, 'C');

            $pdf->SetFont('Arial', '', 9);
            // Services
            if ($gs['actual'] > 0) {
                $pdf->SetX($startX);
                $pdf->Cell($col1, 10, 'Other Services', 0, 0, 'L');
                $pdf->Cell($col2, 10, $fmt->format($gs['actual']), 0, 0, 'L');
                $pdf->Cell($col3, 10, '-', 0, 0, 'L');
                $pdf->Cell($col4, 10, $fmt->format($gs['offer']), 0, 1, 'L');
            }
            // Hardware
            if ($gh['actual'] > 0) {
                $pdf->SetX($startX);
                $pdf->Cell($col1, 10, 'Hardware', 0, 0, 'L');
                $pdf->Cell($col2, 10, $fmt->format($gh['actual']), 0, 0, 'L');
                $pdf->Cell($col3, 10, '-', 0, 0, 'L');
                $pdf->Cell($col4, 10, $fmt->format($gh['offer']), 0, 1, 'L');
            }
            $pdf->checkPageSpace(40);
        }

        $pdf->checkPageSpace(40);

        // Totals
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetX($startX);
        $pdf->Cell($col1, 10, 'Total Cost', 0, 0, 'L');
        $pdf->Cell($col2, 10, $fmt->format($totals['total_actual']), 0, 0, 'L');
        $pdf->Cell($col3, 10, '-', 0, 0, 'L');
        $pdf->Cell($col4, 10, $fmt->format($totals['total_offer']), 0, 1, 'L');

        if ($totals['additional_discount_percent'] > 0) {
            $pdf->SetX($startX);
            $pdf->Cell($col1, 10, 'Additional Discount (' . $totals['additional_discount_percent'] . '%)', 0, 0, 'L');
            $pdf->Cell($col2, 10, '', 0, 0, 'L');
            $pdf->Cell($col3, 10, '', 0, 0, 'L');
            $pdf->Cell($col4, 10, "(" . $fmt->format($totals['additional_discount_amount']) . ")", 0, 1, 'L');
        }
        $pdf->checkPageSpace(40);

        if ($totals['special_discount_percent'] > 0) {
            $pdf->SetX($startX);
            $pdf->Cell($col1, 10, 'Special Discount (' . $totals['special_discount_percent'] . '%)', 0, 0, 'L');
            $pdf->Cell($col2, 10, '', 0, 0, 'L');
            $pdf->Cell($col3, 10, '', 0, 0, 'L');
            $pdf->Cell($col4, 10, "(" . $fmt->format($totals['special_discount_amount']) . ")", 0, 1, 'L');
        }
        $pdf->checkPageSpace(40);

        if ($totals['festive_discount_percent'] > 0) {
            $pdf->SetX($startX);
            $pdf->Cell($col1, 10, $totals['festive_discount_name'] . ' (' . $totals['festive_discount_percent'] . '%)', 0, 0, 'L');
            $pdf->Cell($col2, 10, '', 0, 0, 'L');
            $pdf->Cell($col3, 10, '', 0, 0, 'L');
            $pdf->Cell($col4, 10, "(" . $fmt->format($totals['festive_discount_amount']) . ")", 0, 1, 'L');
        }
        $pdf->checkPageSpace(40);

        $pdf->SetX($startX);
        $pdf->Cell($col1, 10, 'Final Cost', 0, 0, 'L');
        $pdf->Cell($col2, 10, '', 0, 0, 'L');
        $pdf->Cell($col3, 10, '', 0, 0, 'L');
        $pdf->Cell($col4, 10, $fmt->format($totals['final_cost']), 0, 1, 'L');
        $pdf->checkPageSpace(40);

        $pdf->SetX($startX);
        $pdf->Cell($col1, 10, 'GST @ ' . $totals['gst_percent'] . '%', 0, 0, 'L');
        $pdf->Cell($col2, 10, '', 0, 0, 'L');
        $pdf->Cell($col3, 10, '', 0, 0, 'L');
        $pdf->Cell($col4, 10, $fmt->format($totals['gst_amount']), 0, 1, 'L');
        $pdf->checkPageSpace(40);

        // Grand Total Box
        $y = $pdf->GetY();
        $pdf->SetFillColor(255, 165, 0);
        $pdf->SetDrawColor(255, 165, 0);
        $pdf->SetTextColor(0);
        $pdf->RoundedRect(9, $y, 190, 10, 5, 'F');
        $pdf->SetXY(10, $y);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell($col1, 10, 'TOTAL PROJECT COST', 0, 0, 'L');
        $pdf->Cell($col2, 10, $fmt->format($totals['total_actual'] + $totals['gst_amount']), 0, 0, 'L'); // Approx
        $pdf->Cell($col3, 10, '-', 0, 0, 'L');
        $pdf->Cell($col4, 10, $fmt->format($totals['total_project_cost']), 0, 1, 'L');
        $pdf->Ln(12);
    }

    private function addPaymentPlan($pdf, $estimate, $complimentaries, $projectOfferPrice)
    {
        $pdf->customTitle = 'Payment Plan';
        $pdf->AddPage();
        $pdf->Ln(12);

        // Complimentaries
        if (!empty($complimentaries)) {
            // Logic to de-duplicate as in staging
            $combined = [];
            $compList = $this->repo->getComplimentaries();
            $compMap = [];
            foreach ($compList as $c) $compMap[$c['id']] = $c['name'];

            foreach ($complimentaries as $cid) {
                if (isset($compMap[$cid])) {
                    $name = $compMap[$cid];
                    $combined[$name] = ($combined[$name] ?? 0) + 1;
                }
            }

            $displayLines = [];
            foreach ($combined as $name => $count) {
                $displayLines[] = ($count > 1 ? "$count $name" : $name);
            }

            if (!empty($displayLines)) {
                $y = $pdf->GetY();
                $pdf->SetFillColor(255, 165, 0);
                $pdf->SetDrawColor(255, 165, 0);
                $pdf->SetTextColor(0);
                $pdf->RoundedRect(9, $y, 190, 10, 5, 'F');
                $pdf->SetXY(10, $y);
                $pdf->SetFont('Arial', 'B', 12);
                $pdf->Cell(160, 10, 'COMPLIMENTARIES', 0, 0, 'C');
                $pdf->Ln(12);

                $pdf->SetFont('Arial', '', 10);
                foreach ($displayLines as $line) {
                    $pdf->Cell(160, 10, $line, 0, 1, 'L');
                }
                $pdf->Ln(12);
            }
        }

        // Payment Plan Calculation
        $bookingAmount = 25000;
        if ($projectOfferPrice >= 2000000) $bookingAmount = 100000;
        elseif ($projectOfferPrice >= 1500000) $bookingAmount = 50000;

        // Override if estimate has explicit booking amount? Staging logic uses offer price.

        $offer_10 = $projectOfferPrice * 0.10;
        $offer_10_2 = $offer_10 - $bookingAmount;
        $offer_25 = $projectOfferPrice * 0.25;
        $offer_40 = $projectOfferPrice * 0.40;

        $y = $pdf->GetY();
        $pdf->SetFillColor(255, 165, 0);
        $pdf->SetDrawColor(255, 165, 0);
        $pdf->SetTextColor(0);
        $pdf->RoundedRect(9, $y, 190, 10, 5, 'F');
        $pdf->SetXY(10, $y);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'PAYMENT PLAN', 0, 1, 'C');

        $pdf->Ln(12);
        $col1 = 100;
        $col2 = 50;
        $col3 = 40;
        $pdf->Cell($col1, 10, 'STAGES', 0, 0, 'L');
        $pdf->Cell($col2, 10, 'SPLIT', 0, 0, 'L');
        $pdf->Cell($col3, 10, 'AMOUNT', 0, 1, 'L');
        $pdf->Ln(2);

        $bg = [240, 237, 237];
        $pdf->SetFillColor($bg[0], $bg[1], $bg[2]);
        $pdf->SetFont('Arial', '', 10);

        $fmt = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
        $fmt->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);

        $stages = [
            ['Stage-1 Booking', '', $bookingAmount],
            ['Stage-2 Post 1st Design Presentation', '10%', $offer_10_2],
            ['Stage-3 On Finalising 3D Model', '25%', $offer_25],
            ['Stage-4 On Contract Signature/Approval', '25%', $offer_25],
            ['Stage-5 Post Dispatch of Materials', '40%', $offer_40]
        ];

        foreach ($stages as $s) {
            $pdf->Cell($col1, 10, $s[0], 0, 0, 'L');
            $pdf->Cell($col2, 10, $s[1], 0, 0, 'L');
            $pdf->Cell($col3, 10, $fmt->format($s[2]), 0, 1, 'L');
            $pdf->Ln(2);
        }

        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell($col1, 10, 'Total', 0, 0, 'L');
        $pdf->Cell($col2, 10, '100%', 0, 0, 'L');
        $pdf->Cell($col3, 10, $fmt->format($projectOfferPrice), 0, 1, 'L');
        $pdf->Ln(10);

        // Notes
        $pdf->SetFont('Arial', 'I', 10);
        $pdf->Cell(0, 5, '***Floor Covering, Deep Cleaning & Electrical Labour will be extra and will be confirmed post 2D finalisation. ');
        $pdf->Ln(5);
        $pdf->Cell(0, 5, "*** One coat of paint is mandatory upon the completion of Homzinterio's execution.");
        $pdf->SetFont('Arial', '', 10);
    }

    private function addDetailedTables($pdf, $estimate, $groupedFloors)
    {
        $pdf->customTitle = 'Estimate';

        foreach ($groupedFloors as $floor) {
            foreach ($floor['rooms'] as $room) {
                $pdf->AddPage();
                $pdf->Ln(6);
                $pdf->SetAutoPageBreak(true, 30);

                // Room Heading
                $pdf->SetFont('Arial', 'B', 10);
                $floorName = strtoupper($floor['floor_name']);
                $pdf->Cell(0, 5, $floorName, 0, 1, 'C');

                if (!empty($room['room_name'])) {
                    $pdf->SetFont('Arial', '', 8);
                    $pdf->Cell(0, 5, '(' . strtoupper($room['room_name']) . ')', 0, 1, 'C');
                }
                $pdf->Ln(2);

                $this->printItemsTable($pdf, $room['products'], $room['room_name']);
            }
        }
    }

    private function addOtherChargesDetailed($pdf, $otherCharges)
    {
        foreach ($otherCharges as $charge) {
            if (empty($charge['products'])) continue;

            $pdf->AddPage();
            $pdf->Ln(6);
            $pdf->SetAutoPageBreak(true, 30);

            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(0, 10, strtoupper($charge['room_name']), 0, 1, 'C');
            $pdf->Ln(2);

            $this->printItemsTable($pdf, $charge['products'], $charge['room_name']);
        }
    }

    private function printItemsTable($pdf, $products, $roomName)
    {
        // Table Headers
        $y = $pdf->GetY();
        $pdf->SetFillColor(255, 165, 0);
        $pdf->SetDrawColor(255, 165, 0);
        $pdf->RoundedRect(9, $y, 190, 10, 5, 'F');
        $pdf->SetXY(10, $y);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetTextColor(0);

        $pdf->Cell(80, 10, 'Product', 0, 0, 'L');
        $pdf->Cell(10, 10, 'Finish', 0, 0, 'L');
        $pdf->Cell(15, 10, 'Rate', 0, 0, 'L');
        $pdf->Cell(15, 10, 'Discount', 0, 0, 'L');
        $pdf->Cell(20, 10, 'Rate Per Sqft', 0, 0, 'L');
        $pdf->Cell(12, 10, 'Area', 0, 0, 'L');
        $pdf->Cell(18, 10, 'Price', 0, 0, 'L');
        $pdf->Cell(16, 10, 'Offer Price', 0, 1, 'L');
        $pdf->Ln(12);

        $pdf->SetFont('Arial', '', 8);
        $totalOffer = 0;
        $totalActual = 0;

        foreach ($products as $p) {
            // Clean up
            $product_name = isset($p['product_name']) ? preg_replace('/\s+/', ' ', trim($p['product_name'])) : '-';
            $product_description = isset($p['product_description']) ? preg_replace('/\s+/', ' ', trim($p['product_description'])) : '-';

            $areaRaw = $p['area'] ?? '-';
            if ($areaRaw !== '-' && is_numeric($areaRaw)) {
                $areaRaw = (floor($areaRaw) == $areaRaw) ? (int) $areaRaw : (float) $areaRaw;
            }
            $areaText = (strtolower($roomName) === 'hardware') ? $areaRaw : ($areaRaw === '-' ? '-' : $areaRaw . ' Sqft');

            $row = [
                ['name' => $product_name, 'description' => $product_description],
                $p['finish'] ?? '-',
                $p['rate'] ?? '-',
                (!empty($p['discount']) && $p['discount'] != 0) ? $p['discount'] . '%' : '-',
                $p['discounted_rate'] ?? '-',
                $areaText,
                $p['actual_price'],
                $p['offer_price']
            ];

            $pdf->SetWidths([80, 10, 15, 15, 20, 12, 18, 16]);
            $pdf->SetAligns(['L', 'L', 'L', 'L', 'L', 'L', 'L', 'L']);
            $pdf->Row($row);

            $totalOffer += (float)($p['offer_price'] ?? 0);
            $totalActual += (float)($p['actual_price'] ?? 0);
        }

        if ($pdf->GetY() + 20 > $pdf->GetPageHeight() - 15) {
            $pdf->AddPage();
        }
        $pdf->DrawPageTotalBox($totalOffer, $totalActual);
    }

    private function addTermsPage($pdf, $estimate)
    {
        $pdf->customTitle = 'Terms and Conditions';
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 5, 'PRICE PROMISE', 0, 1, 'C');
        $pdf->Ln(2);

        $pdf->SetX(10);
        $pdf->SetFont('Arial', '', 9);
        $pdf->MultiCell(0, 5, 'Homzinterio guarantees the prices in this proposal for a period of one week. Prices may vary when booked beyond this date. Quoted prices are applicable for this proposal only; any modifications may result in the change of prices.');
        $pdf->Ln(5);
        $pdf->Ln(15);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'TERMS AND CONDITIONS', 0, 1, 'L');
        $pdf->Ln(5);

        $terms = [
            "1. Validity: This estimate is valid for 15 days from the date of issue.",
            "2. Changes: Any changes in ongoing scope or material selection may affect final pricing and timelines.",
            "3. Civil Work: Civil works, electrical, plumbing, and other non-furniture works are excluded unless specified.",
            "4. Timeline: The standard delivery timeline is 45 working days from the date of design sign-off and 50% payment.",
            "5. Warranty: We provide 10 years warranty on woodworking and hardware as per manufacturer's policy.",
            "6. Cancellation: Booking amount is non-refundable separately.",
            "7. Dispatch: Materials will be dispatched only after receiving 95% of the payment.",
            "8. Force Majeure: Delays caused by natural calamities or unforeseen circumstances are beyond our control."
        ];

        $pdf->SetFont('Arial', '', 10);
        foreach ($terms as $term) {
            $pdf->MultiCell(0, 6, $term, 0, 'L');
            $pdf->Ln(2);
        }

        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 10, 'For Homzinterio', 0, 1, 'R');

        // Bank Details
        $this->addBankDetails($pdf, $estimate);
    }


    private function addBankDetails($pdf, $estimate)
    {
        $cityId = (int)($estimate['city_id'] ?? 1);
        $assetsPath = $pdf->assetsPath;

        $qrImage = $assetsPath . '/icons/qrcode.png';
        $accountDetails = [];

        if ($cityId === 2) { // Hyderabad
            $qrImage = $assetsPath . '/icons/qrcode_hyd.png';
            $accountDetails = [
                ['A/C NAME', 'Select Home Interior Designers Pvt Ltd'],
                ['A/C NUMBER', '50200027687209'],
                ['IFSC CODE', 'HDFC0004032'],
                ['BANK', 'HDFC BANK'],
                ['BRANCH', 'Thubarahalli, Varthur Road']
            ];
        } else { // Generic / BLR (Default)
            $qrImage = $assetsPath . '/icons/qrcode.png';
            $accountDetails = [
                ['A/C NAME', 'Select Home Interior Designers Pvt Ltd'],
                ['A/C NUMBER', '50200020312975'],
                ['IFSC CODE', 'HDFC0004032'],
                ['BANK', 'HDFC BANK'],
                ['BRANCH', 'Thubarahalli, Varthur Road']
            ];
        }

        // Draw Bank Details
        $pdf->Ln(5);
        $y = $pdf->GetY();

        // Scan to Pay (QR Code)
        if (file_exists($qrImage)) {
            $pdf->Image($qrImage, 10, $y, 35, 35);
            $pdf->SetXY(10, $y + 36);
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(35, 5, 'Scan to Pay', 0, 0, 'C');
        }

        // Account Details Table
        $pdf->SetXY(60, $y);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 5, 'BANK ACCOUNT DETAILS', 0, 1, 'L');
        $pdf->Ln(2);

        $pdf->SetX(60);
        $pdf->SetFont('Arial', '', 10);
        foreach ($accountDetails as $row) {
            $pdf->SetX(60);
            $pdf->Cell(40, 6, $row[0], 0, 0, 'L');
            $pdf->Cell(5, 6, ':', 0, 0, 'C');
            $pdf->Cell(0, 6, $row[1], 0, 1, 'L');
        }

        $pdf->Ln(10);
    }
}
