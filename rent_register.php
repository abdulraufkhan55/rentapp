<?php
// rent_register.php
require_once 'includes/header.php';

// Fetch all houses with active tenants (for the dropdown filter)
$stmt = $pdo->query("SELECT h.*, t.id as tenant_id, t.tenant_name 
                     FROM houses h 
                     JOIN tenants t ON t.house_id = h.id 
                     WHERE t.status = 'Active' 
                     ORDER BY h.house_name ASC");
$houses = $stmt->fetchAll();
?>

<div class="mb-4">
    <h3 class="fw-bold text-dark mb-1">Rent Register</h3>
    <p class="text-secondary small">Generate rent ledger entries automatically, edit monthly water bills, and record payments</p>
</div>

<!-- House Selector Filter -->
<div class="card mb-4">
    <div class="card-body p-4">
        <div class="row align-items-center">
            <div class="col-md-3">
                <label for="house_select" class="form-label small fw-semibold text-secondary">Select Property / House</label>
            </div>
            <div class="col-md-6">
                <select id="house_select" class="form-select border-primary-subtle py-2">
                    <option value="">-- Choose Occupied House --</option>
                    <?php foreach ($houses as $house): ?>
                        <option value="<?php echo $house['id']; ?>" data-tenant="<?php echo $house['tenant_id']; ?>">
                            <?php echo sanitize($house['house_name'] . ' (' . $house['house_number'] . ') - Tenant: ' . $house['tenant_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Tenant Profile Information (Populated via AJAX) -->
<div class="card mb-4 d-none" id="tenant-profile-card">
    <div class="card-header bg-light">
        <span class="small fw-semibold text-secondary"><i class="fa-solid fa-user-tie me-2"></i>Tenant Information Details</span>
    </div>
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="small text-secondary">Tenant Name</div>
                <div class="fw-bold text-dark fs-5" id="prof_tenant_name">--</div>
            </div>
            <div class="col-md-4">
                <div class="small text-secondary">CNIC / ID</div>
                <div class="fw-semibold text-dark fs-6" id="prof_cnic">--</div>
            </div>
            <div class="col-md-4">
                <div class="small text-secondary">Mobile Number</div>
                <div class="fw-semibold text-dark fs-6" id="prof_mobile">--</div>
            </div>
            <div class="col-md-4 border-top pt-2">
                <div class="small text-secondary">House Location</div>
                <div class="fw-semibold text-primary fs-6" id="prof_house_name">--</div>
            </div>
            <div class="col-md-4 border-top pt-2">
                <div class="small text-secondary">Current Base Rent</div>
                <div class="fw-bold text-success fs-6" id="prof_current_rent">--</div>
            </div>
            <div class="col-md-4 border-top pt-2">
                <div class="small text-secondary">Monthly Water Bill</div>
                <div class="fw-semibold text-dark fs-6" id="prof_water">--</div>
            </div>
        </div>
    </div>
</div>

<!-- Month-Wise Rent Register Table (Populated via AJAX) -->
<div class="card d-none" id="register-table-card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <span class="small fw-semibold text-secondary"><i class="fa-solid fa-list-ol me-2"></i>Rent Records (Chronological Ledger)</span>
        <button class="btn btn-sm btn-outline-primary shadow-sm" id="print-ledger-btn">
            <i class="fa-solid fa-print me-1"></i>Print Ledger
        </button>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle w-100" id="register-table">
                <thead>
                    <tr class="table-light">
                        <th>Month</th>
                        <th>Base Rent</th>
                        <th>Water Bill</th>
                        <th>Prev. Balance</th>
                        <th>Total Due</th>
                        <th>Paid Amount</th>
                        <th>Balance Due</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="register-tbody">
                    <!-- Loaded dynamically via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Receive Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="paymentModalLabel">
                    Receive Payment - <span id="pay_month_title" class="text-primary"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="payment-form">
                <input type="hidden" name="register_id" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Base Rent (Rs.)</label>
                            <input type="number" id="pay_rent_amount" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Water Bill (Rs.)</label>
                            <input type="number" step="0.01" name="water_bill" id="pay_water_bill" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Previous Balance (Rs.)</label>
                            <input type="number" id="pay_prev_balance" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Remaining Due (Rs.)</label>
                            <input type="number" id="pay_total_due" class="form-control bg-light" readonly>
                        </div>
                        
                        <hr class="my-2">
                        
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Received Amount (Rs.) *</label>
                            <input type="number" step="0.01" name="received_amount" class="form-control border-primary fw-bold text-success" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Payment Date *</label>
                            <input type="date" name="payment_date" class="form-control" required>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Payment Method *</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="EasyPaisa">EasyPaisa</option>
                                <option value="JazzCash">JazzCash</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Remarks / Notes</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="e.g. Paid in full, short on water bill..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-receipt me-1"></i>Save & Print</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
