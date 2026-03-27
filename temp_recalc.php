<?php
session_start();
$_SESSION['user_role'] = 'Superadmin';
require 'app/Core/Database.php';
require 'app/Repositories/BaseRepository.php';
require 'app/Repositories/Sales/EstimateRepository.php';
require 'app/Repositories/HR/EmployeeRepository.php';
require 'app/Repositories/Admin/PermissionRepository.php';
require 'app/Repositories/Shared/MasterRepository.php';
require 'app/Repositories/Sales/ProjectRepository.php';
require 'app/Services/Sales/EstimateActivityLogService.php';
require 'app/Services/Sales/EstimateService.php';

$db = Database::connect();
$repo = new EstimateRepository();
$empRepo = new EmployeeRepository();
$permRepo = new PermissionRepository();
$masterRepo = new MasterRepository();
$activityLog = new EstimateActivityLogService(new EstimateRepository()); // Mocked as I don't have the real service easily? 
// Actually I should just use the files.
$projRepo = new ProjectRepository();

$service = new EstimateService($repo, $empRepo, $permRepo, $masterRepo, $activityLog, $projRepo);

echo "Recalculating for Estimate 1...\n";
$res = $service->recalculateEstimateTotal(1);
echo "Result: " . ($res ? "Success" : "Failed") . "\n";

$stmt = Database::getConnection()->prepare("SELECT project_cost FROM estimates WHERE id = 1");
$stmt->execute();
echo "New Project Cost: " . $stmt->fetchColumn() . "\n";
