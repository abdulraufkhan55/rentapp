<?php
// ajax/rent.php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login.']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_tenant_info':
        $house_id = (int)($_GET['house_id'] ?? 0);
        if ($house_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid house selected.']);
            exit;
        }

        // Fetch active tenant for the house
        $stmt = $pdo->prepare("SELECT t.*, h.house_name, h.house_number FROM tenants t JOIN houses h ON t.house_id = h.id WHERE t.house_id = ? AND t.status = 'Active'");
        $stmt->execute([$house_id]);
        $tenant = $stmt->fetch();

        if ($tenant) {
            // Make sure the rent register is updated up to today
            generate_rent_records($pdo, $tenant['id']);
            
            // Re-fetch tenant with potentially updated monthly rent
            $stmt->execute([$house_id]);
            $tenant = $stmt->fetch();

            echo json_encode(['success' => true, 'data' => $tenant]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No active tenant found in this house.']);
        }
        break;

    case 'get_register':
        $tenant_id = (int)($_GET['tenant_id'] ?? 0);
        if ($tenant_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid tenant selected.']);
            exit;
        }

        // Generate up-to-date records first
        generate_rent_records($pdo, $tenant_id);

        // Fetch registers
        $stmt = $pdo->prepare("SELECT * FROM rent_register WHERE tenant_id = ? ORDER BY rent_year ASC, rent_month ASC");
        $stmt->execute([$tenant_id]);
        $registers = $stmt->fetchAll();

        $data = [];
        foreach ($registers as $reg) {
            // Format month
            $monthObj = DateTime::createFromFormat('!m', $reg['rent_month']);
            $monthName = $monthObj->format('M') . ' ' . $reg['rent_year'];

            $data[] = [
                'id' => $reg['id'],
                'month_name' => $monthName,
                'rent_amount' => (float)$reg['rent_amount'],
                'water_bill' => (float)$reg['water_bill'],
                'previous_balance' => (float)$reg['previous_balance'],
                'total_due' => (float)$reg['total_due'],
                'received_amount' => (float)$reg['received_amount'],
                'balance' => (float)$reg['balance'],
                'status' => $reg['status'],
                'payment_date' => $reg['payment_date'],
                'payment_method' => $reg['payment_method'],
                'remarks' => $reg['remarks']
            ];
        }

        echo json_encode(['success' => true, 'data' => $data]);
        break;

    case 'save_payment':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $register_id = (int)($_POST['register_id'] ?? 0);
        $water_bill = isset($_POST['water_bill']) ? (float)$_POST['water_bill'] : null;
        $received_amount = (float)($_POST['received_amount'] ?? 0);
        $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
        $payment_method = trim($_POST['payment_method'] ?? 'Cash');
        $remarks = trim($_POST['remarks'] ?? '');

        if ($register_id <= 0 || $received_amount < 0 || empty($payment_date)) {
            echo json_encode(['success' => false, 'message' => 'Please enter valid payment details.']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // 1. Fetch current register row details
            $reg_stmt = $pdo->prepare("SELECT * FROM rent_register WHERE id = ? FOR UPDATE");
            $reg_stmt->execute([$register_id]);
            $register = $reg_stmt->fetch();

            if (!$register) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Rent register record not found.']);
                exit;
            }

            $tenant_id = $register['tenant_id'];
            $house_id = $register['house_id'];

            // 2. If water bill was edited, update it in the register
            if ($water_bill !== null) {
                $up_water = $pdo->prepare("UPDATE rent_register SET water_bill = ? WHERE id = ?");
                $up_water->execute([$water_bill, $register_id]);
            }

            // 3. Record the transaction in payments table if received_amount > 0
            $payment_id = 0;
            if ($received_amount > 0) {
                $ins_pay = $pdo->prepare("INSERT INTO payments (rent_register_id, tenant_id, house_id, payment_date, received_amount, payment_method, remarks) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ins_pay->execute([$register_id, $tenant_id, $house_id, $payment_date, $received_amount, $payment_method, $remarks]);
                $payment_id = $pdo->lastInsertId();

                // 4. Update latest payment details on the register row (for display purposes)
                $up_reg_pay_details = $pdo->prepare("UPDATE rent_register SET payment_date = ?, payment_method = ?, remarks = ? WHERE id = ?");
                $up_reg_pay_details->execute([$payment_date, $payment_method, $remarks, $register_id]);
            }

            // 5. Recalculate received_amount for this register row by summing all payments
            $sum_stmt = $pdo->prepare("SELECT SUM(received_amount) FROM payments WHERE rent_register_id = ?");
            $sum_stmt->execute([$register_id]);
            $total_received = (float)$sum_stmt->fetchColumn();

            $up_received = $pdo->prepare("UPDATE rent_register SET received_amount = ? WHERE id = ?");
            $up_received->execute([$total_received, $register_id]);

            $pdo->commit();

            // 6. Recalculate and cascade balances forward chronologically
            recalculate_and_propagate_balances($pdo, $tenant_id);

            echo json_encode([
                'success' => true, 
                'message' => 'Payment registered successfully.',
                'payment_id' => $payment_id
            ]);
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_water_bill':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $register_id = (int)($_POST['register_id'] ?? 0);
        $water_bill = (float)($_POST['water_bill'] ?? 0);

        if ($register_id <= 0 || $water_bill < 0) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid water bill amount.']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT tenant_id FROM rent_register WHERE id = ?");
            $stmt->execute([$register_id]);
            $tenant_id = $stmt->fetchColumn();

            if (!$tenant_id) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Rent register record not found.']);
                exit;
            }

            // Update water bill
            $up = $pdo->prepare("UPDATE rent_register SET water_bill = ? WHERE id = ?");
            $up->execute([$water_bill, $register_id]);

            $pdo->commit();

            // Recalculate balances
            recalculate_and_propagate_balances($pdo, $tenant_id);

            echo json_encode(['success' => true, 'message' => 'Water bill updated successfully.']);
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        break;
}
