<?php
// tenants.php
require_once 'includes/header.php';

// Fetch all tenants
$stmt = $pdo->query("SELECT t.*, h.house_name, h.house_number FROM tenants t JOIN houses h ON t.house_id = h.id ORDER BY t.id DESC");
$tenants = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Tenant Registry</h3>
        <p class="text-secondary small">Register new tenants, assign vacant houses, and configure rental terms</p>
    </div>
    <button class="btn btn-primary rounded-3 px-3 py-2" id="add-tenant-btn">
        <i class="fa-solid fa-plus me-2"></i>Register Tenant
    </button>
</div>

<div class="card">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable w-100" id="tenants-table">
                <thead>
                    <tr>
                        <th>Tenant Name</th>
                        <th>House Assigned</th>
                        <th>Mobile Number</th>
                        <th>CNIC</th>
                        <th>Joining Date</th>
                        <th>Monthly Rent</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenants as $tenant): ?>
                        <tr>
                            <td><strong><?php echo sanitize($tenant['tenant_name']); ?></strong></td>
                            <td>
                                <span class="badge bg-light text-dark fw-semibold">
                                    <?php echo sanitize($tenant['house_name'] . ' (' . $tenant['house_number'] . ')'); ?>
                                </span>
                            </td>
                            <td><?php echo sanitize($tenant['mobile']); ?></td>
                            <td><?php echo sanitize($tenant['cnic']); ?></td>
                            <td><?php echo date('d-M-Y', strtotime($tenant['joining_date'])); ?></td>
                            <td><strong><?php echo format_currency($tenant['monthly_rent']); ?></strong></td>
                            <td>
                                <?php if ($tenant['status'] === 'Active'): ?>
                                    <span class="badge bg-light-success text-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-light-danger text-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-secondary view-tenant-details-btn" 
                                            data-id="<?php echo $tenant['id']; ?>"
                                            data-name="<?php echo sanitize($tenant['tenant_name']); ?>"
                                            data-father="<?php echo sanitize($tenant['father_name']); ?>"
                                            data-cnic="<?php echo sanitize($tenant['cnic']); ?>"
                                            data-mobile="<?php echo sanitize($tenant['mobile']); ?>"
                                            data-altmobile="<?php echo sanitize($tenant['alternate_mobile']); ?>"
                                            data-address="<?php echo sanitize($tenant['address']); ?>"
                                            data-join="<?php echo $tenant['joining_date']; ?>"
                                            data-rent="<?php echo $tenant['monthly_rent']; ?>"
                                            data-deposit="<?php echo $tenant['security_deposit']; ?>"
                                            data-due-day="<?php echo $tenant['rent_due_day']; ?>"
                                            data-increase-after="<?php echo $tenant['rent_increase_after_months']; ?>"
                                            data-increase-amt="<?php echo $tenant['rent_increase_amount']; ?>"
                                            data-water-type="<?php echo $tenant['water_bill_type']; ?>"
                                            data-water-bill="<?php echo $tenant['default_water_bill']; ?>"
                                            data-status="<?php echo $tenant['status']; ?>"
                                            data-notes="<?php echo sanitize($tenant['notes']); ?>"
                                            data-house="<?php echo sanitize($tenant['house_name'] . ' (' . $tenant['house_number'] . ')'); ?>"
                                            title="View Details">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary edit-tenant-btn" data-id="<?php echo $tenant['id']; ?>" title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <?php if (is_admin()): ?>
                                        <button class="btn btn-sm btn-outline-danger delete-tenant-btn" data-id="<?php echo $tenant['id']; ?>" title="Delete">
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

<!-- Add / Edit Tenant Modal -->
<div class="modal fade" id="tenantModal" tabindex="-1" aria-labelledby="tenantModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tenantModalLabel">Register Tenant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="tenant-form">
                <input type="hidden" name="id" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <!-- House Assignment -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Assign House *</label>
                            <select name="house_id" class="form-select" required>
                                <!-- Loaded dynamically via AJAX -->
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Tenant Full Name *</label>
                            <input type="text" name="tenant_name" class="form-control" placeholder="Tenant name" required>
                        </div>
                        
                        <!-- Personal Info -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Father's Name *</label>
                            <input type="text" name="father_name" class="form-control" placeholder="Father's name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">CNIC / ID Number *</label>
                            <input type="text" name="cnic" class="form-control" placeholder="e.g. 37405-1234567-8" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Mobile Number *</label>
                            <input type="text" name="mobile" class="form-control" placeholder="Primary contact" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Alternate Mobile</label>
                            <input type="text" name="alternate_mobile" class="form-control" placeholder="Secondary contact">
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Permanent Address *</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Permanent address details" required></textarea>
                        </div>

                        <!-- Rent & Dates -->
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Joining Date *</label>
                            <input type="date" name="joining_date" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Rent Due Day of Month *</label>
                            <input type="number" name="rent_due_day" class="form-control" min="1" max="31" value="5" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Tenant Status</label>
                            <select name="status" class="form-select">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Monthly Starting Rent (Rs.) *</label>
                            <input type="number" step="0.01" name="monthly_rent" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Security Deposit (Rs.) *</label>
                            <input type="number" step="0.01" name="security_deposit" class="form-control" min="0" required>
                        </div>

                        <!-- Rent Increase Setup -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Rent Increase After (Months) *</label>
                            <input type="number" name="rent_increase_after_months" class="form-control" min="0" value="12" placeholder="e.g. 12" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Rent Increase Amount (Rs.) *</label>
                            <input type="number" step="0.01" name="rent_increase_amount" class="form-control" min="0" value="0" placeholder="e.g. 2000" required>
                        </div>

                        <!-- Water bill details -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Water Bill Type *</label>
                            <select name="water_bill_type" class="form-select">
                                <option value="Fixed">Fixed Amount</option>
                                <option value="Meter Reading">Meter Reading</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Initial/Default Water Bill (Rs.) *</label>
                            <input type="number" step="0.01" name="default_water_bill" class="form-control" min="0" value="500" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Additional details, references or documents"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-save me-1"></i>Save Tenant</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Tenant Details Modal -->
