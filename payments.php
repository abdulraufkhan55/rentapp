<?php
// payments.php
require_once 'includes/header.php';

// Fetch all payment transactions
$stmt = $pdo->query("SELECT p.*, t.tenant_name, h.house_name, h.house_number, r.rent_month, r.rent_year 
                     FROM payments p 
                     JOIN tenants t ON p.tenant_id = t.id 
                     JOIN houses h ON p.house_id = h.id 
                     JOIN rent_register r ON p.rent_register_id = r.id 
                     ORDER BY p.id DESC");
$payments = $stmt->fetchAll();
?>

<div class="mb-4">
    <h3 class="fw-bold text-dark mb-1">Payment History</h3>
    <p class="text-secondary small">Review past receipt transactions, edit invoice particulars, and print receipts</p>
</div>

<div class="card">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable w-100" id="payments-history-table">
                <thead>
                    <tr>
                        <th>Receipt ID</th>
                        <th>Tenant Name</th>
                        <th>House / Room</th>
                        <th>Rent Month</th>
                        <th>Amount Paid</th>
                        <th>Payment Date</th>
                        <th>Method</th>
                        <th>Remarks</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $pay): ?>
                        <?php 
                            $monthObj = DateTime::createFromFormat('!m', $pay['rent_month']);
                            $monthName = $monthObj->format('F') . ' ' . $pay['rent_year'];
                        ?>
                        <tr>
                            <td><strong>#REC-<?php echo str_pad($pay['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                            <td><?php echo sanitize($pay['tenant_name']); ?></td>
                            <td>
                                <span class="badge bg-light text-dark fw-semibold">
                                    <?php echo sanitize($pay['house_name'] . ' (' . $pay['house_number'] . ')'); ?>
                                </span>
                            </td>
                            <td><?php echo $monthName; ?></td>
                            <td><strong class="text-success"><?php echo format_currency($pay['received_amount']); ?></strong></td>
                            <td><?php echo date('d-M-Y', strtotime($pay['payment_date'])); ?></td>
                            <td>
                                <span class="badge bg-outline-secondary text-secondary border border-secondary-subtle">
                                    <?php echo sanitize($pay['payment_method']); ?>
                                </span>
                            </td>
                            <td class="text-wrap small text-muted"><?php echo sanitize($pay['remarks'] ?: '-'); ?></td>
                            <td>
                                <a href="print_receipt.php?id=<?php echo $pay['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-print me-1"></i>Print
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
