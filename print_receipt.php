<?php
// print_receipt.php
require_once 'config/db.php';
require_once 'config/functions.php';
check_login();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die("Invalid receipt requested.");
}

// Fetch complete receipt details
$stmt = $pdo->prepare("SELECT p.*, t.tenant_name, t.cnic, t.mobile, h.house_name, h.house_number, 
                              r.rent_amount, r.water_bill, r.previous_balance, r.total_due, r.balance as remaining_balance, 
                              r.rent_month, r.rent_year 
                       FROM payments p 
                       JOIN tenants t ON p.tenant_id = t.id 
                       JOIN houses h ON p.house_id = h.id 
                       JOIN rent_register r ON p.rent_register_id = r.id 
                       WHERE p.id = ?");
$stmt->execute([$id]);
$pay = $stmt->fetch();

if (!$pay) {
    die("Receipt transaction not found.");
}

$monthObj = DateTime::createFromFormat('!m', $pay['rent_month']);
$monthName = $monthObj->format('F') . ' ' . $pay['rent_year'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt_#REC-<?php echo str_pad($pay['id'], 5, '0', STR_PAD_LEFT); ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #fff;
            color: #222;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
        }
        .receipt-container {
            max-width: 700px;
            margin: 30px auto;
            border: 2px solid #ddd;
            border-radius: 12px;
            padding: 30px;
            background-color: #fff;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .receipt-header {
            border-bottom: 2px dashed #eee;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .receipt-logo {
            font-size: 24px;
            font-weight: 700;
            color: #4f46e5;
        }
        .info-label {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            font-weight: 600;
        }
        .info-value {
            font-weight: 600;
            color: #111;
        }
        .invoice-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
        }
        .signature-line {
            border-top: 1px solid #444;
            width: 150px;
            margin: 50px auto 10px auto;
        }
        @media print {
            body {
                background-color: #fff;
                color: #000;
                font-size: 12px;
            }
            .receipt-container {
                margin: 0;
                padding: 10px;
                border: none;
                box-shadow: none;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Close / Print Actions bar -->
    <div class="text-center my-3 no-print">
        <button class="btn btn-primary btn-sm px-4 me-2" onclick="window.print();">
            <i class="fa-solid fa-print me-1"></i>Print Receipt
        </button>
        <button class="btn btn-secondary btn-sm px-4" onclick="window.close();">
            <i class="fa-solid fa-times me-1"></i>Close Window
        </button>
    </div>

    <!-- Receipt Format -->
    <div class="receipt-container">
        <div class="receipt-header d-flex justify-content-between align-items-center">
            <div>
                <div class="receipt-logo"><i class="fa-solid fa-house-chimney me-2"></i>ARK</div>
                <div class="text-muted small">Rental Management Services</div>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0 text-primary">RENT RECEIPT</h4>
                <div class="text-muted small">Receipt No: <strong>#REC-<?php echo str_pad($pay['id'], 5, '0', STR_PAD_LEFT); ?></strong></div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4">
                <span class="info-label d-block">Tenant Name</span>
                <span class="info-value" id="t_name"><?php echo sanitize($pay['tenant_name']); ?></span>
            </div>
            <div class="col-6 col-md-4">
                <span class="info-label d-block">CNIC Number</span>
                <span class="info-value"><?php echo sanitize($pay['cnic']); ?></span>
            </div>
            <div class="col-6 col-md-4">
                <span class="info-label d-block">Mobile Number</span>
                <span class="info-value"><?php echo sanitize($pay['mobile']); ?></span>
            </div>
            <div class="col-6 col-md-4">
                <span class="info-label d-block">Property Address</span>
                <span class="info-value"><?php echo sanitize($pay['house_name'] . ' (No. ' . $pay['house_number'] . ')'); ?></span>
            </div>
            <div class="col-6 col-md-4">
                <span class="info-label d-block">Rent Month</span>
                <span class="info-value text-primary"><?php echo $monthName; ?></span>
            </div>
            <div class="col-6 col-md-4">
                <span class="info-label d-block">Transaction Date</span>
                <span class="info-value"><?php echo date('d-M-Y', strtotime($pay['payment_date'])); ?></span>
            </div>
        </div>

        <h6 class="fw-bold mb-3 border-bottom pb-2 text-secondary">Billing Breakdown Details</h6>
        <table class="table table-bordered invoice-table align-middle text-center mb-4">
            <thead>
                <tr>
                    <th>Base Monthly Rent</th>
                    <th>Water Bill</th>
                    <th>Previous Balance</th>
                    <th>Total Monthly Dues</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Rs. <?php echo number_format($pay['rent_amount'], 2); ?></td>
                    <td>Rs. <?php echo number_format($pay['water_bill'], 2); ?></td>
                    <td>Rs. <?php echo number_format($pay['previous_balance'], 2); ?></td>
                    <td><strong>Rs. <?php echo number_format($pay['rent_amount'] + $pay['water_bill'] + $pay['previous_balance'], 2); ?></strong></td>
                </tr>
            </tbody>
        </table>

        <div class="row mb-4 bg-light rounded p-3 m-0 align-items-center">
            <div class="col-6">
                <div class="small fw-semibold text-secondary">Payment Method:</div>
                <div class="fw-bold text-dark"><span class="badge bg-secondary"><?php echo sanitize($pay['payment_method']); ?></span></div>
                <?php if ($pay['remarks']): ?>
                    <div class="small mt-1 text-muted"><strong>Remarks:</strong> <?php echo sanitize($pay['remarks']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-6 text-end">
                <div class="small fw-semibold text-secondary">Amount Paid (This Tx):</div>
                <div class="fw-bold text-success fs-4">Rs. <?php echo number_format($pay['received_amount'], 2); ?></div>
                <div class="small text-secondary mt-1">Outstanding Balance: <span class="text-danger fw-bold">Rs. <?php echo number_format($pay['remaining_balance'], 2); ?></span></div>
            </div>
        </div>

        <div class="row mt-5 text-center small text-secondary">
            <div class="col-4">
                <div class="signature-line"></div>
                <div>Tenant Signature</div>
            </div>
            <div class="col-4 offset-4">
                <div class="signature-line"></div>
                <div>Authorized Signature</div>
            </div>
        </div>
        
        <div class="text-center mt-5 text-muted small border-top pt-3">
            Thank you for your business! Systems-generated receipt.
        </div>
    </div>
</div>

<script>
    // Automatically trigger printing dialog on load
    window.onload = function() {
        window.print();
    }
</script>

</body>
</html>
