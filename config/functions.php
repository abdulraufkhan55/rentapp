<?php
// config/functions.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in, redirect to login page if not.
 */
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Check if the logged-in user is an admin.
 */
function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Admin';
}

/**
 * Sanitize HTML output.
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency.
 */
function format_currency($amount) {
    return 'Rs. ' . number_format($amount, 2);
}

/**
 * Generates monthly rent register records for a given tenant from joining_date to current month.
 * Also logs rent increases automatically.
 */
function generate_rent_records($pdo, $tenant_id) {
    // 1. Fetch tenant details
    $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ?");
    $stmt->execute([$tenant_id]);
    $tenant = $stmt->fetch();
    if (!$tenant) return;

    $joining_date = $tenant['joining_date'];
    $starting_rent = (float)$tenant['monthly_rent'];
    $increase_after = (int)$tenant['rent_increase_after_months'];
    $increase_amount = (float)$tenant['rent_increase_amount'];
    $water_bill_type = $tenant['water_bill_type'];
    $default_water = (float)$tenant['default_water_bill'];
    $house_id = $tenant['house_id'];

    $start_dt = new DateTime($joining_date);
    $start_dt->modify('first day of this month');

    $end_dt = new DateTime(); // Current date
    $end_dt->modify('first day of this month');

    // If joining date is in the future, start_dt > end_dt, so we don't generate anything yet
    if ($start_dt > $end_dt) {
         return;
    }

    $interval = new DateInterval('P1M');
    $period = new DatePeriod($start_dt, $interval, $end_dt->modify('+1 day'));

    $last_rent = $starting_rent;

    foreach ($period as $dt) {
        $year = (int)$dt->format('Y');
        $month = (int)$dt->format('m');

        // Check if register entry already exists
        $chk = $pdo->prepare("SELECT id, rent_amount, water_bill, received_amount FROM rent_register WHERE tenant_id = ? AND rent_month = ? AND rent_year = ?");
        $chk->execute([$tenant_id, $month, $year]);
        $existing = $chk->fetch();

        // Calculate elapsed months since joining date (first day of joining month to first day of target month)
        $join_dt = new DateTime($joining_date);
        $join_dt->modify('first day of this month');
        
        $diff = $join_dt->diff($dt);
        $elapsed = ($diff->y * 12) + $diff->m;

        // Calculate rent amount based on increase config
        $rent_amount = $starting_rent;
        if ($increase_after > 0 && $increase_amount > 0 && $elapsed > 0) {
            $increases = floor($elapsed / $increase_after);
            $rent_amount = $starting_rent + ($increases * $increase_amount);

            // Log the increase if it's the exact month when a new hike takes effect
            if ($elapsed % $increase_after == 0) {
                $effective_month = $dt->format('Y-m');
                $log_chk = $pdo->prepare("SELECT id FROM rent_increase_log WHERE tenant_id = ? AND effective_month = ?");
                $log_chk->execute([$tenant_id, $effective_month]);
                if (!$log_chk->fetch()) {
                    $old_rent = $starting_rent + (($increases - 1) * $increase_amount);
                    $new_rent = $rent_amount;
                    
                    $log_stmt = $pdo->prepare("INSERT INTO rent_increase_log (tenant_id, old_rent, new_rent, effective_month) VALUES (?, ?, ?, ?)");
                    $log_stmt->execute([$tenant_id, $old_rent, $new_rent, $effective_month]);
                }
            }
        }

        $last_rent = $rent_amount;

        if (!$existing) {
            // Determine water bill: look at previous month's record for water bill, fallback to default_water_bill
            $prev_month = $month - 1;
            $prev_year = $year;
            if ($prev_month == 0) {
                $prev_month = 12;
                $prev_year--;
            }

            $water_bill = $default_water;
            $prev_rec_stmt = $pdo->prepare("SELECT water_bill FROM rent_register WHERE tenant_id = ? AND rent_month = ? AND rent_year = ?");
            $prev_rec_stmt->execute([$tenant_id, $prev_month, $prev_year]);
            $prev_rec = $prev_rec_stmt->fetch();
            if ($prev_rec) {
                $water_bill = (float)$prev_rec['water_bill'];
            }

            // Write new register entry with default balance logic (propagate will overwrite correct balances)
            $ins = $pdo->prepare("INSERT INTO rent_register (tenant_id, house_id, rent_month, rent_year, rent_amount, water_bill, previous_balance, total_due, received_amount, balance, status) 
                                 VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, 0.00, ?, 'Unpaid')");
            $total_due = $rent_amount + $water_bill;
            $ins->execute([$tenant_id, $house_id, $month, $year, $rent_amount, $water_bill, $total_due, $total_due]);
        }
    }

    // Recalculate all balances chronologically to propagate carried forward balances
    recalculate_and_propagate_balances($pdo, $tenant_id);

    // Update the tenant's current monthly_rent in the tenants table to match the latest calculated rent
    $up_tenant = $pdo->prepare("UPDATE tenants SET monthly_rent = ? WHERE id = ?");
    $up_tenant->execute([$last_rent, $tenant_id]);
}

/**
 * Chronologically recalculates and updates rent registers for a tenant.
 * Carries forward balances month-to-month.
 */
function recalculate_and_propagate_balances($pdo, $tenant_id) {
    // Fetch all registers chronologically
    $stmt = $pdo->prepare("SELECT * FROM rent_register WHERE tenant_id = ? ORDER BY rent_year ASC, rent_month ASC");
    $stmt->execute([$tenant_id]);
    $records = $stmt->fetchAll();

    $prev_balance = 0.00;
    foreach ($records as $index => $row) {
        $id = $row['id'];
        $rent = (float)$row['rent_amount'];
        $water = (float)$row['water_bill'];
        $received = (float)$row['received_amount'];

        if ($index == 0) {
            $prev_balance = 0.00;
        }

        $total_due = $rent + $water + $prev_balance;
        $balance = $total_due - $received;

        if ($received == 0) {
            $status = 'Unpaid';
        } elseif ($balance <= 0) {
            $status = 'Paid';
            $balance = 0.00; // Cap at zero to prevent negative balance unless overpayment tracking is required
        } else {
            $status = 'Partial';
        }

        $up = $pdo->prepare("UPDATE rent_register SET previous_balance = ?, total_due = ?, balance = ?, status = ? WHERE id = ?");
        $up->execute([$prev_balance, $total_due, $balance, $status, $id]);

        $prev_balance = $balance;
    }
}

/**
 * Helper to generate rent records for all active tenants.
 */
function generate_all_rent_records($pdo) {
    $stmt = $pdo->query("SELECT id FROM tenants WHERE status = 'Active'");
    while ($row = $stmt->fetch()) {
        generate_rent_records($pdo, $row['id']);
    }
}
