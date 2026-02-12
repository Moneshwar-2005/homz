<!-- Step 1: Rooms -->
<div class="form-step" id="step1">
    <div class="row mb-4">
        <div class="col-md-4">
            <label class="form-label fw-bold">Number of Floors</label>
            <select class="form-select border-dark" id="no_of_floors" name="no_of_floors">
                <?php for ($i = 1; $i <= 10; $i++): ?>
                    <option value="<?= $i ?>" <?= (isset($estimate['no_of_floors']) && $estimate['no_of_floors'] == $i) ? 'selected' : '' ?>>
                        <?= $i ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
    </div>

    <!-- Master-Detail Layout -->
    <div class="row">
        <!-- Sidebar for Navigation -->
        <div class="col-md-3 border-end">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold m-0"><i class="bi bi-list-task"></i> Rooms</h6>
            </div>
            <div id="roomNav" class="list-group list-group-flush sticky-top"
                style="top: 20px; max-height: 80vh; overflow-y: auto;">
                <!-- JS will populate: Floor Headers -> Room Links -->
            </div>
        </div>

        <!-- Main Content Area form-step -->
        <div class="col-md-9">
            <div id="floorsContainerRooms"></div>

            <!-- Empty State / Instructions -->
            <div id="roomEmptyState" class="text-center py-5 text-muted d-none">
                <i class="bi bi-arrow-left-circle display-4"></i>
                <p class="mt-2">Select a room from the left to edit.</p>
            </div>
        </div>
    </div>
    <div class="text-end mt-4">
        <button type="button" class="btn btn-dark next-step px-4">Next: Hardware <i
                class="bi bi-arrow-right"></i></button>
    </div>
</div>