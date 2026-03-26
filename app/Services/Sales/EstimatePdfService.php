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
        $customerId = $estimate['customer_id'] ?? $estimate['project_id'] ?? 0;

        $items = $this->repo->getEstimateItems($estimateId);
        // Complimentaries by customer ID (Project ID)
        $projectComplimentaries = $this->repo->getProjectComplimentaries($customerId);
        // Complimentaries by Estimate ID (Requested by User)
        $projectComplimentaryDetails = $this->repo->getEstimateComplimentaryDetails($estimate['id']);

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
        $totals = $this->calculateTotals($items, $estimate, $projectComplimentaryDetails);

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
        // 9. Payment Plan
        $this->addPaymentPlan($pdf, $estimate, $projectComplimentaryDetails, $totals['total_project_cost'], $totals); // Pass totals for tax breakdown

        // 10. Detailed Tables (Rooms)
        $this->addDetailedTables($pdf, $estimate, $groupedFloors);

        // 11. Other Charges Detailed
        // Staging does `foreach ($data['other_charges'] as $charge)` at line 1473 (after detailed items).
        $this->addOtherChargesDetailed($pdf, $otherCharges);

        // Complimentaries Table - Moved to Payment Plan page
        // $this->addComplimentariesTable($pdf, $projectComplimentaryDetails);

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
            $scope = $item['scope'] ?? 'normal';
            $isComp = (strtolower($item['category'] ?? '') === 'complimentary');

            if ($cat === 'hardware') {
                $otherCharges['hardware']['products'][] = $item;
                if ($scope !== 'removed' && $scope !== 'client' && !$isComp) {
                    $otherCharges['hardware']['total_actual'] += (float) $item['actual_price'];
                    $otherCharges['hardware']['total_offer'] += (float) $item['offer_price'];
                    $hardwareTotal['actual'] += (float) $item['actual_price'];
                    $hardwareTotal['offer'] += (float) $item['offer_price'];
                }
                continue;
            }
            if ($cat === 'services' || $cat === 'other services' || strpos($cat, 'service') !== false) {
                $otherCharges['services']['products'][] = $item;
                if ($scope !== 'removed' && $scope !== 'client' && !$isComp) {
                    $otherCharges['services']['total_actual'] += (float) $item['actual_price'];
                    $otherCharges['services']['total_offer'] += (float) $item['offer_price'];
                    $servicesTotal['actual'] += (float) $item['actual_price'];
                    $servicesTotal['offer'] += (float) $item['offer_price'];
                }
                continue;
            }

            // Normal Grouping - Group by room_name to combine duplicate room names
            $floorId = $item['floor_id'] ?? 0;
            $floorName = $item['floor'] ?: 'Ground Floor';
            $roomName = $item['room_name'] ?: 'General';

            if (!isset($groupedFloors[$floorId])) {
                $groupedFloors[$floorId] = ['floor_name' => $floorName, 'rooms' => []];
            }
            if (!isset($groupedFloors[$floorId]['rooms'][$roomName])) {
                $groupedFloors[$floorId]['rooms'][$roomName] = [
                    'room_name' => $roomName,
                    'products' => [],
                    'total_actual' => 0,
                    'total_offer' => 0
                ];
            }

            if ($scope === 'removed' || $scope === 'client' || $isComp) {
                // Don't add to totals, but keep in products list
            } else {
                $groupedFloors[$floorId]['rooms'][$roomName]['total_actual'] += (float) $item['actual_price'];
                $groupedFloors[$floorId]['rooms'][$roomName]['total_offer'] += (float) $item['offer_price'];
            }
            $groupedFloors[$floorId]['rooms'][$roomName]['products'][] = $item;
        }

        return [
            'floors' => $groupedFloors,
            'other_charges' => $otherCharges,
            'hardware_total' => $hardwareTotal,
            'services_total' => $servicesTotal
        ];
    }

    private function calculateTotals($items, $estimate, $projectComplimentariesDetails = [])
    {
        $totalPrice = 0;
        $totalFinalPrice = 0;

        foreach ($items as $item) {
            if (($item['active_status'] ?? 'active') === 'inactive')
                continue;

            $scope = $item['scope'] ?? 'normal';
            $isComp = (strtolower($item['category'] ?? '') === 'complimentary');

            if ($scope !== 'removed' && $scope !== 'client' && !$isComp) {
                $totalPrice += (float) $item['actual_price'];
                $totalFinalPrice += (float) $item['offer_price'];
            }
        }

        $addDisc = ($estimate['additional_discount'] ?? 0) + ($estimate['branch_additional_discount'] ?? 0) + ($estimate['rm_additional_discount'] ?? 0);
        $specialDisc = ($estimate['special_discount'] ?? 0);
        $festiveDisc = ($estimate['festive_discount'] ?? 0);
        $gstPercent = ($estimate['gst_percentage'] ?? 18);

        // Sequence matches view.php
        $afterAdd = $totalFinalPrice - ($totalFinalPrice * ($addDisc / 100));
        $afterAdditionalTotal = $afterAdd;

        $afterSpecial = $afterAdd - ($afterAdd * ($specialDisc / 100));
        $afterSpecialTotal = $afterSpecial;

        $finalCostBeforeGST = $afterSpecial - ($afterSpecial * ($festiveDisc / 100));

        // Cashback Deduction
        $totalCashback = 0;
        $cashbackDetails = [];
        foreach ($projectComplimentariesDetails as $comp) {
            if (!empty($comp['apply_cash_discount']) && !empty($comp['cash_discount'])) {
                $amount = (float) $comp['cash_discount'];
                $totalCashback += $amount;
                $cashbackDetails[] = [
                    'name' => $comp['name'] ?? 'Complimentary',
                    'amount' => $amount
                ];
            }
        }
        $finalCostBeforeGST -= $totalCashback;
        if ($finalCostBeforeGST < 0)
            $finalCostBeforeGST = 0;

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
            'festive_discount_name' => $estimate['festive_discount_name'] ?? '',
            'total_cashback' => $totalCashback,
            'cashback_details' => $cashbackDetails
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
        $cityId = (int) ($estimate['city_id'] ?? 1);
        $deliveryIcon = '45days.png';
        $deliveryText = '45* DAYS DELIVERY';

        if ($cityId === 2) {
            $deliveryText = '60* DAYS DELIVERY';
            // Assuming the icon name might be same or different, staging uses same '45days.png' for both but changes text
            // Wait, staging says: ['../../assets/icons/45days.png', '60* DAYS DELIVERY'],
            // So icon filename is same, text differs.
        }

        $icons = [
            ['extensive.png', 'EXTENSIVE EXPERIENCE'],
            ['budget.png', 'VARIETY BUDGET'],
            ['45days.png', $deliveryText],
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
            if (file_exists($path))
                $pdf->Image($path, $x, $rowY, $iconSize, $iconSize);
            $pdf->SetXY($x - 10, $rowY + $iconSize + 2);
            $pdf->MultiCell(50, 5, $icons[$i][1], 0, 'C');
        }

        $rowY += $rowHeight;
        for ($i = 3; $i < 6; $i++) {
            $x = $startX + (($i - 3) * $colWidth);
            $path = $pdf->assetsPath . '/icons/' . $icons[$i][0];
            if (file_exists($path))
                $pdf->Image($path, $x, $rowY, $iconSize, $iconSize);
            $pdf->SetXY($x - 10, $rowY + $iconSize + 2);
            $pdf->MultiCell(50, 5, $icons[$i][1], 0, 'C');
        }

        $rowY += $rowHeight;
        $startX = 65;
        for ($i = 6; $i < 8; $i++) {
            $x = $startX + (($i - 6) * $colWidth);
            $path = $pdf->assetsPath . '/icons/' . $icons[$i][0];
            if (file_exists($path))
                $pdf->Image($path, $x, $rowY, $iconSize, $iconSize);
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
        if (!empty($estimate['proposal_date']))
            $proposalDate = date('d-M-Y', strtotime($estimate['proposal_date']));
        else if (!empty($estimate['created_at']))
            $proposalDate = date('d-M-Y', strtotime($estimate['created_at']));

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
                if ($discount === '0%')
                    $discount = '-';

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

            // Subtotal after additional
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetX($startX);
            $pdf->Cell($col1, 10, 'Subtotal', 0, 0, 'L');
            $pdf->Cell($col2, 10, '', 0, 0, 'L');
            $pdf->Cell($col3, 10, '', 0, 0, 'L');
            $pdf->Cell($col4, 10, $fmt->format($totals['total_offer'] - $totals['additional_discount_amount']), 0, 1, 'L');
            $pdf->SetFont('Arial', '', 9);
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

        // Show cashback with source complimentary names
        if ($totals['total_cashback'] > 0 && !empty($totals['cashback_details'])) {
            foreach ($totals['cashback_details'] as $cashbackItem) {
                $pdf->SetX($startX);
                $pdf->Cell($col1, 10, 'Cashback: ' . $cashbackItem['name'], 0, 0, 'L');
                $pdf->Cell($col2, 10, '', 0, 0, 'L');
                $pdf->Cell($col3, 10, '', 0, 0, 'L');
                $pdf->Cell($col4, 10, "(" . $fmt->format($cashbackItem['amount']) . ")", 0, 1, 'L');
            }
            $pdf->checkPageSpace(40);
        } elseif ($totals['total_cashback'] > 0) {
            // Fallback if no details available
            $pdf->SetX($startX);
            $pdf->Cell($col1, 10, 'Cashback Applied', 0, 0, 'L');
            $pdf->Cell($col2, 10, '', 0, 0, 'L');
            $pdf->Cell($col3, 10, '', 0, 0, 'L');
            $pdf->Cell($col4, 10, "(" . $fmt->format($totals['total_cashback']) . ")", 0, 1, 'L');
            $pdf->checkPageSpace(40);
        }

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

    private function addPaymentPlan($pdf, $estimate, $complimentaries, $totalProjectCost, $totals)
    {
        $pdf->customTitle = 'Payment Plan';
        $pdf->AddPage();
        $pdf->Ln(12);

        // Complimentaries
        // Debug: Log what we received




        // Complimentaries Table
        if (!empty($complimentaries)) {
            $this->addComplimentariesTable($pdf, $complimentaries);
            $pdf->Ln(10);
        }

        // Get timeline data to check which stages are already paid
        $customerId = $estimate['customer_id'] ?? $estimate['project_id'] ?? null;
        $timeline = [];
        $paidStages = [];

        if ($customerId) {
            // Get timeline from repository (use existing repo's DB connection)
            require_once __DIR__ . '/../../Repositories/Sales/ProjectRepository.php';
            $projectRepo = new ProjectRepository();
            $timeline = $projectRepo->getTrackingTimeline($customerId);

            // Identify which stages are paid
            foreach ($timeline as $step) {
                if (!empty($step['is_paid']) && !empty($step['stage_number'])) {
                    $stageNum = (int) $step['stage_number'];
                    if (!isset($paidStages[$stageNum])) {
                        $paidStages[$stageNum] = [
                            'paid_amount' => 0,
                            'payment_date' => null
                        ];
                    }
                    $paidStages[$stageNum]['paid_amount'] += (float) ($step['paid_amount'] ?? 0);
                    if (!empty($step['payment_date'])) {
                        $paidStages[$stageNum]['payment_date'] = $step['payment_date'];
                    }

                    // Check if this is the final 40% payment (could be in stage 4 or 5)
                    $stepName = strtolower($step['step_name'] ?? '');
                    if (strpos($stepName, 'final') !== false && strpos($stepName, '40') !== false) {
                        // Mark stage 5 as paid if final 40% is paid
                        if (!isset($paidStages[5])) {
                            $paidStages[5] = [
                                'paid_amount' => 0,
                                'payment_date' => null
                            ];
                        }
                        $paidStages[5]['paid_amount'] += (float) ($step['paid_amount'] ?? 0);
                        if (!empty($step['payment_date'])) {
                            $paidStages[5]['payment_date'] = $step['payment_date'];
                        }
                    }
                }
            }
        }

        // Payment Plan Calculation
        $bookingAmount = 25000;
        if ($totalProjectCost >= 2000000)
            $bookingAmount = 100000;
        elseif ($totalProjectCost >= 1500000)
            $bookingAmount = 50000;

        // Calculate total already paid
        $totalPaid = array_sum(array_column($paidStages, 'paid_amount'));
        $remainingAmount = $totalProjectCost - $totalPaid;

        // Build stages array with actual/recalculated amounts
        $stages = [];

        // Stage 1: Booking (use actual paid amount if paid, otherwise default)
        if (isset($paidStages[1])) {
            $stages[] = ['Stage-1 Booking (PAID)', '', $paidStages[1]['paid_amount'], true];
            $stage1Amount = $paidStages[1]['paid_amount'];
        } else {
            $stages[] = ['Stage-1 Booking', '', $bookingAmount, false];
            $stage1Amount = $bookingAmount;
        }

        // Calculate remaining percentages based on new total
        $offer_10 = $totalProjectCost * 0.10;
        $offer_10_2 = $offer_10 - $stage1Amount; // Subtract actual stage 1 amount

        // Stage 2: 10% (use actual if paid, otherwise recalculate)
        if (isset($paidStages[2])) {
            $stages[] = ['Stage-2 Post 1st Design Presentation (PAID)', '10%', $paidStages[2]['paid_amount'], true];
        } else {
            $stages[] = ['Stage-2 Post 1st Design Presentation', '10%', $offer_10_2, false];
        }

        // Remaining stages - recalculate based on new total
        $offer_25 = $totalProjectCost * 0.25;
        $offer_40 = $totalProjectCost * 0.40;

        if (isset($paidStages[3])) {
            $stages[] = ['Stage-3 On Finalising 3D Model (PAID)', '25%', $paidStages[3]['paid_amount'], true];
        } else {
            $stages[] = ['Stage-3 On Finalising 3D Model', '25%', $offer_25, false];
        }

        if (isset($paidStages[4])) {
            $stages[] = ['Stage-4 On Contract Signature/Approval (PAID)', '25%', $paidStages[4]['paid_amount'], true];
        } else {
            $stages[] = ['Stage-4 On Contract Signature/Approval', '25%', $offer_25, false];
        }

        if (isset($paidStages[5])) {
            $stages[] = ['Stage-5 Post Dispatch of Materials (PAID)', '40%', $paidStages[5]['paid_amount'], true];
        } else {
            $stages[] = ['Stage-5 Post Dispatch of Materials', '40%', $offer_40, false];
        }

        // Render payment plan table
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

        $pdf->SetFont('Arial', '', 10);

        $fmt = new NumberFormatter('en_IN', NumberFormatter::DECIMAL);
        $fmt->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);

        foreach ($stages as $s) {
            $isPaid = $s[3] ?? false;

            // Use green color for paid stages
            if ($isPaid) {
                $pdf->SetTextColor(0, 128, 0); // Green
                $pdf->SetFont('Arial', 'B', 10);
            }

            $pdf->Cell($col1, 10, $s[0], 0, 0, 'L');
            $pdf->Cell($col2, 10, $s[1], 0, 0, 'L');
            $pdf->Cell($col3, 10, $fmt->format($s[2]), 0, 1, 'L');
            $pdf->Ln(2);

            // Reset color and font
            if ($isPaid) {
                $pdf->SetTextColor(0, 0, 0); // Black
                $pdf->SetFont('Arial', '', 10);
            }
        }

        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell($col1, 10, 'Total', 0, 0, 'L');
        $pdf->Cell($col2, 10, '100%', 0, 0, 'L');
        $pdf->Cell($col3, 10, $fmt->format($totalProjectCost), 0, 1, 'L');
        $pdf->Ln(15);

        // Tax Breakdown Table (New Page)
        $pdf->AddPage();

        $y = $pdf->GetY();
        $pdf->SetFillColor(255, 165, 0);
        $pdf->SetDrawColor(255, 165, 0);
        $pdf->SetTextColor(0);
        $pdf->RoundedRect(9, $y, 190, 10, 5, 'F');
        $pdf->SetXY(10, $y);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'TAX BREAKUP', 0, 1, 'C');

        $pdf->Ln(12);

        // Table headers (matching payment plan columns)
        $taxCol1 = 100;
        $taxCol2 = 50;
        $taxCol3 = 40;
        $pdf->Cell($taxCol1, 10, 'DESCRIPTION', 0, 0, 'L');
        $pdf->Cell($taxCol2, 10, 'SPLIT', 0, 0, 'L');
        $pdf->Cell($taxCol3, 10, 'AMOUNT', 0, 1, 'L');
        $pdf->Ln(2);

        // Calculate tax values
        $finalCost = $totals['final_cost']; // Cost before GST
        $gstPercent = $totals['gst_percent'];
        $totalGst = $totals['gst_amount'];
        $cgst = $totalGst / 2; // Split GST equally
        $sgst = $totalGst / 2;
        $totalProjectCost = $finalCost + $totalGst;

        // Table rows (matching payment plan style - no fill)
        $pdf->SetFont('Arial', '', 10);

        $taxRows = [
            ['Project Value', '', $finalCost],
            ['CGST @' . ($gstPercent / 2) . '%', '', $cgst],
            ['SGST @' . ($gstPercent / 2) . '%', '', $sgst]
        ];

        foreach ($taxRows as $row) {
            $pdf->Cell($taxCol1, 10, $row[0], 0, 0, 'L');
            $pdf->Cell($taxCol2, 10, $row[1], 0, 0, 'L');
            $pdf->Cell($taxCol3, 10, $fmt->format($row[2]), 0, 1, 'L');
            $pdf->Ln(2);
        }

        // Total row (bold, matching payment plan total)
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell($taxCol1, 10, 'Total Project Cost', 0, 0, 'L');
        $pdf->Cell($taxCol2, 10, '', 0, 0, 'L');
        $pdf->Cell($taxCol3, 10, $fmt->format($totalProjectCost), 0, 1, 'L');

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
            if (empty($charge['products']))
                continue;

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

        $pdf->Cell(95, 10, 'Product', 0, 0, 'L');
        $pdf->Cell(15, 10, 'Rate', 0, 0, 'L');
        $pdf->Cell(15, 10, 'Discount', 0, 0, 'L');
        $pdf->Cell(18, 10, 'Rate/Sqft', 0, 0, 'L');
        $pdf->Cell(12, 10, 'Area', 0, 0, 'L');
        $pdf->Cell(16, 10, 'Price', 0, 0, 'L');
        $pdf->Cell(15, 10, 'Offer Price', 0, 1, 'L');
        $pdf->Ln(12);

        $pdf->SetFont('Arial', '', 8);
        $totalOffer = 0;
        $totalActual = 0;

        foreach ($products as $p) {
            // Clean up
            $product_name = isset($p['product_name']) ? preg_replace('/\s+/', ' ', trim($p['product_name'])) : '-';
            $product_description = isset($p['product_description']) ? preg_replace('/\s+/', ' ', trim($p['product_description'])) : '-';

            // Sanitize legacy "Reward" and "Free" terminology from database values
            $product_name = str_ireplace([' (REWARD)', ' REWARD', '(REWARD)'], ' (COMPLIMENTARY)', $product_name);
            $product_description = str_ireplace(['Reward'], 'Complimentary', $product_description);
            $product_description = str_ireplace(['FREE'], 'COMPLIMENTARY', $product_description);

            $areaRaw = $p['area'] ?? '-';
            if ($areaRaw !== '-' && is_numeric($areaRaw)) {
                $areaRaw = (floor($areaRaw) == $areaRaw) ? (int) $areaRaw : (float) $areaRaw;
            }
            $areaText = (strtolower($roomName) === 'hardware') ? $areaRaw : ($areaRaw === '-' ? '-' : $areaRaw . ' Sqft');

            $scope = $p['scope'] ?? 'normal';
            $isComp = (strtolower($p['category'] ?? '') === 'complimentary');
            $isNormal = ($scope === 'normal');

            if ($scope === 'client') {
                $product_name .= ' (CLIENT SCOPE)';
            } elseif ($scope === 'removed') {
                $product_name .= ' (REMOVED)';
            } elseif ($isComp) {
                $product_name .= ' (COMPLIMENTARY)';
            }

            $offerVal = $p['offer_price'];
            if ($scope === 'removed' || $scope === 'client' || $isComp) {
                $offerVal = 0;
            }

            $row = [
                ['name' => $product_name, 'description' => 'Finish: ' . ($p['finish'] ?? '-')],
                ($isComp || !$isNormal) ? '-' : ($p['rate'] ?? '-'),
                ($isComp || !$isNormal) ? '-' : ((!empty($p['discount']) && $p['discount'] != 0) ? $p['discount'] . '%' : '-'),
                ($isComp || !$isNormal) ? '-' : ($p['discounted_rate'] ?? '-'),
                $isNormal ? $areaText : '-',
                ($isComp || !$isNormal) ? '-' : $p['actual_price'],
                $isComp ? 'COMPLIMENTARY' : ($isNormal ? $offerVal : '—')
            ];

            $pdf->SetWidths([95, 15, 15, 18, 12, 16, 15]);
            $pdf->SetAligns(['L', 'L', 'L', 'L', 'L', 'L', 'L']);
            $pdf->Row($row);

            $totalOffer += (float) ($p['offer_price'] ?? 0);
            $totalActual += (float) ($p['actual_price'] ?? 0);
        }

        if ($pdf->GetY() + 20 > $pdf->GetPageHeight() - 15) {
            $pdf->AddPage();
        }
        $pdf->DrawPageTotalBox($totalOffer, $totalActual);
    }

    private function addTermsPage($pdf, $estimate)
    {
        // Check Booking Status
        $customerId = $estimate['customer_id'] ?? $estimate['project_id'] ?? null;
        $isBooked = false;

        if ($customerId) {
            // Get timeline to check payment status
            if (!class_exists('ProjectRepository')) {
                require_once __DIR__ . '/../../Repositories/Sales/ProjectRepository.php';
            }
            // Use existing connection from current repo if possible, or new repo creates new connection
            // ProjectRepository extends BaseRepository which gets connection in constructor
            $projectRepo = new ProjectRepository();
            $timeline = $projectRepo->getTrackingTimeline($customerId);

            foreach ($timeline as $step) {
                // Check if Stage 1 (Booking) is paid
                if (($step['stage_number'] == 1) && !empty($step['is_paid'])) {
                    $isBooked = true;
                    break;
                }
            }
        }

        if ($isBooked) {
            $this->addInterimTerms($pdf, $estimate);
        } else {
            $this->addRegularTerms($pdf, $estimate);
        }
    }

    private function addRegularTerms($pdf, $estimate)
    {
        $pdf->customTitle = 'Terms and Conditions';
        $pdf->AddPage();

        $pdf->SetFont('Arial', '', 8);

        // Regular Terms Content
        $this->numberedSection($pdf, "1", "Price Guarantee:", "Homzinterio guarantees the prices in the proposal are valid for 15 days from the date of issue. Prices may vary beyond this period if the client is unable to sign off.");
        $this->numberedSection($pdf, "2", "Price Modifications:", "The quoted floor plan sizes may change until the sign-off/production stage, depending on actual prices that are applicable only to this proposal. Any modifications may result in a change of prices. The rates quoted are based on measurements at the site or any design changes made by you or as per your instructions.");

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 4, "3)   Booking Advance:", 0, 1, 'L');
        $pdf->SetFont('Arial', '', 8);
        $this->tableRow($pdf, "Rs. 25,000/- ", "For 6 to 14.99 Lakhs Booking Quote", 40, 80);
        $this->tableRow($pdf, "Rs. 50,000/- ", "For 15 to 19.99 Lakhs Booking Quote", 40, 80);
        $this->tableRow($pdf, "Rs. 1,00,000/-", "For above 20 Lakhs Booking Quote", 40, 80);
        $pdf->Ln(2);

        $this->numberedSection($pdf, "4", "Advance Payment:", "The advance payment is non-refundable after the completion of either the seven-day period, the first site measurement, or the first presentation - whichever occurs first - from the date of booking.");

        $this->numberedSection($pdf, "5", "Product Availability:", "Laminates, Acrylic, and Glass colors are subject to availability.");
        $this->numberedSection($pdf, "6", "Hardware & Accessories:", "Prices include the cost of fittings.");
        $this->numberedSection($pdf, "7", "3D Render Accuracy:", "The images shown in 3D renderings may differ slightly from the final product due to the settings used in the software.");
        $this->numberedSection($pdf, "8", "Material Availability:", "Non-availability of laminates, acrylics, or glass colors may result in delays to the scheduled project timeline.");
        $this->numberedSection($pdf, "9", "Warranty:", "10-year warranty on MR plywood, BWP plywood, and HDHMR boards for shutters and sliding doors. The warranty for hardware is governed by the manufacturer.");
        $this->numberedSection($pdf, "10", "Soft-Close Hinges:", "Soft-close hinges are available for an additional charge.");
        $this->numberedSection($pdf, "11", "No Cash Payments:", "No cash payments are accepted, and customers are advised not to give any cash to any of our employees. Homzinterio will not take any responsibility for any such instances.");

        $this->numberedSection($pdf, "12", "Payment Methods:", "All payments will be accepted through UPI, Net Banking, Cheque, Debit, and Credit Cards. Any applicable bank charges, payment gateway fees, card transaction/convenience charges, or processing fees will be borne by the customer.");

        $this->numberedSection($pdf, "13", "Non-Refundable Payments:", "All payments made by the customer at any stage are non-refundable, regardless of the reason for termination. In the event of termination of this agreement by either party at any stage, the customer will not be entitled to a refund, nor will any services or products be provided in exchange for the paid amount.");

        $this->numberedSection($pdf, "14", "Contract Value and Discounts:", "Please ensure the contract value is equal to the booking value to avail all offers and discounts. If the contract value is reduced below the booking value, offers and discounts will no longer apply, and additional design charges will be added.");

        $this->numberedSection($pdf, "15", "Minimum Value:", "Homzinterio undertakes projects with a minimum booking value of Rs. 6 lakhs Pre GST. If the customer chooses to reduce the overall project value, the minimum Rs. 6 lakhs will still apply, along with applicable design charges, which may vary based on the design phase, number of meetings, and other relevant factors.");

        $this->numberedSection($pdf, "16", "Internal Structures:", "Internal structures are standard. Any additional shelves, drawers, or customization will incur extra charges.");

        $this->numberedSection($pdf, "17", "3D Design Presentations:", "A maximum of four presentations will be provided to finalize the 3D designs, including material options, prior to contract sign-off. If the customer requests timeline extensions during the design phase, despite the best efforts of the Homzinterio team and for reasons beyond Homzinterio's control, the customer will be charged an additional Rs. 10,000 for each subsequent presentation. This fee covers the extra time required for design services.");

        $this->numberedSection($pdf, "18", "Project Value Increase:", "If there is an increase in the estimated project value, the customer will be required to make an immediate additional payment upon revision of the estimate.");

        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 5, "19)   Payment Milestone:", 0, 1, 'L');
        $pdf->SetFont('Arial', '', 8);
        $this->tableRow($pdf, "Design Initiation", "10% to be paid immediately after the first design presentation ", 40, 130);
        $this->tableRow($pdf, "2D Stage Initiation", "25% to be paid upon interim finalization (designs will be shared after this stage).", 40, 130);
        $this->tableRow($pdf, "Contract Initiation", "25% to be paid upon contract finalization", 40, 130);
        $this->tableRow($pdf, "Execution Initiation", "40% to be paid on or before the delivery of wood materials from the factory to the site. Post this, hardware and other complimentary items will be released.", 40, 130);

        $pdf->SetTextColor(255, 0, 0);
        $pdf->SetX(20);
        $pdf->Cell(0, 4, "***Hardware and other complimentary items will be released only after the completion of 100% payment.", 0, 1, 'L');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(4);

        $this->numberedSection($pdf, "20", "Project Value and Taxes:", "All project values in the shared estimate are inclusive of taxes, which may change based on prevailing government tax rates and structures");

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 5, "21)   Wardrobe Customization:", 0, 1, 'L');
        $this->dottedListItem($pdf, "Two internal drawers will be provided by default for wardrobes. Any additional drawers or sleeves will incur extra charges, added separately to the estimate.");
        $this->dottedListItem($pdf, "The use of more than two laminate colors on shutters will incur an additional charge.");
        $this->dottedListItem($pdf, "Any design incorporating two laminate colors on a single shutter or featuring decorative strips will be considered custom work and may incur additional charges, which will be borne by the customer.");
        $pdf->Ln(2);

        $this->numberedSection($pdf, "22", "Loss or Theft During Installation:", "We are not responsible for any loss or theft in the apartment/villa during installation. Clients are advised to secure valuables or avoid keeping them on-site during the work");
        $this->numberedSection($pdf, "23", "Photography and Showcase:", "We reserve the right to photograph and document the completed work and showcase it on various social media platforms or other media as part of our project portfolio.");
        $this->numberedSection($pdf, "24", "Material Inclusion:", "We have included materials for all aspects of the design. If any items are not covered in this document, they will be communicated to the client and added during the course of the project.");
        $this->numberedSection($pdf, "25", "Refund Process:", "In the event of a refund, the customer must email our CRM team and follow the refund procedure, which includes signing the necessary documents. Refunds will be processed via cheque only.");

        // Handover Date varies by city
        $cityId = (int) ($estimate['city_id'] ?? 1);
        $handoverDuration = ($cityId === 2) ? "60, 75, or 105 working days" : "45, 60, or 90 working days";
        $this->numberedSection($pdf, "26", "Handover Date and Project Duration:", "The handover date will begin from the day the contract is approved via email by the customer. The project completion duration will be $handoverDuration, depending on the size of the house and the type of design, starting from the date of design sign-off and Stage 4 payments-whichever occurs later. A grace period of 14 days will be considered for events beyond our control.");

        $this->numberedSection($pdf, "27", "Project Delivery:", "The project will be considered delivered once the complete structures are erected with the required fittings and accessories. Any alignment or fixing errors will not be considered as incomplete.");
        $this->numberedSection($pdf, "28", "Finish Quality:", "The finish provided is a factory finish. However, due to wall modulations and other site conditions, we do not guarantee 100% accuracy in the finish. On-site work may not have the same finish quality as factory-produced items.");
        $this->numberedSection($pdf, "29", "Preferred Name for Receipt/Invoice:", "The customer must provide the preferred name for the receipt/invoice at the time of booking. All payment receipts and documents will be issued using the booking name only, and it cannot be changed at a later stage.");

        // Add Bank Details at the end
        $this->addBankDetailsInternal($pdf, $estimate);
    }

    private function addInterimTerms($pdf, $estimate)
    {
        $pdf->customTitle = 'Terms and Conditions';
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(true, 15);

        // PRICE PROMISE
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 5, 'PRICE PROMISE', 0, 1, 'C');
        $pdf->Ln(2);
        $pdf->SetX(10);
        $pdf->SetFont('Arial', '', 9);
        $pdf->MultiCell(0, 5, 'Homzinterio guarantees the prices in this proposal for a period of one week. Prices may vary when booked beyond this date. Quoted prices are applicable for this proposal only; any modifications may result in the change of prices.');
        $pdf->Ln(5);
        $pdf->SetX(10);
        $pdf->MultiCell(0, 5, 'The above quote is an estimate based on the current design and sizes. They are liable to change until the sign-off or production stage, based on actual site measurements, the designs or finishes you select, any increase in the scope of work, or changes requested or approved by you.');
        $pdf->Ln(5);

        // Line
        $this->drawSeparator($pdf);

        // MATERIAL SPECIFICATIONS
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 5, 'MATERIAL SPECIFICATIONS', 0, 1, 'C');
        $specs = [
            ['label' => 'Dry Areas', 'description' => 'MR Ply,18mm includes laminate finish; Century Maxima Plywood'],
            ['label' => 'Wet Areas', 'description' => 'BWP Ply,18mm includes laminate finish; Century Maxima Plywood'],
            ['label' => 'Inner Laminate', 'description' => '0.8 mm, standard off white / grey / selected fabric laminate'],
            ['label' => 'Colour Laminate', 'description' => '1 mm thickness Brand: Century / Airolam'],
            ['label' => "Hardware's", 'description' => 'Hettich / Ebco'],
            ['label' => 'Edge binding', 'description' => 'REHAU or equivalent'],
            ['label' => 'Handles', 'description' => 'Selected Standard SS handles are considered for all cabinets'],
            ['label' => 'False ceiling', 'description' => 'Saint Gobain Gyproc 12.5mm thickness board'],
        ];

        $pdf->SetFont('Arial', '', 9);
        foreach ($specs as $spec) {
            $pdf->Ln(3);
            $pdf->SetX(25);
            $pdf->Cell(3, 4, '', 0, 0);
            $pdf->Cell(43, 4, $spec['label'], 0, 0, 'L');
            $pdf->Cell(2, 4, ':', 0, 0);
            $x = $pdf->GetX();
            $y = $pdf->GetY();
            $pdf->MultiCell(134, 4, $spec['description'], 0, 'L');
            $pdf->SetXY($x, $y + 4);
        }
        $pdf->Ln(5);
        $pdf->SetX(15);
        $pdf->SetFont('Arial', '', 8);
        $pdf->MultiCell(0, 4, 'The change in material / brand may impact on the cost. Any other scope, which is not specifically mentioned in our quote is not under our scope of work.');
        $pdf->Ln(5);

        $this->drawSeparator($pdf);

        // SCOPE OF WORK
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 5, 'SCOPE OF WORK', 0, 1, 'C');
        // Image
        $imgWidth = 180;
        $imgHeight = $imgWidth / 3.07;
        $x = (210 - $imgWidth) / 2;
        $path = $pdf->assetsPath . '/icons/book.png';
        if (file_exists($path)) {
            $pdf->Image($path, $x, $pdf->GetY() + 2, $imgWidth, $imgHeight);
            $pdf->Ln($imgHeight + 5);
        } else {
            $pdf->Ln(10);
            $pdf->Cell(0, 5, '(Scope of Work details available in official documentation)', 0, 1, 'C');
            $pdf->Ln(10);
        }

        $this->drawSeparator($pdf);

        // PAYMENT DETAILS (With QR)
        $this->addBankDetailsInternal($pdf, $estimate);

        // NEW PAGE FOR TERMS
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'TAXES & DUTIES', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(0, 5, 'All Homzinterio product pricing is exclusive of taxes. The taxes have been mentioned in your estimate separately and will be charged at the time of billing at each stage as per prevailing government tax rates.', 0, 'J');
        $pdf->Ln(3);

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'COPYRIGHTS', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(0, 5, "Designs shared with the client at any stage are the exclusive copyright of Homzinterio. The designs are shared with the intent that the order for the same is placed and executed by Homzinterio. Any designs shared by Homzinterio cannot be used, installed and / or shared in any way or form without prior and written consent of Homzinterio. Customised design presentations will be shown to the client on a Homzinterio system and will be available for download or emailed to the client only after 35% of the payment has been made towards the entire order.", 0, 'J');
        $pdf->Ln(3);

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'TIMELINES', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $cityId = (int) ($estimate['city_id'] ?? 1);
        $timelineDays = ($cityId === 2) ? "60/75/105" : "45/60/90/120";
        $pdf->MultiCell(0, 5, "When we commit to completing your project in $timelineDays Working days, it is the time period for executing the project after Design Sign-off.", 0, 'J');
        $pdf->Ln(3);

        $listItems = [
            'The starting date is the date from when 60% as per the estimate is realised by the accounts team and 2D designs are approved.',
            'In case of delays due to Homzinterio errors, Homzinterio will pay Rs.10000 per month on a prorata basis for all the days of delay beyond the handover date after a grace of 14 days.',
            'The penalty will not be more than 2% of the project value.',
            'No other compensation will be provided for besides the delay compensation that is stated above.',
            'All above points will come null & void in case, any 3rd party working in the site while Homzinterio executing the work and customer staying in the same site. Further to this customer are requested not to communicate anything with carpenters nor allowed to interrupt while on site work going on.'
        ];
        $this->addBulletList($pdf, $listItems);
        $pdf->Cell(0, 5, "It's recommended to give us empty site to execute the work.", 0, 1, 'L');
        $pdf->Ln(2);

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'MATERIAL CHANGE', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $bullet = chr(149);
        $bullet2 = chr(45);
        $pdf->MultiCell(0, 5, "   $bullet Clients can make changes to the materials selected up-to design sign-off stage. Any material changes made post the payment of 60% will incur the cost of the works undertaken and might result in an increase in timelines.", 0, 'L');
        $pdf->MultiCell(0, 5, "   $bullet Materials can be changed with Client's approval because of:", 0, 'L');
        $pdf->MultiCell(0, 5, "      $bullet2 Material unavailability (after earlier confirmation received)", 0, 'L');
        $pdf->MultiCell(0, 5, "      $bullet2 If the quality of what was selected by the client changed during procurement", 0, 'L');
        $pdf->MultiCell(0, 5, "      $bullet2 Homzinterio is not happy with the quality provided by the vendor", 0, 'L');
        $pdf->MultiCell(0, 5, "   $bullet Finish and material selections must be done from the Homzinterio approved catalogue only.", 0, 'L');

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'VALUE ADDED SERVICES', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $listItems = [
            'Deep cleaning of your project will be undertaken by Homzinterio one time, before handover on a chargeable basis. Post site inspection, the cost for the same will be shared.',
            'Regular cleaning service will be provided at an extra cost based on the scope of cleaning work to be undertaken. This will be applicable every occasion we take up the activity viz post false ceiling work cleaning, post wood work installation etc.',
            'Floor-covering of your project will be undertaken by Homzinterio, before the commencement of works at site, on a chargeable basis.',
            'Debris disposal will be undertaken by Homzinterio on a chargeable basis and estimates will be shared every time the activity is to be undertaken.',
        ];
        $this->addBulletList($pdf, $listItems);

        $pdf->AddPage();
        $listItems = [
            'Electricals labour jobs can be undertaken by our in-house electrical team. Post completion of design and inspection of the site, a detailed estimate shall be shared. The clients are free to engage their own electrical or engage Homzinterio for these services.',
            'Plumbing. Gas Piping & other Civil job services are provided by outsourced vendors who shall inspect the site-based requirements and provide the estimates.',
            'Full home painting services are provided by Homzinterio and the estimates will be shared post design finalisation and inspection of the site.',
            'Homzinterio can provide supervisory services for supervising non-Homzinterio vendors works on request by the client, especially with regards to works that need to be done in concurrence with Homzinterio works. The Homzinterio team are not responsible for, nor can give warranties for the quality or timelines of the works undertaken by the vendor.'
        ];
        $this->addBulletList($pdf, $listItems);
        $pdf->Ln(3);

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'QUALITY ASSURANCE', 0, 1, 'L');
        $pdf->Ln(3);
        $pdf->SetFont('Arial', '', 11);
        $pdf->MultiCell(0, 5, "Please note that Homzinterio services results in custom-made products that are installed at your site and not bought off-the shelf and / or are not standard products. Despite our best efforts & precautions, errors such as differences in material quality, material deliveries, site works, installer errors, vendor errors, etc. can happen. These mistakes that can happen during the course of site work, dispatch and/ or installation are rare but possible, but we assure you of Homzinterio's commitment to deliver the product as per our policy and we undertake to fix such errors at the earliest possible time.", 0, 'J');

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'CANCELLATION & RETURNS', 0, 1, 'L');
        $pdf->Ln(3);
        $pdf->SetFont('Arial', '', 11);
        $pdf->MultiCell(0, 5, "Any non-manufacturing defects and damages post receipt of delivery are not valid for returns or replacements. Customised and made-to-order furniture, purchased from Homzinterio, cannot be returned or exchanged. All payments made at each stage are Non-Refundable.", 0, 'J');

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'PAYMENT DELAY IMPLICATIONS', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(0, 5, "   $bullet Delay of payment by more than 1 week at any stage of the project will add concurrent days to the project delivery timeline accordingly.", 0, 'L');
        $pdf->MultiCell(0, 5, "   $bullet Delay of payment at the time of dispatch of materials from the factory has the following implications.", 0, 'L');
        $pdf->MultiCell(0, 5, "      $bullet2 The project handover date will be recalculated based on the next available dispatch schedule (this may be more than the actual number of days of payment delay).", 0, 'L');
        $pdf->MultiCell(0, 5, "      $bullet2 Rent will be added for storing the material at our warehouse at Rs.2500/- a week once materials is ready to dispatch and client denied to take materials.", 0, 'L');
        $pdf->MultiCell(0, 5, "      $bullet2 If the payment is delayed beyond one month, the warranties towards the material will reduce by 1 year and on a pro-rata basis until the next available dispatch is scheduled.", 0, 'L');
        $pdf->MultiCell(0, 5, "Your order will be delivered on or before the assured delivery date. Homzinterio is not responsible for any delay in project implementation due to third party vendors, force majeure, or for reasons beyond its control. Changing your order and any unforeseen circumstances may also delay delivery time.", 0, 'J');

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'WARRANTY POLICY', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(0, 5, "All warranty work and inspections are performed by one of our service technicians. No manufacturer warranty covers normal wear and tear, or cosmetic concerns like, nicks, or scratches on products. Any products that show signs of misuse, neglect and/or abuse will result in a voided warranty.Fabrics, leathers, laminate and wood finishes are not warranted against fading, stretching, staining, excessive wear or variation of colour from samples. Seat and back cushions may relax with use and may show wrinkles or require fluffing. This condition is not considered a factory defect.", 0, 'L');

        $pdf->AddPage();
        $pdf->MultiCell(0, 5, "The service provider/ company, referred to as Homzinterio / Select Home Interior Designers Pvt Ltd is in the business of interior design, manufacturing, site works, decor and decoration, installation of such products/ services and incidental services related thereto in the specified areas of the client's property (services), including but not limited to installation and provision of third-party products (as defined below). Hence Homzinterio does not carry any separate warranty.", 0, 'J');

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'GENERAL PROVISION', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(0, 5, "The company has provided its services in a professional manner consistent with general industry standards and conformed to the requirements of the terms & conditions.\nWarranty provided herein (in so far as applicable to Homzinterio) shall be null and void, and Homzinterio shall not be liable in any manner (including relation to damages and expenses that may be incurred by a client), if:", 0, 'L');

        $listItems = [
            "The client does not grant access to the premises (where the services are/ were provided), and the opportunity to Homzinterio's representatives to inspect, correct, or replace the alleged defective and /or damaged items; or",
            "The client has breached the terms and conditions in any manner including but not limited to failure on part of the client to keep the products in good working condition, unforeseen conditions such as force majeure: fire, storm, earthquake, etc., misuse, normal wear & tear and /or negligence, and client allowing repair or work on the product by a third party instead of the Homzinterio maintenance team/ Homzinterio certified maintenance vendor.",
            "The products or furniture have been stored incorrectly, used inappropriately, abused, altered, misused, or cleaned with wrong methods of cleaning or cleaning products or materials.",
            "Unusual wear and tear, scratches, cuts or damages caused by impacts or accidents or by abnormal or unintended use of the product or furniture.",
            "If products have been placed in a humid environment or if the products have been used for non-domestic purposes or outdoors (unless otherwise stated)."
        ];
        $this->addBulletList($pdf, $listItems);
        $pdf->MultiCell(0, 5, "In the event that repair work has been done to a product without any authorization from Homzinterio, the product's warranty coverage is automatically deemed void.\nAll modular furniture does not automatically come with a 10-year warranty; each part of the final product has a different warranty unique to the product. The hardware of the product may come with a 10-year warranty from the manufacturer and will be specifically mentioned as such and if any.\nWarranty terms and conditions are fixed, non-negotiable, non-transferable and only benefits the original purchasers of the product.", 0, "L");

        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 5, "Service Provider Warranty", 0, 1, 'L');
        $pdf->Ln(3);
        $widths = [48, 30, 50, 48];
        $this->row1($pdf, ['Products, Services & Materials', 'Period', 'Warranty', 'Exceptions'], $widths);

        $pdf->SetFont('Arial', '', 10);
        $this->row1($pdf, [
            "Woodwork",
            "10 years for BWP/MR Plywood & HDHMR Board",
            "This Warranty is a structural warranty that covers delamination, edge-band peeling, bubbles in lamination and borer infection. It also covers any bend more than 5mm caused due to weather conditions and moisture level in the atmosphere. Plywood used is borer-proof and termite-resistant.",
            "Damage to woodwork due to continuous seepage of water/dampness because of seepage of water from ceiling, flooring, walls and/or other site conditions is not covered under warranty. Damage due to misuse and negligence by the client and normal wear and tear will not be covered. Further, there shall be no warranty for surface damage and/or scratches in relation to laminate."
        ], $widths);
        $pdf->Ln(5);
        $pdf->Cell(0, 5, "The Woodwork warranty shall be null and void, and Homzinterio shall not be liable if the damage is due to:", 0, "L");
        $listItems = [
            "Continuous seepage of water/dampness;",
            "Misuse, normal wear and tear; and /or",
            "Negligence; and or",
            "The dismantling and shifting is done by any person other than the Homzinterio qualified and authorized carpenters. The decision of Homzinterio in relation to whether the damage is due to seepage/ dampness, misuse, normal wear & tear and/or negligence (as provided herein) shall be final and binding on the client."
        ];
        $this->addBulletList($pdf, $listItems);

        $pdf->MultiCell(0, 5, "Please note that Homzinterio will first attempt to repair the defective or damaged woodwork under the woodwork warranty. Only in the event that the Homzinterio (at its sole discretion) decides that the repair is not feasible then it shall replace the defective or damaged woodwork under the woodwork warranty. The client agrees that the decision of the Homzinterio (as provided therein) shall be final and binding.", 0, "L");
        $pdf->Ln(3);
        $pdf->MultiCell(0, 5, "Further, please note that if the client is required to purchase and install a more valuable material under the woodwork warranty, then the client cannot claim/recover the additional value of the better material.", 0, "L");

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'Third Party Products', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Ln(3);
        $pdf->MultiCell(0, 5, "Homzinterio in the course of undertaking the project works, will/has provided certain materials, equipment, appliances and goods manufactured, fabricated, assembled and/or sold by third party vendors, distributors, and manufacturers ('Third Party Products'). In relation thereto, Homzinterio hereby assigns (to the extent they are assignable) and conveys to the Client all manufacturers and supplier warranties together with operating instructions, if available ('Third Party Products'). The Third-Party Products, which are subject to the Third-Party Warranties cover:", 0, 'L');

        $pdf->Ln(3);
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 11);
        $widths = [48, 30, 50, 48];
        $this->row1($pdf, ['Products & Services & Materials', 'Period', 'Warranty', 'Exceptions/Exclusions'], $widths);
        $pdf->SetFont('Arial', '', 10);
        $this->row1($pdf, [
            "Countertops - All Counter tops natural and artificial, specifically granite and engineered stone such as quartz stone, engineered marble etc.",
            "1 year",
            "warranty covers any cracks, staining and leakage during and immediately after installation works by Homzinterio",
            "The warranty does not cover fading of color and cracks in the stone due to manufacturing defects. The warranty does not cover marble, other natural stones such as onyx, sandstone, limestone, slate, etc. and artificial stones such as solid surface stones (also known as Corian), etc"
        ], $widths);
        $this->row1($pdf, [
            "Hardware: Manufacturer's warranty on products",
            "Period as defined by the Manufacturer - Up to 10 Yrs.",
            "Warranty as per terms given by the specific brands",
            "Exceptions are as per the terms given by the brands."
        ], $widths);
        $this->row1($pdf, [
            "Electrical Appliances,Gas Piping, Tiling & Civil works, Electrical Switches, Wires and LED Lights, Misc.Items: Manufacturer's Warranty",
            "Period as defined by the Manufacturer",
            "Warranty terms as defined by the manufacturer",
            "Exclusions as defined by the manufacturer."
        ], $widths);
        $this->row1($pdf, [
            "Sinks, Taps and any Plumbing Installation: Manufacturer's Warranty on the Products",
            "Period as defined by the Manufacturer- Up to 10 yrs",
            "No warranty for installation of taps and drain pipes for leakage after Handover.",
            "Any leakage during and immediately after installation works by Homzinterio, will be corrected by Homzinterio."
        ], $widths);

        $pdf->Ln(3);
        $pdf->MultiCell(0, 5, "It is hereby clarified that in the event there is any conflict between the terms and conditions contained herein, and the thirdparty warranties, the thirdparty warranties shall prevail. provided however, Homzinterio is not providing any warranty (express and/ or implied) in relation to the third-party products, and shall not be liable in relation thereof. Therefore, the clients sole remedy in relation to the third-party products lies with the third-party vendors and manufacturers. Please note that for every new product and/or service offered by the Homzinterio, the third-party warranties extended by the supplier of the new product and/or Homzinterio of the services, as the case be, shall prevail.", 0, "J");

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->AddPage();
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(0, 5, "1.  Homzinterio guarantees the prices in the proposal valid for 6 months from the date of booking. Prices may vary beyond this date if client unable to sign-off.", 0, 'L');
        $pdf->MultiCell(0, 5, "2.  Quoted prices are applicable for this proposal only, any modifications may result in a change of prices. The above quoted rates are based on floor plan sizes, they are liable to change till the sign off/production stage depending on the exact actual measurements on site or design changes made by you or as per your instructions.", 0, 'L');
        $pdf->MultiCell(0, 5, "3.  The advance payment is non-refundable after the seven-day/1st Site Measurement/1st Presentation from the date of the booking whichever is earlier.", 0, 'L');
        $pdf->MultiCell(0, 5, "4.  Laminates/Acrylic/ Edge Bending and glass colors are subject to availability.", 0, 'L');
        $pdf->MultiCell(0, 5, "5.  Hardware and accessories price include cost of fitting.", 0, 'L');
        $pdf->MultiCell(0, 5, "6.  The images shown in 3D image may not match to accuracy in original.", 0, 'L');
        $pdf->MultiCell(0, 5, "7.  Non-availability of laminates/Acrylic/Edge Bending/Glass colors may result in delay of scheduled project.", 0, 'L');
        $pdf->MultiCell(0, 5, "8.  10 year's warranty on MR plywood & BWP Plywood is for termite and anti-borer, 7 years for HDHMR Board for Shutters & Sliding doors. Warranty for Hettich & EBCO hardware is provided by the manufacture as per their clause. Soft close hinges are chargeable base.", 0, 'L');
        $pdf->MultiCell(0, 5, "9.  We use plywood as core material. The plywood is of 16mm thickness, we use MR & BWP plywood. Shutters will be HDHMR Board.", 0, 'L');
        $pdf->MultiCell(0, 5, "10. We provide 1mm color laminate from branded & selected catalogues for external part of the furniture and 0.8mm white laminates for internals. For upgradation 0.8 mm matt to 0.8 mm HGL laminates (or) 1mm matt to 1mm HGL laminates (or) 0.8mm to 1mm laminate for external/Internal there will an additional charge. ", 0, 'L');
        $pdf->MultiCell(0, 5, "11. No cash payment is accepted and no cash to be given to any of our employees.", 0, 'L');

        // 12. Bank Details List
        $pdf->MultiCell(0, 5, "12. All payments to be made directly to our company bank account as mentioned below,", 0, 'L');

        $accountDetails = [];
        if ($cityId === 2) {
            $accountDetails = ["Name: Select Home Interior Designers", "Pvt Ltd Account No: 50200027687209", "Branch: Thubarahalli, Varthur Road.", "Bank Name: HDFC Bank", "IFSC: HDFC0004032"];
        } else {
            $accountDetails = ["Name: Select Home Interior Designers", "Pvt Ltd Account No: 50200020312975", "Branch: Thubarahalli, Varthur Road.", "Bank Name: HDFC Bank", "IFSC: HDFC0004032"];
        }
        $this->addBulletList($pdf, $accountDetails);

        $pdf->MultiCell(0, 5, "13. All payment will be accepted through UPI/Net Banking/Cheque/Debit & Credit Card. Any bank, payment gateway & card transition fees or processing fees shall be borne by the Customer as and when applicable.", 0, "L");
        $pdf->MultiCell(0, 5, "14. All payments made by the Customer at any stage are non-refundable on termination for any reason or in any other event whatsoever. The Customer shall also not be entitled to claim any refund in case of termination of this Agreement by any party at any stage of the Agreement, for any reason whatsoever.", 0, "L");
        $pdf->MultiCell(0, 5, "15. Please maintain contract value equal to booking value to vail all offers and discount. If the contract value goes below the booking value no offers & discount are applicable + additional design charges will be added.", 0, "L");
        $pdf->MultiCell(0, 5, "16. Internal structures are standard. Any additional shelves and drawers (or) customization will be charged extra. Internal laminate will be by default 0.8 mm white in color.", 0, "L");

        $pdf->MultiCell(0, 5, "17. Payment Milestone", 0, "L");
        $widths = [40, 120];
        $this->row1($pdf, ["Design Initiation", "10% paid immediately after 1st Design Presentation"], $widths);
        $this->row1($pdf, ["2D Stage Initiation", "25% Paid on Interim Finalization (Designs will be shared post this stage)"], $widths);
        $this->row1($pdf, ["Contract Initiation", "25% Paid on Contract Finalization"], $widths);
        $this->row1($pdf, ["Execution Initiation", "40% Paid on/before wood materials delivered from factory to Site Note: Hardware's & other complimentary items will be released post completion of 100% payment"], $widths);
        $pdf->Ln(3);

        $pdf->AddPage();
        $pdf->MultiCell(0, 5, "18. Maximum of 4 presentation will be provided to finalize the 3D Designs along with material options in order to proceed contract Sign-off. In case of timeline extensions attributable to the Customer during the Design Phase, despite best efforts from the Homzinterio team, and for reasons not accountable to Homzinterio, the Customer will be liable to pay an additional amount of Rs. 10,000 for every additional presentation, to provide for the additional timeline for design services.", 0, "L");
        $pdf->MultiCell(0, 5, "19. In case of an increase in the estimated project value, additional payment will have to be made immediately by the customer upon revision.", 0, "L");
        $pdf->MultiCell(0, 5, "20. All project values in the estimate shared will be inclusive of taxes, which will be subject to change as per prevalent government tax rates/structure.", 0, "L");
        $pdf->MultiCell(0, 5, "21. For wardrobes, by default, 2 drawers will be provided and for any additional internal drawers/shelves, the cost will be added separately to the estimate.", 0, "L");
        $pdf->MultiCell(0, 5, "22. Usage of more than 2 color laminate on shutters in a design will be an additional charge. Any design which incorporate 2 color laminates in a single shutter will fall under customization or any design includes decorative strips may occur additional charges shall be borne by the customers.", 0, "L");
        $pdf->MultiCell(0, 5, "23. We are not responsible for any loss or theft in the apartment/villas during installation. Clients are requested to exercise precaution by not keeping valuables during the time of work.", 0, "L");
        $pdf->MultiCell(0, 5, "24. We reserve the right to shoot, take photographs of the work done and showcase the same in various social media/other platform as part of completed project.", 0, "L");
        $pdf->MultiCell(0, 5, "25. We have tried to incorporate materials for every aspect of designing. In case, some items are not considered in this document, they will be communicated to the client and added up in the course of project construct.", 0, "L");

        $handoverDuration = ($cityId === 2) ? "60/75/105" : "45/60/90/120";
        $pdf->MultiCell(0, 5, "26. The handover date starts from the day contract approval via mail by the customer. The project completion duration is $handoverDuration working days depending on the size of the house, type of design, from the date of design signoff and stage-4 payments-whichever happens later. A grace period of 14 days to be considered for events which are beyond our control.", 0, "L");

        $pdf->MultiCell(0, 5, "27. The Project shall be deemed delivered if complete structures are erected with required fittings and accessories. Alignment and other fixing errors shall not be treated as none completed.", 0, "L");
        $pdf->MultiCell(0, 5, "28. The finish we provide is a factory finish, however due to wall modulations and other conditions we do not take responsibility for 100% accuracy in finish. Works done at site will not get finish like it happens at factory.", 0, "L");

        $cityText = ($cityId === 2) ? "Hyderabad" : "Bangalore";
        $pdf->MultiCell(0, 5, "29. All service support is available in municipal limits of $cityText city alone. Products which are billed by our partners directly, for all such service support please contact our partners. Please call our customer support at 1800 120 002 002 for any inquiry or write to crm@homzinterio.in, legal matters are subject to the courts in $cityText only.", 0, "L");
        $pdf->Ln(3);
    }

    private function drawSeparator($pdf)
    {
        $pdf->SetDrawColor(128, 128, 128);
        $pdf->SetLineWidth(0.3);
        $pdf->Ln(5);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(5);
    }

    private function addBankDetailsInternal($pdf, $estimate)
    {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(0, 5, 'PAYMENT DETAILS', 0, 1, 'C');
        $pdf->Ln(2);

        $cityId = (int) ($estimate['city_id'] ?? 1);
        $accountDetails = [];
        $qrImage = $pdf->assetsPath . '/icons/qrcode.png';

        if ($cityId === 2) {
            $qrImage = $pdf->assetsPath . '/icons/qrcode_hyd.png';
            $accountDetails = [
                ['A/C NAME', 'Select Home Interior Designers Pvt Ltd'],
                ['A/C NUMBER', '50200027687209'],
                ['IFSC CODE', 'HDFC0004032'],
                ['BANK', 'HDFC BANK'],
                ['BRANCH', 'Thubarahalli, Varthur Road']
            ];
        } else {
            $accountDetails = [
                ['A/C NAME', 'Select Home Interior Designers Pvt Ltd'],
                ['A/C NUMBER', '50200020312975'],
                ['IFSC CODE', 'HDFC0004032'],
                ['BANK', 'HDFC BANK'],
                ['BRANCH', 'Thubarahalli, Varthur Road']
            ];
        }

        $pdf->SetFont('Arial', '', 9);
        $pdf->SetDrawColor(128, 128, 128);
        $labelWidth = 40;
        $colonWidth = 5;
        $valueWidth = 60;
        $lineHeight = 7;
        $startY = $pdf->GetY();

        foreach ($accountDetails as $acc) {
            $pdf->SetX(10);
            $pdf->Cell($labelWidth, $lineHeight, $acc[0], 'B', 0, 'L');
            $pdf->Cell($colonWidth, $lineHeight, ':', 'B', 0, 'C');
            $pdf->Cell($valueWidth, $lineHeight, $acc[1], 'B', 1, 'L');
        }

        // Vertical Line
        $lineX = 135;
        $pdf->Line($lineX, $startY, $lineX, $pdf->GetY());

        // QR Code
        $qrX = $lineX + 20;
        $qrY = $startY;
        $qrSize = 33;
        if (file_exists($qrImage)) {
            $pdf->Image($qrImage, $qrX, $qrY, $qrSize, $qrSize);
            $pdf->SetXY($qrX, $qrY + $qrSize + 2);
            $pdf->SetFont('Arial', '', 8);
            $pdf->Cell($qrSize, 4, 'Scan the QR Pay through UPI', 0, 0, 'C');
        }
        $pdf->Ln(10);
    }

    // Kept for backward compat or used by Regular Terms
    private function addBankDetails($pdf, $estimate)
    {
        // Re-use internal logic if possible, or keep original style
        $this->addBankDetailsInternal($pdf, $estimate);
    }

    private function numberedSection($pdf, $num, $title, $content)
    {
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(6, 5, $num . '.', 0, 0, 'L');
        if (!empty($title))
            $pdf->Cell(0, 5, $title, 0, 1, 'L');
        else
            $pdf->Ln(5); // Handle empty title space

        $pdf->SetX(16);
        $pdf->SetFont('Arial', '', 8);
        $pdf->MultiCell(0, 4, $content, 0, 'L');
        $pdf->Ln(2);
    }

    private function addBulletList($pdf, $items)
    {
        $pdf->SetFont('Arial', '', 10);
        $bullet = chr(149);
        foreach ($items as $item) {
            $pdf->SetX(15);
            $pdf->Cell(5, 5, $bullet, 0, 0, 'R');
            $pdf->MultiCell(0, 5, $item, 0, 'L');
        }
        $pdf->Ln(2);
    }

    private function tableRow($pdf, $col1, $col2, $w1, $w2)
    {
        $pdf->SetX(15);
        $pdf->Cell($w1, 5, $col1, 1, 0, 'L');
        $pdf->Cell($w2, 5, $col2, 1, 1, 'L');
    }

    private function dottedListItem($pdf, $content)
    {
        $pdf->SetX(15);
        $pdf->Cell(5, 5, chr(149), 0, 0, 'R');
        $pdf->MultiCell(0, 5, $content, 0, 'L');
    }

    private function row1($pdf, $data, $widths)
    {
        $pdf->SetWidths($widths);
        $pdf->Row($data);
    }

    private function addComplimentariesTable($pdf, $complimentaries)
    {
        if (empty($complimentaries)) {
            return;
        }

        // Title Bar (Matching Payment Plan)
        $y = $pdf->GetY();
        $pdf->SetFillColor(255, 165, 0);
        $pdf->SetDrawColor(255, 165, 0);
        $pdf->SetTextColor(0);
        $pdf->RoundedRect(9, $y, 190, 10, 5, 'F');
        $pdf->SetXY(10, $y);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'COMPLIMENTARY ITEMS', 0, 1, 'C');

        $pdf->Ln(12);

        // Header (Matching Payment Plan Style)
        $col1 = 15;
        $col2 = 125;
        $col3 = 50;
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->SetTextColor(0);
        $pdf->Cell($col1, 10, 'S.NO', 0, 0, 'L');
        $pdf->Cell($col2, 10, 'USAGE / ITEM DESCRIPTION', 0, 0, 'L');
        $pdf->Cell($col3, 10, 'REMARKS', 0, 1, 'L');
        $pdf->Ln(2);

        // Table Rows using Row() for automatic multi-line wrapping
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetWidths([$col1, $col2, $col3]);
        $i = 1;
        foreach ($complimentaries as $comp) {
            $isCashback = !empty($comp['apply_cash_discount']) && $comp['apply_cash_discount'] == 1;
            $details = $isCashback ? 'Converted to Cashback' : 'Included';

            if ($isCashback && !empty($comp['cash_discount'])) {
                $details .= ' (Rs ' . number_format($comp['cash_discount']) . ')';
            }

            $name = $comp['name'] ?? 'Complimentary Item';
            // Clean up any double spaces or odd characters if needed
            $name = trim(preg_replace('/\s+/', ' ', $name));

            $pdf->Row([$i++, $name, $details]);
        }
    }
}
