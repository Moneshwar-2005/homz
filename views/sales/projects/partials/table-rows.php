<?php
$sno = $offset + 1;
foreach ($rows as $pc): ?>
    <tr onclick="window.location.href='<?= BASE_PATH ?>/projects/view/<?= $pc['token'] ?>'" style="cursor: pointer;">
        <td class='col-sno'><?= $sno++ ?></td>
        <td class='col-id'><span class="project-ref-pill"><?= $pc['project_reference'] ?></span></td>
        <td class='col-name'>
            <a class='btn btn-link text-black p-0 fw-bold text-decoration-none'
                href="<?= BASE_PATH ?>/projects/view/<?= $pc['token'] ?>">
                <?= $pc['name'] ?>
            </a>
        </td>
        <td class='col-email'><?= $pc['email'] ?></td>
        <td class='col-project_name'><?= $pc['project_name'] ?></td>
        <td class='col-contact_no small'><?= $pc['contact_no'] ?></td>
        <td class='col-branch_name small'><?= $pc['branch_name'] ?></td>
        <td class='col-city_name small'><?= $pc['city_name'] ?></td>
        <td class='col-status'>
            <span
                class="badge rounded-pill bg-<?= $pc['status'] === 'active' ? 'success' : ($pc['status'] === 'booked' ? 'primary' : 'secondary') ?> bg-opacity-10 text-<?= $pc['status'] === 'active' ? 'success' : ($pc['status'] === 'booked' ? 'primary' : 'secondary') ?> border border-<?= $pc['status'] === 'active' ? 'success' : ($pc['status'] === 'booked' ? 'primary' : 'secondary') ?>-subtle px-3">
                <?= ucfirst($pc['status']) ?>
            </span>
        </td>
        <td onclick="event.stopPropagation();">
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle p-1" type="button" data-bs-toggle="dropdown"
                    aria-expanded="false">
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
                            <a class="dropdown-item py-2" href="javascript:void(0)"
                                onclick="bookProject('<?= $pc['token'] ?>')">
                                <i class="bi bi-check-circle me-2 text-success"></i> Book Project
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($pc['status'] === 'active' || $pc['status'] === 'booked'): ?>
                        <li>
                            <a class="dropdown-item py-2" href="javascript:void(0)"
                                onclick="holdProject('<?= $pc['token'] ?>')">
                                <i class="bi bi-pause-circle me-2 text-warning"></i> Hold Project
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($pc['status'] === 'hold'): ?>
                        <li>
                            <a class="dropdown-item py-2" href="javascript:void(0)"
                                onclick="reactivateProject('<?= $pc['token'] ?>')">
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
                        <a class="dropdown-item py-2" href="javascript:void(0)"
                            onclick="editProject('<?= $pc['token'] ?>')">
                            <i class="bi bi-pencil me-2"></i> Edit Project
                        </a>
                    </li>
                </ul>
            </div>
        </td>
    </tr>
<?php endforeach; ?>