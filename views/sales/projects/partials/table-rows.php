<?php
$currentUser = $_SESSION['user_employee_id'] ?? '';
$hasEditLevel = PermissionMiddleware::hasAction('admin') || PermissionMiddleware::hasAction('project_edit') || ($_SESSION['user_role'] ?? '') === 'superadmin';
$canAssignTeam = PermissionMiddleware::hasAction('project_team_assign');

$userProjectIds = [];
if (!$hasEditLevel && $currentUser) {
    $dbConn = Database::getConnection();
    $stmt = $dbConn->prepare("SELECT project_id FROM project_team WHERE employee_id = ? AND status='active'");
    $stmt->execute([$currentUser]);
    $userProjectIds = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'project_id');
}

$sno = $offset + 1;
foreach ($rows as $pc):
    $canEditListProject = $hasEditLevel || in_array($pc['id'], $userProjectIds);
    $initials = '';
    if (!empty($pc['name'])) {
        $words = explode(' ', $pc['name']);
        $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
    }

    $statusColor = match ($pc['status']) {
        'active' => 'success',
        'booked' => 'primary',
        'hold' => 'warning',
        default => 'secondary'
    };
    ?>
    <tr class="align-middle"
        onclick="if(!event.target.closest('.dropdown, a, button')) window.location.href='<?= BASE_PATH ?>/projects/view/<?= $pc['token'] ?>'"
        style="cursor: pointer; user-select: none;">
        <td class='col-sno text-muted small fw-medium'><?= $sno++ ?></td>

        <td class='col-project_reference'>
            <span class="project-ref-pill"><?= $pc['project_reference'] ?></span>
        </td>

        <td class='col-name'>
            <div class="d-flex align-items-center gap-2">
                <div class="customer-avatar me-1 bg-<?= $statusColor ?> bg-opacity-10 text-<?= $statusColor ?>">
                    <?= $initials ?>
                </div>
                <div class="fw-semibold text-dark mb-0" style="min-width:0;">
                    <span class="customer-name-text"><?= htmlspecialchars($pc['name']) ?></span>
                    <?php if ($pc['status'] === 'booked' && empty($pc['client_signature_path'])): ?>
                        <span class="badge bg-warning text-dark rounded-pill mt-1" style="font-size: 0.58rem; display:inline-block;" title="Booking form not yet filled by client">
                            <i class="bi bi-exclamation-triangle"></i> Pending Form
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </td>

        <td class='col-email'>
            <div class="text-muted small"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($pc['email']) ?></div>
        </td>

        <td class='col-project_name'>
            <div class="fw-medium text-dark"><?= htmlspecialchars($pc['project_name']) ?></div>
        </td>

        <td class='col-contact_no'>
            <div class="text-dark"><i class="bi bi-telephone me-2 text-muted"></i><?= htmlspecialchars($pc['contact_no']) ?>
            </div>
        </td>

        <td class='col-branch_name'>
            <div class="text-muted small"><?= htmlspecialchars($pc['branch_name']) ?></div>
        </td>

        <td class='col-city_name'>
            <div class="text-muted small"><?= htmlspecialchars($pc['city_name']) ?></div>
        </td>

        <td class='col-team_summary'>
            <div class="team-badges-container" title='<?= htmlspecialchars($pc['team_summary'] ?? '') ?>'>
                <?php if ($pc['team_summary']):
                    $members = explode(', ', $pc['team_summary']);
                    foreach (array_slice($members, 0, 2) as $m):
                        $parts = explode(' (', $m);
                        $name = $parts[0];
                        $role = str_replace(')', '', $parts[1] ?? 'Member');
                        ?>
                        <span class="role-badge" title="<?= $m ?>">
                            <?= htmlspecialchars($name) ?> <small><?= htmlspecialchars($role) ?></small>
                        </span>
                    <?php endforeach;
                    if (count($members) > 2): ?>
                        <span class="role-badge bg-light text-muted">+<?= count($members) - 2 ?> more</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="text-muted italic small">No team assigned</span>
                <?php endif; ?>
            </div>
        </td>

        <td class='col-status'>
            <span class="status-pill status-<?= $pc['status'] ?>">
                <span class="status-dot"></span>
                <?= ucfirst($pc['status']) ?>
            </span>
        </td>

        <td class='col-qc_status'>
            <?php 
            $qcStatus = $pc['qc_status'] ?? 'pending';
            $qcBadgeClass = match($qcStatus) {
                'sent_to_qc' => 'bg-warning text-dark',
                'qc_assigned' => 'bg-info text-white',
                'qc_head_review_pending' => 'bg-primary text-white',
                'approved' => 'bg-success text-white',
                'rejected' => 'bg-danger text-white',
                default => 'bg-light text-muted opacity-50',
            };
            $qcLabel = match($qcStatus) {
                'sent_to_qc' => 'Awaiting QC',
                'qc_assigned' => 'In QC',
                'qc_head_review_pending' => 'In Review (Head)',
                'approved' => 'QC Approved',
                'rejected' => 'QC Sent Back',
                'pending' => '—',
                default => ucfirst(str_replace('_', ' ', $qcStatus)),
            };
            ?>
            <span class="badge <?= $qcBadgeClass ?> rounded-pill px-2 py-1" style="font-size: 0.65rem;">
                <?= $qcLabel ?>
            </span>
        </td>

        <td class="text-end pe-3">
            <div class="dropdown">
                <button class="btn btn-icon-light" type="button" 
                    data-bs-toggle="dropdown" 
                    data-bs-boundary="viewport"
                    data-bs-container="body"
                    data-bs-popper-config='{"strategy":"fixed"}'>
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2">
                    <li>
                        <a class="dropdown-item rounded-3 py-2" href="<?= BASE_PATH ?>/projects/view/<?= $pc['token'] ?>">
                            <i class="bi bi-speedometer2 me-2 text-primary"></i> Dashboard
                        </a>
                    </li>
                    <?php if ($pc['status'] === 'active'): ?>
                        <li>
                            <a class="dropdown-item rounded-3 py-2" href="javascript:void(0)"
                                onclick="bookProject('<?= $pc['token'] ?>')">
                                <i class="bi bi-check-circle me-2 text-success"></i> Book Project
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canAssignTeam && in_array($pc['status'], ['active', 'booked'])): ?>
                        <li><hr class="dropdown-divider opacity-50"></li>
                        <li>
                            <a class="dropdown-item rounded-3 py-2" href="javascript:void(0)"
                                onclick="manageTeam('<?= $pc['token'] ?>')">
                                <i class="bi bi-person-badge me-2 text-primary"></i> Assign RM
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item rounded-3 py-2" href="javascript:void(0)"
                                onclick="manageTeam('<?= $pc['token'] ?>')">
                                <i class="bi bi-palette me-2 text-success"></i> Assign Designer
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item rounded-3 py-2" href="javascript:void(0)"
                                onclick="manageTeam('<?= $pc['token'] ?>')">
                                <i class="bi bi-shield-check me-2 text-danger"></i> Assign QC Team
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($canEditListProject && $pc['status'] !== 'hold'): ?>
                    <li>
                        <hr class="dropdown-divider opacity-50">
                    </li>

                    <li>
                        <a class="dropdown-item rounded-3 py-2" href="javascript:void(0)"
                            onclick="editProject('<?= $pc['token'] ?>')">
                            <i class="bi bi-pencil me-2"></i> Edit Details
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if ($pc['status'] !== 'hold'): ?>
                        <li>
                            <a class="dropdown-item rounded-3 py-2 text-warning" href="javascript:void(0)"
                                onclick="holdProject('<?= $pc['token'] ?>')">
                                <i class="bi bi-pause-circle me-2"></i> Move to Hold
                            </a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a class="dropdown-item rounded-3 py-2 text-info" href="javascript:void(0)"
                                onclick="reactivateProject('<?= $pc['token'] ?>')">
                                <i class="bi bi-play-circle me-2"></i> Reactivate
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </td>
    </tr>
<?php endforeach; ?>