<?php
session_start();

// Check if user is logged in and is admin (except CSD)
if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus']) || $_SESSION['campus'] === 'CSD') {
    include '../../../not_authorized.php';
    exit();
}

// Set variables for campus-specific access
$sessionCampus = $_SESSION['campus'];
$isCampusSpecific = ($sessionCampus !== 'CSD');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office Accounts</title>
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
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
        .update-office-btn, .delete-office-btn {
            text-decoration: none;
            display: inline-block;
            margin: 0 5px;
        }
        
        .update-office-btn:hover, .delete-office-btn:hover {
            text-decoration: none;
        }
        
        /* Make action column buttons inline */
        .action-buttons {
            display: inline-flex;
            align-items: center;
            gap: 10px;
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
                            <h1 class="page-title-maroon">Office Accounts</h1>
                            <div class="page-title-underline"></div>
                            <?php if ($isCampusSpecific): ?>
                            <p class="text-muted mt-4 mb-0 ms-1"><i class="fas fa-filter ms-3"></i> Showing office accounts for <strong><?php echo htmlspecialchars($sessionCampus); ?></strong> campus only</p>
                            <?php endif; ?>
                        </div>
                        <!-- Add Office Account Button and Modal -->
                        <button class="btn sat-btn-maroon" data-bs-toggle="modal" data-bs-target="#addOfficeModal"><i class="fas fa-plus"></i> Add Office Account</button>
                    </div>
                    <div class="sat-table-container">
                    <?php
                        require '../../../process/server/conn.php';
                        
                        // Filter by campus if user is campus-specific
                        if ($isCampusSpecific) {
                            $query = "SELECT office_ID, sr_code, name, email, office_role, campus FROM tb_office_heads WHERE campus = ?";
                            $stmt = $conn->prepare($query);
                            $stmt->bind_param("s", $sessionCampus);
                            $stmt->execute();
                            $result = $stmt->get_result();
                        } else {
                            $query = "SELECT office_ID, sr_code, name, email, office_role, campus FROM tb_office_heads";
                            $result = $conn->query($query);
                        }
                    ?>
                        <div class="table-responsive">
                            <table id="officeAccountsTable" class="table table-striped table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th scope="col">Office ID</th>
                                        <th scope="col">SR Code</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Role</th>
                                        <th scope="col">Campus</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if ($result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) {
                                            echo "<tr>";
                                            echo "<td>" . htmlspecialchars($row['office_ID']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['sr_code']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['office_role']) . "</td>";
                                            echo "<td>" . htmlspecialchars($row['campus']) . "</td>";
                                            echo '<td class="text-center">
                                                    <div class="action-buttons">
                                                        <a href="#" class="update-office-btn" title="Update"
                                                           data-bs-toggle="modal" data-bs-target="#updateOfficeModal"
                                                           data-office-id="' . htmlspecialchars($row['office_ID']) . '"
                                                           data-sr-code="' . htmlspecialchars($row['sr_code']) . '"
                                                           data-name="' . htmlspecialchars($row['name']) . '"
                                                           data-email="' . htmlspecialchars($row['email']) . '"
                                                           data-role="' . htmlspecialchars($row['office_role']) . '"
                                                           data-campus="' . htmlspecialchars($row['campus']) . '">
                                                           <i class="fas fa-edit fa-lg text-warning"></i>
                                                        </a>
                                                        <a href="#" class="delete-office-btn" data-office-id="' . htmlspecialchars($row['office_ID']) . '" title="Delete"><i class="fas fa-trash fa-lg text-danger"></i></a>
                                                    </div>
                                                  </td>';
                                            echo "</tr>";
                                        }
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

    <!-- Update Office Modal -->
    <div class="modal fade" id="updateOfficeModal" tabindex="-1" aria-labelledby="updateOfficeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #800000 0%, #4A0404 100%); color: #fff; border-bottom: none;">
                    <h5 class="modal-title" id="updateOfficeModalLabel" style="font-weight: 600; margin: 0;">Update Office Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 2rem;">
                    <form id="updateOfficeForm">
                        <input type="hidden" id="updateOfficeId" name="office_id">
                        <div class="row">
                            <div class="col-md-6">
                        <div class="mb-3">
                                    <label for="updateOfficeSrCode" class="form-label" style="font-weight: 600; color: #800000;">SR Code</label>
                                    <input type="text" class="form-control" id="updateOfficeSrCode" name="sr_code" placeholder="Enter SR Code" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                                    <label for="updateOfficeName" class="form-label" style="font-weight: 600; color: #800000;">Name</label>
                                    <input type="text" class="form-control" id="updateOfficeName" name="name" placeholder="Enter full name" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                                    <label for="updateOfficeEmail" class="form-label" style="font-weight: 600; color: #800000;">Email</label>
                                    <input type="email" class="form-control" id="updateOfficeEmail" name="email" placeholder="Enter email address" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        </div>
                        <div class="mb-3">
                                    <label for="updateOfficeRole" class="form-label" style="font-weight: 600; color: #800000;">Role</label>
                                    <select class="form-select" id="updateOfficeRole" name="office_role" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                                        <option value="">Select Role</option>
                                        <option value="Internal Audit">Internal Audit</option>
                                        <option value="Quality Assurance Management">Quality Assurance Management</option>
                                        <option value="Sustainable Development">Sustainable Development</option>
                                        <option value="Planning and Development">Planning and Development</option>
                                        <option value="External Affairs">External Affairs</option>
                                        <option value="Resource Generation">Resource Generation</option>
                                        <option value="ICT Services">ICT Services</option>
                                        <option value="College of Arts and Sciences">College of Arts and Sciences</option>
                                        <option value="College of Accountancy, Business and Economics">College of Accountancy, Business and Economics</option>
                                        <option value="College of Informatics and Computing Sciences">College of Informatics and Computing Sciences</option>
                                        <option value="College of Engineering Technology">College of Engineering Technology</option>
                                        <option value="College of Teacher Education">College of Teacher Education</option>
                                        <option value="College of Engineering">College of Engineering</option>
                                        <option value="Culture and Arts">Culture and Arts</option>
                                        <option value="Testing and Admission">Testing and Admission</option>
                                        <option value="Registration Services">Registration Services</option>
                                        <option value="Scholarship and Financial Assistance">Scholarship and Financial Assistance</option>
                                        <option value="Guidance and Counseling">Guidance and Counseling</option>
                                        <option value="Library Services">Library Services</option>
                                        <option value="Student Organization and Activities">Student Organization and Activities</option>
                                        <option value="Student Discipline">Student Discipline</option>
                                        <option value="Sports and Development">Sports and Development</option>
                                        <option value="OJT">OJT</option>
                                        <option value="National Service Training Program">National Service Training Program</option>
                                        <option value="Human Resource Management">Human Resource Management</option>
                                        <option value="Records Management">Records Management</option>
                                        <option value="Procurement">Procurement</option>
                                        <option value="Budget">Budget</option>
                                        <option value="Cashiering/Disbursing">Cashiering/Disbursing</option>
                                        <option value="Accounting">Accounting</option>
                                        <option value="Project Facilities and Management">Project Facilities and Management</option>
                                        <option value="Environment Management Unit">Environment Management Unit</option>
                                        <option value="Property and Supply Management">Property and Supply Management</option>
                                        <option value="General Services">General Services</option>
                                        <option value="Extension">Extension</option>
                                        <option value="Research">Research</option>
                                    </select>
                                </div>
                        </div>
                            <div class="col-md-6">
                        <div class="mb-3">
                                    <label for="updateOfficeCampus" class="form-label" style="font-weight: 600; color: #800000;">Campus</label>
                                    <select class="form-select" id="updateOfficeCampus" <?php if($isCampusSpecific) echo 'disabled'; else echo 'name=\"campus\"'; ?> required style="border-radius: 8px; border: 1px solid #e0e0e0;">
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
                                    <label for="updateOfficePassword" class="form-label" style="font-weight: 600; color: #800000;">New Password (leave blank to keep current)</label>
                                    <input type="password" class="form-control" id="updateOfficePassword" name="password" placeholder="Enter new password (min. 8 characters)" style="border-radius: 8px; border: 1px solid #e0e0e0;">
                                </div>
                                <div class="mb-3">
                                    <label for="updateOfficeConfirmPassword" class="form-label" style="font-weight: 600; color: #800000;">Confirm New Password</label>
                                    <input type="password" class="form-control" id="updateOfficeConfirmPassword" name="confirm_password" placeholder="Confirm new password" style="border-radius: 8px; border: 1px solid #e0e0e0;">
                                </div>
                            </div>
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

    <!-- Add Office Modal -->
    <div class="modal fade" id="addOfficeModal" tabindex="-1" aria-labelledby="addOfficeModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header" style="background: linear-gradient(135deg, #800000 0%, #4A0404 100%); color: #fff; border-bottom: none;">
            <h5 class="modal-title" id="addOfficeModalLabel" style="font-weight: 600; margin: 0;">Add Office Account</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form id="addOfficeForm">
            <div class="modal-body" style="padding: 2rem;">
              <div class="row">
                <div class="col-md-6">
              <div class="mb-3">
                    <label for="officeSrCode" class="form-label" style="font-weight: 600; color: #800000;">SR Code</label>
                    <input type="text" class="form-control" id="officeSrCode" name="sr_code" placeholder="Enter SR Code" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
              </div>
              <div class="mb-3">
                    <label for="officeName" class="form-label" style="font-weight: 600; color: #800000;">Name</label>
                    <input type="text" class="form-control" id="officeName" name="name" placeholder="Enter full name" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
              </div>
              <div class="mb-3">
                    <label for="officeEmail" class="form-label" style="font-weight: 600; color: #800000;">Email</label>
                    <input type="email" class="form-control" id="officeEmail" name="email" placeholder="Enter email address" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
              </div>
              <div class="mb-3">
                    <label for="officePassword" class="form-label" style="font-weight: 600; color: #800000;">Password</label>
                    <input type="password" class="form-control" id="officePassword" name="password" placeholder="Enter password (min. 8 characters)" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                  </div>
              </div>
                <div class="col-md-6">
              <div class="mb-3">
                    <label for="officeConfirmPassword" class="form-label" style="font-weight: 600; color: #800000;">Confirm Password</label>
                    <input type="password" class="form-control" id="officeConfirmPassword" name="confirm_password" placeholder="Confirm password" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
              </div>
              <div class="mb-3">
                    <label for="officeRole" class="form-label" style="font-weight: 600; color: #800000;">Role</label>
                    <select class="form-select" id="officeRole" name="office_role" required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                        <option value="">Select Role</option>
                        <option value="Internal Audit">Internal Audit</option>
                        <option value="Quality Assurance Management">Quality Assurance Management</option>
                        <option value="Sustainable Development">Sustainable Development</option>
                        <option value="Planning and Development">Planning and Development</option>
                        <option value="External Affairs">External Affairs</option>
                        <option value="Resource Generation">Resource Generation</option>
                        <option value="ICT Services">ICT Services</option>
                        <option value="College of Arts and Sciences">College of Arts and Sciences</option>
                        <option value="College of Accountancy, Business and Economics">College of Accountancy, Business and Economics</option>
                        <option value="College of Informatics and Computing Sciences">College of Informatics and Computing Sciences</option>
                        <option value="College of Engineering Technology">College of Engineering Technology</option>
                        <option value="College of Teacher Education">College of Teacher Education</option>
                        <option value="College of Engineering">College of Engineering</option>
                        <option value="Culture and Arts">Culture and Arts</option>
                        <option value="Testing and Admission">Testing and Admission</option>
                        <option value="Registration Services">Registration Services</option>
                        <option value="Scholarship and Financial Assistance">Scholarship and Financial Assistance</option>
                        <option value="Guidance and Counseling">Guidance and Counseling</option>
                        <option value="Library Services">Library Services</option>
                        <option value="Student Organization and Activities">Student Organization and Activities</option>
                        <option value="Student Discipline">Student Discipline</option>
                        <option value="Sports and Development">Sports and Development</option>
                        <option value="OJT">OJT</option>
                        <option value="National Service Training Program">National Service Training Program</option>
                        <option value="Human Resource Management">Human Resource Management</option>
                        <option value="Records Management">Records Management</option>
                        <option value="Procurement">Procurement</option>
                        <option value="Budget">Budget</option>
                        <option value="Cashiering/Disbursing">Cashiering/Disbursing</option>
                        <option value="Accounting">Accounting</option>
                        <option value="Project Facilities and Management">Project Facilities and Management</option>
                        <option value="Environment Management Unit">Environment Management Unit</option>
                        <option value="Property and Supply Management">Property and Supply Management</option>
                        <option value="General Services">General Services</option>
                        <option value="Extension">Extension</option>
                        <option value="Research">Research</option>
                </select>
              </div>
              <div class="mb-3">
                    <label for="officeCampus" class="form-label" style="font-weight: 600; color: #800000;">Campus</label>
                    <select class="form-select" id="officeCampus" <?php if($isCampusSpecific) echo 'disabled'; else echo 'name=\"campus\"'; ?> required style="border-radius: 8px; border: 1px solid #e0e0e0;">
                  <option value="">Select Campus</option>
                  <option value="ABOITIZ-LIMA" <?php if($sessionCampus=="ABOITIZ-LIMA") echo 'selected'; ?>>ABOITIZ-LIMA</option>
                  <option value="ALANGILAN" <?php if($sessionCampus=="ALANGILAN") echo 'selected'; ?>>ALANGILAN</option>
                  <option value="ARASOF-NASUGBU" <?php if($sessionCampus=="ARASOF-NASUGBU") echo 'selected'; ?>>ARASOF-NASUGBU</option>
                  <option value="BALAYAN" <?php if($sessionCampus=="BALAYAN") echo 'selected'; ?>>BALAYAN</option>
                  <option value="CSD" <?php if($sessionCampus=="CSD") echo 'selected'; ?>>CSD</option>
                  <option value="JPLPC-MALVAR" <?php if($sessionCampus=="JPLPC-MALVAR") echo 'selected'; ?>>JPLPC-MALVAR</option>
                  <option value="LEMERY" <?php if($sessionCampus=="LEMERY") echo 'selected'; ?>>LEMERY</option>
                  <option value="LIPA" <?php if($sessionCampus=="LIPA") echo 'selected'; ?>>LIPA</option>
                  <option value="LOBO" <?php if($sessionCampus=="LOBO") echo 'selected'; ?>>LOBO</option>
                  <option value="MABINI" <?php if($sessionCampus=="MABINI") echo 'selected'; ?>>MABINI</option>
                  <option value="PABLO BORBON" <?php if($sessionCampus=="PABLO BORBON") echo 'selected'; ?>>PABLO BORBON</option>
                  <option value="ROSARIO" <?php if($sessionCampus=="ROSARIO") echo 'selected'; ?>>ROSARIO</option>
                  <option value="SAN JUAN" <?php if($sessionCampus=="SAN JUAN") echo 'selected'; ?>>SAN JUAN</option>
                </select>
                <?php if($isCampusSpecific): ?>
                  <input type="hidden" name="campus" value="<?php echo htmlspecialchars($sessionCampus); ?>">
                <?php endif; ?>
              </div>
            </div>
              </div>
            </div>
            <div class="modal-footer" style="border-top: 1px solid #e0e0e0; padding-top: 1.5rem;">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 500;">Close</button>
              <button type="submit" class="btn sat-btn-maroon" style="border-radius: 8px; font-weight: 500;">Add Office Account</button>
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
        // Unified Office Account Form Validation - moved outside jQuery scope
        function validateOfficeAccountForm(form, isUpdate = false) {
            const srCode = form.sr_code ? form.sr_code.value.trim() : '';
            const name = form.name ? form.name.value.trim() : '';
            const email = form.email ? form.email.value.trim() : '';
            const officeRole = form.office_role ? form.office_role.value : '';
            const campus = form.campus ? form.campus.value : '';
            const password = form.password ? form.password.value : '';
            const confirmPassword = form.confirm_password ? form.confirm_password.value : '';
            $(form).find('.text-danger').remove();
            let valid = true;
            // All fields required (except password for update)
            if (!srCode || !name || !email || !officeRole || !campus || (!isUpdate && (!password || !confirmPassword))) {
                valid = false;
                Swal.fire({
                    icon: 'warning',
                    title: 'All fields are required.',
                    text: 'Please fill in all required fields before submitting.',
                    confirmButtonText: 'OK',
                    customClass: { confirmButton: 'swal2-confirm-custom' }
                });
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

        $(document).ready(function() {
            $('#officeAccountsTable').DataTable({
                "language": {
                    "emptyTable": "No office accounts found"
                },
                "columnDefs": [
                    { "orderable": false, "targets": 6 } // Disable sorting on Action column
                ]
            });

            // Use event delegation for update and delete buttons
            $('#officeAccountsTable').on('click', '.update-office-btn', function() {
                var officeId = $(this).data('office-id');
                var srCode = $(this).data('sr-code');
                var name = $(this).data('name');
                var email = $(this).data('email');
                var role = $(this).data('role');
                var campus = $(this).data('campus');

                $('#updateOfficeId').val(officeId);
                $('#updateOfficeSrCode').val(srCode);
                $('#updateOfficeName').val(name);
                $('#updateOfficeEmail').val(email);
                // In the JS, set the selected value after filling the modal fields
                $('#updateOfficeRole').val(role);
                $('#updateOfficeCampus').val(campus);
                // Clear password fields if not updating password
                $('#updateOfficePassword').val('');
                $('#updateOfficeConfirmPassword').val('');
                // Set campus default for update modal if campus-specific
                <?php if($isCampusSpecific): ?>
                $('#updateOfficeCampus').prop('readonly', true).prop('disabled', true);
                // Remove any existing hidden campus input
                $('#updateOfficeCampus').siblings('input[type=hidden][name=campus]').remove();
                // Add a new hidden input with the correct campus value
                $('<input>').attr({
                    type: 'hidden',
                    name: 'campus',
                    value: campus
                }).insertAfter($('#updateOfficeCampus'));
                <?php else: ?>
                $('#updateOfficeCampus').prop('readonly', false).prop('disabled', false);
                <?php endif; ?>
            });

            $('#updateOfficeForm').on('submit', function(e) {
                e.preventDefault();
                const form = this;
                if (!validateOfficeAccountForm(form, true)) return;
                // SR Code uniqueness check (AJAX, exclude current office_ID)
                const srCode = form.sr_code.value.trim();
                const officeId = form.office_id.value;
                $.ajax({
                    url: '../../../process/check/office_check_sr_code.php',
                    type: 'POST',
                    data: { sr_code: srCode, exclude_id: officeId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.exists) {
                            $(form).find('[name="sr_code"]').after('<div class="text-danger">SR Code already exists.</div>');
                        } else {
                            var formData = $(form).serialize();
                            $.ajax({
                                url: '../../../process/update/update_office.php',
                                type: 'POST',
                                data: formData,
                                dataType: 'json',
                                success: function(response) {
                                    if (response.success) {
                                        var updateModal = bootstrap.Modal.getInstance(document.getElementById('updateOfficeModal'));
                                        updateModal.hide();
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Success',
                                            text: 'Office account updated successfully!',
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

            // SweetAlert2-based delete
            $(document).on('click', '.delete-office-btn', async function(e) {
                e.preventDefault();
                const officeId = $(this).data('office-id');
                const row = $(this).closest('tr');
                
                try {
                    const result = await Swal.fire({
                        title: 'Delete Office Account?',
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
                        const response = await fetch('../../../process/delete/delete_office.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ office_ID: officeId })
                        });

                        const data = await response.json();

                        if (data.success) {
                            await Swal.fire({
                                title: 'Deleted!',
                                text: 'Office account has been removed.',
                                icon: 'success',
                                customClass: {
                                    confirmButton: 'swal2-confirm-custom'
                                }
                            });

                            // Remove the row from the table
                            row.fadeOut(300, function() {
                                $(this).remove();
                                // Refresh DataTable
                                $('#officeAccountsTable').DataTable().draw();
                            });
                        } else {
                            throw new Error(data.error || 'Failed to delete office account');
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

            // Add Office Account Form Handler - moved inside jQuery ready
            $('#addOfficeForm').on('submit', function(e) {
          e.preventDefault();
                const form = this;
                console.log('Add Office form submitted'); // Debug log
                
                if (!validateOfficeAccountForm(form, false)) {
                    console.log('Validation failed'); // Debug log
                    return;
                }
                
                const srCode = form.sr_code.value.trim();
                console.log('SR Code:', srCode); // Debug log
                
                // SR Code uniqueness check (AJAX)
                $.ajax({
                    url: '../../../process/check/office_check_sr_code.php',
                    type: 'POST',
                    data: { sr_code: srCode },
                    dataType: 'json',
                    success: function(response) {
                        console.log('SR Code check response:', response); // Debug log
                        if (response.exists) {
                            $('#officeSrCode').after('<div class="text-danger">SR Code already exists.</div>');
                        } else {
                            // If all validations pass, submit the form via fetch
          const formData = new FormData(form);
                            console.log('Submitting form data...'); // Debug log
                            
          fetch('../../../process/signup/office_signup_process.php', {
            method: 'POST',
            body: formData
          })
                            .then(response => response.text())
                            .then(data => {
                                console.log('Server response:', data); // Debug log
                                if (data.trim() === 'success') {
                                    // Hide the add modal and show the success modal
                                    var addModal = bootstrap.Modal.getInstance(document.getElementById('addOfficeModal'));
                                    addModal.hide();
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Success',
                                        text: 'Office account added successfully!',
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
        });
    </script>
</body>

</html> 

