<?php
// houses.php
require_once 'includes/header.php';

// Fetch all houses
$stmt = $pdo->query("SELECT * FROM houses ORDER BY id DESC");
$houses = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">House Management</h3>
        <p class="text-secondary small">Add, update, or remove properties from the system</p>
    </div>
    <button class="btn btn-primary rounded-3 px-3 py-2" id="add-house-btn">
        <i class="fa-solid fa-plus me-2"></i>Add House
    </button>
</div>

<div class="card">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable w-100" id="houses-table">
                <thead>
                    <tr>
                        <th>House Name</th>
                        <th>Number</th>
                        <th>Floor</th>
                        <th>Rooms</th>
                        <th>Monthly Base Rent</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($houses as $house): ?>
                        <tr>
                            <td><strong><?php echo sanitize($house['house_name']); ?></strong></td>
                            <td><span class="badge bg-light text-dark"><?php echo sanitize($house['house_number']); ?></span></td>
                            <td><?php echo sanitize($house['floor']); ?></td>
                            <td><?php echo sanitize($house['rooms']); ?></td>
                            <td><strong><?php echo format_currency($house['base_rent']); ?></strong></td>
                            <td>
                                <?php if ($house['status'] === 'Vacant'): ?>
                                    <span class="badge bg-light-warning text-warning">Vacant</span>
                                <?php else: ?>
                                    <span class="badge bg-light-success text-success">Occupied</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-secondary view-house-details-btn" 
                                            data-id="<?php echo $house['id']; ?>"
                                            data-name="<?php echo sanitize($house['house_name']); ?>"
                                            data-number="<?php echo sanitize($house['house_number']); ?>"
                                            data-address="<?php echo sanitize($house['address']); ?>"
                                            data-floor="<?php echo sanitize($house['floor']); ?>"
                                            data-rooms="<?php echo $house['rooms']; ?>"
                                            data-rent="<?php echo $house['base_rent']; ?>"
                                            data-deposit="<?php echo $house['security_deposit']; ?>"
                                            data-status="<?php echo $house['status']; ?>"
                                            data-notes="<?php echo sanitize($house['notes']); ?>"
                                            title="View Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary edit-house-btn" data-id="<?php echo $house['id']; ?>" title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <?php if (is_admin()): ?>
                                        <button class="btn btn-sm btn-outline-danger delete-house-btn" data-id="<?php echo $house['id']; ?>" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit House Modal -->
<div class="modal fade" id="houseModal" tabindex="-1" aria-labelledby="houseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="houseModalLabel">Add New House</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="house-form">
                <input type="hidden" name="id" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">House Name *</label>
                            <input type="text" name="house_name" class="form-control" placeholder="e.g. Lavender Villa" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">House Number *</label>
                            <input type="text" name="house_number" class="form-control" placeholder="e.g. H-401" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Address *</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Complete address details" required></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Floor *</label>
                            <input type="text" name="floor" class="form-control" placeholder="e.g. Ground, 1st" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Number of Rooms *</label>
                            <input type="number" name="rooms" class="form-control" min="1" placeholder="e.g. 3" required>
                        </div>
                        <div class="col-md-4 d-none" id="house-status-container">
                            <label class="form-label small fw-semibold text-secondary">House Status</label>
                            <select name="status" class="form-select">
                                <option value="Vacant">Vacant</option>
                                <option value="Occupied">Occupied</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Monthly Base Rent (Rs.) *</label>
                            <input type="number" step="0.01" name="base_rent" class="form-control" min="0" placeholder="e.g. 15000" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Security Deposit (Rs.) *</label>
                            <input type="number" step="0.01" name="security_deposit" class="form-control" min="0" placeholder="e.g. 30000" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Any structural or historical notes"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-save me-1"></i>Save House</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View House Details Modal -->
<div class="modal fade" id="viewHouseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">House Specifications</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <table class="table table-bordered mb-0">
                    <tr>
                        <th class="bg-light text-secondary w-40">House Name</th>
                        <td id="view_house_name" class="fw-semibold"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">House Number</th>
                        <td id="view_house_number"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Floor</th>
                        <td id="view_floor"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Rooms</th>
                        <td id="view_rooms"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Base Rent</th>
                        <td id="view_base_rent" class="text-success fw-bold"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Security Deposit</th>
                        <td id="view_security_deposit" class="text-dark fw-semibold"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Status</th>
                        <td id="view_status"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Address</th>
                        <td id="view_address" class="text-wrap"></td>
                    </tr>
                    <tr>
                        <th class="bg-light text-secondary">Notes</th>
                        <td id="view_notes" class="text-wrap"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// We add a quick inline script to bind the View Details button which doesn't require backend fetch since the attributes are populated in PHP.
document.addEventListener('DOMContentLoaded', function () {
    $(document).on('click', '.view-house-details-btn', function () {
        var btn = $(this);
        $('#view_house_name').text(btn.data('name'));
        $('#view_house_number').text(btn.data('number'));
        $('#view_floor').text(btn.data('floor'));
        $('#view_rooms').text(btn.data('rooms'));
        $('#view_base_rent').text('Rs. ' + parseFloat(btn.data('rent')).toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#view_security_deposit').text('Rs. ' + parseFloat(btn.data('deposit')).toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#view_address').text(btn.data('address'));
        $('#view_notes').text(btn.data('notes') || 'No additional notes.');

        var status = btn.data('status');
        var badge = (status === 'Vacant') 
            ? '<span class="badge bg-light-warning text-warning">Vacant</span>' 
            : '<span class="badge bg-light-success text-success">Occupied</span>';
        $('#view_status').html(badge);

        var myModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('viewHouseModal'));
        myModal.show();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
