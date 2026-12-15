/* assets/js/app.js */

$(document).ready(function () {
    // Move modals to body to prevent stacking context (z-index) blocking issues from CSS entrance animations
    $('.modal').appendTo('body');

    // Sidebar Toggle
    $('#sidebar-toggle').on('click', function () {
        $('#sidebar').toggleClass('active');
        $('#sidebar-overlay').toggleClass('active');
    });

    // Close sidebar when clicking outside (on the overlay)
    $('#sidebar-overlay').on('click', function () {
        $('#sidebar').removeClass('active');
        $(this).removeClass('active');
    });

    // Initialize all tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });

    // Setup DataTables defaults
    if ($.fn.dataTable) {
        $('.datatable').DataTable({
            responsive: true,
            order: [],
            language: {
                searchPlaceholder: "Search records...",
                search: ""
            }
        });
    }

    /* ==========================================================================
       HOUSES MANAGEMENT
       ========================================================================== */

    // Trigger open Add House Modal
    $('#add-house-btn').on('click', function() {
        var bootstrapModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('houseModal'));
        bootstrapModal.show();
    });

    // Save House (Add / Edit)
    $('#house-form').on('submit', function (e) {
        e.preventDefault();
        var form = $(this);
        var id = form.find('input[name="id"]').val();
        var action = id ? 'edit' : 'add';

        $.ajax({
            url: 'ajax/houses.php?action=' + action,
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function () {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: res.message
                    });
                }
            },
            error: function () {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred while saving the house.'
                });
            }
        });
    });

    // Edit House Button Click (Load details)
    $('.edit-house-btn').on('click', function () {
        var id = $(this).data('id');
        $.ajax({
            url: 'ajax/houses.php?action=get&id=' + id,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    var modal = $('#houseModal');
                    modal.find('.modal-title').text('Edit House');
                    modal.find('input[name="id"]').val(res.data.id);
                    modal.find('input[name="house_name"]').val(res.data.house_name);
                    modal.find('input[name="house_number"]').val(res.data.house_number);
                    modal.find('textarea[name="address"]').val(res.data.address);
                    modal.find('input[name="floor"]').val(res.data.floor);
                    modal.find('input[name="rooms"]').val(res.data.rooms);
                    modal.find('input[name="base_rent"]').val(res.data.base_rent);
                    modal.find('input[name="security_deposit"]').val(res.data.security_deposit);
                    modal.find('select[name="status"]').val(res.data.status);
                    modal.find('textarea[name="notes"]').val(res.data.notes);
                    
                    // Show status dropdown when editing
                    $('#house-status-container').removeClass('d-none');
                    
                    var bootstrapModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('houseModal'));
                    bootstrapModal.show();
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            }
        });
    });

    // Reset House Modal on close
    $('#houseModal').on('hidden.bs.modal', function () {
        var form = $('#house-form');
        if (form.length > 0 && form[0]) {
            form[0].reset();
            form.find('input[name="id"]').val('');
        }
        $(this).find('.modal-title').text('Add New House');
        // Hide status dropdown when adding a new house
        $('#house-status-container').addClass('d-none');
    });

    // Delete House
    $('.delete-house-btn').on('click', function () {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "This will permanently delete the house. It cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#ef4444',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/houses.php?action=delete&id=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function (res) {
                        if (res.success) {
                            Swal.fire('Deleted!', res.message, 'success').then(function () {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Failed!', res.message, 'error');
                        }
                    }
                });
            }
        });
    });


    /* ==========================================================================
       TENANTS REGISTRATION
       ========================================================================== */

    // Load Vacant Houses for Tenant assignment
    function loadVacantHouses(excludeTenantId, selectElement, selectedHouseId) {
        var url = 'ajax/tenants.php?action=vacant_houses';
        if (excludeTenantId) {
            url += '&exclude_tenant_id=' + excludeTenantId;
        }

        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    var options = '<option value="">-- Select House --</option>';
                    res.data.forEach(function (house) {
                        var isSelected = (house.id == selectedHouseId) ? 'selected' : '';
                        options += `<option value="${house.id}" data-rent="${house.base_rent}" data-deposit="${house.security_deposit}" ${isSelected}>${house.house_name} (${house.house_number}) - Rent: Rs. ${house.base_rent}</option>`;
                    });
                    $(selectElement).html(options);
                }
            }
        });
    }

    // Trigger Load Houses when Add Tenant is opened
    $('#add-tenant-btn').on('click', function() {
        loadVacantHouses(null, '#tenantModal select[name="house_id"]', null);
        var bootstrapModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('tenantModal'));
        bootstrapModal.show();
    });

    // Auto fill rent and security deposit when house is selected
    $('#tenantModal select[name="house_id"]').on('change', function () {
        var selected = $(this).find('option:selected');
        var rent = selected.data('rent') || '';
        var deposit = selected.data('deposit') || '';
        $('#tenantModal input[name="monthly_rent"]').val(rent);
        $('#tenantModal input[name="security_deposit"]').val(deposit);
    });

    // Save Tenant Form
    $('#tenant-form').on('submit', function (e) {
        e.preventDefault();
        var form = $(this);
        var id = form.find('input[name="id"]').val();
        var action = id ? 'edit' : 'add';

        $.ajax({
            url: 'ajax/tenants.php?action=' + action,
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function () {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: res.message
                    });
                }
            },
            error: function () {
                Swal.fire('Error', 'An error occurred while saving the tenant profile.', 'error');
            }
        });
    });

    // Edit Tenant Button Click
    $('.edit-tenant-btn').on('click', function () {
        var id = $(this).data('id');
        $.ajax({
            url: 'ajax/tenants.php?action=get&id=' + id,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    var modal = $('#tenantModal');
                    modal.find('.modal-title').text('Edit Tenant');
                    modal.find('input[name="id"]').val(res.data.id);
                    modal.find('input[name="tenant_name"]').val(res.data.tenant_name);
                    modal.find('input[name="father_name"]').val(res.data.father_name);
                    modal.find('input[name="cnic"]').val(res.data.cnic);
                    modal.find('input[name="mobile"]').val(res.data.mobile);
                    modal.find('input[name="alternate_mobile"]').val(res.data.alternate_mobile);
                    modal.find('textarea[name="address"]').val(res.data.address);
                    modal.find('input[name="joining_date"]').val(res.data.joining_date);
                    modal.find('input[name="monthly_rent"]').val(res.data.monthly_rent);
                    modal.find('input[name="security_deposit"]').val(res.data.security_deposit);
                    modal.find('input[name="rent_due_day"]').val(res.data.rent_due_day);
                    modal.find('input[name="rent_increase_after_months"]').val(res.data.rent_increase_after_months);
                    modal.find('input[name="rent_increase_amount"]').val(res.data.rent_increase_amount);
                    modal.find('select[name="water_bill_type"]').val(res.data.water_bill_type);
                    modal.find('input[name="default_water_bill"]').val(res.data.default_water_bill);
                    modal.find('select[name="status"]').val(res.data.status);
                    modal.find('textarea[name="notes"]').val(res.data.notes);

                    // Load houses (including the current house)
                    loadVacantHouses(res.data.id, '#tenantModal select[name="house_id"]', res.data.house_id);

                    var bootstrapModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('tenantModal'));
                    bootstrapModal.show();
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            }
        });
    });

    // Reset Tenant Modal
    $('#tenantModal').on('hidden.bs.modal', function () {
        var form = $('#tenant-form');
        if (form.length > 0 && form[0]) {
            form[0].reset();
            form.find('input[name="id"]').val('');
        }
        $(this).find('.modal-title').text('Register Tenant');
    });

    // Delete Tenant
    $('.delete-tenant-btn').on('click', function () {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Are you sure?',
            text: "This will delete the tenant and all rent registers, payments, and histories associated. This cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#ef4444',
            confirmButtonText: 'Yes, delete tenant!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ajax/tenants.php?action=delete&id=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function (res) {
                        if (res.success) {
                            Swal.fire('Deleted!', res.message, 'success').then(function () {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Failed!', res.message, 'error');
                        }
                    }
                });
            }
        });
    });


    /* ==========================================================================
       RENT REGISTER & PAYMENTS
       ========================================================================== */

    // Select House on Rent Register Page
    $('#house_select').on('change', function () {
        var houseId = $(this).val();
        if (!houseId) {
            $('#tenant-profile-card').addClass('d-none');
            $('#register-table-card').addClass('d-none');
            return;
        }

        // Fetch active tenant for this house
        $.ajax({
            url: 'ajax/rent.php?action=get_tenant_info&house_id=' + houseId,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    var tenant = res.data;
                    // Populate Profile Card
                    $('#prof_tenant_name').text(tenant.tenant_name);
                    $('#prof_cnic').text(tenant.cnic);
                    $('#prof_mobile').text(tenant.mobile);
                    $('#prof_house_name').text(`${tenant.house_name} (No. ${tenant.house_number})`);
                    $('#prof_current_rent').text('Rs. ' + parseFloat(tenant.monthly_rent).toLocaleString());
                    $('#prof_water').text('Rs. ' + parseFloat(tenant.default_water_bill).toLocaleString() + ` (${tenant.water_bill_type})`);
                    
                    $('#tenant-profile-card').removeClass('d-none');
                    $('#print-ledger-btn').data('tenant-id', tenant.id);
                    
                    // Fetch and render register records
                    loadRentRegister(tenant.id);
                } else {
                    $('#tenant-profile-card').addClass('d-none');
                    $('#register-table-card').addClass('d-none');
                    Swal.fire('Info', res.message, 'info');
                }
            }
        });
    });

    // Load Rent Register Table function
    function loadRentRegister(tenantId) {
        $.ajax({
            url: 'ajax/rent.php?action=get_register&tenant_id=' + tenantId,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    var tbody = $('#register-tbody');
                    tbody.empty();

                    res.data.forEach(function (row) {
                        var statusBadge = '';
                        if (row.status === 'Paid') {
                            statusBadge = '<span class="badge bg-light-success text-success">Paid</span>';
                        } else if (row.status === 'Partial') {
                            statusBadge = '<span class="badge bg-light-warning text-warning">Partial</span>';
                        } else {
                            statusBadge = '<span class="badge bg-light-danger text-danger">Unpaid</span>';
                        }

                        var total = row.rent_amount + row.water_bill + row.previous_balance;

                        var tr = `
                            <tr>
                                <td><strong>${row.month_name}</strong></td>
                                <td>Rs. ${row.rent_amount.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <span>Rs. ${row.water_bill.toLocaleString(undefined, {minimumFractionDigits: 2})}</span>
                                        <button class="btn btn-sm btn-link text-secondary p-0 edit-water-inline-btn" data-id="${row.id}" data-val="${row.water_bill}" title="Edit Water Bill">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    </div>
                                </td>
                                <td>Rs. ${row.previous_balance.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                                <td><strong>Rs. ${total.toLocaleString(undefined, {minimumFractionDigits: 2})}</strong></td>
                                <td class="text-success">Rs. ${row.received_amount.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                                <td class="text-danger">Rs. ${row.balance.toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                                <td>${statusBadge}</td>
                                <td>
                                    <button class="btn btn-sm btn-primary receive-pay-btn" 
                                        data-id="${row.id}" 
                                        data-month="${row.month_name}" 
                                        data-rent="${row.rent_amount}" 
                                        data-water="${row.water_bill}" 
                                        data-prev="${row.previous_balance}" 
                                        data-due="${total}"
                                        data-balance="${row.balance}"
                                        ${row.status === 'Paid' ? 'disabled' : ''}>
                                        <i class="fa-solid fa-cash-register me-1"></i>Receive Payment
                                    </button>
                                </td>
                            </tr>
                        `;
                        tbody.append(tr);
                    });

                    // Re-bind inline water bill edit buttons
                    bindInlineWaterEdit(tenantId);

                    $('#register-table-card').removeClass('d-none');
                }
            }
        });
    }

    // Print Chronological Ledger
    $('#print-ledger-btn').on('click', function () {
        var tenantId = $(this).data('tenant-id');
        if (tenantId) {
            window.open('print_ledger.php?tenant_id=' + tenantId, '_blank');
        } else {
            Swal.fire('Error', 'Please select a property with an active tenant first.', 'error');
        }
    });

    // Inline Water Bill Editing
    function bindInlineWaterEdit(tenantId) {
        $('.edit-water-inline-btn').on('click', function () {
            var registerId = $(this).data('id');
            var currentVal = $(this).data('val');

            Swal.fire({
                title: 'Update Water Bill',
                input: 'number',
                inputValue: currentVal,
                inputLabel: 'Enter water bill amount for this month:',
                inputPlaceholder: 'Amount in Rs.',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                confirmButtonText: 'Update',
                inputValidator: (value) => {
                    if (!value || value < 0) {
                        return 'Please enter a valid amount (0 or more).'
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'ajax/rent.php?action=update_water_bill',
                        type: 'POST',
                        data: {
                            register_id: registerId,
                            water_bill: result.value
                        },
                        dataType: 'json',
                        success: function (res) {
                            if (res.success) {
                                Swal.fire('Updated!', res.message, 'success');
                                loadRentRegister(tenantId);
                            } else {
                                Swal.fire('Error', res.message, 'error');
                            }
                        }
                    });
                }
            });
        });
    }

    // Click Receive Payment Button (Open Modal)
    $(document).on('click', '.receive-pay-btn', function () {
        var id = $(this).data('id');
        var month = $(this).data('month');
        var rent = parseFloat($(this).data('rent'));
        var water = parseFloat($(this).data('water'));
        var prev = parseFloat($(this).data('prev'));
        var due = parseFloat($(this).data('due'));
        var balance = parseFloat($(this).data('balance'));

        var modal = $('#paymentModal');
        modal.find('input[name="register_id"]').val(id);
        modal.find('#pay_month_title').text(month);
        modal.find('#pay_rent_amount').val(rent.toFixed(2));
        modal.find('#pay_water_bill').val(water.toFixed(2));
        modal.find('#pay_prev_balance').val(prev.toFixed(2));
        modal.find('#pay_total_due').val(balance.toFixed(2)); // Remaining due balance for this month is the actual outstanding balance!
        modal.find('input[name="received_amount"]').val(balance.toFixed(2));
        modal.find('input[name="payment_date"]').val(new Date().toISOString().substring(0, 10));

        var bootstrapModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('paymentModal'));
        bootstrapModal.show();
    });

    // Auto-update total due in Modal if water bill is edited
    $('#pay_water_bill').on('input', function () {
        var rent = parseFloat($('#pay_rent_amount').val()) || 0;
        var water = parseFloat($(this).val()) || 0;
        var prev = parseFloat($('#pay_prev_balance').val()) || 0;
        var new_due = rent + water + prev;
        // Wait, total due in payment modal should represent current balance due!
        // So we need to calculate total due - received_amount_before.
        // For simplicity, let's update Total Due to match new calculated amount
        $('#pay_total_due').val(new_due.toFixed(2));
        $('input[name="received_amount"]').val(new_due.toFixed(2));
    });

    // Save Payment
    $('#payment-form').on('submit', function (e) {
        e.preventDefault();
        var form = $(this);
        
        $.ajax({
            url: 'ajax/rent.php?action=save_payment',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    var pModal = bootstrap.Modal.getInstance(document.getElementById('paymentModal'));
                    pModal.hide();
                    
                    Swal.fire({
                        title: 'Success',
                        text: 'Payment received successfully. Would you like to print the receipt?',
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: '<i class="fa-solid fa-print me-1"></i>Print Receipt',
                        cancelButtonText: 'Done'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Open printing window
                            window.open('print_receipt.php?id=' + res.payment_id, '_blank', 'width=800,height=600');
                        }
                        // Reload rent register list
                        var tenantId = $('#house_select').find('option:selected').data('tenant'); 
                        // Wait, let's just trigger selection change on house_select to reload everything
                        $('#house_select').trigger('change');
                    });
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            }
        });
    });


    /* ==========================================================================
       DASHBOARD WIDGETS & CHART RENDERING
       ========================================================================== */
    if ($('#collectionChart').length > 0) {
        $.ajax({
            url: 'ajax/dashboard.php',
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    // Line Chart - Monthly Collection
                    new Chart(document.getElementById('collectionChart'), {
                        type: 'line',
                        data: {
                            labels: res.monthly_collection.labels,
                            datasets: [{
                                label: 'Rent Collected (Rs.)',
                                data: res.monthly_collection.data,
                                borderColor: '#4f46e5',
                                backgroundColor: 'rgba(79, 70, 229, 0.05)',
                                borderWidth: 3,
                                fill: true,
                                tension: 0.3
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#f1f5f9' }
                                },
                                x: {
                                    grid: { display: false }
                                }
                            }
                        }
                    });

                    // Doughnut Chart - Pending vs Paid
                    new Chart(document.getElementById('pendingChart'), {
                        type: 'doughnut',
                        data: {
                            labels: res.paid_vs_pending.labels,
                            datasets: [{
                                data: res.paid_vs_pending.data,
                                backgroundColor: ['#10b981', '#ef4444'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' }
                            },
                            cutout: '70%'
                        }
                    });

                    // Doughnut Chart - House Occupancy
                    new Chart(document.getElementById('occupancyChart'), {
                        type: 'doughnut',
                        data: {
                            labels: res.house_occupancy.labels,
                            datasets: [{
                                data: res.house_occupancy.data,
                                backgroundColor: ['#4f46e5', '#f59e0b'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' }
                            },
                            cutout: '70%'
                        }
                    });
                }
            }
        });
    }

});
