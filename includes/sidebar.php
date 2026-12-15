<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar no-print" id="sidebar">
    <div class="sidebar-brand">
        <i class="fa-solid fa-house-chimney"></i>
        <span>ARK Rentals</span>
    </div>
    <ul class="sidebar-nav">
        <li class="nav-item">
            <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="houses.php" class="nav-link <?php echo $current_page == 'houses.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-home"></i>
                <span>Houses</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="tenants.php" class="nav-link <?php echo $current_page == 'tenants.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-users"></i>
                <span>Tenants</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="rent_register.php" class="nav-link <?php echo $current_page == 'rent_register.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <span>Rent Register</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link <?php echo $current_page == 'payments.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-history"></i>
                <span>Payment History</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-line"></i>
                <span>Reports</span>
            </a>
        </li>
        <li class="nav-item mt-4">
            <a href="logout.php" class="nav-link text-danger">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</aside>
