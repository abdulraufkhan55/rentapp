<?php
// ajax/tenants.php
require_once '../config/db.php';
require_once '../config/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please login.']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT t.*, h.house_name, h.house_number FROM tenants t JOIN houses h ON t.house_id = h.id WHERE t.id = ?");
        $stmt->execute([$id]);
        $tenant = $stmt->fetch();
        if ($tenant) {
            echo json_encode(['success' => true, 'data' => $tenant]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Tenant not found.']);
        }
        break;

    case 'add':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $house_id = (int)($_POST['house_id'] ?? 0);
        $tenant_name = trim($_POST['tenant_name'] ?? '');
        $father_name = trim($_POST['father_name'] ?? '');
        $cnic = trim($_POST['cnic'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $alternate_mobile = trim($_POST['alternate_mobile'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $joining_date = $_POST['joining_date'] ?? '';
        $monthly_rent = (float)($_POST['monthly_rent'] ?? 0);
        $security_deposit = (float)($_POST['security_deposit'] ?? 0);
        $rent_due_day = (int)($_POST['rent_due_day'] ?? 5);
        $rent_increase_after_months = (int)($_POST['rent_increase_after_months'] ?? 12);
        $rent_increase_amount = (float)($_POST['rent_increase_amount'] ?? 0);
        $water_bill_type = $_POST['water_bill_type'] ?? 'Fixed';
        $default_water_bill = (float)($_POST['default_water_bill'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if ($house_id <= 0 || empty($tenant_name) || empty($father_name) || empty($cnic) || empty($mobile) || empty($joining_date) || $monthly_rent <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields with valid values.']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Verify house is Vacant
            $h_chk = $pdo->prepare("SELECT status FROM houses WHERE id = ? FOR UPDATE");
            $h_chk->execute([$house_id]);
            $house_status = $h_chk->fetchColumn();

            if ($house_status === 'Occupied') {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'The selected house is currently occupied by another tenant.']);
                exit;
            }

            // Insert Tenant
            $stmt = $pdo->prepare("INSERT INTO tenants (house_id, tenant_name, father_name, cnic, mobile, alternate_mobile, address, joining_date, monthly_rent, security_deposit, rent_due_day, rent_increase_after_months, rent_increase_amount, water_bill_type, default_water_bill, notes, status) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $house_id, $tenant_name, $father_name, $cnic, $mobile, $alternate_mobile, $address, $joining_date, 
                $monthly_rent, $security_deposit, $rent_due_day, $rent_increase_after_months, $rent_increase_amount, 
                $water_bill_type, $default_water_bill, $notes, $status
            ]);
            $tenant_id = $pdo->lastInsertId();

            // Mark House as Occupied
            if ($status === 'Active') {
                $up_house = $pdo->prepare("UPDATE houses SET status = 'Occupied' WHERE id = ?");
                $up_house->execute([$house_id]);
            }

            $pdo->commit();

            // Auto-generate registers starting from joining date
            if ($status === 'Active') {
                generate_rent_records($pdo, $tenant_id);
            }

            echo json_encode(['success' => true, 'message' => 'Tenant registered and house assigned successfully.']);
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $house_id = (int)($_POST['house_id'] ?? 0);
        $tenant_name = trim($_POST['tenant_name'] ?? '');
        $father_name = trim($_POST['father_name'] ?? '');
        $cnic = trim($_POST['cnic'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $alternate_mobile = trim($_POST['alternate_mobile'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $joining_date = $_POST['joining_date'] ?? '';
        $monthly_rent = (float)($_POST['monthly_rent'] ?? 0);
        $security_deposit = (float)($_POST['security_deposit'] ?? 0);
        $rent_due_day = (int)($_POST['rent_due_day'] ?? 5);
        $rent_increase_after_months = (int)($_POST['rent_increase_after_months'] ?? 12);
        $rent_increase_amount = (float)($_POST['rent_increase_amount'] ?? 0);
        $water_bill_type = $_POST['water_bill_type'] ?? 'Fixed';
        $default_water_bill = (float)($_POST['default_water_bill'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if ($id <= 0 || $house_id <= 0 || empty($tenant_name) || empty($father_name) || empty($cnic) || empty($mobile) || empty($joining_date) || $monthly_rent <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields with valid values.']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Fetch current state
            $curr_stmt = $pdo->prepare("SELECT house_id, status FROM tenants WHERE id = ? FOR UPDATE");
            $curr_stmt->execute([$id]);
            $curr = $curr_stmt->fetch();
            if (!$curr) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Tenant profile not found.']);
                exit;
            }

            $old_house_id = (int)$curr['house_id'];
            $old_status = $curr['status'];

            // 1. If house has changed OR status is now Inactive, set old house to Vacant
            if ($old_house_id !== $house_id || $status === 'Inactive') {
                $up_old = $pdo->prepare("UPDATE houses SET status = 'Vacant' WHERE id = ?");
                $up_old->execute([$old_house_id]);
            }

            // 2. If status is Active
            if ($status === 'Active') {
                // If house changed or status changed from Inactive to Active
                if ($old_house_id !== $house_id || $old_status === 'Inactive') {
                    // Check if new house is occupied
                    $h_chk = $pdo->prepare("SELECT status FROM houses WHERE id = ? FOR UPDATE");
                    $h_chk->execute([$house_id]);
                    $new_house_status = $h_chk->fetchColumn();

                    if ($new_house_status === 'Occupied') {
                        $pdo->rollBack();
                        echo json_encode(['success' => false, 'message' => 'The new house is already occupied.']);
                        exit;
                    }

                    // Set new house to Occupied
                    $up_new = $pdo->prepare("UPDATE houses SET status = 'Occupied' WHERE id = ?");
                    $up_new->execute([$house_id]);
                }
            }

            // Update Tenant record
            $stmt = $pdo->prepare("UPDATE tenants SET house_id = ?, tenant_name = ?, father_name = ?, cnic = ?, mobile = ?, alternate_mobile = ?, address = ?, joining_date = ?, monthly_rent = ?, security_deposit = ?, rent_due_day = ?, rent_increase_after_months = ?, rent_increase_amount = ?, water_bill_type = ?, default_water_bill = ?, notes = ?, status = ? WHERE id = ?");
            $stmt->execute([
                $house_id, $tenant_name, $father_name, $cnic, $mobile, $alternate_mobile, $address, $joining_date, 
                $monthly_rent, $security_deposit, $rent_due_day, $rent_increase_after_months, $rent_increase_amount, 
                $water_bill_type, $default_water_bill, $notes, $status, $id
            ]);

            $pdo->commit();

            // Re-run register generation/cascade update if tenant is active
            if ($status === 'Active') {
                generate_rent_records($pdo, $id);
            }

            echo json_encode(['success' => true, 'message' => 'Tenant profile updated successfully.']);
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'delete':
        if (!is_admin()) {
            echo json_encode(['success' => false, 'message' => 'Access denied. Administrator privileges required.']);
            exit;
        }

        $id = (int)($_GET['id'] ?? 0);

        try {
            $pdo->beginTransaction();

            // Fetch tenant house
            $curr_stmt = $pdo->prepare("SELECT house_id FROM tenants WHERE id = ?");
            $curr_stmt->execute([$id]);
            $house_id = $curr_stmt->fetchColumn();

            if ($house_id) {
                // Set house to vacant
                $up_house = $pdo->prepare("UPDATE houses SET status = 'Vacant' WHERE id = ?");
                $up_house->execute([$house_id]);
            }

            // Delete tenant (will cascade delete rent register, payments, etc.)
            $stmt = $pdo->prepare("DELETE FROM tenants WHERE id = ?");
            $stmt->execute([$id]);

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Tenant profile deleted successfully.']);
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'vacant_houses':
        // Returns houses that are vacant (or the house occupied by a specific tenant being edited)
        $exclude_tenant_id = (int)($_GET['exclude_tenant_id'] ?? 0);
        
        $sql = "SELECT id, house_name, house_number, base_rent, security_deposit FROM houses WHERE status = 'Vacant'";
        $params = [];

        if ($exclude_tenant_id > 0) {
            $sql .= " OR id = (SELECT house_id FROM tenants WHERE id = ?)";
            $params[] = $exclude_tenant_id;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $houses = $stmt->fetchAll();

        echo json_encode(['success' => true, 'data' => $houses]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        break;
}
