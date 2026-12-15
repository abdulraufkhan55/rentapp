<?php
// ajax/houses.php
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
        $stmt = $pdo->prepare("SELECT * FROM houses WHERE id = ?");
        $stmt->execute([$id]);
        $house = $stmt->fetch();
        if ($house) {
            echo json_encode(['success' => true, 'data' => $house]);
        } else {
            echo json_encode(['success' => false, 'message' => 'House not found.']);
        }
        break;

    case 'add':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $house_name = trim($_POST['house_name'] ?? '');
        $house_number = trim($_POST['house_number'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $floor = trim($_POST['floor'] ?? '');
        $rooms = (int)($_POST['rooms'] ?? 0);
        $base_rent = (float)($_POST['base_rent'] ?? 0);
        $security_deposit = (float)($_POST['security_deposit'] ?? 0);
        $status = 'Vacant'; // A newly added house is always vacant initially
        $notes = trim($_POST['notes'] ?? '');

        if (empty($house_name) || empty($house_number) || empty($address) || empty($floor) || $rooms <= 0 || $base_rent <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields with valid values.']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO houses (house_name, house_number, address, floor, rooms, base_rent, security_deposit, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$house_name, $house_number, $address, $floor, $rooms, $base_rent, $security_deposit, $status, $notes]);
            echo json_encode(['success' => true, 'message' => 'House added successfully.']);
        } catch (\PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $house_name = trim($_POST['house_name'] ?? '');
        $house_number = trim($_POST['house_number'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $floor = trim($_POST['floor'] ?? '');
        $rooms = (int)($_POST['rooms'] ?? 0);
        $base_rent = (float)($_POST['base_rent'] ?? 0);
        $security_deposit = (float)($_POST['security_deposit'] ?? 0);
        $status = $_POST['status'] ?? 'Vacant';
        $notes = trim($_POST['notes'] ?? '');

        if ($id <= 0 || empty($house_name) || empty($house_number) || empty($address) || empty($floor) || $rooms <= 0 || $base_rent <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields with valid values.']);
            exit;
        }

        try {
            // Check if house status is being changed to vacant, but it has active tenants
            if ($status === 'Vacant') {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE house_id = ? AND status = 'Active'");
                $chk->execute([$id]);
                if ($chk->fetchColumn() > 0) {
                    echo json_encode(['success' => false, 'message' => 'Cannot mark house as vacant while there is an active tenant linked to it.']);
                    exit;
                }
            }
            
            // Check if house status is being changed to occupied, but there are no active tenants
            if ($status === 'Occupied') {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE house_id = ? AND status = 'Active'");
                $chk->execute([$id]);
                if ($chk->fetchColumn() == 0) {
                    echo json_encode(['success' => false, 'message' => 'Cannot mark house as occupied without registering an active tenant for it.']);
                    exit;
                }
            }

            $stmt = $pdo->prepare("UPDATE houses SET house_name = ?, house_number = ?, address = ?, floor = ?, rooms = ?, base_rent = ?, security_deposit = ?, status = ?, notes = ? WHERE id = ?");
            $stmt->execute([$house_name, $house_number, $address, $floor, $rooms, $base_rent, $security_deposit, $status, $notes, $id]);
            echo json_encode(['success' => true, 'message' => 'House updated successfully.']);
        } catch (\PDOException $e) {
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
            // Check if there are any tenants associated
            $chk = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE house_id = ?");
            $chk->execute([$id]);
            if ($chk->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete house because it has tenant registration records associated.']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM houses WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'House deleted successfully.']);
        } catch (\PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        break;
}
