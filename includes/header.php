<?php
// includes/header.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/functions.php';
check_login();

// Auto generate/validate rent register entries for active tenants
generate_all_rent_records($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables Bootstrap 5 -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS Styling -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Sidebar Overlay for mobile backdrop -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <!-- Main wrapper -->
    <div class="main-wrapper">
        <!-- Top Navbar -->
        <header class="top-bar no-print">
            <button class="btn btn-link text-dark p-0 me-3" id="sidebar-toggle">
                <i class="fa-solid fa-bars fa-lg"></i>
            </button>
            <div class="d-flex align-items-center gap-3">
                <span class="text-secondary">
                    Welcome, <strong><?php echo sanitize($_SESSION['user_name']); ?></strong> 
                    (<span class="badge bg-light-success text-success"><?php echo sanitize($_SESSION['user_role']); ?></span>)
                </span>
            </div>
        </header>
        
        <!-- Page Body Content -->
        <div class="content-body">
