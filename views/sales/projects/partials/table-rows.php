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
                <ul class="dropdown-menu">
                    <li>
                        <a class="dropdown-item py-2" href="<?= BASE_PATH ?>/projects/view/<?= $pc['token'] ?>">
                            <i class="bi bi-speedometer2 me-2"></i> Project Dashboard
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="javascript:void(0)" onclick="editProject('<?= $pc['token'] ?>')">
                            <i class="bi bi-pencil me-2"></i> Edit Project
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="<?= BASE_PATH ?>/projects/view/<?= $pc['token'] ?>#estimates">
                            <i class="bi bi-calculator me-2"></i> View Estimates
                        </a>
                    </li>
                </ul>
            </div>
        </td>
    </tr>
<?php endforeach; ?>