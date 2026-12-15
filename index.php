<?php
// index.php
require_once 'includes/header.php';

// --- Dashboard Counters ---
$total_houses = $pdo->query("SELECT COUNT(*) FROM houses")->fetchColumn();
$total_tenants = $pdo->query("SELECT COUNT(*) FROM tenants WHERE status = 'Active'")->fetchColumn();
$occupied_houses = $pdo->query("SELECT COUNT(*) FROM houses WHERE status = 'Occupied'")->fetchColumn();
$vacant_houses = $pdo->query("SELECT COUNT(*) FROM houses WHERE status = 'Vacant'")->fetchColumn();

$month_collected = $pdo->query("SELECT SUM(received_amount) FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())")->fetchColumn() ?: 0.00;
$month_pending = $pdo->query("SELECT SUM(balance) FROM rent_register WHERE rent_month = MONTH(CURDATE()) AND rent_year = YEAR(CURDATE())")->fetchColumn() ?: 0.00;
$total_outstanding = $pdo->query("SELECT SUM(rent_amount + water_bill - received_amount) FROM rent_register")->fetchColumn() ?: 0.00;
$pending_water = $pdo->query("SELECT SUM(water_bill) FROM rent_register WHERE status != 'Paid'")->fetchColumn() ?: 0.00;
$year_collected = $pdo->query("SELECT SUM(received_amount) FROM payments WHERE YEAR(payment_date) = YEAR(CURDATE())")->fetchColumn() ?: 0.00;

