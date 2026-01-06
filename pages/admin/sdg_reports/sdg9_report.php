<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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

// Pass the selected campus to the backend
$GLOBALS['selectedCampus'] = $campus;

// Check if SDG9 report is locked for the selected campus and year
$isSDG9ReportLocked = isSDG9ReportLocked($campus, $selectedYear, $conn);

// Define campus arrays for filter dropdown
$pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
$alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];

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

// require_once '/backend/sdg_update_report_backend';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>For-CCsUpdated_Sustainability-Dashboard</title>
    <link rel="stylesheet" href="../../../styles/sdg_report.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g9.png" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php echo getLockedInputCSS(); ?>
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
            border: 2px solid #FD6925;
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
            border-color: #FD6925;
        }

        .filter-container select:focus {
            border-color: #FD6925;
            box-shadow: 0 0 0 2px rgba(253, 105, 37, 0.2);
        }

        .filter-button {
            background-color: #FF9800;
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
            background-color: #F57C00;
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
            color: rgb(255, 152, 0);
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #FF9800;
        }

        .editable-field:hover {
            background-color: rgba(255, 152, 0, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        /* Hide arrows in WebKit browsers (Chrome, Safari, Edge) */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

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

        /* Hover effects for editable and locked fields */
        .editable-field:hover:not([disabled]):not([readonly]) {
            background-color: rgba(255, 152, 0, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(255, 152, 0, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        [disabled]:hover, [readonly]:hover {
            background-color: #f8f9fa !important;
            color: inherit !important;
            cursor: not-allowed !important;
            opacity: 0.6 !important;
        }
    </style>


    <!------------------------------------------------ GENERALIZED UPDATE DATA STRUCTURE-------------------------------------------------------->
    <!--<input type="number" class="editable-field sdg9-text" -->

    <!--   data-table="tb_number_campus_spinoff" -->
    <!--   data-field="total_campus_ownership" -->

    <!--   value="<?php echo $total_campus_ownership; ?>"-->
    <!--   data-year="<?php echo $selectedYear; ?>"-->
    <!--   data-sdg-id="9">-->


    <!--<input type="text" class="editable-field sdg9-text" data-table="tb_community_content"-->
    <!--data-other-table="tb_community" data-field="fund_source" data-other-value="<?php echo $ppa['fund']; ?>" value="<?php echo $ppa['fund']; ?>"-->
    <!--data-year="<?php echo $ppa['year']; ?>" data-sdg-id="9">    -->
    <!--    ----------------------------------------------     ----------------------------------------------     ---------------------------------------------- -->


</head>
<?php include('sdg9_report_backend.php'); ?>

<body>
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
        // Only show campus dropdown for CSD and main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        
        if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #FD6925; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
                    <?php if ($current_main === 'CSD'): ?>
                        <option value="CSD" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'CSD') echo 'selected'; ?>>All Campuses</option>
                        <optgroup label="Pablo Borbon Campuses">
                            <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                            <?php foreach ($pablo_borbon_campuses as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Alangilan Campuses">
                            <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                            <?php foreach ($alangilan_campuses as $campus): ?>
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
                        <?php foreach ($pablo_borbon_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($current_main === 'ALANGILAN'): ?>
                        <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach ($alangilan_campuses as $campus): ?>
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

    <div id="report-content" <?php if ($isSDG9ReportLocked): ?>class="sdg9-report-locked"<?php endif; ?>>
        <h1 style="background-color: #FF9800; color: white;">SDG 9 Industry, Innovation and Infrastructure</h1>
        <!-- Moved outside the container -->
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
                    <td>9.1</td>
                    <td>Research on industry,innovation and infrastructure</td>
                    <td><b>9.1.1 Research on industry, innovation and infrastructure</b><br><br>
                        Total number of research on industry, innovation and infrastructure: <span
                            class="sdg9-text"><?php echo $total_research_on_industry; ?></span><br><br>

                        <?php
                        // Check if the research array has data
                        if (!empty($sdg9_research)) {
                            foreach ($sdg9_research as $research_sdg9): ?>
                                Title of research:
                                <span class="sdg9-text"><?php echo $research_sdg9['title']; ?></span>
                                <br>
                                Author:
                                <span class="sdg9-text"><?php echo $research_sdg9['author']; ?></span>
                                <br>
                                Year of publication:
                                <span class="sdg9-text"><?php echo $research_sdg9['year']; ?></span>
                                <br>
                                Total number of citations:
                                <span class="sdg9-text"><?php echo $research_sdg9['citations']; ?></span>
                                <br>
                                Total number of patents citing:
                                <span class="sdg9-text"><?php echo $research_sdg9['patents']; ?></span><br>
                                <br>
                            <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em>";
                        }
                        ?>

                    </td>

                    <!--List of research: <a-->
                    <!--        href="../../../components/forms/printing_form/printing_form_sdg9/form_sdg9_9.5.1.php">See Research-->
                    <!--        List</a><br><br>-->

                    <td><span class="sdg9-text"><?php echo $total_research_innovation_pts; ?></span></td>
                </tr>
                <tr>
                    <td>9.2</td>
                    <td>Campus Spin offs </td>
                    <td><b>9.2.1 Number of campus spin offs</b><br><br>
                        Spin offs are registered companies' set-up to exploit intellectual<br>
                        property that has originated from within the institution. They must still<br>
                        be active and have been established at least 3 years ago.<br><br>

                        Total number of spin offs with some campus ownership:
                        <input type="number" class="editable-field sdg9-text" data-table="tb_number_campus_spinoff"
                            data-other-table="" data-field="total_campus_ownership"
                            data-other-value="<?php echo $total_campus_ownership; ?>"
                            value="<?php echo $total_campus_ownership; ?>" data-year="<?php echo $selectedYear; ?>"
                            data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>><br>

                        Total number of spin offs not owned by the campus:
                        <input type="number" class="editable-field sdg9-text" data-table="tb_number_campus_spinoff"
                            data-other-table="" data-field="total_campus_not_owned"
                            data-other-value="<?php echo $total_campus_not_owned; ?>"
                            value="<?php echo $total_campus_not_owned; ?>" data-year="<?php echo $selectedYear; ?>"
                            data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>><br>

                        Annual net income generated from..: (if available)<br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Spin offs (partially owned by campus):
                            <input type="number" class="editable-field sdg9-text" data-table="tb_number_campus_spinoff"
                                data-other-table="" data-field="partial_owned"
                                data-other-value="<?php echo $partial_owned; ?>" value="<?php echo $partial_owned; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                        </div>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Spin offs (not owned by the campus):
                            <input type="number" class="editable-field sdg9-text" data-table="tb_number_campus_spinoff"
                                data-other-table="" data-field="not_owned" data-other-value="<?php echo $not_owned; ?>"
                                value="<?php echo $not_owned; ?>" data-year="<?php echo $selectedYear; ?>"
                                data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                        </div>
                    </td>

                    <td><span class="sdg9-text"><?php echo isset($points_9_2_1) ? $points_9_2_1 : 0; ?></span></td>
                </tr>
                <tr>
                    <td>9.3</td>
                    <td>Research income from industry and commerce</td>
                    <td><b>9.3.1 Research income from industry and commerce per
                            academic staff </b><br><br>
                        Provide a list of research with income from industry and commerce.<br>
                        (This should not include research grants, government programmes)<br><br>
                        
                        Total research income from industry and commerce: <input type="number" class="editable-field sdg9-text" data-table="tb_research_industry_commerce" 
                        data-other-table="<?php echo $total_pointss; ?>" data-field="total_research_income" data-other-value="<?php echo $total_research_income; ?>" value="<?php echo $total_research_income; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>> 

                        <br>
                        Research income from industry and commerce by subject area:<br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;STEM:
                            <input type="number" class="editable-field sdg9-text" data-table="tb_research_industry_commerce"
                                data-other-table="" data-field="research_stem" data-other-value="<?php echo $research_stem; ?>"
                                value="<?php echo $research_stem; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                            <span class="value-text">(Php)</span>
                        </div>
                        
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Medicine:
                            <input type="number" class="editable-field sdg9-text"
                                data-table="tb_research_industry_commerce" data-other-table=""
                                data-field="research_medicine" data-other-value="<?php echo $research_medicine; ?>"
                                value="<?php echo $research_medicine; ?>" data-year="<?php echo $selectedYear; ?>"
                                data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                            <span class="value-text">(Php)</span>
                        </div>
                        
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Arts and Humanities/ Social Sciences:
                            <input type="number" class="editable-field sdg9-text" 
                                data-table="tb_research_industry_commerce"
                                data-other-table="" data-field="research_humanities"
                                data-other-value="<?php echo $research_humanities; ?>"
                                value="<?php echo $research_humanities; ?>" data-year="<?php echo $selectedYear; ?>"
                                data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                            <span class="value-text">(Php)</span>
                        </div>
                        <br>

                        <b>9.3.2 Number of academic staff by subject area</b><br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;STEM:
                            <input type="number" class="editable-field sdg9-text" data-table="tb_num_acad_staff"
                                data-other-table="" data-field="acads_stem" data-other-value="<?php echo $acads_stem; ?>"
                                value="<?php echo $acads_stem; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                        </div>
                        
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Medicine:
                            <input type="number" class="editable-field sdg9-text" data-table="tb_num_acad_staff"
                                data-other-table="" data-field="acads_medic" data-other-value="<?php echo $acads_medic; ?>"
                                value="<?php echo $acads_medic; ?>" data-year="<?php echo $selectedYear; ?>"
                                data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                        </div>
                        
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Arts and Humanities/ Social Sciences:
                            <input type="number" class="editable-field sdg9-text" data-table="tb_num_acad_staff"
                                data-other-table="" data-field="acads_arts" data-other-value="<?php echo $acads_arts; ?>"
                                value="<?php echo $acads_arts; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="9" <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                        </div>
                    </td>
                    <td>
                        <span class="sdg9-text"><?php echo isset($points_9_3) ? $points_9_3 : 0; ?></span>
                    </td>
                </tr>

                <td>9.4</td>
                <td>Proportion of students and
                    employees with access to
                    Internet
                </td>
                <td><b>9.4.1 Proportion of students with access to the Internet
                    </b><br><br>
                    Total number of students with access to Internet: <span
                        class="sdg9-text"><?php echo $emp_total_students_with_internet; ?></span><br><br>
                    <span class="sdg9-text"><?php echo $student_percentage_with_internet; ?></span> % of the student
                    population has
                    access to the Internet.<br><br>
                    <b>9.4.2 Proportion of employees with access to the Internet</b><br><br>
                    Total number of employees with access to Internet: <span
                        class="sdg9-text"><?php echo $emp_total_employees_with_internet; ?></span><br><br>
                    <span class="sdg9-text"><?php echo $employee_percentage_with_internet; ?></span> % of the employee
                    population has
                    access to the Internet<br>
                </td>
                <td></td>
                </tr>

                <td>9.5</td>
                <td>Industry, Innovation, andInfrastructure in thecommunity</td>
                <td><b>9.5.1 3 I's in the community
                    </b><br><br>

                    Total number of extension PPAs related to industry, innovation <br>
                    and infrastructure: <span class="sdg9-text"><?php echo $total_ppa; ?></span><br><br>

                    <?php
                    if (!empty($sdg9_ppa1)) {
                        foreach ($sdg9_ppa1 as $ppa): ?>

                            Title of the PPA:
                            <!--<span class="sdg9-text"><?php echo $ppa['title']; ?></span>-->
                            <input type="text" class="editable-field sdg9-text" data-table="tb_community_content"
                                data-other-table="tb_community" data-field="title_ppa"
                                data-other-value="<?php echo $ppa['title']; ?>" value="<?php echo $ppa['title']; ?>"
                                data-year="<?php echo $ppa['year']; ?>" data-sdg-id="9" <?php if (!empty($ppa['id'])): ?>data-row-id="<?php echo $ppa['id']; ?>"<?php endif; ?> <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <!--<span class="sdg9-text"><?php echo $ppa['description']; ?></span> -->
                            <input type="text" class="editable-field sdg9-text" data-table="tb_community_content"
                                data-other-table="tb_community" data-field="short_description"
                                data-other-value="<?php echo $ppa['description']; ?>" value="<?php echo $ppa['description']; ?>"
                                data-year="<?php echo $ppa['year']; ?>" data-sdg-id="9" <?php if (!empty($ppa['id'])): ?>data-row-id="<?php echo $ppa['id']; ?>"<?php endif; ?> <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                            <br>
                            Number of Beneficiaries:
                            <!--<span class="sdg9-text"><?php echo $ppa['beneficiary']; ?></span>-->
                            <input type="number" class="editable-field sdg9-text" data-table="tb_community_content"
                                data-other-table="tb_community" data-field="num_bene"
                                data-other-value="<?php echo $ppa['beneficiary']; ?>" value="<?php echo $ppa['beneficiary']; ?>"
                                data-year="<?php echo $ppa['year']; ?>" data-sdg-id="9" <?php if (!empty($ppa['id'])): ?>data-row-id="<?php echo $ppa['id']; ?>"<?php endif; ?> <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <!--<span class="sdg9-text"><?php echo $ppa['cost']; ?></span>-->
                            <input type="text" class="editable-field sdg9-text" data-table="tb_community_content"
                                data-other-table="tb_community" data-field="total_cost"
                                data-other-value="<?php echo $ppa['cost']; ?>" value="<?php echo $ppa['cost']; ?>"
                                data-year="<?php echo $ppa['year']; ?>" data-sdg-id="9" <?php if (!empty($ppa['id'])): ?>data-row-id="<?php echo $ppa['id']; ?>"<?php endif; ?> <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <!--<span class="sdg9-text"><?php echo $ppa['fund']; ?></span>-->
                            <input type="text" class="editable-field sdg9-text" data-table="tb_community_content"
                                data-other-table="tb_community" data-field="fund_source"
                                data-other-value="<?php echo $ppa['fund']; ?>" value="<?php echo $ppa['fund']; ?>"
                                data-year="<?php echo $ppa['year']; ?>" data-sdg-id="9" <?php if (!empty($ppa['id'])): ?>data-row-id="<?php echo $ppa['id']; ?>"<?php endif; ?> <?php echo getSDG9ReportLockedAttributes($isSDG9ReportLocked); ?>>
                            <br><br>

                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em>";
                    }
                    ?>
                </td>
                <td><span class="sdg9-text"><?php echo isset($points_9_5) ? $points_9_5 : 0; ?></span></td>
                </tr>
            </tbody>
        </table>

    </div>


    <button type="button" onclick="downloadPDF()" class="sdg9-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg9-back-btn"><i class="fas fa-arrow-left"></i></button>


    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

    <script>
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

            if (isCSD && campusFilter && !campus) {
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
            const selectedCampus = campus; // Use the dynamically selected campus
            const headerText = `Sustainability @ ${selectedCampus} Campus (FY ${year})`;
            const subHeaderText = "SDG 9 Industry, Innovation and Infrastructure";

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

            const spans = clonedTable.querySelectorAll('span.sdg9-text');
            spans.forEach(span => {
                const value = span.textContent || '-';
                const textNode = document.createTextNode(value);
                span.parentNode.replaceChild(textNode, span);
            });

            // Ensure bullet points are displayed as block elements
            const bulletPoints = clonedTable.querySelectorAll('.bullet-point');
            bulletPoints.forEach(bullet => {
                const parent = bullet.parentNode;
                const wrapper = document.createElement('div'); // Create a wrapper div
                wrapper.style.display = 'block'; // Ensure it is block-level
                wrapper.appendChild(bullet.cloneNode(true)); // Clone the bullet point into the wrapper
                parent.replaceChild(wrapper, bullet); // Replace the original bullet point with the wrapper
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

                        // "SDG 9 Industry, Innovation and Infrastructure" with orange background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(255, 152, 0); // SDG 9 orange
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
            doc.save(`SDG 9 Report (FY ${year}).pdf`);
        }

        function goBack() {
            window.location.href = "report.php";
        }

        function filterYear(year) {
            if (year) {
                // Get current URL and update or add the year parameter
                let url = new URL(window.location.href);
                url.searchParams.set('year', year);
                
                // Add loading state to select
                const select = document.getElementById('year');
                select.style.opacity = '0.7';
                select.style.cursor = 'wait';
                
                // Redirect with loading animation
                window.location.href = url.toString();
            }
        }

        function filterData() {
            const year = document.getElementById('year').value;
            const campusFilter = document.getElementById('campusFilter');
            const campus = campusFilter ? campusFilter.value : null;
            let url = new URL(window.location.href);
            if (year) { url.searchParams.set('year', year); } else { url.searchParams.delete('year'); }
            if (campusFilter) { // Check if campus filter exists
                if (campus) { url.searchParams.set('campus', campus); } else { url.searchParams.delete('campus'); }
            }
            // Add loading states
            const yearSelect = document.getElementById('year');
            yearSelect.style.opacity = '0.7';
            yearSelect.style.cursor = 'wait';
            if (campusFilter) {
                campusFilter.style.opacity = '0.7';
                campusFilter.style.cursor = 'wait';
            }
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

        // Campus filter logic for disabling inputs
        (function() {
            const campusSelect = document.getElementById('campusFilter');
            function toggleInputsForCampus() {
                const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
                const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
                document.querySelectorAll('input.editable-field').forEach(inp => {
                    inp.disabled = isGroup || <?php echo $isSDG9ReportLocked ? 'true' : 'false'; ?>;
                });
            }
            if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
            toggleInputsForCampus();
        })();

        // Save-on-edit for SDG9 inline fields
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

    <!-- SweetAlert2 Modal for Lock Notification -->
    <?php if ($isSDG9ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '🔒 SDG9 Report Locked',
                text: 'This SDG9 report is currently locked for the selected year and campus. Data cannot be modified.',
                icon: 'warning',
                confirmButtonText: 'OK',
                confirmButtonColor: '#FF9800',
                allowOutsideClick: false
            });
        });
    </script>
    <?php endif; ?>
</body>

</html>