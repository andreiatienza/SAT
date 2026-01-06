<?php
    session_start();
    require_once '../../../process/server/conn.php';
    require_once '../../../process/helpers/user_type_helper.php';
    require_once '../../../process/helpers/lock_helper.php';

if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

// Get the selected campus from URL parameter, default to user's campus if not set
$campus = isset($_GET['campus']) ? $_GET['campus'] : ($_SESSION['campus'] ?? null);

// Get selected year from URL parameter
$selectedYear = isset($_GET['year']) ? $_GET['year'] : date("Y");

// Check if SDG5 report should be locked when filtered by year
$isSDG5ReportLocked = isSDG5ReportLocked($campus, $selectedYear, $conn);

// Pass the selected campus to the backend
$GLOBALS['selectedCampus'] = $campus;

// Define main campuses and sub-campuses (dynamic campus filter logic)
$main_campuses = getMainCampuses();
$current_main = $_SESSION['campus'];
if ($current_main === 'CSD') {
    $all_campuses = [];
    foreach ($main_campuses as $group) {
        $all_campuses = array_merge($all_campuses, $group);
    }
    $sub_campuses = array_unique($all_campuses);
    sort($sub_campuses);
} else {
    $sub_campuses = $main_campuses[$current_main] ?? [$current_main];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>For-CCsUpdated_Sustainability-Dashboard</title>
    <link rel="stylesheet" href="../../../styles/sdg_report.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g5.png" type="image/x-icon">

    <style>
        .filter-container {
            position: absolute;
            top: 2%;
            right: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            background-color: #fff;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .filter-container label {
            font-weight: 600;
            color: #444;
            font-size: 14px;
        }

        .filter-container select {
            padding: 8px 12px;
            border: 2px solid #FF3A21;
            border-radius: 6px;
            font-size: 14px;
            color: #333;
            background-color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            outline: none;
            min-width: 120px;
        }

        .filter-container select:hover {
            border-color: #FF3A21;
        }

        .filter-container select:focus {
            border-color: #FF3A21;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #FF3A21;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filter-button:hover {
            background-color: #FF3A21;
            transform: translateY(-1px);
        }

        .filter-button:active {
            transform: translateY(0);
        }

        .editable-field {
            background: none;
            border: none;
            padding: 2px 5px;
            font-family: inherit;
            font-size: inherit;
            color: #FF3A21;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #FF3A21;
        }

        .editable-field:hover {
            background-color: transparent;
            color: #FF3A21;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover {
            background-color: #FF3A21;
            color: white;
        }

        /* Prevent hover effects when inputs are locked */
        .editable-field[disabled]:hover,
        .editable-field[readonly]:hover {
            background-color: transparent !important;
            color: #FF3A21 !important;
            cursor: not-allowed !important;
        }

        .editable-field[disabled]:focus:hover,
        .editable-field[readonly]:focus:hover {
            background-color: transparent !important;
            color: #FF3A21 !important;
        }

        /* Hide arrows in WebKit browsers (Chrome, Safari, Edge) */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        /* Custom Alert Modal Styles */
        .custom-alert {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .alert-content {
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: alertSlideIn 0.3s ease-out;
        }

        .alert-icon {
            font-size: 48px;
            color: #E5233D;
            margin-bottom: 20px;
        }

        .alert-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .alert-message {
            font-size: 16px;
            color: #666;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .alert-button {
            background-color: #E5233D;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .alert-button:hover {
            background-color: #c41e33;
            transform: translateY(-2px);
        }

        @keyframes alertSlideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        <?php echo getLockedInputCSS(); ?>
        </style>
</head>
<?php include 'sdg5_report_backend.php'; ?>

<body>

        <!-- Add this before the filter container -->
    <div class="custom-alert" id="customAlert">
        <div class="alert-content">
            <div class="alert-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h2 class="alert-title">Required Information</h2>
            <p class="alert-message" id="alertMessage"></p>
            <button class="alert-button" onclick="closeAlert()">OK</button>
        </div>
    </div>
    
    <div class="filter-container">
        <?php
        // Show campus dropdown for CSD and selected main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:8px;">Campus:</label>
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #ff3a21; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
                    <?php if ($current_main === 'CSD'): ?>
                        <option value="CSD" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'CSD') echo 'selected'; ?>>All Campuses</option>
                        <optgroup label="Pablo Borbon Campuses">
                            <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                            <?php foreach (['PABLO BORBON','LEMERY','ROSARIO','SAN JUAN'] as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Alangilan Campuses">
                            <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                            <?php foreach (['ALANGILAN','LOBO','MABINI','BALAYAN'] as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Other Constituent Campuses">
                            <option value="ABOITIZ-LIMA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ABOITIZ-LIMA') echo 'selected'; ?>>ABOITIZ-LIMA</option>
                            <option value="LIPA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'LIPA') echo 'selected'; ?>>LIPA</option>
                            <option value="JPLPC-MALVAR" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'JPLPC-MALVAR') echo 'selected'; ?>>JPLPC-MALVAR</option>
                            <option value="ARASOF-NASUGBU" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ARASOF-NASUGBU') echo 'selected'; ?>>ARASOF-NASUGBU</option>
                        </optgroup>
                    <?php elseif ($current_main === 'PABLO BORBON'): ?>
                        <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                        <?php foreach (['PABLO BORBON','LEMERY','ROSARIO','SAN JUAN'] as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($current_main === 'ALANGILAN'): ?>
                        <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach (['ALANGILAN','LOBO','MABINI','BALAYAN'] as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        <?php endif; ?>

        <label for="year" style="margin-left: 20px;">Filter by Year:</label>
        <select name="year" id="year" onchange="filterData()">
            <option value="">Select Year</option>
            <?php
            $currentYear = date("Y");
            for ($y = $currentYear; $y >= 2022; $y--) {
                $selected = (isset($_GET['year']) && $_GET['year'] == $y) ? 'selected' : '';
                echo "<option value=\"$y\" $selected>$y</option>";
            } ?>
        </select>
    </div>

    <div id="report-content" <?php echo $isSDG5ReportLocked ? 'class="sdg5-report-locked"' : ''; ?>>
    <h1 style="background-color: #FF3A21; color: white;">SDG 5 Gender Equality</h1> <!-- Moved outside the container -->
    <table class="display nowrap">
        <thead>
            <tr>
                <th>No.</th>
                <th>Indicators</th>
                <th>Content</th>
                <th>TP</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>5.1</td>
                <td>Research on gender
                    equality</td>
                <td><b> 5.1.1 Research on gender equality</b><br><br>
                    Total number of research on gender equality: <span
                        class="sdg5-text"><?php echo $total_research_on_gender_equality; ?></span><br><br>

                    <?php
                        // Check if the research array has data
                        if (! empty($sdg5_research)) {
                        foreach ($sdg5_research as $research_sdg5): ?>
                        Title of research: <span class="sdg5-text"><?php echo $research_sdg5['title']; ?></span> <br>
                        Author: <span class="sdg5-text"><?php echo $research_sdg5['author']; ?></span> <br>
                        Total number of female authors: <span class="sdg5-text"><?php echo $research_sdg5['fem_author']; ?></span> <br>
                        Year of publication: <span class="sdg5-text"><?php echo $research_sdg5['year']; ?></span> <br>
                        Total number of citations: <span class="sdg5-text"><?php echo $research_sdg5['citations']; ?></span> <br>
                    <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em><br><br>";
                        }
                    ?>
                        <br>

                </td>
                <td><span class="sdg5-text"><?php echo $total_research_education_pts; ?></span></td>
            </tr>

            <tr>
                <td>5.2</td>
                <td>First-Generation Female Students</td>
                <td><b>5.2.1 Proportion of First-Generation Female Students</b><br><br>
                    Total number of students starting a degree: <span class="sdg5-text"><?php echo $total_first_stud; ?></span>
                    (male <span class="sdg5-text"><?php echo $total_male_first_students; ?></span> / female <span class="sdg5-text"><?php echo $total_female_first_students; ?></span>)<br>

                    Total number of first-generation students starting a degree:<span class="sdg5-text"><?php echo $total_first_gen_degree; ?></span>
                    (male <span class="sdg5-text"><?php echo $total_man_first_students; ?></span> / female <span class="sdg5-text"><?php echo $total_fem_first_students; ?></span>)<br><br>

                    <span class="sdg5-text"><?php echo $percent_fem_degree; ?></span>% of
                    students starting a degree are female.<br>
                    <span class="sdg5-text"><?php echo $percent_male_degree; ?></span>% of
                    students starting a degree are male.<br>
                    <span class="sdg5-text"><?php echo $percent_female_first_gen; ?></span>% of
                    first-generation students starting a degree are female.<br>
                    <span class="sdg5-text"><?php echo $percent_man_first_gen; ?></span>% of
                    first-generation students starting a degree are male. <br>
                </td>
                <td><span class="sdg5-text"><?php echo $second_points; ?></span></td>
            </tr>

            <tr>
                <td>5.3</td>
                <td> Tracking Access Measures
                    of Students and Employees</td>
                <td><b>5.3.1 Tracking access measures for students</b><br><br>
                    Total number of college applicants: <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures"
                    data-field="total_collage_applicants" data-other-value="<?php echo $total_collage_applicants; ?>" value="<?php echo $total_collage_applicants; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures" data-field="total_collage_male"
                    data-other-value="<?php echo $total_collage_male; ?>" value="<?php echo $total_collage_male; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures" data-field="total_collage_female"
                    data-other-value="<?php echo $total_collage_female; ?>" value="<?php echo $total_collage_female; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures" data-field="percent_collage_female"
                    data-other-value="<?php echo $percent_collage_female; ?>" value="<?php echo $percent_collage_female; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>> % of college applicants are female.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures" data-field="percent_collage_male"
                    data-other-value="<?php echo $percent_collage_male; ?>" value="<?php echo $percent_collage_male; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>> % of college applicants are male.<br><br>

                    Total number of admitted college applicants: <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures"
                    data-field="total_admitted_collage" data-other-value="<?php echo $total_admitted_collage; ?>" value="<?php echo $total_admitted_collage; ?>"
                    data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures" data-field="total_admitted_male"
                    data-other-value="<?php echo $total_admitted_male; ?>" value="<?php echo $total_admitted_male; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures" data-field="total_admitted_female"
                    data-other-value="<?php echo $total_admitted_female; ?>" value="<?php echo $total_admitted_female; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures" data-field="percent_admitted_female"
                    data-other-value="<?php echo $percent_admitted_female; ?>" value="<?php echo $percent_admitted_female; ?>" data-year="<?php echo $selectedYear; ?>"data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of female
                    college applicants were admitted.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures" data-field="percent_admitted_male"
                    data-other-value="<?php echo $percent_admitted_male; ?>" value="<?php echo $percent_admitted_male; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of male college applicants were admitted.<br><br>

                    Total number of enrollees in the Bachelor of Public Administration: <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bpa_total_enrollees; ?>" value="<?php echo $bpa_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>(male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bpa_male_enrollees; ?>" value="<?php echo $bpa_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bpa_female_enrollees; ?>" value="<?php echo $bpa_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Bachelor of Science in Business Administration majoring
                    in Human Resource Management: <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bamrm_total_enrollees; ?>" value="<?php echo $bamrm_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>(male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bamrm_male_enrollees; ?>" value="<?php echo $bamrm_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bamrm_female_enrollees; ?>" value="<?php echo $bamrm_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Science Business Administration Major in
                    Marketing Management: <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bsmm_total_enrollees; ?>" value="<?php echo $bsmm_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>(male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bsmm_male_enrollees; ?>" value="<?php echo $bsmm_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bsmm_female_enrollees; ?>" value="<?php echo $bsmm_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Science Business Administration Major in
                    Operations Management: <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $baom_total_enrollees; ?>" value="<?php echo $baom_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>(male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $baom_male_enrollees; ?>" value="<?php echo $baom_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $baom_female_enrollees; ?>" value="<?php echo $baom_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Science in Management Accounting:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees"
                    data-other-value="<?php echo $bsma_total_enrollees; ?>" value="<?php echo $bsma_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bsma_male_enrollees; ?>" value="<?php echo $bsma_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bsma_female_enrollees; ?>" value="<?php echo $bsma_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Science in Psychology:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees"
                    data-other-value="<?php echo $bsp_total_enrollees; ?>" value="<?php echo $bsp_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bsp_male_enrollees; ?>" value="<?php echo $bsp_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bsp_female_enrollees; ?>" value="<?php echo $bsp_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Arts in Communication:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bac_total_enrollees; ?>" value="<?php echo $bac_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bac_male_enrollees; ?>" value="<?php echo $bac_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bac_female_enrollees; ?>" value="<?php echo $bac_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Science in Industrial Technology: <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bit_total_enrollees; ?>" value="<?php echo $bit_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bit_male_enrollees; ?>" value="<?php echo $bit_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bit_female_enrollees; ?>" value="<?php echo $bit_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Science in Industrial Engineering:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bsie_total_enrollees; ?>" value="<?php echo $bsie_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bsie_male_enrollees; ?>" value="<?php echo $bsie_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bsie_female_enrollees; ?>" value="<?php echo $bsie_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>


                    Total number of enrollees in the Bachelor of Industrial Technology - Electrical Technology:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bsit_et_total_enrollees; ?>" value="<?php echo $bsit_et_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bsit_et_male_enrollees; ?>" value="<?php echo $bsit_et_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bsit_et_female_enrollees; ?>" value="<?php echo $bsit_et_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Industrial Technology - Electronics Technology:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bit_et_total_enrollees; ?>" value="<?php echo $bit_et_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bit_et_male_enrollees; ?>" value="<?php echo $bit_et_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bit_et_female_enrollees; ?>" value="<?php echo $bit_et_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                   Total number of enrollees in the Bachelor of Industrial Technology - Instrumental and
                    Control Technology:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bit_ict_total_enrollees; ?>" value="<?php echo $bit_ict_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bit_ict_male_enrollees; ?>" value="<?php echo $bit_ict_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bit_ict_female_enrollees; ?>" value="<?php echo $bit_ict_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Science in Computer Science:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bscs_total_enrollees; ?>" value="<?php echo $bscs_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bscs_male_enrollees; ?>" value="<?php echo $bscs_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bscs_female_enrollees; ?>" value="<?php echo $bscs_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Science in Information Technology:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bsit_total_enrollees; ?>" value="<?php echo $bsit_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bsit_male_enrollees; ?>" value="<?php echo $bsit_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bsit_female_enrollees; ?>" value="<?php echo $bsit_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Secondary Education Major in English:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bseme_total_enrollees; ?>" value="<?php echo $bseme_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bseme_male_enrollees; ?>" value="<?php echo $bseme_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bseme_female_enrollees; ?>" value="<?php echo $bseme_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Secondary Education Major in Mathematics:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bsemm_total_enrollees; ?>" value="<?php echo $bsemm_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bsemm_male_enrollees; ?>" value="<?php echo $bsemm_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bsemm_female_enrollees; ?>" value="<?php echo $bsemm_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>

                    Total number of enrollees in the Bachelor of Secondary Education Major in Sciences:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_enrollees" data-other-value="<?php echo $bsems_total_enrollees; ?>" value="<?php echo $bsems_total_enrollees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_male_enrollees"
                    data-other-value="<?php echo $bsems_male_enrollees; ?>" value="<?php echo $bsems_male_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_number_enrollees" data-field="total_female_enrollees"
                    data-other-value="<?php echo $bsems_female_enrollees; ?>" value="<?php echo $bsems_female_enrollees; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br><br>


                    <span class="sdg5-text"><?php echo $percent_fem_admitted_stud; ?></span> % of admitted female students enrolled in the university.<br>
                    <span class="sdg5-text"><?php echo $percent_male_admitted_stud; ?></span> % of admitted male students enrolled in the university.<br><br>

                    <b>5.3.2 Tracking access measures for employees</b><br><br>
                    Total number of job applicants <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="total_job_applicants" data-other-value="<?php echo $total_job_applicants; ?>" value="<?php echo $total_job_applicants; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="male_applicants"
                    data-other-value="<?php echo $male_applicants; ?>" value="<?php echo $male_applicants; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="female_applicants"
                    data-other-value="<?php echo $female_applicants; ?>" value="<?php echo $female_applicants; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>> ) (per month)<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="percent_female_applicants" data-other-value="<?php echo $percent_female_applicants; ?>" value="<?php echo $percent_female_applicants; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of job applicants are female.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="percent_male_applicants" data-other-value="<?php echo $percent_male_applicants; ?>" value="<?php echo $percent_male_applicants; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of job applicants are male.<br><br>

                    Total number of newly-hired employees by the campus: <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="total_newly_hired_emp" data-other-value="<?php echo $total_newly_hired_emp; ?>" value="<?php echo $total_newly_hired_emp; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="new_hired_male"
                    data-other-value="<?php echo $new_hired_male; ?>" value="<?php echo $new_hired_male; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="new_hired_female"
                    data-other-value="<?php echo $new_hired_female; ?>" value="<?php echo $new_hired_female; ?>" data-year="<?php echo $selectedYear; ?>"
                    data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>) (per month)<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="percent_female_hired" data-other-value="<?php echo $percent_female_hired; ?>" value="<?php echo $percent_female_hired; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of female job applicants are hired by the University.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_tracking_measures_emp" data-field="percent_male_hired" data-other-value="<?php echo $percent_male_hired; ?>" value="<?php echo $percent_male_hired; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of male job applicants are hired by the University.<br><br>

                    <b>5.3.3 Policy for women applications and entry</b><br><br>
                    Total number of women applications and entry policy: <span class="sdg5-text"><?php echo $total_total_women_entry_policy; ?></span><br><br>
                    Total number of PPAs implemented in accordance to the policy: <span class="sdg5-text"><?php echo $total_ppa_accordance_policy; ?></span> <br><br>

                    <?php
                        // Check if the research array has data
                        if (! empty($sdg5_ppa1_details)) {
                        foreach ($sdg5_ppa1_details as $sdg5_ppa1): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_accordance_ppas"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg5_ppa1['title']; ?>" value="<?php echo $sdg5_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa1['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_accordance_ppas"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa1['description']; ?>" value="<?php echo $sdg5_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa1['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_accordance_ppas"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa1['cost']; ?>" value="<?php echo $sdg5_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa1['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa1['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <b>5.3.4 Women's access schemes (Internal/External)</b><br><br>
                    <b>Scholarships:</b><br><br>
                    <span class="sdg5-text"><?php echo $percent_scholar_female; ?></span> % of scholarship recipients are female.<br>
                    <span class="sdg5-text"><?php echo $percent_scholar_male; ?></span> % of scholarship recipients are male.<br><br>
                    <span class="sdg5-text"><?php echo $percent_private_female; ?></span> % of campus students' population who received private-funded
                    scholarships are female.<br><br>
                    <span class="sdg5-text"><?php echo $percent_govern_female; ?></span> % of campus female students' population who received
                    government-funded scholarships are female.<br><br>
                    <span class="sdg5-text"><?php echo $percent_priv_gov_female; ?></span> % of campus students' population who received both private and
                    government-funded scholarships are female<br><br>
                    <span class="sdg5-text"><?php echo $percent_rec_other_female; ?></span> % of campus students' population who received other available
                    scholarships are female.<br><br>
                    <b>Other provisions:</b><br><br>
                    Total number of other PPAs exclusively for women: <span class="sdg5-text"><?php echo $totals_exclusive_women; ?></span> <br>
                    Number of Internal PPAs: <input type="number" class="editable-field sdg5-text" data-table="tb_women_access_scheme" data-field="number_internal_ppa" data-other-value="<?php echo $number_internal_ppa; ?>" value="<?php echo $number_internal_ppa; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Number of External PPAs: <input type="number" class="editable-field sdg5-text" data-table="tb_women_access_scheme" data-field="number_external_ppa" data-other-value="<?php echo $number_external_ppa; ?>" value="<?php echo $number_external_ppa; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>

                    <?php
                        // Check if the research array has data
                        if (! empty($sdg5_ppa2_details)) {
                        foreach ($sdg5_ppa2_details as $sdg5_ppa2): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_women_access_scheme_ppa"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg5_ppa2['title']; ?>" value="<?php echo $sdg5_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa2['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_women_access_scheme_ppa"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa2['description']; ?>" value="<?php echo $sdg5_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa2['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_women_access_scheme_ppa"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa2['cost']; ?>" value="<?php echo $sdg5_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa2['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa2['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <br>

                    <b>5.3.5 Women's application in underrepresented subjects
                    </b><br><br>

                    Top 5 male-dominated courses:<br>

                    &emsp;1. <span class="sdg5-text"><?php echo $male_dom_one_program; ?> -</span> <span class="sdg5-text"><?php echo $male_dom_one; ?></span><br>
                    &emsp;2. <span class="sdg5-text"><?php echo $male_dom_two_program; ?> -</span> <span class="sdg5-text"><?php echo $male_dom_two; ?></span> <br>
                    &emsp;3. <span class="sdg5-text"><?php echo $male_dom_three_program; ?> -</span> <span class="sdg5-text"><?php echo $male_dom_three; ?></span><br>
                    &emsp;4. <span class="sdg5-text"><?php echo $male_dom_four_program; ?> -</span> <span class="sdg5-text"><?php echo $male_dom_four; ?></span><br>
                    &emsp;5. <span class="sdg5-text"><?php echo $male_dom_five_program; ?> -</span> <span class="sdg5-text"><?php echo $male_dom_five; ?></span><br><br>


                   Top 5 female-dom courses:<br>
                    &emsp;1. <span class="sdg5-text"><?php echo $female_dom_one_program; ?> -</span> <span class="sdg5-text"><?php echo $female_dom_one; ?></span><br>
                    &emsp;2. <span class="sdg5-text"><?php echo $female_dom_two_program; ?> -</span> <span class="sdg5-text"><?php echo $female_dom_two; ?></span> <br>
                    &emsp;3. <span class="sdg5-text"><?php echo $female_dom_three_program; ?> -</span> <span class="sdg5-text"><?php echo $female_dom_three; ?></span><br>
                    &emsp;4. <span class="sdg5-text"><?php echo $female_dom_four_program; ?> -</span> <span class="sdg5-text"><?php echo $female_dom_four; ?></span><br>
                    &emsp;5. <span class="sdg5-text"><?php echo $female_dom_five_program; ?> -</span> <span class="sdg5-text"><?php echo $female_dom_five; ?></span><br><br>

                    Least male-dom courses:<br>
                    &emsp;1. <span class="sdg5-text"><?php echo $male_least_one_program; ?> -</span> <span class="sdg5-text"><?php echo $male_least_one; ?></span><br>
                    &emsp;2. <span class="sdg5-text"><?php echo $male_least_two_program; ?> -</span> <span class="sdg5-text"><?php echo $male_least_two; ?></span> <br>
                    &emsp;3. <span class="sdg5-text"><?php echo $male_least_three_program; ?> -</span> <span class="sdg5-text"><?php echo $male_least_three; ?></span><br>
                    &emsp;4. <span class="sdg5-text"><?php echo $male_least_four_program; ?> -</span> <span class="sdg5-text"><?php echo $male_least_four; ?></span><br>
                    &emsp;5. <span class="sdg5-text"><?php echo $male_least_five_program; ?> -</span> <span class="sdg5-text"><?php echo $male_least_five; ?></span><br><br>


                   Least female-dom courses:<br>
                    &emsp;1. <span class="sdg5-text"><?php echo $female_least_one_program; ?> -</span> <span class="sdg5-text"><?php echo $female_least_one; ?></span><br>
                    &emsp;2. <span class="sdg5-text"><?php echo $female_least_two_program; ?> -</span> <span class="sdg5-text"><?php echo $female_least_two; ?></span> <br>
                    &emsp;3. <span class="sdg5-text"><?php echo $female_least_three_program; ?> -</span> <span class="sdg5-text"><?php echo $female_least_three; ?></span><br>
                    &emsp;4. <span class="sdg5-text"><?php echo $female_least_four_program; ?> -</span> <span class="sdg5-text"><?php echo $female_least_four; ?></span><br>
                    &emsp;5. <span class="sdg5-text"><?php echo $female_least_five_program; ?> -</span> <span class="sdg5-text"><?php echo $female_least_five; ?></span><br><br>


                    Total number of PPAs to encourage women's application in
                    underrepresented subjects: <span class="sdg5-text"><?php echo $sdg5_ppa3; ?></span><br><br>

                    <?php
                        // Check if the research array has data
                        if (! empty($sdg5_ppa3_details)) {
                        foreach ($sdg5_ppa3_details as $sdg5_ppa3): ?>
                         Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_women_app_under_subject_ppa"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg5_ppa3['title']; ?>" value="<?php echo $sdg5_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa3['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_women_app_under_subject_ppa"
                                data-other-table="" data-field="ppa_desc" data-other-value="<?php echo $sdg5_ppa3['description']; ?>" value="<?php echo $sdg5_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa3['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_women_app_under_subject_ppa"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa3['cost']; ?>" value="<?php echo $sdg5_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa3['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa3['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                </td>
                <td><span class="sdg5-text"><?php echo $third_points; ?></span></td>
            </tr>

            <tr>
                <td>5.4</td>
                <td>Proportion of Senior Female
                    Academics</td>
                <td><b>5.4.1 Proportion of senior female academics</b><br><br>
                    Total number of employees: <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="total_employees" data-other-value="<?php echo $total_employees; ?>" value="<?php echo $total_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="male_employees" data-other-value="<?php echo $male_employees; ?>" value="<?php echo $male_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>> / female<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="female_employees" data-other-value="<?php echo $female_employees; ?>" value="<?php echo $female_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>
                    Total number of academic/teaching staff: <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="total_academic_staff" data-other-value="<?php echo $total_academic_staff; ?>" value="<?php echo $total_academic_staff; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="male_academic_staff" data-other-value="<?php echo $male_academic_staff; ?>" value="<?php echo $male_academic_staff; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>> / female<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="female_academic_staff" data-other-value="<?php echo $female_academic_staff; ?>" value="<?php echo $female_academic_staff; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>
                    Total number of senior academic staff<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="total_senior_academic_staff" data-other-value="<?php echo $total_senior_academic_staff; ?>" value="<?php echo $total_senior_academic_staff; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="male_senior_academic_staff" data-other-value="<?php echo $male_senior_academic_staff; ?>" value="<?php echo $male_senior_academic_staff; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>> / female<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="female_senior_academic_staff" data-other-value="<?php echo $female_senior_academic_staff; ?>" value="<?php echo $female_senior_academic_staff; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>
                   <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="percentage_women_employees" data-other-value="<?php echo $percentage_women_employees; ?>" value="<?php echo $percentage_women_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of the campus total employee population are women.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="percentage_senior_academic_roles" data-other-value="<?php echo $percentage_senior_academic_roles; ?>" value="<?php echo $percentage_senior_academic_roles; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of the academic staff holds senior academic roles.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_senior_academics" data-field="percentage_women_senior_academic_staff" data-other-value="<?php echo $percentage_women_senior_academic_staff; ?>" value="<?php echo $percentage_women_senior_academic_staff; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of senior academic staff are women.<br>
                </td>
                <td></td>
            </tr>

            <tr>
                <td>5.5</td>
                <td> Proportion of women
                    receiving degrees
                </td>
                <td><b> 5.5.1 Proportion of female graduates</b><br><br>
                    Total number of graduates:<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_female_grads" data-field="total_graduates" data-other-value="<?php echo $total_graduates; ?>" value="<?php echo $total_graduates; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_female_grads" data-field="total_grads_male" data-other-value="<?php echo $total_grads_male; ?>" value="<?php echo $total_grads_male; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>/ female<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_female_grads" data-field="total_grads_female" data-other-value="<?php echo $total_grads_female; ?>" value="<?php echo $total_grads_female; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_female_grads" data-field="percentage_male_grads" data-other-value="<?php echo $percentage_male_grads; ?>" value="<?php echo $percentage_male_grads; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of graduates are male.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_female_grads" data-field="percentage_female_grads" data-other-value="<?php echo $percentage_female_grads; ?>" value="<?php echo $percentage_female_grads; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of graduates are female.<br><br>
                    <!--(Male/Female) graduation rate is <span class="sdg5-text"></span> % higher/equal than-->
                    <!--(male/female) graduation rate.<br><br>-->

                    <b>5.5.2 Proportion of applicants for graduation to total number of
                        graduates</b><br><br>
                    Total number of applicants for graduation:<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_applicants_grads" data-field="total_applicants" data-other-value="<?php echo $total_applicants; ?>" value="<?php echo $total_applicants; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>(male<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_applicants_grads" data-field="total_male" data-other-value="<?php echo $total_male; ?>" value="<?php echo $total_male; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>/ female<input type="number" class="editable-field sdg5-text" data-table="tb_proportion_applicants_grads" data-field="total_female" data-other-value="<?php echo $total_female; ?>" value="<?php echo $total_female; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_applicants_grads" data-field="percentage_grads_graduate" data-other-value="<?php echo $percentage_grads_graduate; ?>" value="<?php echo $percentage_grads_graduate; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of applicants for graduation have successfully graduated.<br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_applicants_grads" data-field="percentage_female_graduate" data-other-value="<?php echo $percentage_female_graduate; ?>" value="<?php echo $percentage_female_graduate; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of female applicants for graduation have successfully
                    graduated.<br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_proportion_applicants_grads" data-field="percentage_male_graduate" data-other-value="<?php echo $percentage_male_graduate; ?>" value="<?php echo $percentage_male_graduate; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of male applicants for graduation have successfully graduated.<br><br>

                    <b>5.5.3 Number of graduates by broad subject areas</b><br><br>
                    Total number of graduates in STEM:<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="total_stem" data-other-value="<?php echo $total_stem; ?>" value="<?php echo $total_stem; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="male_stem" data-other-value="<?php echo $male_stem; ?>" value="<?php echo $male_stem; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="female_stem" data-other-value="<?php echo $female_stem; ?>" value="<?php echo $female_stem; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>
                    Total number of graduates in Medicine:<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="total_med" data-other-value="<?php echo $total_med; ?>" value="<?php echo $total_med; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="male_med" data-other-value="<?php echo $male_med; ?>" value="<?php echo $male_med; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="female_med" data-other-value="<?php echo $female_med; ?>" value="<?php echo $female_med; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br>
                    Total number of graduates in Arts and Humanities/Social Sciences:<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="total_arts" data-other-value="<?php echo $total_arts; ?>" value="<?php echo $total_arts; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    (male<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="male_arts" data-other-value="<?php echo $male_arts; ?>" value="<?php echo $male_arts; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                    / female<input type="number" class="editable-field sdg5-text" data-table="tb_grad_subj_area" data-field="female_arts" data-other-value="<?php echo $female_arts; ?>" value="<?php echo $female_arts; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br><br>

                    <b>5.5.4 Proportion of female graduates by broad subject areas</b><br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_female_grad" data-field="fem_stem" data-other-value="<?php echo $fem_stem; ?>" value="<?php echo $fem_stem; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of graduates in STEM are female.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_female_grad" data-field="fem_meds" data-other-value="<?php echo $fem_meds; ?>" value="<?php echo $fem_meds; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of graduates in Medicine are female.<br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_female_grad" data-field="fem_arts" data-other-value="<?php echo $fem_arts; ?>" value="<?php echo $fem_arts; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of graduates in Arts and Humanities/Social Sciences are
                    female.
                </td>

                <td><span class="sdg5-text"><?php echo $fifth_points; ?></span></td>

            </tr>

            <tr>
                <td>5.6</td>
                <td>Women's progress
                    measures for students and
                    employees</td>
                <td><b> 5.6.1 Policy of non-discrimination against women </b><br><br>
                    Total number of non-discrimination against women policy: <input type="number" class="editable-field sdg5-text" data-table="tb_policy_non_dis_women" data-field="total_non_discrimination_women" data-other-value="<?php echo $total_total_non_discrimination_women; ?>" value="<?php echo $total_total_non_discrimination_women; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of PPAs implemented in accordance to the policy: <span class="sdg5-text"><?php echo $total_ppas; ?></span><br><br>

                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa4_details)) {
                          foreach ($sdg5_ppa4_details as $sdg5_ppa4): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_policy_non_dis_women_ppa"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg5_ppa4['title']; ?>" value="<?php echo $sdg5_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa4['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_policy_non_dis_women_ppa"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa4['description']; ?>" value="<?php echo $sdg5_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa4['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_policy_non_dis_women_ppa"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa4['cost']; ?>" value="<?php echo $sdg5_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa4['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa4['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <b>5.6.2 Non-discrimination policies for transgender</b><br><br>
                    Total number of non-discrimination for transgender policy:<input type="number" class="editable-field sdg5-text" data-table="tb_non_discrimination_policies_transgender" data-field="total_transgender_policies" data-other-value="<?php echo $total_total_transgender_policies; ?>" value="<?php echo $total_total_transgender_policies; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of PPAs implemented in accordance to the policy: <span class="sdg5-text"><?php echo $total_transgender_ppas; ?></span><br><br>

                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa5_details)) {
                          foreach ($sdg5_ppa5_details as $sdg5_ppa5): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_transgender_ppas"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg5_ppa5['title']; ?>" value="<?php echo $sdg5_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa5['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_transgender_ppas"
                                data-other-table="" data-field="ppa_description" data-other-value="<?php echo $sdg5_ppa5['description']; ?>" value="<?php echo $sdg5_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa5['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_transgender_ppas"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa5['cost']; ?>" value="<?php echo $sdg5_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa5['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa5['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <b>5.6.3 Maternity and paternity policies</b><br><br>
                    Total number of maternity and paternity policy:<input type="number" class="editable-field sdg5-text" data-table="tb_maternity_paternity_policies" data-field="total_maternity_paternity_policies" data-other-value="<?php echo $total_total_maternity_paternity_policies; ?>" value="<?php echo $total_total_maternity_paternity_policies; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of PPAs implemented in accordance to the policy: <span class="sdg5-text"><?php echo $total_ppas_implemented; ?></span><br><br>
                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa6_details)) {
                          foreach ($sdg5_ppa6_details as $sdg5_ppa6): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_maternity_paternity_ppas"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg5_ppa6['title']; ?>" value="<?php echo $sdg5_ppa6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa6['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_maternity_paternity_ppas"
                                data-other-table="" data-field="ppa_description" data-other-value="<?php echo $sdg5_ppa6['description']; ?>" value="<?php echo $sdg5_ppa6['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa6['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_maternity_paternity_ppas"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa6['cost']; ?>" value="<?php echo $sdg5_ppa6['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa6['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa6['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <b>5.6.4 Leave privileges of employees</b><br><br>
                    Total number of paternity leave availed in the campus:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_paternity_leave" data-other-value="<?php echo $total_paternity_leave; ?>" value="<?php echo $total_paternity_leave; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total equivalent amount of paternity leave availed:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_amount_paternity_leave" data-other-value="<?php echo $total_amount_paternity_leave; ?>" value="<?php echo $total_amount_paternity_leave; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of maternity leave availed in the campus:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_maternity_leave" data-other-value="<?php echo $total_maternity_leave; ?>" value="<?php echo $total_maternity_leave; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total equivalent amount of maternity leave availed:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_amount_maternity_leave" data-other-value="<?php echo $total_amount_maternity_leave; ?>" value="<?php echo $total_amount_maternity_leave; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of solo parent leave availed in the campus:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_solo_parent_leave" data-other-value="<?php echo $total_solo_parent_leave; ?>" value="<?php echo $total_solo_parent_leave; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total equivalent amount of solo parent leave availed:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_amount_solo_parent_leave" data-other-value="<?php echo $total_amount_solo_parent_leave; ?>" value="<?php echo $total_amount_solo_parent_leave; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of 10-day VAWC leave availed in the campus:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_ten_day_leave_vawc" data-other-value="<?php echo $total_ten_day_leave_vawc; ?>" value="<?php echo $total_ten_day_leave_vawc; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total equivalent amount of 10-day VAWC leave availed:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_amount_ten_day_leave_vawc" data-other-value="<?php echo $total_amount_ten_day_leave_vawc; ?>" value="<?php echo $total_amount_ten_day_leave_vawc; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of special leave benefits for women availed in the campus:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_special_leave" data-other-value="<?php echo $total_special_leave; ?>" value="<?php echo $total_special_leave; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total equivalent amount of special leave benefits for women availed:<input type="number" class="editable-field sdg5-text" data-table="tb_leave_statistics" data-field="total_amount_special_leave" data-other-value="<?php echo $total_amount_special_leave; ?>" value="<?php echo $total_amount_special_leave; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>

                    <b>5.6.5 Solo parent</b><br><br>
                    Total number of solo parent employees: <span class="sdg5-text"><?php echo $solo_parent_emp; ?></span> (male <span class="sdg5-text"><?php echo $solo_parent_emp_male; ?></span>
                    / female: <span class="sdg5-text"><?php echo $solo_parent_emp_female; ?></span>)<br>

                    Total number of solo parent employees with solo parent ID: <span class="sdg5-text"><?php echo $solo_emp_id; ?></span>
                    (male <span class="sdg5-text"><?php echo $solo_emp_id_male; ?></span> / female <span class="sdg5-text"><?php echo $solo_emp_id_female; ?></span> )<br><br>

                    Total number of solo parent students: <span class="sdg5-text"><?php echo $solo_parent_stud; ?></span> (male <span class="sdg5-text"><?php echo $solo_parent_stud_male; ?></span>
                    / female <span class="sdg5-text"><?php echo $solo_parent_stud_female; ?></span>)<br>

                    Total number of solo parent students with solo parent ID: <span class="sdg5-text"><?php echo $solo_stud_id; ?></span>
                    (male <span class="sdg5-text"><?php echo $solo_stud_id_male; ?></span> / female <span class="sdg5-text"><?php echo $solo_stud_id_female; ?></span>)<br><br>

                    Total number of employees who are children of solo parent: <span class="sdg5-text"><?php echo $child_solo_emp; ?></span>
                    (male/female)<br>
                    Total number of students who are children of solo parent: <span class="sdg5-text"><?php echo $child_solo_stud; ?></span>
                    (male/female)<br><br>

                    <b>5.6.6 Childcare facilities for students</b><br><br>
                    Total number of students who use the childcare facility (monthly):<input type="number" class="editable-field sdg5-text" data-table="tb_childcare_facility_studs" data-field="total_studs_childcare_facility" data-other-value="<?php echo $total_studs_childcare_facility; ?>" value="<?php echo $total_studs_childcare_facility; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    &emsp;• Compensation: <span class="sdg5-text"><?php echo $compensated; ?></span> <br>
                    (If paid, provide total amount of income:<input type="number" class="editable-field sdg5-text" data-table="tb_childcare_facility_studs" data-field="total_amount_income" data-other-value="<?php echo $total_amount_income; ?>" value="<?php echo $total_amount_income; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br><br>

                    <b>5.6.7 Childcare facilities for staff and faculty</b><br><br>
                    Total number of staff and faculty who use the childcare facility
                    (monthly):<input type="number" class="editable-field sdg5-text" data-table="tb_childcare_facility_staff_faculty" data-field="total_staff_faculty_childcare_facility" data-other-value="<?php echo $total_staff_faculty_childcare_facility_staff; ?>" value="<?php echo $total_staff_faculty_childcare_facility_staff; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    &emsp;• Compensation <span class="sdg5-text"><?php echo $emp_compensated; ?></span> <br>
                    (If paid, provide total amount of income: <input type="number" class="editable-field sdg5-text" data-table="tb_childcare_facility_staff_faculty" data-field="total_amount_income" data-other-value="<?php echo $emp_total_amount_income; ?>" value="<?php echo $emp_total_amount_income; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>)<br><br>

                    <b>5.6.8 Women's mentoring schemes </b><br><br>
                    Total number of mentoring schemes for female students: <span class="sdg5-text"><?php echo $total_mentor_scheme_count; ?></span><br><br>

                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa7_details)) {
                          foreach ($sdg5_ppa7_details as $sdg5_ppa7): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes_ppa"
                                data-other-table="" data-field="title_ppa" data-other-value="<?php echo $sdg5_ppa7['title']; ?>" value="<?php echo $sdg5_ppa7['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa7['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes_ppa"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa7['description']; ?>" value="<?php echo $sdg5_ppa7['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa7['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes_ppa"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa7['cost']; ?>" value="<?php echo $sdg5_ppa7['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa7['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa7['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    Total number of female students who participate in the mentoring
                    schemes:<input type="number" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes" data-field="total_female_studs_participate" data-other-value="<?php echo $total_female_studs_participate; ?>" value="<?php echo $total_female_studs_participate; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes" data-field="percent_number_female_participate" data-other-value="<?php echo $percent_number_female_participate; ?>" value="<?php echo $percent_number_female_participate; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of the total number of female students in the campus
                    participate in mentoring schemes.<br><br>

                    Total number of mentoring schemes for female employees: <span class="sdg5-text"><?php echo $total_mentor_scheme_count; ?></span><br><br>

                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa8_details)) {
                          foreach ($sdg5_ppa8_details as $sdg5_ppa8): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes_emp_ppa"
                                data-other-table="" data-field="title_ppa" data-other-value="<?php echo $sdg5_ppa8['title']; ?>" value="<?php echo $sdg5_ppa8['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa8['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes_emp_ppa"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa8['description']; ?>" value="<?php echo $sdg5_ppa8['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa8['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes_emp_ppa"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa8['cost']; ?>" value="<?php echo $sdg5_ppa8['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa8['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa8['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    Total number of female employees who participate in the mentoring
                    schemes:<input type="number" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes_emp" data-field="total_female_studs_participate" data-other-value="<?php echo $total_emp_female_studs_participate; ?>" value="<?php echo $total_emp_female_studs_participate; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>

                    <input type="number" class="editable-field sdg5-text" data-table="tb_women_mentor_schemes_emp" data-field="percent_number_female_participate" data-other-value="<?php echo $percent_emp_number_female_participate; ?>" value="<?php echo $percent_emp_number_female_participate; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of the total number of female employees in the campus
                    participate in mentoring schemes. <br><br>


                    <b>5.6.9 Policies protecting those reporting discrimination</b><br><br>
                    Total number of policy protecting those reporting discrimination:<input type="number" class="editable-field sdg5-text" data-table="tb_policies_report_discrimination" data-field="total_policy_report" data-other-value="<?php echo $total_total_policy_report; ?>" value="<?php echo $total_total_policy_report; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of PPAs implemented in accordance to the policy: <span class="sdg5-text"><?php echo $total_ppas_accordance; ?></span><br><br>
                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa9_details)) {
                          foreach ($sdg5_ppa9_details as $sdg5_ppa9): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppas_policies_report_discrimination"
                                data-other-table="" data-field="title_ppa" data-other-value="<?php echo $sdg5_ppa9['title']; ?>" value="<?php echo $sdg5_ppa9['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa9['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppas_policies_report_discrimination"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa9['description']; ?>" value="<?php echo $sdg5_ppa9['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa9['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_ppas_policies_report_discrimination"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa9['cost']; ?>" value="<?php echo $sdg5_ppa9['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa9['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa9['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <b>5.6.10 Reports against discrimination</b><br><br>
                    Total number of filed reports against discrimination:<input type="number" class="editable-field sdg5-text" data-table="tb_reports_discrimination" data-field="total_filed_reports" data-other-value="<?php echo $total_filed_reports; ?>" value="<?php echo $total_filed_reports; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total number of resolved discrimination cases:<input type="number" class="editable-field sdg5-text" data-table="tb_reports_discrimination" data-field="total_resolved_discrimination" data-other-value="<?php echo $total_resolved_discrimination; ?>" value="<?php echo $total_resolved_discrimination; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_reports_discrimination" data-field="percent_discrimination_resolved" data-other-value="<?php echo $percent_discrimination_resolved; ?>" value="<?php echo $percent_discrimination_resolved; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of filed discrimination cases in the campus were resolved.
                </td>
                <td><span class="sdg5-text"><?php echo $sixth_points; ?></span></td>
            </tr>

            <tr>
                <td>5.7</td>
                <td>Function GAD Mechanisms</td>
                <td><b>5.7.1 GAD Focal Point System </b><br><br>
                    Level of Functionality based on the FAT: <span class="sdg5-text"><?php echo $level_function_fat; ?></span><br><br>
                    <!--Upload Memo of composition:<span class="sdg5-text">1</span><br><br>-->

                    <b>5.7.2 Committee on Decorum and Investigation CODI</b><br><br>
                    Total number of activities conducted in the campus by CODI: <span class="sdg5-text"><?php echo $total_total_activities_campus_codi; ?></span><br><br>

                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa10_details)) {
                          foreach ($sdg5_ppa10_details as $sdg5_ppa10): ?>
                         Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg5_ppa10['title']; ?>" value="<?php echo $sdg5_ppa10['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.7.2" data-row-id="<?php echo $sdg5_ppa10['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa10['description']; ?>" value="<?php echo $sdg5_ppa10['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.7.2" data-row-id="<?php echo $sdg5_ppa10['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa10['cost']; ?>" value="<?php echo $sdg5_ppa10['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.7.2" data-row-id="<?php echo $sdg5_ppa10['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa10['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <b>5.7.3 Reports against sexual harassment</b><br><br>
                    Total number of filed sexual harassment cases:<input type="number" class="editable-field sdg5-text" data-table="tb_reports_sexual_harassment" data-field="total_files_sa_cases" data-other-value="<?php echo $total_files_sa_cases; ?>" value="<?php echo $total_files_sa_cases; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total number of resolved sexual harassment cases:<input type="number" class="editable-field sdg5-text" data-table="tb_reports_sexual_harassment" data-field="total_resolved_sa_cases" data-other-value="<?php echo $total_resolved_sa_cases; ?>" value="<?php echo $total_resolved_sa_cases; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_reports_sexual_harassment" data-field="percent_sa_cases_filed_resolved" data-other-value="<?php echo $percent_sa_cases_filed_resolved; ?>" value="<?php echo $percent_sa_cases_filed_resolved; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of sexual harassment cases filed in the campus were resolved.<br><br>

                    <b>5.7.4 VAW desk and officer</b><br><br>
                    VAW Desk Officer: <span class="sdg5-text"><?php echo $vawc_officer; ?></span><br><br>

                    <b>5.7.5 Reports on VAWC cases</b><br><br>
                    Total number of filed VAWC cases:<input type="number" class="editable-field sdg5-text" data-table="tb_reports_vawc_cases" data-field="total_files_vawc_cases" data-other-value="<?php echo $total_files_vawc_cases; ?>" value="<?php echo $total_files_vawc_cases; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total number of resolved VAWC cases:<input type="number" class="editable-field sdg5-text" data-table="tb_reports_vawc_cases" data-field="total_resolved_vawc_cases" data-other-value="<?php echo $total_resolved_vawc_cases; ?>" value="<?php echo $total_resolved_vawc_cases; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_reports_vawc_cases" data-field="percent_vawc_filed_resolve" data-other-value="<?php echo $percent_vawc_filed_resolve; ?>" value="<?php echo $percent_vawc_filed_resolve; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of VAWC cases filed in the campus were resolved.<br><br>

                    <b>5.7.6 Statistics on abuse</b><br><br>
                    <b>5.7.6.1 Students</b><br><br>
                    Total number of students who experience abuse from family members: <span class="sdg5-text"><?php echo $abuse_fam_stud; ?></span>
                    (male <span class="sdg5-text"><?php echo $abuse_fam_stud_male; ?></span> / female <span class="sdg5-text"><?php echo $abuse_fam_stud_female; ?></span>)<br><br>
                    Total number of students who experience abuse from former or current partner: <span class="sdg5-text"><?php echo $abuse_former_stud; ?></span>
                    (male <span class="sdg5-text"><?php echo $abuse_former_stud_male; ?></span> / female <span class="sdg5-text"><?php echo $abuse_former_stud_female; ?></span>)<br><br>
                    Total number of students who experience abuse from other people: <span class="sdg5-text"><?php echo $abuse_other_stud; ?></span>
                    (male <span class="sdg5-text"><?php echo $abuse_other_stud_male; ?></span> / female <span class="sdg5-text"><?php echo $abuse_other_stud_female; ?></span>)<br><br>
                    Total number of students who reported the abuse to the authorities: <span class="sdg5-text"><?php echo $report_stud; ?></span>
                    (male <span class="sdg5-text"><?php echo $report_stud_male; ?></span> / female <span class="sdg5-text"><?php echo $report_stud_female; ?></span>)<br><br>
                    Total number of students who confide the abuse to trusted person:<span class="sdg5-text"><?php echo $confide_stud; ?></span>
                    (male <span class="sdg5-text"><?php echo $confide_stud_male; ?></span> / female <span class="sdg5-text"><?php echo $confide_stud_female; ?></span>)<br><br>
                    <span class="sdg5-text"><?php echo $percent_fam_stud; ?></span> % of the student population have experienced abuse from family members. <br><br>
                    <span class="sdg5-text"><?php echo $percent_former_stud; ?></span> % of the student population have experienced abuse from former/current partners.<br><br>
                    <span class="sdg5-text"><?php echo $percent_other_stud; ?></span> % of the student population have experienced abuse from other people.<br><br>


                    <b>5.7.6.1 Employees</b><br><br>
                    Total number of employees who experience abuse from family members: <span class="sdg5-text"><?php echo $abuse_fam_emp; ?></span>
                    (male <span class="sdg5-text"><?php echo $abuse_fam_emp_male; ?></span> /female <span class="sdg5-text"><?php echo $abuse_fam_emp_female; ?></span>)<br><br>
                    Total number of employees who experience abuse from former or current partner: <span class="sdg5-text"><?php echo $abuse_former_emp; ?></span>
                    (male <span class="sdg5-text"><?php echo $abuse_former_emp_male; ?></span> / female <span class="sdg5-text"><?php echo $abuse_former_emp_female; ?></span>)<br><br>
                    Total number of employees who experience abuse from other people: <span class="sdg5-text"><?php echo $abuse_other_emp; ?></span>
                    (male <span class="sdg5-text"><?php echo $abuse_other_emp_male; ?></span> / female <span class="sdg5-text"><?php echo $abuse_other_emp_female; ?></span>)<br><br>
                    Total number of employees who reported the abuse to the authorities: <span class="sdg5-text"><?php echo $report_emp; ?></span>
                    (male <span class="sdg5-text"><?php echo $report_emp_male; ?></span> / female <span class="sdg5-text"><?php echo $report_emp_female; ?></span>)<br><br>
                    Total number of employees who confide the abuse to trusted person: <span class="sdg5-text"><?php echo $confide_emp; ?></span>
                    (male <span class="sdg5-text"><?php echo $confide_emp_male; ?></span> / female <span class="sdg5-text"><?php echo $confide_emp_female; ?></span>)<br><br>
                    <span class="sdg5-text"><?php echo $percent_fam_emp; ?></span> % of the employee population have experienced abuse from family members.<br><br>
                    <span class="sdg5-text"><?php echo $percent_former_emp; ?></span> % of the employee population have experienced abuse from former/current partners.<br><br>
                    <span class="sdg5-text"><?php echo $percent_other_emp; ?></span> % of the employee population have experienced abuse from other people.<br><br>

                </td>
                <td><span class="sdg5-text"><?php echo $seventh_points; ?></span></td>
            </tr>

            <tr>
                <td>5.8</td>
                <td>GAD Budget Allocation and
                    Utilization</td>
                <td><b>5.8.1 GAD Plan and Budget</b><br><br>
                    Total campus GAA:<input type="number" class="editable-field sdg5-text" data-table="tb_gad_plan" data-field="total_gaa" data-other-value="<?php echo $total_gaa; ?>" value="<?php echo $total_gaa; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    5% of total GAA:<input type="number" class="editable-field sdg5-text" data-table="tb_gad_plan" data-field="percent_gaa" data-other-value="<?php echo $percent_gaa; ?>" value="<?php echo $percent_gaa; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total GAD fund allotted in the GPB:<input type="number" class="editable-field sdg5-text" data-table="tb_gad_plan" data-field="total_gad" data-other-value="<?php echo $total_gad; ?>" value="<?php echo $total_gad; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_gad_plan" data-field="percent_gad" data-other-value="<?php echo $percent_gad; ?>" value="<?php echo $percent_gad; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of GAD fund is allotted in the GPB for gender mainstreaming of
                    the campus.<br><br>

                    <b>5.8.2 GAD Accomplishment Report</b><br><br>
                    Total GAD fund utilized:<input type="number" class="editable-field sdg5-text" data-table="tb_gad_accomplishment" data-field="total_gad_utilized" data-other-value="<?php echo $total_gad_utilized; ?>" value="<?php echo $total_gad_utilized; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_gad_accomplishment" data-field="percentage_gaa_utilized" data-other-value="<?php echo $percentage_gaa_utilized; ?>" value="<?php echo $percentage_gaa_utilized; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of total campus GAA is utilized for gender mainstreaming of
                    the campus.

                </td>

                <td><span class="sdg5-text"><?php echo $eighth_points; ?></span></td>
            </tr>

            <tr>
                <td>5.9</td>
                <td>GAD Advocacies</td>
                <td><b>5.9.1 Capacity Development Sessions</b><br><br>
                    Total number of implemented CapDev sessions: <span class="sdg5-text"><?php echo $total_capdev_sessions; ?></span><br>
                    Total number beneficiaries: <span class="sdg5-text"><?php echo $total_beneficiaries; ?></span><br><br>
                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa11_details)) {
                          foreach ($sdg5_ppa11_details as $sdg5_ppa11): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_capacity_dev_session"
                                data-other-table="" data-field="title_ppa" data-other-value="<?php echo $sdg5_ppa11['title']; ?>" value="<?php echo $sdg5_ppa11['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa11['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_capacity_dev_session"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa11['description']; ?>" value="<?php echo $sdg5_ppa11['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa11['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_capacity_dev_session"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa11['cost']; ?>" value="<?php echo $sdg5_ppa11['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" data-row-id="<?php echo $sdg5_ppa11['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa11['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <b>5.9.2 GAD Observances</b><br><br>
                    Total number of conducted GAD observances: <span class="sdg5-text"><?php echo $total_total_conducted_gad; ?></span><br><br>
                      <?php
                          // Check if the research array has data
                          if (! empty($sdg5_ppa12_details)) {
                          foreach ($sdg5_ppa12_details as $sdg5_ppa12): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg5_ppa12['title']; ?>" value="<?php echo $sdg5_ppa12['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.9.2" data-row-id="<?php echo $sdg5_ppa12['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa12['description']; ?>" value="<?php echo $sdg5_ppa12['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.9.2" data-row-id="<?php echo $sdg5_ppa12['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa12['cost']; ?>" value="<?php echo $sdg5_ppa12['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.9.2" data-row-id="<?php echo $sdg5_ppa12['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa12['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    <b>5.9.3 GAD IEC Materials</b><br><br>
                    Total number of GAD IEC Materials produced and disseminated:<input type="number" class="editable-field sdg5-text" data-table="tb_gad_iec_materials" data-field="total_materials_prod" data-other-value="<?php echo $total_materials_prod; ?>" value="<?php echo $total_materials_prod; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total cost:<input type="number" class="editable-field sdg5-text" data-table="tb_gad_iec_materials" data-field="total_cost" data-other-value="<?php echo $total_cost; ?>" value="<?php echo $total_cost; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total number of other IEC materials reviewed for the use of gender-fair language and images:
                    <input type="number" class="editable-field sdg5-text" data-table="tb_gad_iec_materials" data-field="total_materials_rev" data-other-value="<?php echo $total_materials_rev; ?>" value="<?php echo $total_materials_rev; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>

                    <b>5.9.4 Library Resources</b><br><br>
                    Total number of purchased GAD-related printed books (per title):<input type="number" class="editable-field sdg5-text" data-table="tb_libray_resources" data-field="total_purchase_gad_printed_books" data-other-value="<?php echo $total_purchase_gad_printed_books; ?>" value="<?php echo $total_purchase_gad_printed_books; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br>
                    Total number of purchased GAD-related e-sources books (per title):<input type="number" class="editable-field sdg5-text" data-table="tb_libray_resources" data-field="total_purchase_gad_resources" data-other-value="<?php echo $total_purchase_gad_resources; ?>" value="<?php echo $total_purchase_gad_resources; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    Total amount utilized:<input type="number" class="editable-field sdg5-text" data-table="tb_libray_resources" data-field="total_amount" data-other-value="<?php echo $total_amount; ?>" value="<?php echo $total_amount; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>><br><br>
                    <input type="number" class="editable-field sdg5-text" data-table="tb_libray_resources" data-field="percent_gad_related_library" data-other-value="<?php echo $percent_gad_related_library; ?>" value="<?php echo $percent_gad_related_library; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>% of the GAD fund was utilized for purchasing GAD-related library resources.

                </td>
                <td><span class="sdg5-text"><?php echo $ninth_points; ?></span></td>
            </tr>

            <tr>
                <td>5.10</td>
                <td> Gender Equality in
                    Instruction</td>
                <td><b>5.10.1 Courses integrated with gender perspective</b><br>
                    Total number of courses integrated with gender perspective:<input type="number" class="editable-field sdg5-text" data-table="tb_courses_gender_perspective" data-field="total_courses" data-other-value="<?php echo $total_courses; ?>" value="<?php echo $total_courses; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="5" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>></td>
                <td><span class="sdg5-text"><?php echo $tenth_points; ?></span></td>
            </tr>

            <tr>
                <td>5.11</td>
                <td> Gender Equality in Extension</td>
                <td><b>5.11.1 Extension PPAs integrated with gender perspective</b><br><br>
                    Total number of extension PPAs integrated with gender perspective: <span class="sdg5-text"><?php echo $total_total_extension_ppas_gender_perspective; ?></span><br><br>

                        <?php
                            // Check if the research array has data
                            if (! empty($sdg5_ppa13_details)) {
                            foreach ($sdg5_ppa13_details as $sdg5_ppa13): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg5_ppa13['title']; ?>" value="<?php echo $sdg5_ppa13['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.11.1" data-row-id="<?php echo $sdg5_ppa13['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg5_ppa13['description']; ?>" value="<?php echo $sdg5_ppa13['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.11.1" data-row-id="<?php echo $sdg5_ppa13['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Number of Beneficiaries (Male <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="number_of_beneficiaries_male" data-other-value="<?php echo $sdg5_ppa13['male_bene']; ?>" value="<?php echo $sdg5_ppa13['male_bene']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.11.1" data-row-id="<?php echo $sdg5_ppa13['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>/
                        Female<input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="number_of_beneficiaries_female" data-other-value="<?php echo $sdg5_ppa13['female_bene']; ?>" value="<?php echo $sdg5_ppa13['female_bene']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.11.1" data-row-id="<?php echo $sdg5_ppa13['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>) <br>
                        Total Cost: <input type="text" class="editable-field sdg5-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg5_ppa13['cost']; ?>" value="<?php echo $sdg5_ppa13['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="5.11.1" data-row-id="<?php echo $sdg5_ppa13['id']; ?>" <?php echo getSDG5ReportLockedAttributes($isSDG5ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg5-text"><?php echo $sdg5_ppa13['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                </td>
                <td><span class="sdg5-text"><?php echo $last_points; ?></span></td>
            </tr>

        </tbody>
    </table>

    </div>

    <button type="button" onclick="downloadPDF()" class="sdg5-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg5-back-btn"><i class="fas fa-arrow-left"></i></button>



    <script>
         // Add these functions at the beginning of your script section
        function showAlert(message) {
            const alert = document.getElementById('customAlert');
            const alertMessage = document.getElementById('alertMessage');
            alertMessage.textContent = message;
            alert.style.display = 'flex';
        }

        function closeAlert() {
            const alert = document.getElementById('customAlert');
            alert.style.display = 'none';
        }
        
        function downloadPDF() {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                alert("Error: jsPDF library is not loaded!");
                return;
            }
            
            // Get filter values
            const year = document.getElementById('year').value;
            const isCSD = '<?php echo $_SESSION['campus']; ?>' === 'CSD';
            const campusFilter = document.getElementById('campusFilter');
            const campus = isCSD ? campusFilter?.value : '<?php echo $_SESSION['campus']; ?>';

            // Validate filters
            if (!year) {
                showAlert("Please select a year before downloading the report.");
                return;
            }

            if (isCSD && !campus) {
                showAlert("Please select a campus before downloading the report.");
                return;
            }

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: "landscape",
                unit: "mm",
                format: [215.9, 355.6] // Legal size paper
            });

            // Set the default font to Helvetica
            doc.setFont("helvetica");

            // Header text
            const selectedCampus = campus;
            const headerText = `Sustainability @ ${selectedCampus} Campus (FY ${year})`;
            const subHeaderText = "SDG 5 Gender Equality";

            // Extract Table Data
            const table = document.querySelector("table.display");
            if (!table) {
                alert("Error: Table not found!");
                return;
            }

            // Clone the table to avoid modifying the original
            const clonedTable = table.cloneNode(true);

            // Replace dynamic PHP values in the table
            const inputs = clonedTable.querySelectorAll('input.editable-field');
            inputs.forEach(input => {
                const value = input.value || '-';
                const textNode = document.createTextNode(value);
                input.parentNode.replaceChild(textNode, input);
            });

            const spans = clonedTable.querySelectorAll('span.sdg5-text');
            spans.forEach(span => {
                const value = span.textContent || '-';
                const textNode = document.createTextNode(value);
                span.parentNode.replaceChild(textNode, span);
            });

            // Handle bullet points with proper spacing
            const bulletPoints = clonedTable.querySelectorAll('td');
            bulletPoints.forEach(td => {
                const content = td.innerHTML;
                // Convert bullet points to proper format
                td.innerHTML = content
                    .replace(/●/g, '•') // Replace ● with •
                    .replace(/&emsp;•&emsp;/g, '<div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;')
                    .replace(/<br>\s*•/g, '<br><div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;')
                    .replace(/&emsp;(\d+)\./g, '<div style="padding-left: 40px">$1.') // Handle numbered lists
                    .replace(/&emsp;([a-z])\./g, '<div style="padding-left: 40px">$1.'); // Handle lettered lists
            });

            // Table Configuration
            let isFirstPage = true;
            doc.autoTable({
                html: clonedTable,
                startY: 30,
                theme: 'grid',
                styles: {
                    font: "helvetica",
                    fontSize: 8,
                    textColor: [0, 0, 0],
                    lineColor: [0, 0, 0],
                    lineWidth: 0.1,
                    cellPadding: 2,
                    overflow: 'linebreak'
                },
                headStyles: {
                    font: "helvetica",
                    fillColor: [255, 255, 255],
                    textColor: [0, 0, 0],
                    fontStyle: 'bold',
                    fontSize: 8,
                    halign: 'center' // Center-align header text
                },
                columnStyles: {
                    0: { cellWidth: 8.5 },
                    1: { cellWidth: 50 } // Adjust the width of the "Indicator" column (index 1)
                },
                margin: { top: 25 },
                didDrawPage: (data) => {
                    // Add header text
                    doc.setFontSize(10);
                    doc.setTextColor(0);

                    if (isFirstPage) {
                        // Main header on first page
                        doc.text(headerText, data.settings.margin.left, 20);

                        // "SDG 5 Gender Equality" with red background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(255, 58, 33); // SDG 5 red
                        doc.rect(x, y - textHeight + 1, textWidth, textHeight, 'F');

                        doc.setTextColor(255, 255, 255); // White text
                        doc.text(subHeaderText, x, y);

                        isFirstPage = false;
                    } else {
                        doc.text(headerText, data.settings.margin.left, 23.5);
                    }
                }
            });

            // Save the PDF with dynamic file name
            doc.save(`SDG 5 Report (FY ${year}).pdf`);
        }

        function goBack() {
            window.location.href = "report.php";
        }

        function filterData() {
            // Get selected values
            const year = document.getElementById('year').value;
            const campusFilter = document.getElementById('campusFilter');
            const campus = campusFilter ? campusFilter.value : null;
            
            // Get current URL
            let url = new URL(window.location.href);
            
            // Update or remove year parameter
            if (year) {
                url.searchParams.set('year', year);
            } else {
                url.searchParams.delete('year');
            }
            
            // Update or remove campus parameter only if campus select exists (CSD)
            if (campusFilter) {
                if (campus) {
                    url.searchParams.set('campus', campus);
                } else {
                    url.searchParams.delete('campus');
                }
            }
            
            // Add loading state to year select
            const yearSelect = document.getElementById('year');
            yearSelect.style.opacity = '0.7';
            yearSelect.style.cursor = 'wait';
            
            // Add loading state to campus select if it exists
            if (campusFilter) {
                campusFilter.style.opacity = '0.7';
                campusFilter.style.cursor = 'wait';
            }
            
            // Redirect with loading animation
            window.location.href = url.toString();
        }

        // Optional: Add animation when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            const filterContainer = document.querySelector('.filter-container');
            filterContainer.style.opacity = '0';
            filterContainer.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
                filterContainer.style.transition = 'all 0.3s ease';
                filterContainer.style.opacity = '1';
                filterContainer.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    // Disable inputs when a campus group is selected (CSD or group options)
    (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG5ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Save-on-edit for SDG5 inline fields
    document.addEventListener('change', async function(e) {
        const input = e.target;
        if (!input || !input.classList || !input.classList.contains('editable-field')) return;
        if (input.disabled || input.readOnly) return;

        const table = input.dataset.table || '';
        const field = input.dataset.field || '';
        const otherValue = input.dataset.otherValue || '';
        const year = input.dataset.year || '';
        const sdgId = input.dataset.sdgId || '';
        const value = input.value ?? '';
        const campusSelect = document.getElementById('campusFilter');
        const campus = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';

        if (!table || !field || !year || !sdgId) return;

        const formData = new FormData();
        formData.append('action', 'update_field');
        formData.append('table', table);
        formData.append('field', field);
        formData.append('otherTable', input.dataset.otherTable || '');
        formData.append('otherValue', otherValue);
        formData.append('value', value);
        formData.append('year', year);
        formData.append('sdg_id', sdgId);
        formData.append('campus', campus);
        if (input.dataset.rowId) formData.append('row_id', input.dataset.rowId);

        try {
            const res = await fetch('sdg_update_report_backend.php', { method: 'POST', body: formData });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) {
                const msg = data && data.error ? `Saving failed: ${data.error}` : 'Saving failed. Please try again.';
                if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Save failed', text: msg });
                return;
            }
            input.dataset.otherValue = value;
            if (window.Swal && Swal.fire) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Saved', showConfirmButton: false, timer: 1000 });
            }
        } catch (err) {
            if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Network error', text: 'Please retry.' });
        }
    });
    </script>
        <script>  // Add this script at the end of your page
    <?php if ($campus === 'CSD') : ?>
        document.querySelectorAll('input').forEach(input => {
        input.disabled = true;
      });
    <?php endif; ?>
    
    // Show SweetAlert2 modal if SDG5 report is locked
    <?php if ($isSDG5ReportLocked): ?>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            Swal.fire({
                title: '🔒 SDG5 Report Locked',
                text: 'This report data is locked for the selected year and cannot be edited. The data is read-only when filtered by year.',
                icon: 'info',
                confirmButtonText: 'OK',
                confirmButtonColor: '#FF3A21',
                background: '#fff'
            });
        }, 500);
    });
    <?php endif; ?>
    </script>

</body>

</html>