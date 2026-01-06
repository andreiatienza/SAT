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

// Check if SDG10 report is locked for the selected campus and year
$isSDG10ReportLocked = isSDG10ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g10.png" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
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
            border: 2px solid #DD1367;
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
            border-color: #DD1367;
        }

        .filter-container select:focus {
            border-color: #DD1367;
            box-shadow: 0 0 0 2px rgba(221, 19, 103, 0.2);
        }

        .filter-button {
            background-color: #E91E63;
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
            color: #E91E63;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #E91E63;
        }

        .editable-field:hover {
            background-color: #E91E63;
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

        /* NEW STYLES FOR CONSISTENT FONT RENDERING */
        .indent {
            display: inline-block;
            width: 1em;
            font-family: inherit;
        }

        .bullet-point {
            font-family: inherit;
            display: inline-block;
            width: 1.5em;
            text-align: center;
        }

        .label-text, .value-text {
            font-family: inherit;
        }

        .data-row {
            display: flex;
            align-items: baseline;
            margin-bottom: 0.5em;
            font-family: inherit;
        }

        .data-row-indent {
            padding-left: 1.5em;
        }
        
        /* Additional styles for PDF rendering */
        .bullet-point-list {
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }
        
        .bullet-point-item {
            margin: 0 0 0.2em 0;
            padding: 0;
            display: flex;
            align-items: baseline;
        }
        
        .compact-cell {
            line-height: 1.2;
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
            background-color: rgba(221, 19, 103, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(221, 19, 103, 0.4);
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
<?php include('sdg10_report_backend.php'); ?>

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
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #DD1367; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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

    <div id="report-content" <?php if ($isSDG10ReportLocked): ?>class="sdg10-report-locked"<?php endif; ?>>
        <h1 style="background-color: #E91E63; color: white;">SDG 10 Reduced Inequalities</h1>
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
                    <td>10.1</td>
                    <td> Research on reduced
                        inequalities</td>
                    <td><b>10.1.1 Research on reduced inequalities
                        </b><br><br>
                        Total number of research on reduced inequalities: <span
                            class="sdg10-text"><?php echo $total_research_on_inequalities; ?></span><br><br>
                        <?php
                        // Check if the research array has data
                        if (!empty($sdg10_research)) {
                            foreach ($sdg10_research as $research_sdg10): ?>
                                Title of research: <input type="text" class="editable-field sdg10-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg10['title']; ?>" value="<?php echo $research_sdg10['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" data-row-id="<?php echo $research_sdg10['id']; ?>" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg10-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-other-value="<?php echo $research_sdg10['author']; ?>" value="<?php echo $research_sdg10['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" data-row-id="<?php echo $research_sdg10['id']; ?>" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                                Year of publication: <input type="number" class="editable-field sdg10-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg10['year']; ?>" value="<?php echo $research_sdg10['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" data-row-id="<?php echo $research_sdg10['id']; ?>" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="number" class="editable-field sdg10-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg10['citations']; ?>" value="<?php echo $research_sdg10['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" data-row-id="<?php echo $research_sdg10['id']; ?>" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em>";
                        }
                        ?>
                    </td>
                    <td><span class="sdg10-text"><?php echo $first_points; ?></span></td>
                </tr>
                <td>10.3</td>
                <td>Proportion of students and employees with disabilities </td>
                <td><b>10.3.1 Proportion of students with disabilities
                    </b><br><br>

                    Total number of students with disabilities: <span
                        class="sdg10-text"><?php echo $students_total_with_disabilities; ?></span>
                    (male <span class="sdg10-text"><?php echo $students_male_with_disabilities; ?></span> /female <span
                        class="sdg10-text"><?php echo $students_female_with_disabilities; ?></span>)<br><br>
                    <div class="bullet-point-list">
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Psychosocial disability (ex. anxiety, depression): </div>
                            <span class="value-text sdg10-text"><?php echo $students_psychosocial_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Disability caused by chronic illness: </div>
                            <span class="value-text sdg10-text"><?php echo $students_chronic_illness_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Learning disability: </div>
                            <span class="value-text sdg10-text"><?php echo $students_learning_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Visual disability: </div>
                            <span class="value-text sdg10-text"><?php echo $students_visual_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Orthopedic/Locomotor disability: </div>
                            <span class="value-text sdg10-text"><?php echo $students_orthopedic_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Communication disability: </div>
                            <span class="value-text sdg10-text"><?php echo $students_communication_disability; ?></span><br>
                        </div>
                    </div>
                    <br>
                    <span class="sdg10-text"><?php echo $students_percentage_pwds; ?></span>% of the student population
                    belongs to PWDs.<br><br>
                    Total number of PWDs students that have PWD ID: <span
                        class="sdg10-text"><?php echo $students_total_pwd_students_with_id; ?></span><br><br>
                    <span class="sdg10-text"><?php echo $students_percentage_pwds_with_id; ?></span>% of the PWD student
                    population have a PWD ID. <br><br>

                    <b>10.3.2 Proportion of employees with disabilities</b><br><br>
                    Total number of employees with disabilities: <span
                        class="sdg10-text"><?php echo $employees_total_with_disabilities; ?></span>
                    (male <span class="sdg10-text"><?php echo $employees_male_with_disabilities; ?></span> /female <span
                        class="sdg10-text"><?php echo $employees_female_with_disabilities; ?></span>)<br><br>
                    <div class="bullet-point-list">
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Psychiatric disorder: </div>
                            <span class="value-text sdg10-text"><?php echo $employees_psychiatric_disorder; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Disability caused by chronic illness: </div>
                            <span class="value-text sdg10-text"><?php echo $employees_chronic_illness_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Learning disability: </div>
                            <span class="value-text sdg10-text"><?php echo $employees_learning_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Visual disability: </div>
                            <span class="value-text sdg10-text"><?php echo $employees_visual_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Orthopedic/Locomotor Disability: </div>
                            <span class="value-text sdg10-text"><?php echo $employees_orthopedic_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Communication Disability: </div>
                            <span class="value-text sdg10-text"><?php echo $employees_communication_disability; ?></span><br>
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Congenital: </div>
                            <span class="value-text sdg10-text"><?php echo $employees_congenital_disability; ?></span><br>
                        </div>
                    </div>
                    <br>
                    <span class="sdg10-text"><?php echo $employees_percentage_pwds; ?></span>% of employees population
                    belongs to PWDs.<br><br>
                    Total number of PWDs employees that have PWD ID: <span
                        class="sdg10-text"><?php echo $employees_total_pwd_employees_with_id; ?></span><br><br>
                    <span class="sdg10-text"><?php echo $employees_percentage_pwd_employees_with_id; ?></span>% of the
                    PWD employee population have a PWD ID<br>
                </td>

                </tr>

                <td>10.4</td>
                <td> Proportion of students and employees who belong to Indigenous Peoples (IPs) group</td>
                <td><b>10.4.1 Proportion of students who belong to IPs
                    </b><br><br>

                    This is the total population of IP students.<br><br>
                    Total number of IP students:<span class="sdg10-text"><?php echo $ip_students_total; ?></span> (male
                    <span class="sdg10-text"><?php echo $ip_students_male; ?></span> /female <span
                        class="sdg10-text"><?php echo $ip_students_female; ?></span>)<br><br>
                    <span class="sdg10-text"><?php echo $ip_students_percentage; ?></span>% of the total student
                    population belong to IPs.<br><br>
                    <b>10.4.2 Proportion of students who belong to IPs</b><br><br>
                    This is the total population of IP employees.<br><br>
                    Total number of IP employees:<span class="sdg10-text"><?php echo $ip_employees_total; ?></span>
                    (male <span class="sdg10-text"><?php echo $ip_employees_male; ?></span> /female <span
                        class="sdg10-text"><?php echo $ip_employees_female; ?></span>)<br><br>
                    <span class="sdg10-text"><?php echo $ip_employees_percentage; ?></span>% of the total employee
                    population belong to IPs. <br><br>
                </td>
                <td></td>
                </tr>

                <td>10.5</td>
                <td> Proportion of students and employees who are member of LGBTQIA+ group</td>
                <td><b>10.5.1 Proportion of students who are member of LGBTQIA+ group
                    </b><br><br>

                    Total number of students who are member of LGBTQIA+: <span
                        class="sdg10-text"><?php echo $lgbtqia_students_total; ?></span><br><br>
                    <span class="sdg10-text"><?php echo $lgbtqia_students_percentage; ?></span>% of student population
                    are members of LGBTQIA+ group.<br><br>
                    <b>10.5.2 Proportion of employees who are member of LGBTQIA+</b><br><br>
                    group
                    Total number of employees who are member of LGBTQIA+: <span
                        class="sdg10-text"><?php echo $lgbtqia_employees_total; ?></span><br><br>
                    <span class="sdg10-text"><?php echo $lgbtqia_employees_percentage; ?></span>% of employee
                    population are members of LGBTQIA+ group. <br><br>
                </td>
                <td></td>
                </tr>

                <td>10.6</td>
                <td> Proportion of students and employees based on religion</td>
                <td><b>10.6.1 Proportion of students based on religion
                    </b><br><br>

                    Total number of students who belongs to religious groups:<span
                        class="sdg10-text"><?php echo $stud_total_students; ?></span> (male/female)<br><br>
                    <div class="bullet-point-list">
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Aglipayan: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_aglipayan; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_aglipayan_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_aglipayan_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Born Again: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_born_again; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_born_again_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_born_again_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Buddhism: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_buddhism; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_buddhism_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_buddhism_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Hinduism: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_hinduism; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_hinduism_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_hinduism_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Iglesia ni Cristo: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_iglesia_ni_cristo; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_iglesia_ni_cristo_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_iglesia_ni_cristo_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Islam: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_islam; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_islam_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_islam_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Jehovah's Witnesses: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_jehovahs_witnesses; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_jehovahs_witnesses_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_jehovahs_witnesses_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Latter-Day Saints: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_latter_day_saints; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_latter_day_saints_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_latter_day_saints_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Protestant: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_protestant; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_protestant_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_protestant_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Roman Catholic: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_roman_catholic; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_roman_catholic_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_roman_catholic_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Seventh-day Adventists: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_seventh_day_adventists; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_seventh_day_adventists_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_seventh_day_adventists_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Others: </div>
                            <span class="value-text sdg10-text"><?php echo $stud_others; ?></span> (male <span
                                class="sdg10-text"><?php echo $stud_others_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $stud_others_female; ?></span>)
                        </div>
                    </div>
                    <br>

                    Majority of the student population belongs to <span
                        class="sdg10-text"><?php echo $stud_first_religion; ?></span> (<span
                        class="sdg10-text"><?php echo $stud_percent_first; ?></span>%), <span
                        class="sdg10-text"><?php echo $stud_second_religion; ?></span><br>
                    (<span class="sdg10-text"><?php echo $stud_percent_second; ?></span>%) and <span
                        class="sdg10-text"><?php echo $stud_third_religion; ?></span> (<span
                        class="sdg10-text"><?php echo $stud_percent_third; ?></span>%). This is the top three religions
                    with percentage.<br><br>
                    Meanwhile a total number of <span class="sdg10-text"><?php echo $stud_total_no_religion; ?></span>
                    students or <span class="sdg10-text"><?php echo round($stud_percent_no_religion, 2); ?></span>% of
                    the student<br>
                    population are not affiliated with any religious denomination.<br><br>

                    <b>10.6.2 Proportion of employees based on religion</b><br>
                    Total number of employees who belongs to religious groups:<span
                        class="sdg10-text"><?php echo $total_employee; ?></span> (male/female)<br><br>
                    <div class="bullet-point-list">
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Aglipayan: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_aglipayan; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_aglipayan_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $emp_aglipayan_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Born Again: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_born_again; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_born_again_male; ?></span> / female <span
                                class="sdg10-text"><?php echo $emp_born_again_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Buddhism: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_buddhism; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_buddhism_male; ?></span> / female <span
                                class="sdg10-text"><?php echo $emp_buddhism_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Hinduism: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_hinduism; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_hinduism_male; ?></span> / female <span
                                class="sdg10-text"><?php echo $emp_hinduism_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Iglesia ni Cristo: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_iglesia_ni_cristo; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_iglesia_ni_cristo_male; ?></span> / female <span
                                class="sdg10-text"><?php echo $emp_iglesia_ni_cristo_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Islam: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_islam; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_islam_male; ?></span> / female <span
                                class="sdg10-text"><?php echo $emp_islam_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Jehovah's Witnesses: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_jehovahs_witnesses; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_jehovahs_witnesses_male; ?></span> / female <span
                                class="sdg10-text"><?php echo $emp_jehovahs_witnesses_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Latter-Day Saints: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_latter_day_saints; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_latter_day_saints_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $emp_latter_day_saints_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Protestant: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_protestant; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_protestant_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $emp_protestant_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Roman Catholic: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_roman_catholic; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_roman_catholic_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $emp_roman_catholic_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Seventh-day Adventists: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_seventh_day_adventists; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_seventh_day_adventists_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $emp_seventh_day_adventists_female; ?></span>)
                        </div>
                        <div class="bullet-point-item">
                            <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Others: </div>
                            <span class="value-text sdg10-text"><?php echo $emp_others; ?></span> (male <span
                                class="sdg10-text"><?php echo $emp_others_male; ?></span> /female <span
                                class="sdg10-text"><?php echo $emp_others_female; ?></span>)
                        </div>
                    </div>
                    <br>

                    Majority of the employee population belongs to <span
                        class="sdg10-text"><?php echo $emp_first_religion; ?></span> (<span
                        class="sdg10-text"><?php echo $emp_percent_first; ?></span>%), <span
                        class="sdg10-text"><?php echo $emp_second_religion; ?></span><br>
                    (<span class="sdg10-text"><?php echo $emp_percent_second; ?></span>%) and <span
                        class="sdg10-text"><?php echo $emp_third_religion; ?></span> (<span
                        class="sdg10-text"><?php echo $emp_percent_third; ?></span>%). This is the top three religions
                    with percentage.<br><br>
                    Meanwhile a total number of <span class="sdg10-text"><?php echo $emp_total_no_religion; ?></span>
                    students or <span class="sdg10-text"><?php echo round($emp_percent_no_religion, 2); ?></span>% of
                    the student<br>
                    population are not affiliated with any religious denomination.<br><br>
                </td>
                <td></td>
                </tr>

                <td>10.7</td>
                <td> Proportion of refugee
                    students and employees</td>
                <td><b>10.7.1 Proportion of refugee students
                    </b><br><br>

                    Total number of refugee students: <span
                        class="sdg10-text"><?php echo $total_refugee_students; ?></span> (male <span
                        class="sdg10-text"><?php echo $male_students; ?></span> /female <span
                        class="sdg10-text"><?php echo $female_students; ?></span>)<br><br>
                    <span class="sdg10-text"><?php echo $percentage_stud_refugees; ?></span>% of the student population
                    are refugees.<br><br>

                    <b>10.7.2 Proportion of refugee employees</b><br><br>
                    Total number of refugee employees: <span
                        class="sdg10-text"><?php echo $total_refugee_employees; ?></span> (male <span
                        class="sdg10-text"><?php echo $male_employees; ?></span> /female <span
                        class="sdg10-text"><?php echo $female_employees; ?></span>)<br><br>
                    <span class="sdg10-text"><?php echo $percentage_refugees; ?></span>% of the employee population are
                    refugees. <br><br>
                </td>
                <td></td>
                </tr>

                <td>10.8</td>
                <td> Measures against discrimination on students and employees</td>
                <td><b>10.8.1 Non-discriminatory admissions policy
                    </b><br><br>

                    Have an admissions policy which is non-discriminatory or which details and explains the logic for
                    any appropriate positive discrimination
                    policies in admissions.<br><br>
                    Total number of non-discriminatory admission policy: <input type="number" class="editable-field sdg10-text" data-table="tb_non_discriminatory" data-other-table="" data-field="total_policy" data-other-value="<?php echo $total_policy1; ?>" value="<?php echo $total_policy1; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                    
                    (Ex. OUP Memo, IEC)<br><br>
                    Total number of PPAs implemented in accordance to the policy: <span
                        class="sdg10-text"><?php echo $total_ppa1; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg10_ppa1_details)) {
                        foreach ($sdg10_ppa1_details as $sdg10_ppa1): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_non_discriminatory_content"
                                data-other-table="" data-field="title_ppa"
                                data-other-value="<?php echo $sdg10_ppa1['title']; ?>" value="<?php echo $sdg10_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" data-row-id="<?php echo $sdg10_ppa1['id']; ?>" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Short Description of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_non_discriminatory_content"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg10_ppa1['description']; ?>" value="<?php echo $sdg10_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" data-row-id="<?php echo $sdg10_ppa1['id']; ?>" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg10-text" data-table="tb_non_discriminatory_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg10_ppa1['cost']; ?>" value="<?php echo $sdg10_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" data-row-id="<?php echo $sdg10_ppa1['id']; ?>" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Fund Source: <span class="sdg10-text"><?php echo $sdg10_ppa1['fund']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    <b>10.8.2 Access to university track underrepresented groups applications</b><br><br>
                    Measure and track applications and admissions of underrepresented (and potentially underrepresented)
                    groups including ethnic minorities,
                    low-income students, non-traditional students, women, LGBTQIA+ students, disabled students and newly
                    settled refugee students.<br><br>

                    <b>Student applicants tracking</b><br><br>
                    Total number of student applicants who belong to low-income<br>
                    families: <span class="sdg10-text"><?php echo $total_low_income; ?></span>(male<span
                        class="sdg10-text"><?php echo $total_low_income_male; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_low_income_female; ?></span>)<br>
                    Total number of student applicants who belong to LGBTQIA+<br>
                    group:<span class="sdg10-text"><?php echo $total_lgbtqia; ?></span> (male<span
                        class="sdg10-text"><?php echo $total_lgbtqia_male; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_lgbtqia_female; ?></span>)<br>
                    Total number of student applicants who are refugee:<span
                        class="sdg10-text"><?php echo $total_refugee; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_male_refugee; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_female_refugee; ?></span>)<br>
                    Total number of student applicants who are disabled:<span
                        class="sdg10-text"><?php echo $total_disability; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_male_disability; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_female_disability; ?></span>)<br>
                    <br>

                    Total number of student applicants are child of solo parent:<span
                        class="sdg10-text"><?php echo $total_solo_parent; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_male_solo_parent; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_female_solo_parent; ?></span>)
                    <br><br>
                    Total number of student applicants are member of IPs:<span
                        class="sdg10-text"><?php echo $total_indigenous; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_male_indigenous; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_female_indigenous; ?></span>)<br>
                    <br>
                    <span class="sdg10-text"><?php echo round($avg_percent_low_income, 2); ?></span>% of student
                    applicants belong to low-income families<br>
                    <span class="sdg10-text"><?php echo round($avg_percent_lgbtqia, 2); ?></span>% of student applicants
                    belong to LGBTQIA+ group<br>
                    <span class="sdg10-text"><?php echo round($avg_percent_refugee, 2); ?></span>% of student
                    applicants are refugee<br>
                    <span class="sdg10-text"><?php echo round($avg_percent_disabled, 2); ?></span>% of student
                    applicants have a disability<br>
                    <span class="sdg10-text"><?php echo round($avg_percent_child_solo_parent, 2); ?></span>% of student
                    applicants are child of solo parent<br>
                    <span class="sdg10-text"><?php echo round($avg_percent_ips, 2); ?></span>% of student applicants
                    are member of IPs<br><br>

                    <b>Job applicants tracking</b><br><br>
                    Total number of job applicants who belong to low-income families:<span
                        class="sdg10-text"><?php echo $total_job_low_income; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_job_low_income_male; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_job_low_income_female; ?></span>)<br><br>
                    Total number of job applicants who belong to LGBTQIA+ group:<span
                        class="sdg10-text"><?php echo $total_job_lgbtqia; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_job_lgbtqia_male; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_job_lgbtqia_female; ?></span>)<br><br>
                    Total number of job applicants who are refugee:<span
                        class="sdg10-text"><?php echo $total_job_refugee; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_job_male_refugee; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_job_female_refugee; ?></span>)<br><br>
                    Total number of job applicants who are disabled:<span
                        class="sdg10-text"><?php echo $total_job_disability; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_job_male_disability; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_job_female_disability; ?></span>)<br><br>
                    Total number of job applicants who are solo parent:<span
                        class="sdg10-text"><?php echo $total_job_solo_parent; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_job_male_solo_parent; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_job_female_solo_parent; ?></span>)<br><br>
                    Total number of job applicants who are member of IPs:<span
                        class="sdg10-text"><?php echo $total_job_indigenous; ?></span><br>
                    (male<span class="sdg10-text"><?php echo $total_job_male_indigenous; ?></span>/female<span
                        class="sdg10-text"><?php echo $total_job_female_indigenous; ?></span>)<br><br>

                    <span class="sdg10-text"><?php echo round($avg_job_percent_low_income, 2); ?></span>% of job
                    applicants belong to low-income families<br>
                    <span class="sdg10-text"><?php echo round($avg_job_percent_lgbtqia, 2); ?></span>% of job
                    applicants belong to LGBTQIA+ group <br>
                    <span class="sdg10-text"><?php echo round($avg_job_percent_refugee, 2); ?></span>% of job
                    applicants are refugee<br>
                    <span class="sdg10-text"><?php echo round($avg_job_percent_disabled, 2); ?></span>% of job
                    applicants have a disability<br>
                    <span class="sdg10-text"><?php echo round($avg_job_percent_child_solo_parent, 2); ?></span>% of job
                    applicants are solo parent<br>
                    <span class="sdg10-text"><?php echo round($avg_job_percent_ips, 2); ?></span>% of job applicants
                    are member of IP groups<br><br>

                    <b>10.8.3 Access to university underrepresented groups recruit</b><br>
                    Take planned actions to recruit students, staff and faculty from underrepresented groups.<br><br>
                    Total number of recruitment programs for student and staff<br>
                    underrepresented groups: <span class="sdg10-text"><?php echo $total_rec_program; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg10_ppa2_details)) {
                        foreach ($sdg10_ppa2_details as $sdg10_ppa2): ?>
                            Title/Type of recruitment programs: <input type="text" class="editable-field sdg10-text" data-table="tb_rec_group_program"
                                data-other-table="" data-field="program_title" data-row-id="<?php echo $sdg10_ppa2['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa2['title']; ?>" value="<?php echo $sdg10_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Short Description of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_rec_group_program"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg10_ppa2['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa2['description']; ?>" value="<?php echo $sdg10_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg10-text" data-table="tb_rec_group_program"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg10_ppa2['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa2['cost']; ?>" value="<?php echo $sdg10_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Fund Source: <span class="sdg10-text"><?php echo $sdg10_ppa2['fund']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?>

                    <b>10.8.4 Anti-Discrimination Policies</b><br>
                    Have anti-discrimination and anti-harassment policies<br>
                    (OUP Memo, Sustainability Policy, Policy Guidelines for Sustainable
                    Development)<br><br>
                    Total number of PPAs implemented in accordance to the policy:<span
                        class="sdg10-text"><?php echo $total_ppa_ppa3; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg10_ppa3_details)) {
                        foreach ($sdg10_ppa3_details as $sdg10_ppa3): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_anti_content"
                                data-other-table="" data-field="title_ppa" data-row-id="<?php echo $sdg10_ppa3['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa3['title']; ?>" value="<?php echo $sdg10_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Short Description of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_anti_content"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg10_ppa3['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa3['description']; ?>" value="<?php echo $sdg10_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg10-text" data-table="tb_anti_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg10_ppa3['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa3['cost']; ?>" value="<?php echo $sdg10_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                            
                            Fund Source: <span class="sdg10-text"><?php echo $sdg10_ppa3['fund']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    <b>10.8.5 Campus diversity officer</b><br>
                    Have a diversity and equality committee, office or officer tasked by the<br>
                    administration or governing body to advise on and implement policies,<br>
                    programmes and training related to diversity, equity, inclusion and<br>
                    human rights on campus.<br><br>

                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Existence of committee and/or offices: <span class="sdg10-text"><?php echo $committee_existence; ?></span></div>
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Yes<br></div>
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;No<br><br></div>

                    <b>10.8.6 Support for underrepresented groups (exclude PWDs)</b><br>
                    Provide mentoring, counseling, or peer support programmes to<br>
                    support students, staff and faculty from underrepresented groups.<br><br>
                    Total number of implemented PPAs to support underrepresented
                    groups: <span
                        class="sdg10-text"><?php echo $total_ppas_support_underrepresented_groups; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg10_ppa4_details)) {
                        foreach ($sdg10_ppa4_details as $sdg10_ppa4): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-row-id="<?php echo $sdg10_ppa4['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa4['title']; ?>" value="<?php echo $sdg10_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10.8.6" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>> <br>
                                
                            Short Description of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg10_ppa4['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa4['description']; ?>" value="<?php echo $sdg10_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10.8.6" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg10-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg10_ppa4['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa4['cost']; ?>" value="<?php echo $sdg10_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10.8.6" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Fund Source: <span class="sdg10-text"><?php echo $sdg10_ppa4['fund']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    <b>10.8.7 Accessible facilities</b><br>
                    Provide accessible facilities for people with disabilities<br><br>
                    Total number of facilities available in the campus for PWDs: <span
                        class="sdg10-text"><?php echo $total_facility_count; ?></span><br><br>

                    <b>10.8.8 Disability support services for students and employees</b><br>
                    Support services for people with disabilities.<br><br>
                    Total number of support services for PWDs: <span
                        class="sdg10-text"><?php echo $total_services_ppa5; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg10_ppa5_details)) {
                        foreach ($sdg10_ppa5_details as $sdg10_ppa5): ?>
                            Title/type of the support service: <input type="text" class="editable-field sdg10-text" data-table="tb_support_services_dets"
                                data-other-table="" data-field="service_title" data-row-id="<?php echo $sdg10_ppa5['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa5['title']; ?>" value="<?php echo $sdg10_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Short Description of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_support_services_dets"
                                data-other-table="" data-field="description" data-row-id="<?php echo $sdg10_ppa5['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa5['description']; ?>" value="<?php echo $sdg10_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg10-text" data-table="tb_support_services_dets"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg10_ppa5['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa5['cost']; ?>" value="<?php echo $sdg10_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Fund Source: <span class="sdg10-text"><?php echo $sdg10_ppa5['fund']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 


                    <b>10.8.9 Disability access scheme</b><br>
                    Provide access schemes for people with disabilities such as mentoring<br>
                    or other targeted support.<br><br>
                    Total number of access schemes for PWDs: <span
                        class="sdg10-text"><?php echo $total_access_ppa6; ?></span><br><br>

                    <?php
                    // Check if the research array has data
                    if (!empty($sdg10_ppa6_details)) {
                        foreach ($sdg10_ppa6_details as $sdg10_ppa6): ?>
                            Title of the access scheme: <input type="text" class="editable-field sdg10-text" data-table="tb_disabilit_access_shcemes"
                                data-other-table="" data-field="title_scheme" data-row-id="<?php echo $sdg10_ppa6['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa6['title']; ?>" value="<?php echo $sdg10_ppa6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Short Description of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_disabilit_access_shcemes"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg10_ppa6['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa6['description']; ?>" value="<?php echo $sdg10_ppa6['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg10-text" data-table="tb_disabilit_access_shcemes"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg10_ppa6['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa6['cost']; ?>" value="<?php echo $sdg10_ppa6['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Fund Source: <span class="sdg10-text"><?php echo $sdg10_ppa6['fund']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    <b>10.8.10 Disability accommodation policy</b><br>
                    Have reasonable accommodation policy or strategy for people with<br>
                    disabilities including adequate funding. Accommodations can be<br>
                    physical, emotional, mental, academic or employment related.<br><br>
                    Total number of disability accommodation policy:<input type="number" class="editable-field sdg10-text" data-table="tb_disability" 
                    data-other-table="" data-field="total_accomodation" data-other-value="<?php echo $total_accommodation_ppa7; ?>" value="<?php echo $total_accommodation_ppa7; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>>
                    
                    (OUP Memo)<br><br>
                    Total number of PPAs implemented in accordance to the policy:<span
                        class="sdg10-text"><?php echo $total_ppa_ppa7; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg10_ppa7_details)) {
                        foreach ($sdg10_ppa7_details as $sdg10_ppa7): ?>
                            Title of PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_disability_content"
                                data-other-table="" data-field="title_ppa" data-row-id="<?php echo $sdg10_ppa7['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa7['title']; ?>" value="<?php echo $sdg10_ppa7['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                        
                            Short Description of the PPA: <input type="text" class="editable-field sdg10-text" data-table="tb_disability_content"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg10_ppa7['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa7['description']; ?>" value="<?php echo $sdg10_ppa7['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg10-text" data-table="tb_disability_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg10_ppa7['id']; ?>"
                                data-other-value="<?php echo $sdg10_ppa7['cost']; ?>" value="<?php echo $sdg10_ppa7['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="10" <?php echo getSDG10ReportLockedAttributes($isSDG10ReportLocked); ?>><br>
                                
                            Fund Source: <span class="sdg10-text"><?php echo $sdg10_ppa7['fund']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                </td>
                <td><span class="sdg10-text"><?php echo $eighth_points; ?></span></td>
                </tr>
            </tbody>
        </table>

    </div>

    <button type="button" onclick="downloadPDF()" class="sdg10-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg10-back-btn"><i class="fas fa-arrow-left"></i></button>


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
            const subHeaderText = "SDG 10 Reduced Inequalities";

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

            const spans = clonedTable.querySelectorAll('span.sdg10-text');
            spans.forEach(span => {
                const value = span.textContent || '-';
                const textNode = document.createTextNode(value);
                span.parentNode.replaceChild(textNode, span);
            });

            // Handle bullet points with proper spacing
            const bulletPoints = clonedTable.querySelectorAll('.bullet-point-item');
            bulletPoints.forEach(item => {
                // Ensure each bullet point item has a line break after it
                if (!item.querySelector('br')) {
                    item.appendChild(document.createElement('br'));
                }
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

                        // "SDG 10 Reduced Inequalities" with magenta background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(233, 30, 99); // SDG 10 magenta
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
            doc.save(`SDG 10 Report (FY ${year}).pdf`);
        }

        function goBack() {
            window.location.href = "report.php";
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
    </script>
    
    <script src="/backend/sdg_update_report_JavaScript"></script>
    
    <script>
     // Disable inputs when a campus group is selected (CSD or group options)
     (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG10ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
     })();

     // Save-on-edit for SDG10 inline fields
     document.addEventListener('change', async function(e) {
        const input = e.target;
        if (!input || !input.classList) return;
        const isEditable = input.classList.contains('editable-field');
        if (!isEditable) return;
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
                if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Save failed', text: msg, confirmButtonColor: '#DD1367' });
                return;
            }
            input.dataset.otherValue = value;
            if (window.Swal && Swal.fire) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Saved', showConfirmButton: false, timer: 1000 });
            }
        } catch (err) {
            if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Network error', text: 'Please retry.', confirmButtonColor: '#DD1367' });
        }
     });
     </script>
     
    <script>  // Add this script at the end of your page
    <?php if ($campus === 'CSD') : ?>
        document.querySelectorAll('input').forEach(input => {
        input.disabled = true;
      });
    <?php endif; ?>
    </script>

    <!-- SweetAlert2 Modal for Lock Notification -->
    <?php if ($isSDG10ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '🔒 SDG10 Report Locked',
                text: 'This SDG10 report is currently locked for the selected year and campus. Data cannot be modified.',
                icon: 'warning',
                confirmButtonText: 'OK',
                confirmButtonColor: '#DD1367',
                allowOutsideClick: false
            });
        });
    </script>
    <?php endif; ?>
</body>

</html>