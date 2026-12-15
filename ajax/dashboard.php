<?php
// ajax/dashboard.php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login.']);
    exit;
}

try {
    // 1. Monthly Rent Collection (Current Year)
    $current_year = (int)date('Y');
    
    // Initialize 12 months
    $monthly_collections = array_fill(1, 12, 0.00);
    $months_names = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    
    $pay_stmt = $pdo->prepare("SELECT MONTH(payment_date) as pay_month, SUM(received_amount) as total 
                               FROM payments 
                               WHERE YEAR(payment_date) = ? 
                               GROUP BY MONTH(payment_date)");
    $pay_stmt->execute([$current_year]);
    while ($row = $pay_stmt->fetch()) {
        $monthly_collections[(int)$row['pay_month']] = (float)$row['total'];
    }
    
    $chart_monthly = [
        'labels' => $months_names,
        'data' => array_values($monthly_collections)
    ];

    // 2. Pending vs Paid Rent (Aggregate)
    $bal_stmt = $pdo->query("SELECT SUM(received_amount) as paid, SUM(rent_amount + water_bill - received_amount) as pending FROM rent_register");
    $bal = $bal_stmt->fetch();
    $chart_balances = [
        'labels' => ['Paid Rent', 'Pending Rent'],
        'data' => [
            (float)($bal['paid'] ?? 0),
            (float)($bal['pending'] ?? 0)
        ]
    ];

    // 3. House Occupancy
    $occ_stmt = $pdo->query("SELECT status, COUNT(*) as count FROM houses GROUP BY status");
    $occ = ['Vacant' => 0, 'Occupied' => 0];
    while ($row = $occ_stmt->fetch()) {
        $occ[$row['status']] = (int)$row['count'];
    }
    $chart_occupancy = [
        'labels' => ['Occupied', 'Vacant'],
        'data' => [$occ['Occupied'], $occ['Vacant']]
    ];

    echo json_encode([
        'success' => true,
        'monthly_collection' => $chart_monthly,
        'paid_vs_pending' => $chart_balances,
        'house_occupancy' => $chart_occupancy
    ]);

} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
