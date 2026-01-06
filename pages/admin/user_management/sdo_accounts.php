<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus']) || $_SESSION['campus'] !== 'CSD') {
    include '../../../not_authorized.php';
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDO Accounts</title>
    <link rel="shortcut icon" href="../../../assets/images/sat/sat-logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../../../styles/admin-graphs.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .sat-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 4px 24px rgba(128,0,0,0.08);
            overflow: hidden;
            margin-bottom: 32px;
        }
        .sat-card-header {
            background: linear-gradient(135deg, #800000 0%, #4A0404 100%);
            color: #fff;
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .sat-card-header h1 {
            margin: 0;
            font-size: 1.7rem;
            font-weight: 600;
            letter-spacing: 1px;
        }
        .sat-btn-maroon {
            background: #800000;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            transition: background 0.2s;
        }
        .sat-btn-maroon:hover {
            background: #A52A2A;
            color: #fff;
        }
        .sat-table-container {
            padding: 1rem 2rem 2rem 2rem;
        }
        .sat-table-container .table {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #e9ecef;
            margin-bottom: 0;
            margin-top: 10px;
        }
        .sat-table-container .table thead th {
            background-color: #800000;
            color: white;
            border: 1px solid #800000;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 15px 12px;
            text-align: center;
        }
        .sat-table-container .table thead th:first-child {
            border-top-left-radius: 10px;
        }
        .sat-table-container .table thead th:last-child {
            border-top-right-radius: 10px;
        }
        .sat-table-container .table tbody td {
            vertical-align: middle;
            border: 1px solid #e9ecef;
            padding: 12px;
            background-color: white;
        }
        .sat-table-container .table tbody tr:hover {
            background-color: #f8f9fa;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        .sat-table-container .table tbody tr:last-child td:first-child {
            border-bottom-left-radius: 10px;
        }
        .sat-table-container .table tbody tr:last-child td:last-child {
            border-bottom-right-radius: 10px;
        }
        .sat-table-container .table-striped > tbody > tr:nth-of-type(odd) {
            background-color: #f8f9fa;
        }
        
        /* Remove blue line from action buttons */
        .update-admin-btn, .delete-admin-btn {
            text-decoration: none;
        }
        
        .update-admin-btn:hover, .delete-admin-btn:hover {
            text-decoration: none;
        }
        .page-title-maroon {
            color: #800000;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
            margin-top: 0.2rem;
            margin-left: 1rem;
            font-family: 'Poppins', sans-serif;
        }
        .page-title-underline {
            width: 80px;
            height: 5px;
            background: #FFD600;
            border-radius: 3px;
            margin-top: 0.2rem;
            margin-left: 1rem;
        }
        .d-flex.align-items-center.justify-content-between.mt-4.mb-3 {
            margin-top: 1rem !important;
            margin-bottom: 0.5rem !important;
            gap: 3rem;
        }
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter {
            margin-top: 0 !important;
            margin-bottom: 1rem !important;
        }
        .dataTables_wrapper .dataTables_length {
            float: left;
        }
        .dataTables_wrapper .dataTables_filter {
            float: right;
        }
        .swal2-confirm-custom, .swal2-cancel-custom {
            min-width: 120px;
            font-weight: 600;
            font-size: 1rem;
            border-radius: 6px;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <?php include '../../../components/sidebar/sidebar.php'; ?>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="container sat-card mt-4">
                    <div class="d-flex align-items-center justify-content-between mt-4 mb-3">
                        <div>
                            <h1 class="page-title-maroon">SDO Accounts</h1>
                            <div class="page-title-underline"></div>
                        </div>
                        <!-- Add Admin Button and Modal -->
                        <button class="btn sat-btn-maroon" data-bs-toggle="modal" data-bs-target="#addAdminModal"><i class="fas fa-plus"></i> Add SDO Account</button>
                    </div>
                    <div class="sat-table-container">
                    <?php
                        require '../../../process/server/conn.php';
                        $query = "SELECT admin_ID, sr_code, name, email, campus FROM tb_admin";
                        $result = $conn->query($query);
                    ?>
                        <div class="table-responsive">
                            <table id="adminAccountsTable" class="table table-striped table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">SR Code</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Campus</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if ($result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) {
                                            $missing = empty($row['sr_code']) || empty($row['name']) || empty($row['email']) || empty($row['campus']);
                                            $rowClass = $missing ? 'table-warning' : '';
                                            $warningIcon = $missing ? '<span title="Missing credentials" style="color: #d9534f; margin-right: 5px;"><i class="fas fa-exclamation-triangle"></i></span>' : '';
                                            echo "<tr class='$rowClass'>";
                                            echo "<td>" . $warningIcon . htmlspecialchars($row['admin_ID']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['sr_code']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['campus']) . "</td>";
                                            echo '<td class="text-center">
                                                    <a href="#" class="me-3 update-admin-btn" title="Update" 
                                                       data-bs-toggle="modal" data-bs-target="#updateAdminModal"
                                                       data-admin-id="' . htmlspecialchars($row['admin_ID']) . '"
                                                       data-sr-code="' . htmlspecialchars($row['sr_code']) . '"
                                                       data-name="' . htmlspecialchars($row['name']) . '"
                                                       data-email="' . htmlspecialchars($row['email']) . '"
                                                       data-campus="' . htmlspecialchars($row['campus']) . '">
                                                       <i class="fas fa-edit fa-lg text-warning"></i>
                                                    </a>
                                                    <a href="#" class="delete-admin-btn" data-admin-id="' . htmlspecialchars($row['admin_ID']) . '" title="Delete"><i class="fas fa-trash fa-lg text-danger"></i></a>
                                                  </td>';
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='6' class='text-center'>No SDO accounts found.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    <?php
                            $conn->close();
                    ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Update Admin Modal -->
    <div class="modal fade" id="updateAdminModal" tabindex="-1" aria-labelledby="updateAdminModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #800000 0%, #4A0404 100%); color: #fff; border-bottom: none;">
                    <h5 class="modal-title" id="updateAdminModalLabel" style="font-weight: 600; margin: 0;">Update SDO Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 2rem;">
                    <form id="updateAdminForm">
                        <input type="hidden" id="updateAdminId" name="admin_id">
                        <div class="mb-3">
                            <label for="updateSrCode" class="form-label" style="font-weight: 600; color: #800000;">SR Code</label>
                            <input type="text" class="form-control" id="updateSrCode" name="sr_code" placeholder="Enter SR Code" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="updateName" class="form-label" style="font-weight: 600; color: #800000;">Name</label>
                            <input type="text" class="form-control" id="updateName" name="name" placeholder="Enter full name" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="updateEmail" class="form-label" style="font-weight: 600; color: #800000;">Email</label>
                            <input type="email" class="form-control" id="updateEmail" name="email" placeholder="Enter email address" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="updateCampus" class="form-label" style="font-weight: 600; color: #800000;">Campus</label>
                            <select class="form-select" id="updateCampus" name="campus" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                                <option value="ABOITIZ-LIMA">ABOITIZ-LIMA</option>
                                <option value="ALANGILAN">ALANGILAN</option>
                                <option value="ARASOF-NASUGBU">ARASOF-NASUGBU</option>
                                <option value="BALAYAN">BALAYAN</option>
                                <option value="CSD">CSD</option>
                                <option value="JPLPC-MALVAR">JPLPC-MALVAR</option>
                                <option value="LEMERY">LEMERY</option>
                                <option value="LIPA">LIPA</option>
                                <option value="LOBO">LOBO</option>
                                <option value="MABINI">MABINI</option>
                                <option value="PABLO BORBON">PABLO BORBON</option>
                                <option value="ROSARIO">ROSARIO</option>
                                <option value="SAN JUAN">SAN JUAN</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="updatePassword" class="form-label" style="font-weight: 600; color: #800000;">New Password (leave blank to keep current)</label>
                            <input type="password" class="form-control" id="updatePassword" name="password" placeholder="Enter new password (min. 8 characters)" style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="updateConfirmPassword" class="form-label" style="font-weight: 600; color: #800000;">Confirm New Password</label>
                            <input type="password" class="form-control" id="updateConfirmPassword" name="confirm_password" placeholder="Confirm new password" style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="modal-footer" style="border-top: 1px solid #e0e0e0; padding-top: 1.5rem;">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 500;">Close</button>
                            <button type="submit" class="btn sat-btn-maroon" style="border-radius: 8px; font-weight: 500;">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Admin Modal -->
    <div class="modal fade" id="addAdminModal" tabindex="-1" aria-labelledby="addAdminModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #800000 0%, #4A0404 100%); color: #fff; border-bottom: none;">
                    <h5 class="modal-title" id="addAdminModalLabel" style="font-weight: 600; margin: 0;">Add SDO Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addAdminForm">
                    <div class="modal-body" style="padding: 2rem;">
                        <div class="mb-3">
                            <label for="adminSrCode" class="form-label" style="font-weight: 600; color: #800000;">SR Code</label>
                            <input type="text" class="form-control" id="adminSrCode" name="sr_code" placeholder="Enter SR Code" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="adminName" class="form-label" style="font-weight: 600; color: #800000;">Name</label>
                            <input type="text" class="form-control" id="adminName" name="name" placeholder="Enter full name" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="adminEmail" class="form-label" style="font-weight: 600; color: #800000;">Email</label>
                            <input type="email" class="form-control" id="adminEmail" name="email" placeholder="Enter email address" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="adminPassword" class="form-label" style="font-weight: 600; color: #800000;">Password</label>
                            <input type="password" class="form-control" id="adminPassword" name="password" placeholder="Enter password (min. 8 characters)" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="adminConfirmPassword" class="form-label" style="font-weight: 600; color: #800000;">Confirm Password</label>
                            <input type="password" class="form-control" id="adminConfirmPassword" name="confirm_password" placeholder="Confirm password" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                            <label for="adminCampus" class="form-label" style="font-weight: 600; color: #800000;">Campus</label>
                            <select class="form-select" id="adminCampus" name="campus" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                                <option value="">Select Campus</option>
                                <option value="ABOITIZ-LIMA">ABOITIZ-LIMA</option>
                                <option value="ALANGILAN">ALANGILAN</option>
                                <option value="ARASOF-NASUGBU">ARASOF-NASUGBU</option>
                                <option value="BALAYAN">BALAYAN</option>
                                <option value="CSD">CSD</option>
                                <option value="JPLPC-MALVAR">JPLPC-MALVAR</option>
                                <option value="LEMERY">LEMERY</option>
                                <option value="LIPA">LIPA</option>
                                <option value="LOBO">LOBO</option>
                                <option value="MABINI">MABINI</option>
                                <option value="PABLO BORBON">PABLO BORBON</option>
                                <option value="ROSARIO">ROSARIO</option>
                                <option value="SAN JUAN">SAN JUAN</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #e0e0e0; padding-top: 1.5rem;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 500;">Close</button>
                        <button type="submit" class="btn sat-btn-maroon" style="border-radius: 8px; font-weight: 500;">Add SDO Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>





    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.4.10/dist/sweetalert2.all.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#adminAccountsTable').DataTable();

            // Use event delegation for update and delete buttons
            $('#adminAccountsTable').on('click', '.update-admin-btn', function() {
                var adminId = $(this).data('admin-id');
                var srCode = $(this).data('sr-code');
                var name = $(this).data('name');
                var email = $(this).data('email');
                var campus = $(this).data('campus');

                $('#updateAdminId').val(adminId);
                $('#updateSrCode').val(srCode);
                $('#updateName').val(name);
                $('#updateEmail').val(email);
                $('#updateCampus').val(campus);
                // Clear password fields if not updating password
                $('#updatePassword').val('');
                $('#updateConfirmPassword').val('');
            });

            // SweetAlert2-based delete
            $('#adminAccountsTable').on('click', '.delete-admin-btn', async function(e) {
                e.preventDefault();
                const adminId = $(this).data('admin-id');
                const row = $(this).closest('tr');
                
                try {
                    const result = await Swal.fire({
                        title: 'Delete SDO Account?',
                        text: 'This action cannot be undone.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, delete',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        reverseButtons: true,
                        customClass: {
                            confirmButton: 'swal2-confirm-custom',
                            cancelButton: 'swal2-cancel-custom'
                        }
                    });

                    if (result.isConfirmed) {
                        const response = await fetch('../../../process/delete/delete_admin.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ admin_ID: adminId })
                        });

                        const data = await response.json();

                        if (data.success) {
                            await Swal.fire({
                                title: 'Deleted!',
                                text: 'SDO account has been removed.',
                                icon: 'success',
                                customClass: {
                                    confirmButton: 'swal2-confirm-custom'
                                }
                            });

                            // Remove the row from the table
                            row.fadeOut(300, function() {
                                $(this).remove();
                                // Refresh DataTable
                                $('#adminAccountsTable').DataTable().draw();
                            });
                        } else {
                            throw new Error(data.error || 'Failed to delete SDO account');
                        }
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await Swal.fire({
                        title: 'Error',
                        text: error.message,
                        icon: 'error',
                        customClass: {
                            confirmButton: 'swal2-confirm-custom'
                        }
                    });
                }
            });
        });

        // Enhanced Add SDO Account Form Validation - moved outside jQuery scope
        function validateSdoAccountForm(form, isUpdate = false) {
            const srCode = form.sr_code ? form.sr_code.value.trim() : '';
            const name = form.name ? form.name.value.trim() : '';
            const email = form.email ? form.email.value.trim() : '';
            const campus = form.campus ? form.campus.value : '';
            const password = form.password ? form.password.value : '';
            const confirmPassword = form.confirm_password ? form.confirm_password.value : '';
            $(form).find('.text-danger').remove();
            let valid = true;
            // All fields required (except password for update)
            if (!srCode || !name || !email || !campus || (!isUpdate && (!password || !confirmPassword))) {
                valid = false;
                $(form).prepend('<div class="text-danger mb-2">All fields are required.</div>');
            }
            // Email domain validation
            if (email && !email.endsWith('@g.batstate-u.edu.ph')) {
                valid = false;
                $(form).find('[name="email"]').after('<div class="text-danger">Email must end with @g.batstate-u.edu.ph</div>');
            }
            // Password length (if provided)
            if (password && password.length < 8) {
                valid = false;
                $(form).find('[name="password"]').after('<div class="text-danger">Password must be at least 8 characters.</div>');
            }
            // Password match (if provided)
            if (password || confirmPassword) {
                if (password !== confirmPassword) {
                    valid = false;
                    $(form).find('[name="confirm_password"]').after('<div class="text-danger">Passwords do not match.</div>');
                }
            }
            return valid;
        }

        // Add SDO Account Form Handler - moved inside jQuery ready
        $('#addAdminForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            console.log('Add SDO form submitted'); // Debug log
            
            if (!validateSdoAccountForm(form, false)) {
                console.log('Validation failed'); // Debug log
                return;
            }
            
            const srCode = form.sr_code.value.trim();
            console.log('SR Code:', srCode); // Debug log
            
            // SR Code uniqueness check (AJAX)
            $.ajax({
                url: '../../../process/check/check_sr_code.php',
                type: 'POST',
                data: { sr_code: srCode },
                dataType: 'json',
                success: function(response) {
                    console.log('SR Code check response:', response); // Debug log
                    if (response.exists) {
                        $('#adminSrCode').after('<div class="text-danger">SR Code already exists.</div>');
                    } else {
                        // If all validations pass, submit the form via fetch
                        const formData = new FormData(form);
                        console.log('Submitting form data...'); // Debug log
                        
                        fetch('../../../process/signup/admin-signup-process.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.text())
                        .then(data => {
                            console.log('Server response:', data); // Debug log
                            if (data.trim() === 'success') {
                                // Hide the add modal and show the success modal
                                var addModal = bootstrap.Modal.getInstance(document.getElementById('addAdminModal'));
                                addModal.hide();
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success',
                                    text: 'SDO account added successfully!',
                                    customClass: { confirmButton: 'swal2-confirm-custom' }
                                }).then(() => {
                                    location.reload();
                                });
                            } else if (data && !data.includes('<!DOCTYPE')) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: data,
                                    customClass: { confirmButton: 'swal2-confirm-custom' }
                                });
                            }
                        })
                        .catch(error => {
                            console.error('Fetch error:', error); // Debug log
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: error,
                                customClass: { confirmButton: 'swal2-confirm-custom' }
                            });
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error:', error); // Debug log
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error checking SR Code uniqueness.',
                        customClass: { confirmButton: 'swal2-confirm-custom' }
                    });
                }
            });
        });

        // Update SDO Account Form Handler - moved inside jQuery ready
        $('#updateAdminForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!validateSdoAccountForm(form, true)) return;
            // SR Code uniqueness check (AJAX, exclude current admin_ID)
            const srCode = form.sr_code.value.trim();
            const adminId = form.admin_id.value;
            $.ajax({
                url: '../../../process/check/check_sr_code.php',
                type: 'POST',
                data: { sr_code: srCode, exclude_id: adminId },
                dataType: 'json',
                success: function(response) {
                    if (response.exists) {
                        $(form).find('[name="sr_code"]').after('<div class="text-danger">SR Code already exists.</div>');
                    } else {
                        // If all validations pass, submit the form
                        var formData = $(form).serialize();
                        $.ajax({
                            url: '../../../process/update/update_admin.php',
                            type: 'POST',
                            data: formData,
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    var updateModal = bootstrap.Modal.getInstance(document.getElementById('updateAdminModal'));
                                    updateModal.hide();
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Success',
                                        text: 'SDO account updated successfully!',
                                        customClass: { confirmButton: 'swal2-confirm-custom' }
                                    }).then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: response.message || 'An error occurred.',
                                        customClass: { confirmButton: 'swal2-confirm-custom' }
                                    });
                                }
                            },
                            error: function() {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'An error occurred while processing the request.',
                                    customClass: { confirmButton: 'swal2-confirm-custom' }
                                });
                            }
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error checking SR Code uniqueness.',
                        customClass: { confirmButton: 'swal2-confirm-custom' }
                    });
                }
            });
        });
    </script>
</body>

</html>
