<?php

/**
 * ERP v2 Estimate Form
 * Refactored for modularity. Total lines reduced by ~90%!
 */

// Note: $estimate, $project, $items are passed from Controller
$estimate_id = $estimate['id'] ?? null;
// In ERP v2, $project is passed. Staging uses $customer. Adapter:
$customer = $project ?? [];
$isEdit = !empty($estimate_id);
?>

<input type="hidden" id="created_at" value="<?= $estimate['created_at'] ?? date('Y-m-d') ?>">
<input type="hidden" id="estimateIdInput" value="<?= $estimate_id ?? '' ?>">
<input type="hidden" id="projectIdInput" value="<?= $project['id'] ?? '' ?>">
<!-- City and Branch are used for product search and filtering -->
<input type="hidden" id="city" value="<?= $project['city_id'] ?? '' ?>">

<style>
    .progressbar {
        display: flex;
        justify-content: space-between;
        list-style: none;
        padding: 0;
        margin: 20px 0;
        position: relative;
    }

    .progressbar li {
        position: relative;
        flex: 1;
        text-align: center;
        font-weight: 600;
        color: #ddd;
    }

    .progressbar li::before {
        content: "";
        width: 30px;
        height: 30px;
        line-height: 30px;
        border: 2px solid #ddd;
        display: block;
        text-align: center;
        margin: 0 auto 10px auto;
        border-radius: 50%;
        background-color: #fff;
        position: relative;
        z-index: 2;
    }

    .progressbar li.active {
        color: #212529;
    }

    .progressbar li.active::before {
        border-color: #212529;
        background-color: #212529;
    }

    .progressbar li.completed {
        color: #198754;
    }

    .progressbar li.completed::before {
        content: "✓";
        border-color: #198754;
        background-color: #198754;
        color: white;
    }

    .progressbar li::after {
        content: "";
        position: absolute;
        width: 100%;
        height: 2px;
        background-color: #ddd;
        top: 15px;
        left: -50%;
        z-index: 1;
    }

    .progressbar li:first-child::after {
        content: none;
    }

    .progressbar li.active::after,
    .progressbar li.completed::after {
        background-color: #198754;
    }

    #previewContainer .card {
        border-radius: 12px;
        border: 1px solid #e5e5e5;
    }

    #previewContainer h5 {
        font-weight: bold;
        border-bottom: 1px solid #ddd;
        padding-bottom: 8px;
        margin-bottom: 12px;
    }

    #previewContainer h6 {
        margin-top: 15px;
        font-weight: 600;
    }

    .accordion-button:not(.collapsed) {
        color: #fff;
        background-color: #6c757d;
    }

    .accordion-button {
        color: #fff;
        background-color: #6c757d;
        margin: 2px;
    }

    #productSearchList {
        max-height: 550px;
        overflow: auto;
    }
</style>

<div class="my-5">
    <ul class="progressbar d-flex justify-content-between list-unstyled">
        <li class="active" data-step="1"><br />Rooms</li>
        <li data-step="2"><br />Hardware & Fixing</li>
        <li data-step="3"><br />Other Services</li>
        <li data-step="4"><br />Preview</li>
    </ul>
</div>

<div class="container-fluid mt-4 p-0">
    <div class="row">
        <div class="col-12">
            <div class="card border-dark shadow-sm">
                <div class="card-body">
                    <form id="fiveStepForm">
                        <input type="hidden" name="estimate_id" value="<?= $estimate_id ?>">
                        <input type="hidden" name="project_id" value="<?= $project['id'] ?? '' ?>">

                        <?php include 'steps/step1_rooms.php'; ?>
                        <?php include 'steps/step2_hardware.php'; ?>
                        <?php include 'steps/step3_services.php'; ?>
                        <?php include 'steps/step4_preview.php'; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'modals.php'; ?>

<script>
    // Inject PHP data into JS scope
    window.BASE_URL = "<?= BASE_PATH ?>";
    window.ESTIMATE_ITEMS = <?= json_encode($items ?? []) ?>;
</script>

<!-- Modular JS Components -->
<script src="<?= BASE_PATH ?>/public/js/modules/estimate-utils.js?v=<?= time() ?>"></script>
<script src="<?= BASE_PATH ?>/public/js/modules/estimate-api.js?v=<?= time() ?>"></script>
<script src="<?= BASE_PATH ?>/public/js/modules/estimate-rows.js?v=<?= time() ?>"></script>
<script src="<?= BASE_PATH ?>/public/js/modules/estimate-ui.js?v=<?= time() ?>"></script>

<!-- Main Initialization -->
<script src="<?= BASE_PATH ?>/public/js/estimate-form.js?v=<?= time() ?>"></script>