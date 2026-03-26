<?php

class WarrantyService
{
    private WarrantyRepository $repo;

    public function __construct(WarrantyRepository $repo)
    {
        $this->repo = $repo;
    }

    public function getWarranty($projectId)
    {
        return $this->repo->getByProjectId($projectId);
    }

    public function generateWarranty($projectId, $serialPrefix = 'WARR-')
    {
        $serial = $serialPrefix . strtoupper(bin2hex(random_bytes(4)));
        $expiryDate = date('Y-m-d', strtotime('+1 year')); // Default 1 year

        return $this->repo->saveWarranty([
            'project_id' => $projectId,
            'warranty_serial' => $serial,
            'expiry_date' => $expiryDate
        ]);
    }
}