// --- Dashboard Notifications / Alerts ---
// 1. Rent Due Today (Active tenants with rent due day = today, and current month unpaid)
$due_today = $pdo->query("SELECT t.*, h.house_name, h.house_number FROM tenants t 
                          JOIN houses h ON t.house_id = h.id 
                          JOIN rent_register r ON r.tenant_id = t.id 
                          WHERE t.status = 'Active' 
                            AND t.rent_due_day = DAY(CURDATE()) 
                            AND r.rent_month = MONTH(CURDATE()) 
                            AND r.rent_year = YEAR(CURDATE()) 
                            AND r.status != 'Paid'")->fetchAll();

// 2. Rent Overdue (Active tenants with outstanding balance in prior months)
$overdue_rent = $pdo->query("SELECT DISTINCT t.tenant_name, t.mobile, h.house_name, h.house_number, SUM(r.balance) as overdue_amount 
                             FROM tenants t 
                             JOIN houses h ON t.house_id = h.id 
                             JOIN rent_register r ON r.tenant_id = t.id 
                             WHERE t.status = 'Active' 
                               AND r.balance > 0 
                               AND (r.rent_year < YEAR(CURDATE()) OR (r.rent_year = YEAR(CURDATE()) AND r.rent_month < MONTH(CURDATE())))
                             GROUP BY t.id")->fetchAll();

// 3. Water Bill Pending (Meter Reading type tenants with 0 water bill in current month)
$water_pending_alerts = $pdo->query("SELECT t.*, h.house_name, h.house_number FROM tenants t 
                                     JOIN houses h ON t.house_id = h.id 
                                     JOIN rent_register r ON r.tenant_id = t.id 
                                     WHERE t.status = 'Active' 
                                       AND t.water_bill_type = 'Meter Reading' 
                                       AND r.rent_month = MONTH(CURDATE()) 
                                       AND r.rent_year = YEAR(CURDATE()) 
                                       AND r.water_bill = 0")->fetchAll();

// 4. Rent Increase Due (Rent hike becomes effective in the current month)
$increase_due = $pdo->query("SELECT t.*, h.house_name, h.house_number FROM tenants t 
                             JOIN houses h ON t.house_id = h.id 
                             WHERE t.status = 'Active' 
                               AND t.rent_increase_after_months > 0 
                               AND t.rent_increase_amount > 0 
                               AND ((YEAR(CURDATE()) - YEAR(t.joining_date)) * 12 + (MONTH(CURDATE()) - MONTH(t.joining_date))) % t.rent_increase_after_months = 0 
                               AND ((YEAR(CURDATE()) - YEAR(t.joining_date)) * 12 + (MONTH(CURDATE()) - MONTH(t.joining_date))) > 0")->fetchAll();

// 5. Vacant Houses Alert list
$vacant_list = $pdo->query("SELECT * FROM houses WHERE status = 'Vacant' LIMIT 5")->fetchAll();


// --- Recent Logs & Lists ---
// Recent Payments
$recent_payments = $pdo->query("SELECT p.*, t.tenant_name, h.house_name, h.house_number, r.rent_month, r.rent_year 
                                FROM payments p 
                                JOIN tenants t ON p.tenant_id = t.id 
                                JOIN houses h ON p.house_id = h.id 
                                JOIN rent_register r ON p.rent_register_id = r.id 
                                ORDER BY p.id DESC LIMIT 5")->fetchAll();

// Upcoming Rent Due List (unpaid for current month ordered by due day)
$upcoming_rent = $pdo->query("SELECT t.*, h.house_name, h.house_number, r.balance, r.status 
                              FROM tenants t 
                              JOIN houses h ON t.house_id = h.id 
                              JOIN rent_register r ON r.tenant_id = t.id 
                              WHERE t.status = 'Active' 
                                AND r.rent_month = MONTH(CURDATE()) 
                                AND r.rent_year = YEAR(CURDATE()) 
                                AND r.status != 'Paid' 
                              ORDER BY t.rent_due_day ASC LIMIT 5")->fetchAll();

$pending_houses = $pdo->query("SELECT h.house_name, h.house_number, t.tenant_name, SUM(r.rent_amount + r.water_bill - r.received_amount) as balance_due 
                               FROM houses h 
                               JOIN tenants t ON t.house_id = h.id 
                               JOIN rent_register r ON r.tenant_id = t.id 
                               GROUP BY h.id 
                               HAVING balance_due > 0 
                               LIMIT 5")->fetchAll();
?>

<!-- Alerts Panel -->
<div class="row">
    <div class="col-12">
        <!-- Rent Due Today Alert -->
        <?php foreach ($due_today as $alert): ?>
            <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-3 py-3 rounded-4 mb-3" role="alert">
                <div class="bg-warning text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 1.25rem;">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0">Rent Due Today!</h6>
                    <span class="small text-secondary">Tenant <strong><?php echo sanitize($alert['tenant_name']); ?></strong> occupying <strong><?php echo sanitize($alert['house_name'] . ' (' . $alert['house_number'] . ')'); ?></strong> has rent due today. Please record payment.</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>

        <!-- Rent Overdue Alert -->
        <?php foreach ($overdue_rent as $alert): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-3 py-3 rounded-4 mb-3" role="alert">
                <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 1.25rem;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0">Rent Overdue Account!</h6>
                    <span class="small text-secondary">Tenant <strong><?php echo sanitize($alert['tenant_name']); ?></strong> (<?php echo sanitize($alert['mobile']); ?>) has overdue balance of <strong><?php echo format_currency($alert['overdue_amount']); ?></strong> for previous months in <strong><?php echo sanitize($alert['house_name']); ?></strong>.</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>

        <!-- Water Bill Pending Entry Alert -->
        <?php foreach ($water_pending_alerts as $alert): ?>
            <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-3 py-3 rounded-4 mb-3" role="alert">
                <div class="bg-info text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 1.25rem;">
                    <i class="fa-solid fa-faucet"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0">Water Bill Reading Required!</h6>
                    <span class="small text-secondary">House <strong><?php echo sanitize($alert['house_name'] . ' (' . $alert['house_number'] . ')'); ?></strong> (Tenant: <strong><?php echo sanitize($alert['tenant_name']); ?></strong>) is configured for meter reading. The current month's water bill is pending entry.</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>

        <!-- Rent Increase Scheduled Alert -->
        <?php foreach ($increase_due as $alert): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-3 py-3 rounded-4 mb-3" role="alert">
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-size: 1.25rem;">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0">Rent Increase Applied!</h6>
                    <span class="small text-secondary">Tenant <strong><?php echo sanitize($alert['tenant_name']); ?></strong> in <strong><?php echo sanitize($alert['house_name']); ?></strong> is scheduled for automatic rent increase this month. The rent has automatically increased by <strong><?php echo format_currency($alert['rent_increase_amount']); ?></strong>.</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Statistics Cards Row -->
<div class="row g-3 mb-4">
    <!-- Total Houses -->
    <div class="col-6 col-md-3">
        <div class="stat-card primary">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-title">Total Houses</div>
                    <div class="stat-value"><?php echo $total_houses; ?></div>
                </div>
                <div class="stat-icon"><i class="fa-solid fa-hotel"></i></div>
            </div>
        </div>
    </div>
    <!-- Active Tenants -->
    <div class="col-6 col-md-3">
        <div class="stat-card success">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-title">Total Tenants</div>
                    <div class="stat-value"><?php echo $total_tenants; ?></div>
                </div>
                <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
            </div>
        </div>
    </div>
    <!-- Occupied Houses -->
    <div class="col-6 col-md-3">
        <div class="stat-card warning">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-title">Occupied Houses</div>
                    <div class="stat-value"><?php echo $occupied_houses; ?></div>
                </div>
                <div class="stat-icon"><i class="fa-solid fa-house-user"></i></div>
            </div>
        </div>
    </div>
    <!-- Vacant Houses -->
    <div class="col-6 col-md-3">
        <div class="stat-card danger">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-title">Vacant Houses</div>
                    <div class="stat-value"><?php echo $vacant_houses; ?></div>
                </div>
                <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Financial Stats Row -->
<div class="row g-3 mb-4">
    <!-- Current Month Collection -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 bg-white">
            <div class="small text-secondary fw-semibold">Rent Collected (Month)</div>
            <h4 class="fw-bold text-success mt-1 mb-0"><?php echo format_currency($month_collected); ?></h4>
        </div>
    </div>
    <!-- Current Month Pending -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 bg-white">
            <div class="small text-secondary fw-semibold">Pending Rent (Month)</div>
            <h4 class="fw-bold text-warning mt-1 mb-0"><?php echo format_currency($month_pending); ?></h4>
        </div>
    </div>
    <!-- Total Outstanding Dues -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 bg-white">
            <div class="small text-secondary fw-semibold">Total Outstanding Balance</div>
            <h4 class="fw-bold text-danger mt-1 mb-0"><?php echo format_currency($total_outstanding); ?></h4>
        </div>
    </div>
    <!-- Total Water Bills Outstanding -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 bg-white">
            <div class="small text-secondary fw-semibold">Pending Water Bills</div>
            <h4 class="fw-bold text-dark mt-1 mb-0"><?php echo format_currency($pending_water); ?></h4>
        </div>
    </div>
</div>

<!-- Visual Charts Section -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-white"><i class="fa-solid fa-chart-line me-2 text-primary"></i>Monthly Rent Collection Trend</div>
            <div class="card-body">
                <div style="height: 280px; position: relative;">
                    <canvas id="collectionChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-header bg-white"><i class="fa-solid fa-chart-pie me-2 text-success"></i>Paid vs Pending Rent</div>
            <div class="card-body">
                <div style="height: 280px; position: relative;">
                    <canvas id="pendingChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-header bg-white"><i class="fa-solid fa-chart-column me-2 text-warning"></i>House Occupancy Rate</div>
            <div class="card-body">
                <div style="height: 280px; position: relative;">
                    <canvas id="occupancyChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed listings lists row -->
<div class="row g-4 mb-4">
    <!-- Recent Payments -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-receipt me-2 text-success"></i>Recent Payment Transactions</span>
                <a href="payments.php" class="btn btn-sm btn-link text-primary small p-0 text-decoration-none">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr class="table-light">
                                <th>Tenant</th>
                                <th>House</th>
                                <th>Month</th>
                                <th>Amount</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_payments)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No payments recorded.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($recent_payments as $pay): ?>
                                <?php 
                                    $monthObj = DateTime::createFromFormat('!m', $pay['rent_month']);
                                    $monthName = $monthObj->format('M') . ' ' . $pay['rent_year'];
                                ?>
                                <tr>
                                    <td><strong><?php echo sanitize($pay['tenant_name']); ?></strong></td>
                                    <td><?php echo sanitize($pay['house_name'] . ' (' . $pay['house_number'] . ')'); ?></td>
                                    <td><?php echo $monthName; ?></td>
                                    <td class="text-success fw-bold">Rs. <?php echo number_format($pay['received_amount'], 2); ?></td>
                                    <td>
                                        <a href="print_receipt.php?id=<?php echo $pay['id']; ?>" target="_blank" class="btn btn-sm btn-link p-0 text-decoration-none">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Rent Due -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-clock me-2 text-warning"></i>Upcoming Rents Due (Current Month)</span>
                <a href="rent_register.php" class="btn btn-sm btn-link text-primary small p-0 text-decoration-none">View Register</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr class="table-light">
                                <th>Tenant Name</th>
                                <th>House</th>
                                <th>Rent Due Day</th>
                                <th>Balance Due</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($upcoming_rent)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">All rents settled for the current month.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($upcoming_rent as $up): ?>
                                <tr>
                                    <td><strong><?php echo sanitize($up['tenant_name']); ?></strong></td>
                                    <td><?php echo sanitize($up['house_name'] . ' (' . $up['house_number'] . ')'); ?></td>
                                    <td><span class="badge bg-light text-dark">Day <?php echo $up['rent_due_day']; ?></span></td>
                                    <td class="text-danger fw-bold">Rs. <?php echo number_format($up['balance'], 2); ?></td>
                                    <td>
                                        <?php if ($up['status'] === 'Partial'): ?>
                                            <span class="badge bg-light-warning text-warning">Partial</span>
                                        <?php else: ?>
                                            <span class="badge bg-light-danger text-danger">Unpaid</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Extra summary lists row -->
<div class="row g-4 mb-4">
    <!-- Houses with Pending Payments -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-white"><i class="fa-solid fa-home text-danger me-2"></i>Houses with Outstanding Balances</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr class="table-light">
                                <th>Property Name</th>
                                <th>House Number</th>
                                <th>Active Tenant</th>
                                <th>Total Owed Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pending_houses)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No houses have outstanding rent.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($pending_houses as $h): ?>
                                <tr>
                                    <td><strong><?php echo sanitize($h['house_name']); ?></strong></td>
                                    <td><?php echo sanitize($h['house_number']); ?></td>
                                    <td><?php echo sanitize($h['tenant_name']); ?></td>
                                    <td class="text-danger fw-bold">Rs. <?php echo number_format($h['balance_due'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Vacant Houses slots -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-circle-check text-primary me-2"></i>Vacant Houses Available</span>
                <a href="houses.php" class="btn btn-sm btn-link text-primary small p-0 text-decoration-none">Manage Houses</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr class="table-light">
                                <th>House Name</th>
                                <th>House Number</th>
                                <th>Rooms</th>
                                <th>Base Rent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vacant_list)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No houses are vacant. Full capacity!</td></tr>
                            <?php endif; ?>
                            <?php foreach ($vacant_list as $h): ?>
                                <tr>
                                    <td><strong><?php echo sanitize($h['house_name']); ?></strong></td>
                                    <td><span class="badge bg-light text-dark"><?php echo sanitize($h['house_number']); ?></span></td>
                                    <td><?php echo sanitize($h['rooms']); ?> rooms</td>
                                    <td class="text-success fw-bold">Rs. <?php echo number_format($h['base_rent'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
