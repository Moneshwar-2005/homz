<!-- Step 1: Rooms -->
<div class="form-step" id="step1">
    <div class="row mb-4">
        <div class="col-md-4">
            <label class="form-label fw-bold">Number of Floors</label>
            <select class="form-select border-dark" id="no_of_floors" name="no_of_floors">
                <?php for ($i = 1; $i <= 10; $i++): ?>
                    <option value="<?= $i ?>" <?= (isset($estimate['no_of_floors']) && $estimate['no_of_floors'] == $i) ? 'selected' : '' ?>><?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    <div id="floorsContainerRooms"></div>
    <div class="text-end mt-4">
        <button type="button" class="btn btn-dark next-step px-4">Next: Hardware <i class="bi bi-arrow-right"></i></button>
    </div>
</div>