<?php
// print_ledger.php
require_once 'config/db.php';
require_once 'config/functions.php';
check_login();

$tenant_id = (int)($_GET['tenant_id'] ?? 0);
if ($tenant_id <= 0) {
    die("Invalid tenant requested.");
}

// Fetch tenant profile details
$stmt = $pdo->prepare("SELECT t.*, h.house_name, h.house_number FROM tenants t JOIN houses h ON t.house_id = h.id WHERE t.id = ?");
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

if (!$tenant) {
    die("Tenant not found.");
}

// Fetch all rent registers
$reg_stmt = $pdo->prepare("SELECT * FROM rent_register WHERE tenant_id = ? ORDER BY rent_year ASC, rent_month ASC");
$reg_stmt->execute([$tenant_id]);
$registers = $reg_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rent_Ledger_<?php echo sanitize(str_replace(' ', '_', $tenant['tenant_name'])); ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #fff;
            color: #111;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 13px;
        }
        .print-container {
            max-width: 900px;
            margin: 30px auto;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 30px;
            background-color: #fff;
        }
        .print-header {
            border-bottom: 2px dashed #ccc;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .print-logo {
            font-size: 26px;
            font-weight: 700;
            color: #4f46e5;
        }
        .table-ledger th {
            background-color: #f1f5f9 !important;
            color: #334155;
            font-weight: 600;
            text-align: center;
        }
        .table-ledger td {
            text-align: center;
            vertical-align: middle;
        }
        .badge {
            padding: 0.4em 0.6em;
            border-radius: 4px;
        }
        @media print {
            body {
                background-color: #fff;
                color: #000;
                font-size: 11px;
            }
            .print-container {
                margin: 0;
                padding: 10px;
                border: none;
            }
            .no-print {
                display: none !important;
            }
            .table-ledger th {
                background-color: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Action buttons -->
    <div class="text-center my-3 no-print">
        <button class="btn btn-primary btn-sm px-4 me-2" onclick="window.print();">
            <i class="fa-solid fa-print me-1"></i>Print Ledger
        </button>
        <button class="btn btn-secondary btn-sm px-4" onclick="window.close();">
            <i class="fa-solid fa-times me-1"></i>Close Window
        </button>
    </div>

    <!-- Ledger Container -->
    <div class="print-container">
        <!-- Header -->
        <div class="print-header d-flex justify-content-between align-items-center">
            <div>
                <div class="print-logo"><i class="fa-solid fa-house-chimney me-2"></i>ARK Rentals</div>
                <div class="text-muted small">Tenant Account Statement & Ledger</div>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0 text-primary">CHRONOLOGICAL RENT LEDGER</h4>
                <div class="text-muted small">Printed: <strong><?php echo date('d-M-Y H:i'); ?></strong></div>
            </div>
        </div>

        <!-- Tenant Metadata -->
        <div class="row g-3 mb-4 bg-light rounded p-3 m-0">
            <div class="col-md-4 col-6">
                <span class="text-muted d-block small uppercase fw-semibold">Tenant Name</span>
                <span class="fw-bold text-dark fs-6"><?php echo sanitize($tenant['tenant_name']); ?></span>
            </div>
            <div class="col-md-4 col-6">
                <span class="text-muted d-block small uppercase fw-semibold">CNIC / ID Number</span>
                <span class="fw-semibold text-dark"><?php echo sanitize($tenant['cnic']); ?></span>
            </div>
            <div class="col-md-4 col-6">
                <span class="text-muted d-block small uppercase fw-semibold">Mobile Number</span>
                <span class="fw-semibold text-dark"><?php echo sanitize($tenant['mobile']); ?></span>
            </div>
            <div class="col-md-4 col-6 border-top pt-2">
                <span class="text-muted d-block small uppercase fw-semibold">Property Occupied</span>
                <span class="fw-semibold text-primary"><?php echo sanitize($tenant['house_name'] . ' (No. ' . $tenant['house_number'] . ')'); ?></span>
            </div>
            <div class="col-md-4 col-6 border-top pt-2">
                <span class="text-muted d-block small uppercase fw-semibold">Joining Date</span>
                <span class="fw-semibold text-dark"><?php echo date('d-M-Y', strtotime($tenant['joining_date'])); ?></span>
            </div>
            <div class="col-md-4 col-6 border-top pt-2">
                <span class="text-muted d-block small uppercase fw-semibold">Active Base Rent</span>
                <span class="fw-bold text-success">Rs. <?php echo number_format($tenant['monthly_rent'], 2); ?></span>
            </div>
        </div>

        <!-- Statement Table -->
        <h6 class="fw-bold mb-3 border-bottom pb-2 text-secondary">Rent Ledger Account History</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-ledger align-middle w-100">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Base Rent</th>
                        <th>Water Bill</th>
                        <th>Prev. Balance</th>
                        <th>Total Due</th>
                        <th>Amount Paid</th>
                        <th>Balance Due</th>
                        <th>Status</th>
                        <th>Payment Date</th>
                        <th>Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        $grand_billed = 0;
                        $grand_received = 0;
                        $final_balance = 0;

                        foreach ($registers as $row): 
                            $monthObj = DateTime::createFromFormat('!m', $row['rent_month']);
                            $monthName = $monthObj->format('M') . ' ' . $row['rent_year'];
                            $total_row_due = $row['rent_amount'] + $row['water_bill'] + $row['previous_balance'];
                            
                            $grand_billed += ($row['rent_amount'] + $row['water_bill']);
                            $grand_received += $row['received_amount'];
                            $final_balance = $row['balance']; // The final row's balance is the cumulative balance due
                    ?>
                        <tr>
                            <td><strong><?php echo $monthName; ?></strong></td>
                            <td>Rs. <?php echo number_format($row['rent_amount'], 2); ?></td>
                            <td>Rs. <?php echo number_format($row['water_bill'], 2); ?></td>
                            <td>Rs. <?php echo number_format($row['previous_balance'], 2); ?></td>
                            <td><strong>Rs. <?php echo number_format($total_row_due, 2); ?></strong></td>
                            <td class="text-success">Rs. <?php echo number_format($row['received_amount'], 2); ?></td>
                            <td class="text-danger fw-bold">Rs. <?php echo number_format($row['balance'], 2); ?></td>
                            <td>
                                <?php if ($row['status'] === 'Paid'): ?>
                                    <span class="badge bg-success text-white">Paid</span>
                                <?php elseif ($row['status'] === 'Partial'): ?>
                                    <span class="badge bg-warning text-dark">Partial</span>
                                <?php else: ?>
                                    <span class="badge bg-danger text-white">Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $row['payment_date'] ? date('d-M-Y', strtotime($row['payment_date'])) : '-'; ?></td>
                            <td><?php echo sanitize($row['payment_method'] ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="table-light fw-bold">
                        <td colspan="4" class="text-end">Accumulated Statement Summary:</td>
                        <td>Rs. <?php echo number_format($grand_billed, 2); ?></td>
                        <td class="text-success">Rs. <?php echo number_format($grand_received, 2); ?></td>
                        <td class="text-danger fs-6">Rs. <?php echo number_format($final_balance, 2); ?></td>
                        <td colspan="3" class="text-start text-muted small">Final Outstanding Dues</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="row mt-5 text-center small text-secondary">
            <div class="col-4">
                <div style="border-top: 1px solid #444; width: 140px; margin: 30px auto 5px auto;"></div>
                <div>Tenant Signature</div>
            </div>
            <div class="col-4 offset-4">
                <div style="border-top: 1px solid #444; width: 140px; margin: 30px auto 5px auto;"></div>
                <div>Authorized Stamp / Signature</div>
            </div>
        </div>

        <div class="text-center mt-5 text-muted small border-top pt-2">
            Statement generated automatically. All entries are subject to audit. Thank you.
        </div>
    </div>
</div>

<script>
    window.onload = function() {
        window.print();
    }
</script>

</body>
</html>
