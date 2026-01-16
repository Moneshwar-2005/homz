<?php
$sno = $offset + 1;
foreach ($rows as $pc): ?>
    <tr>
        <td class='col-sno'><?= $sno++ ?></td>
        <td class='col-id'><?= $pc['project_reference'] ?></td>
        <td class='col-name'>
            <a class='btn btn-link text-black p-0 fw-bold' href="<?= BASE_PATH ?>/projects/view/<?= $pc['token'] ?>">
                <?= $pc['name'] ?>
            </a>
        </td>
        <td class='col-email'><?= $pc['email'] ?></td>
        <td class='col-project_name'><?= $pc['project_name'] ?></td>
        <td class='col-contact_no'><?= $pc['contact_no'] ?></td>
        <td class='col-branch_name'><?= $pc['branch_name'] ?></td>
        <td class='col-city_name'><?= $pc['city_name'] ?></td>
        <td class='col-status'><?= $pc['status'] ?></td>
        <td>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle p-1" type="button"
                    data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-gear"></i> Actions
                </button>
                <ul class="dropdown-menu shadow-sm border-0">
                    <li>
                        <a class="dropdown-item py-2" href="<?= BASE_PATH ?>/projects/view/<?= $pc['token'] ?>">
                            <i class="bi bi-speedometer2 me-2 text-primary"></i> View Dashboard
                        </a>
                    </li>
                    <?php if ($pc['status'] === 'active'): ?>
                        <li>
                            <a class="dropdown-item py-2" href="javascript:void(0)" onclick="bookProject('<?= $pc['token'] ?>')">
                                <i class="bi bi-check-circle me-2 text-success"></i> Book Project
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($pc['status'] === 'active' || $pc['status'] === 'booked'): ?>
                        <li>
                            <a class="dropdown-item py-2" href="javascript:void(0)" onclick="holdProject('<?= $pc['token'] ?>')">
                                <i class="bi bi-pause-circle me-2 text-warning"></i> Hold Project
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($pc['status'] === 'hold'): ?>
                        <li>
                            <a class="dropdown-item py-2" href="javascript:void(0)" onclick="reactivateProject('<?= $pc['token'] ?>')">
                                <i class="bi bi-play-circle me-2 text-info"></i> Reactivate Project
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($pc['status'] === 'booked'): ?>
                        <li>
                            <a class="dropdown-item py-2" href="javascript:void(0)" onclick="assignTeam('<?= $pc['token'] ?>')">
                                <i class="bi bi-people me-2 text-secondary"></i> Assign Team
                            </a>
                        </li>
                    <?php endif; ?>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="javascript:void(0)" onclick="editProject('<?= $pc['token'] ?>')">
                            <i class="bi bi-pencil me-2"></i> Edit Project
                        </a>
                    </li>
                </ul>
            </div>
        </td>
    </tr>
<?php endforeach; ?>