<?php
// reports.php
require_once 'includes/header.php';

// Fetch tenants and houses for drop-down filters
$tenants_list = $pdo->query("SELECT id, tenant_name FROM tenants ORDER BY tenant_name ASC")->fetchAll();
$houses_list = $pdo->query("SELECT id, house_name, house_number FROM houses ORDER BY house_name ASC")->fetchAll();

$report_type = $_GET['type'] ?? '';
$filter_month = (int)($_GET['month'] ?? date('m'));
$filter_year = (int)($_GET['year'] ?? date('Y'));
$filter_tenant = (int)($_GET['tenant_id'] ?? 0);
$filter_house = (int)($_GET['house_id'] ?? 0);

$report_title = "Lease Reports Summary";
$results = [];

if (!empty($report_type)) {
    switch ($report_type) {
        case 'monthly_rent':
            $report_title = "Monthly Rent Report - " . date("F Y", mktime(0, 0, 0, $filter_month, 10, $filter_year));
            $stmt = $pdo->prepare("SELECT r.*, t.tenant_name, h.house_name, h.house_number 
                                   FROM rent_register r 
                                   JOIN tenants t ON r.tenant_id = t.id 
                                   JOIN houses h ON r.house_id = h.id 
                                   WHERE r.rent_month = ? AND r.rent_year = ? 
                                   ORDER BY h.house_name ASC");
            $stmt->execute([$filter_month, $filter_year]);
            $results = $stmt->fetchAll();
            break;

        case 'pending_rent':
            $report_title = "Pending Rent Report (Outstanding)";
            $stmt = $pdo->prepare("SELECT r.*, t.tenant_name, h.house_name, h.house_number 
                                   FROM rent_register r 
                                   JOIN tenants t ON r.tenant_id = t.id 
                                   JOIN houses h ON r.house_id = h.id 
                                   WHERE r.balance > 0 
                                   ORDER BY r.rent_year DESC, r.rent_month DESC");
            $stmt->execute();
            $results = $stmt->fetchAll();
            break;

        case 'paid_rent':
            $report_title = "Paid Rent Report (Settled)";
            $stmt = $pdo->prepare("SELECT r.*, t.tenant_name, h.house_name, h.house_number 
                                   FROM rent_register r 
                                   JOIN tenants t ON r.tenant_id = t.id 
                                   JOIN houses h ON r.house_id = h.id 
                                   WHERE r.status = 'Paid' 
                                   ORDER BY r.rent_year DESC, r.rent_month DESC");
            $stmt->execute();
            $results = $stmt->fetchAll();
            break;

        case 'tenant_ledger':
            if ($filter_tenant > 0) {
                $t_stmt = $pdo->prepare("SELECT tenant_name, cnic FROM tenants WHERE id = ?");
                $t_stmt->execute([$filter_tenant]);
                $t_profile = $t_stmt->fetch();
                $report_title = "Tenant Ledger - " . sanitize($t_profile['tenant_name'] ?? 'Unknown');
                
                $stmt = $pdo->prepare("SELECT r.*, h.house_name, h.house_number 
                                       FROM rent_register r 
                                       JOIN houses h ON r.house_id = h.id 
                                       WHERE r.tenant_id = ? 
                                       ORDER BY r.rent_year ASC, r.rent_month ASC");
                $stmt->execute([$filter_tenant]);
                $results = $stmt->fetchAll();
            }
            break;

        case 'house_ledger':
            if ($filter_house > 0) {
                $h_stmt = $pdo->prepare("SELECT house_name, house_number FROM houses WHERE id = ?");
                $h_stmt->execute([$filter_house]);
                $h_profile = $h_stmt->fetch();
                $report_title = "House Ledger - " . sanitize(($h_profile['house_name'] ?? '') . ' (' . ($h_profile['house_number'] ?? '') . ')');
                
                $stmt = $pdo->prepare("SELECT r.*, t.tenant_name 
                                       FROM rent_register r 
                                       JOIN tenants t ON r.tenant_id = t.id 
                                       WHERE r.house_id = ? 
                                       ORDER BY r.rent_year DESC, r.rent_month DESC");
                $stmt->execute([$filter_house]);
                $results = $stmt->fetchAll();
            }
            break;

        case 'water_bill':
            $report_title = "Water Bill Report - " . date("F Y", mktime(0, 0, 0, $filter_month, 10, $filter_year));
            $stmt = $pdo->prepare("SELECT r.*, t.tenant_name, t.water_bill_type, h.house_name, h.house_number 
                                   FROM rent_register r 
                                   JOIN tenants t ON r.tenant_id = t.id 
                                   JOIN houses h ON r.house_id = h.id 
                                   WHERE r.rent_month = ? AND r.rent_year = ? 
                                   ORDER BY h.house_name ASC");
            $stmt->execute([$filter_month, $filter_year]);
            $results = $stmt->fetchAll();
            break;

        case 'outstanding_balance':
            $report_title = "Outstanding Balances Summary";
            $stmt = $pdo->prepare("SELECT t.tenant_name, t.mobile, h.house_name, h.house_number, SUM(r.rent_amount + r.water_bill - r.received_amount) as total_outstanding 
                                   FROM tenants t 
                                   JOIN houses h ON t.house_id = h.id 
                                   JOIN rent_register r ON r.tenant_id = t.id 
                                   GROUP BY t.id 
                                   HAVING total_outstanding > 0 
                                   ORDER BY total_outstanding DESC");
            $stmt->execute();
            $results = $stmt->fetchAll();
            break;

        case 'yearly_collection':
            $report_title = "Yearly Collection Report - Year " . $filter_year;
            $stmt = $pdo->prepare("SELECT r.rent_month, 
                                          SUM(r.rent_amount) as total_rent, 
                                          SUM(r.water_bill) as total_water, 
                                          SUM(r.received_amount) as total_received, 
                                          SUM(r.balance) as total_balance 
                                   FROM rent_register r 
                                   WHERE r.rent_year = ? 
                                   GROUP BY r.rent_month 
                                   ORDER BY r.rent_month ASC");
            $stmt->execute([$filter_year]);
            $results = $stmt->fetchAll();
            break;
    }
}
?>

<div class="mb-4 no-print">
    <h3 class="fw-bold text-dark mb-1">Reports & Analytics</h3>
    <p class="text-secondary small">Filter transactions, check occupancy, audit ledger, and download records</p>
</div>

<!-- Filters Panel -->
<div class="card mb-4 no-print">
    <div class="card-header bg-light">
        <span class="small fw-semibold text-secondary"><i class="fa-solid fa-filter me-2"></i>Report Options & Parameters</span>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="reports.php">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Select Report Type</label>
                    <select name="type" id="report_type_select" class="form-select" required>
                        <option value="">-- Select Report --</option>
                        <option value="monthly_rent" <?php echo $report_type === 'monthly_rent' ? 'selected' : ''; ?>>Monthly Rent Report</option>
                        <option value="pending_rent" <?php echo $report_type === 'pending_rent' ? 'selected' : ''; ?>>Pending Rent Report</option>
                        <option value="paid_rent" <?php echo $report_type === 'paid_rent' ? 'selected' : ''; ?>>Paid Rent Report</option>
                        <option value="tenant_ledger" <?php echo $report_type === 'tenant_ledger' ? 'selected' : ''; ?>>Tenant Ledger</option>
                        <option value="house_ledger" <?php echo $report_type === 'house_ledger' ? 'selected' : ''; ?>>House Ledger</option>
                        <option value="water_bill" <?php echo $report_type === 'water_bill' ? 'selected' : ''; ?>>Water Bill Report</option>
                        <option value="outstanding_balance" <?php echo $report_type === 'outstanding_balance' ? 'selected' : ''; ?>>Outstanding Balance Report</option>
                        <option value="yearly_collection" <?php echo $report_type === 'yearly_collection' ? 'selected' : ''; ?>>Yearly Collection Report</option>
                    </select>
                </div>

                <!-- Monthly Filters -->
                <div class="col-md-2 filter-group d-none" id="group-month">
                    <label class="form-label small fw-semibold text-secondary">Month</label>
                    <select name="month" class="form-select">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $filter_month === $m ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 10)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <!-- Year Filters -->
                <div class="col-md-2 filter-group d-none" id="group-year">
                    <label class="form-label small fw-semibold text-secondary">Year</label>
                    <select name="year" class="form-select">
                        <?php for ($y = date('Y') - 5; $y <= date('Y') + 2; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo $filter_year === $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <!-- Tenant Filter -->
                <div class="col-md-4 filter-group d-none" id="group-tenant">
                    <label class="form-label small fw-semibold text-secondary">Select Tenant</label>
                    <select name="tenant_id" class="form-select">
                        <option value="">-- Choose Tenant --</option>
                        <?php foreach ($tenants_list as $t): ?>
                            <option value="<?php echo $t['id']; ?>" <?php echo $filter_tenant === (int)$t['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($t['tenant_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- House Filter -->
                <div class="col-md-4 filter-group d-none" id="group-house">
                    <label class="form-label small fw-semibold text-secondary">Select House</label>
                    <select name="house_id" class="form-select">
                        <option value="">-- Choose House --</option>
                        <?php foreach ($houses_list as $h): ?>
                            <option value="<?php echo $h['id']; ?>" <?php echo $filter_house === (int)$h['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($h['house_name'] . ' (' . $h['house_number'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-3">
                        <i class="fa-solid fa-search me-1"></i>Generate
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Report Output -->
<?php if (!empty($report_type)): ?>
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="fw-bold text-dark mb-0 fs-6"><?php echo $report_title; ?></h5>
            
            <div class="no-print d-flex gap-2">
                <button class="btn btn-sm btn-outline-success" onclick="exportReportToCSV();">
                    <i class="fa-solid fa-file-excel me-1"></i>Export Excel
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="window.print();">
                    <i class="fa-solid fa-print me-1"></i>Print PDF
                </button>
            </div>
        </div>
        
        <div class="card-body p-4">
            <!-- Printable Header info (Only visible during print) -->
            <div class="d-none d-print-block mb-4 text-center">
                <h3 class="fw-bold mb-0">Rental Management System</h3>
                <h5 class="text-secondary"><?php echo $report_title; ?></h5>
                <p class="small text-muted">Generated on <?php echo date('d-M-Y H:i'); ?></p>
                <hr>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle" id="report-table-output">
                    
                    <?php if ($report_type === 'outstanding_balance'): ?>
                        <thead>
                            <tr class="table-light">
                                <th>Tenant Name</th>
                                <th>Contact Number</th>
                                <th>Assigned House</th>
                                <th>Total Outstanding Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                                $total_bal = 0; 
                                foreach ($results as $row): 
                                    $total_bal += $row['total_outstanding'];
                            ?>
                                <tr>
                                    <td><strong><?php echo sanitize($row['tenant_name']); ?></strong></td>
                                    <td><?php echo sanitize($row['mobile']); ?></td>
                                    <td><?php echo sanitize($row['house_name'] . ' (' . $row['house_number'] . ')'); ?></td>
                                    <td class="text-danger fw-bold">Rs. <?php echo number_format($row['total_outstanding'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-light fw-bold">
                                <td colspan="3" class="text-end">Total Outstanding:</td>
                                <td class="text-danger fs-6">Rs. <?php echo number_format($total_bal, 2); ?></td>
                            </tr>
                        </tbody>

                    <?php elseif ($report_type === 'yearly_collection'): ?>
                        <thead>
                            <tr class="table-light">
                                <th>Month</th>
                                <th>Total Calculated Rent</th>
                                <th>Total Water Bill</th>
                                <th>Total Collected Amount</th>
                                <th>Total Outstanding Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                                $sum_rent = 0; $sum_water = 0; $sum_rec = 0; $sum_bal = 0;
                                foreach ($results as $row): 
                                    $monthObj = DateTime::createFromFormat('!m', $row['rent_month']);
                                    $monthName = $monthObj->format('F');
                                    
                                    $sum_rent += $row['total_rent'];
                                    $sum_water += $row['total_water'];
                                    $sum_rec += $row['total_received'];
                                    $sum_bal += $row['total_balance'];
                            ?>
                                <tr>
                                    <td><strong><?php echo $monthName; ?></strong></td>
                                    <td>Rs. <?php echo number_format($row['total_rent'], 2); ?></td>
                                    <td>Rs. <?php echo number_format($row['total_water'], 2); ?></td>
                                    <td class="text-success fw-bold">Rs. <?php echo number_format($row['total_received'], 2); ?></td>
                                    <td class="text-danger fw-bold">Rs. <?php echo number_format($row['total_balance'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-light fw-bold">
                                <td>Year Total:</td>
                                <td>Rs. <?php echo number_format($sum_rent, 2); ?></td>
                                <td>Rs. <?php echo number_format($sum_water, 2); ?></td>
                                <td class="text-success">Rs. <?php echo number_format($sum_rec, 2); ?></td>
                                <td class="text-danger">Rs. <?php echo number_format($sum_bal, 2); ?></td>
                            </tr>
                        </tbody>

                    <?php else: ?>
                        <!-- Default standard columns: monthly_rent, pending_rent, paid_rent, tenant_ledger, house_ledger, water_bill -->
                        <thead>
                            <tr class="table-light">
                                <?php if ($report_type !== 'tenant_ledger'): ?>
                                    <th>Tenant</th>
                                <?php endif; ?>
                                <?php if ($report_type !== 'house_ledger'): ?>
                                    <th>House / Room</th>
                                <?php endif; ?>
                                <?php if ($report_type === 'water_bill'): ?>
                                    <th>Billing Type</th>
                                <?php endif; ?>
                                <th>Month</th>
                                <th>Rent Amount</th>
                                <th>Water Bill</th>
                                <th>Prev. Balance</th>
                                <th>Total Due</th>
                                <th>Amount Paid</th>
                                <th>Outstanding</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                                $sum_rent = 0; $sum_water = 0; $sum_due = 0; $sum_rec = 0; $sum_bal = 0;
                                foreach ($results as $row): 
                                    $monthObj = DateTime::createFromFormat('!m', $row['rent_month']);
                                    $monthName = $monthObj->format('M') . ' ' . $row['rent_year'];

                                    $total_row_due = $row['rent_amount'] + $row['water_bill'] + $row['previous_balance'];

                                    $sum_rent += $row['rent_amount'];
                                    $sum_water += $row['water_bill'];
                                    $sum_due += $total_row_due;
                                    $sum_rec += $row['received_amount'];
                                    $sum_bal += $row['balance'];
                            ?>
                                <tr>
                                    <?php if ($report_type !== 'tenant_ledger'): ?>
                                        <td><strong><?php echo sanitize($row['tenant_name']); ?></strong></td>
                                    <?php endif; ?>
                                    <?php if ($report_type !== 'house_ledger'): ?>
                                        <td><?php echo sanitize($row['house_name'] . ' (' . $row['house_number'] . ')'); ?></td>
                                    <?php endif; ?>
                                    <?php if ($report_type === 'water_bill'): ?>
                                        <td><?php echo sanitize($row['water_bill_type'] ?? 'Fixed'); ?></td>
                                    <?php endif; ?>
                                    <td><?php echo $monthName; ?></td>
                                    <td>Rs. <?php echo number_format($row['rent_amount'], 2); ?></td>
                                    <td>Rs. <?php echo number_format($row['water_bill'], 2); ?></td>
                                    <td>Rs. <?php echo number_format($row['previous_balance'], 2); ?></td>
                                    <td><strong>Rs. <?php echo number_format($total_row_due, 2); ?></strong></td>
                                    <td class="text-success">Rs. <?php echo number_format($row['received_amount'], 2); ?></td>
                                    <td class="text-danger fw-bold">Rs. <?php echo number_format($row['balance'], 2); ?></td>
                                    <td>
                                        <?php if ($row['status'] === 'Paid'): ?>
                                            <span class="badge bg-light-success text-success">Paid</span>
                                        <?php elseif ($row['status'] === 'Partial'): ?>
                                            <span class="badge bg-light-warning text-warning">Partial</span>
                                        <?php else: ?>
                                            <span class="badge bg-light-danger text-danger">Unpaid</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-light fw-bold text-center">
                                <?php 
                                    $col_span = 1;
                                    if ($report_type !== 'tenant_ledger') $col_span++;
                                    if ($report_type !== 'house_ledger') $col_span++;
                                    if ($report_type === 'water_bill') $col_span++;
                                ?>
                                <td colspan="<?php echo $col_span; ?>" class="text-end">Summary Totals:</td>
                                <td>Rs. <?php echo number_format($sum_rent, 2); ?></td>
                                <td>Rs. <?php echo number_format($sum_water, 2); ?></td>
                                <td>-</td>
                                <td>Rs. <?php echo number_format($sum_due, 2); ?></td>
                                <td class="text-success">Rs. <?php echo number_format($sum_rec, 2); ?></td>
                                <td class="text-danger">Rs. <?php echo number_format($sum_bal, 2); ?></td>
                                <td>-</td>
                            </tr>
                        </tbody>
                    <?php endif; ?>

                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var typeSelect = document.getElementById('report_type_select');
    
    function toggleFilterGroups() {
        var type = typeSelect.value;
        // Hide all
        document.querySelectorAll('.filter-group').forEach(el => el.classList.add('d-none'));
        
        if (type === 'monthly_rent' || type === 'water_bill') {
            document.getElementById('group-month').classList.remove('d-none');
            document.getElementById('group-year').classList.remove('d-none');
        } else if (type === 'tenant_ledger') {
            document.getElementById('group-tenant').classList.remove('d-none');
        } else if (type === 'house_ledger') {
            document.getElementById('group-house').classList.remove('d-none');
        } else if (type === 'yearly_collection') {
            document.getElementById('group-year').classList.remove('d-none');
        }
    }
    
    typeSelect.addEventListener('change', toggleFilterGroups);
    toggleFilterGroups(); // Run on init
});

// CSV Export Script
function exportReportToCSV() {
    var type = '<?php echo $report_type; ?>';
    var filename = type + "_report_" + new Date().toISOString().substring(0, 10) + ".csv";
    
    var csv = [];
    var rows = document.querySelectorAll("#report-table-output tr");
    
    for (var i = 0; i < rows.length; i++) {
        var row = [];
        var cols = rows[i].querySelectorAll("td, th");
        
        for (var j = 0; j < cols.length; j++) {
            // Remove Rs, badge labels, commas inside currency, formatting
            var text = cols[j].innerText.trim();
            // Clear newlines
            text = text.replace(/(\r\n|\n|\r)/gm, " ");
            // Escape double quotes
            text = text.replace(/"/g, '""');
            row.push('"' + text + '"');
        }
        
        csv.push(row.join(","));        
    }

    var csvFile = new Blob([csv.join("\n")], {type: "text/csv;charset=utf-8;"});
    var downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<?php require_once 'includes/footer.php'; ?>