<div class="modal fade" id="viewTenantModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tenant Profile Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="fw-bold border-bottom pb-2 mb-3 text-secondary"><i class="fa-solid fa-user me-2"></i>Personal Info</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <th class="text-muted w-40">Full Name:</th>
                                <td id="view_t_name" class="fw-semibold text-dark"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Father's Name:</th>
                                <td id="view_t_father"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">CNIC:</th>
                                <td id="view_t_cnic" class="fw-semibold text-dark"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Mobile:</th>
                                <td id="view_t_mobile" class="fw-semibold text-dark"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Alternate Mobile:</th>
                                <td id="view_t_altmobile"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Permanent Address:</th>
                                <td id="view_t_address" class="text-wrap"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold border-bottom pb-2 mb-3 text-secondary"><i class="fa-solid fa-file-contract me-2"></i>Lease Config</h6>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <th class="text-muted w-45">Assigned House:</th>
                                <td id="view_t_house" class="fw-bold text-primary"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Joining Date:</th>
                                <td id="view_t_join"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Current Rent:</th>
                                <td id="view_t_rent" class="text-success fw-bold"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Security Deposit:</th>
                                <td id="view_t_deposit" class="fw-semibold text-dark"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Rent Due Day:</th>
                                <td id="view_t_due_day" class="fw-semibold"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Rent Increase:</th>
                                <td id="view_t_increase"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Water Bill Type:</th>
                                <td id="view_t_water"></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Status:</th>
                                <td id="view_t_status"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-12">
                        <h6 class="fw-bold border-bottom pb-2 mb-3 text-secondary"><i class="fa-solid fa-clipboard me-2"></i>Notes</h6>
                        <div id="view_t_notes" class="bg-light p-3 rounded text-dark text-wrap small" style="min-height: 50px;"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    $(document).on('click', '.view-tenant-details-btn', function () {
        var btn = $(this);
        $('#view_t_name').text(btn.data('name'));
        $('#view_t_father').text(btn.data('father'));
        $('#view_t_cnic').text(btn.data('cnic'));
        $('#view_t_mobile').text(btn.data('mobile'));
        $('#view_t_altmobile').text(btn.data('altmobile') || 'N/A');
        $('#view_t_address').text(btn.data('address'));
        
        var joinDate = new Date(btn.data('join'));
        $('#view_t_join').text(joinDate.toLocaleDateString('en-US', { day: 'numeric', month: 'short', year: 'numeric' }));
        
        $('#view_t_rent').text('Rs. ' + parseFloat(btn.data('rent')).toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#view_t_deposit').text('Rs. ' + parseFloat(btn.data('deposit')).toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#view_t_due_day').text('Every ' + btn.data('due-day') + 'th of month');
        
        var incAmt = parseFloat(btn.data('increase-amt'));
        var incAfter = parseInt(btn.data('increase-after'));
        if (incAmt > 0 && incAfter > 0) {
            $('#view_t_increase').text('Rs. ' + incAmt.toLocaleString() + ' increase every ' + incAfter + ' months');
        } else {
            $('#view_t_increase').text('No automatic rent increase configured');
        }
        
        var waterBill = parseFloat(btn.data('water-bill'));
        var waterType = btn.data('water-type');
        $('#view_t_water').text(waterType + ' (Rs. ' + waterBill.toLocaleString() + ' default)');
        
        $('#view_t_house').text(btn.data('house'));
        $('#view_t_notes').text(btn.data('notes') || 'No additional profile notes.');

        var status = btn.data('status');
        var badge = (status === 'Active') 
            ? '<span class="badge bg-light-success text-success">Active</span>' 
            : '<span class="badge bg-light-danger text-danger">Inactive</span>';
        $('#view_t_status').html(badge);

        var myModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('viewTenantModal'));
        myModal.show();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
