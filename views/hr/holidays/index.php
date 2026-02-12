<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Company Holidays</h5>

                    <form class="d-flex gap-2" method="GET">
                        <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php for ($y = date('Y') - 1; $y <= date('Y') + 2; $y++): ?>
                                <option value="<?= $y ?>" <?= $selectedYear == $y ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <form action="<?= BASE_PATH ?>/hr/holidays/store" method="POST" class="row g-3 mb-4 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Date</label>
                        <input type="date" name="date" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold">Description</label>
                        <input type="text" name="description" class="form-control" placeholder="e.g. Independence Day"
                            required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Add Holiday</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Description</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($holidays)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No holidays found for
                                        <?= $selectedYear ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($holidays as $h): ?>
                                    <tr>
                                        <td>
                                            <?= date('d M Y', strtotime($h['holiday_date'])) ?>
                                        </td>
                                        <td>
                                            <?= date('l', strtotime($h['holiday_date'])) ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($h['description']) ?>
                                        </td>
                                        <td class="text-end">
                                            <form action="<?= BASE_PATH ?>/hr/holidays/delete" method="POST"
                                                onsubmit="return confirm('Delete this holiday?')">
                                                <input type="hidden" name="id" value="<?= $h['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger border-0"><i
                                                        class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>