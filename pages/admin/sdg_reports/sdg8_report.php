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

// Pass the selected campus to the backend
$GLOBALS['selectedCampus'] = $campus;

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

// Check if SDG8 report is locked for the selected campus and year
$isSDG8ReportLocked = isSDG8ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g8.png" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            border: 2px solid #E5243B;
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
            border-color: #E5243B;
        }

        .filter-container select:focus {
            border-color: #E5243B;
            box-shadow: 0 0 0 2px rgba(229, 36, 59, 0.2);
        }

        .filter-button {
            background-color: #D81B60;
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
            background-color: #D81B60;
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
            color: #D81B60;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #D81B60;
        }

        .editable-field:hover {
            background-color: #D81B60;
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
        
        /* Locked input styles */
        .editable-field:focus:hover {
            background-color: #D81B60;
            color: white;
        }
        
        [disabled]:hover {
            background-color: transparent !important;
            color: inherit !important;
            cursor: not-allowed !important;
        }
        
        [readonly]:hover {
            background-color: transparent !important;
            color: inherit !important;
            cursor: not-allowed !important;
        }
        
        .locked-message {
            background: #D81B60;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
            font-weight: bold;
        }
        
        <?php echo getLockedInputCSS(); ?>
        </style>
</head>
<?php include('sdg8_report_backend.php'); ?>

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
        // Only show campus dropdown for CSD and main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        
        if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #E5243B; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
    
    <div id="report-content"<?php if ($isSDG8ReportLocked): ?> class="sdg8-report-locked"<?php endif; ?>>
    <h1 style="background-color: #D81B60; color: white;">SDG 8 Decent Work and Economic Growth</h1>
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
                <td>8.1</td>
                <td>Research on economic
                    growth and employment</td>
                <td><b>8.1.1 Research on economic growth and employment</b><br><br>
                    Total number of research on economic growth and employment: <span
                        class="sdg8-text"><?php echo $total_research_on_clean_water; ?></span><br><br>
                                            <?php
                            // Check if the research array has data
                            if (!empty($sdg8_research)) {
                                foreach ($sdg8_research as $research_sdg8): ?>
                                Title of research: <input type="text" class="editable-field sdg8-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                <?php if (!empty($research_sdg8['id'])): ?>data-row-id="<?php echo $research_sdg8['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg8['title']; ?>" value="<?php echo $research_sdg8['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg8-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                <?php if (!empty($research_sdg8['id'])): ?>data-row-id="<?php echo $research_sdg8['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg8['author']; ?>" value="<?php echo $research_sdg8['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                                Year of publication: <input type="text" class="editable-field sdg8-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                <?php if (!empty($research_sdg8['id'])): ?>data-row-id="<?php echo $research_sdg8['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg8['year']; ?>" value="<?php echo $research_sdg8['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="text" class="editable-field sdg8-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                <?php if (!empty($research_sdg8['id'])): ?>data-row-id="<?php echo $research_sdg8['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg8['citations']; ?>" value="<?php echo $research_sdg8['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                            <?php endforeach;
                            } else {
                                echo "<em>No research data found.</em><br><br>";
                            }
                            ?>
                        <br>

                </td>
                <td><span class="sdg8-text"><?php echo $first_points; ?></span></td>
            </tr>

            <tr>
                <td>8.2</td>
                <td> Employment Practice </td>
                <td><b> 8.2.1 Employment practice living wage</b><br><br>
                    Pay all staff and faculty at least the living wage, defined as the local living wage or the local financial poverty indicator for a family of four.<br><br> 
                    <b>8.2.2 Employee benefits</b><br><br>
                    Total number of employees who are member of
                    GSIS: <span class="sdg8-text"><?php echo $emp_gsis_members; ?></span>
                    (male <span class="sdg8-text"><?php echo $emp_gsis_male; ?></span>
                    / female <span class="sdg8-text"><?php echo $emp_gsis_female; ?></span>)<br><br>
                    Total number of employees who are member of SSS: <span class="sdg8-text"><?php echo $emp_sss_members; ?></span> <br>
                    (male <span class="sdg8-text"><?php echo $emp_sss_male; ?></span>
                    / female <span class="sdg8-text"><?php echo $emp_sss_female; ?></span>)<br><br>
                    Total number of employees who are member of PhilHealth: <span class="sdg8-text"><?php echo $emp_philhealth_members; ?></span><br>
                    (male <span class="sdg8-text"><?php echo $emp_philhealth_male; ?></span> /
                    female <span class="sdg8-text"><?php echo $emp_philhealth_female; ?></span>)<br><br>
                    Total number of employees who are member of Pag-Ibig: <span class="sdg8-text"><?php echo $emp_pagibig_members; ?></span>  <br>
                    (male <span class="sdg8-text"><?php echo $emp_pagibig_male; ?></span> 
                    / female <span class="sdg8-text"><?php echo $emp_pagibig_female; ?></span> )<br><br>
                    <span class="sdg8-text"><?php echo $emp_gsis_percentage; ?></span>% of the employee population are members of GSIS. <br>
                    <span class="sdg8-text"><?php echo $emp_sss_percentage; ?></span>% of the employee population are members of SSS. <br>
                    <span class="sdg8-text"><?php echo $emp_philhealth_percentage; ?></span>% of the employee population are members of PhilHealth. <br>
                    <span class="sdg8-text"><?php echo $emp_pagibig_percentage; ?></span>% of the employee population are members of Pag-Ibig. <br><br>

                    <b>8.2.3 Employment practice union</b><br><br>
                    Total number of existing employee organizations in the campus: <input type="number" class="editable-field sdg8-text" 
                    data-table="tb_employment_union" data-other-table="" data-field="existing_orgs" data-other-value="<?php echo $existing_orgs; ?>" value="<?php echo $existing_orgs; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br><br>
                    
                    Total number of faculty/employee who are member of internal recognized organizations: <span class="sdg8-text"><?php echo $emp_member_internal_org; ?></span>
                    (male <span class="sdg8-text"><?php echo $emp_internal_org_male; ?></span>
                    / female <span class="sdg8-text"><?php echo $emp_internal_org_female; ?></span>)<br><br>
                    Total number of faculty/employees who are member of external
                    organizations: <span class="sdg8-text"><?php echo $emp_member_external_org; ?></span>
                    (male <span class="sdg8-text"><?php echo $emp_external_org_male; ?></span>
                    / female <span class="sdg8-text"><?php echo $emp_external_org_female; ?></span>)<br><br>
                    <span class="sdg8-text"><?php echo $emp_percent_member_internal; ?></span>% of the employee population are members of internal recognized
                    institutions.<br><br>
                    <span class="sdg8-text"><?php echo $emp_percent_member_external; ?></span>% of the employee population have membership in external
                    organizations.<br><br>

                    <b>8.2.4 Employment policy on discrimination </b><br><br>
                    Total number of employment policy on discrimination: <span class="sdg8-text"><?php echo $num_policy; ?></span><br><br>
                    Total number of PPAs implemented in accordance to the policy: <span class="sdg8-text"><?php echo $total_ppa; ?></span><br><br>
                    
                    <?php
                        // Check if the research array has data
                        if (!empty($sdg8_ppa1_details)) {
                            foreach ($sdg8_ppa1_details as $sdg8_ppa1): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_discrimination_content" data-other-table="" 
                        data-field="ppa_title" data-other-value="<?php echo $sdg8_ppa1['title']; ?>" value="<?php echo $sdg8_ppa1['title']; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa1['id'])): ?>data-row-id="<?php echo $sdg8_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Short Description of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_discrimination_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg8_ppa1['short_decsription']; ?>" value="<?php echo $sdg8_ppa1['short_decsription']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa1['id'])): ?>data-row-id="<?php echo $sdg8_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Total Cost: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_discrimination_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg8_ppa1['cost']; ?>" value="<?php echo $sdg8_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa1['id'])): ?>data-row-id="<?php echo $sdg8_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Fund Source: <span class="sdg8-text"><?php echo $sdg8_ppa1['fund']; ?></span><br>
                        <?php endforeach;
                        } else {
                            echo "<em>No ppa data found.</em><br><br>";
                        }
                    ?>
                    <br>


                    <b>8.2.5 Employment policy modern slavery</b><br><br>
                    Total number of employment policy for modern slavery: <input type="number" class="editable-field sdg8-text" data-table="tb_emp_slavery" 
                    data-other-table="" data-field="total_slavery" data-other-value="<?php echo $total_slavery; ?>" value="<?php echo $total_slavery; ?>" 
                    data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br><br>
                    
                    Total number of PPAs implemented in accordance to the policy: <span class="sdg8-text"><?php echo $total_ppa2; ?></span><br><br>
                    
                    <?php
                        // Check if the research array has data
                        if (!empty($sdg8_ppa2_details)) {
                            foreach ($sdg8_ppa2_details as $sdg8_ppa2): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_slavery_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg8_ppa2['title']; ?>" value="<?php echo $sdg8_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa2['id'])): ?>data-row-id="<?php echo $sdg8_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Short Description of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_slavery_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg8_ppa2['short_decsription']; ?>" value="<?php echo $sdg8_ppa2['short_decsription']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa2['id'])): ?>data-row-id="<?php echo $sdg8_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Total Cost: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_slavery_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg8_ppa2['cost']; ?>" value="<?php echo $sdg8_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa2['id'])): ?>data-row-id="<?php echo $sdg8_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Fund Source: <span class="sdg8-text"><?php echo $sdg8_ppa2['fund']; ?></span><br><br>
                        <?php endforeach;
                        } else {
                            echo "<em>No ppa data found.</em><br><br>";
                        }
                    ?>

                    <b>8.2.6 Employment practice equivalent rights outsourcing</b><br><br>
                    Total number of policy for equivalent rights of workers: <input type="number" class="editable-field sdg8-text" data-table="tb_emp_rights" 
                    data-other-table="" data-field="total_right" data-other-value="<?php echo $total_right; ?>" value="<?php echo $total_right; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br><br>

                    Total number of PPAs implemented in accordance to the policy: <span class="sdg8-text"><?php echo $total_ppa3; ?></span><br><br>
                    
                    <?php
                        // Check if the research array has data
                        if (!empty($sdg8_ppa3_details)) {
                            foreach ($sdg8_ppa3_details as $sdg8_ppa3): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_rights_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg8_ppa3['title']; ?>" value="<?php echo $sdg8_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa3['id'])): ?>data-row-id="<?php echo $sdg8_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Short Description of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_rights_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg8_ppa3['short_decsription']; ?>" value="<?php echo $sdg8_ppa3['short_decsription']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa3['id'])): ?>data-row-id="<?php echo $sdg8_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Total Cost: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_rights_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg8_ppa3['cost']; ?>" value="<?php echo $sdg8_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa3['id'])): ?>data-row-id="<?php echo $sdg8_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Fund Source: <span class="sdg8-text"><?php echo $sdg8_ppa3['fund']; ?></span><br><br>
                        <?php endforeach;
                        } else {
                            echo "<em>No ppa data found.</em><br><br>";
                        }
                    ?>

                    <b>8.2.7 Employment policy pay scale equity</b><br><br>
                    Total number of employment policy for pay scale equity: <input type="number" class="editable-field sdg8-text" data-table="tb_emp_policy" 
                    data-other-table="" data-field="total_policy" data-other-value="<?php echo $total_policy; ?>" value="<?php echo $total_policy; ?>"
                    data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br><br>
                    
                    Total number of PPAs implemented in accordance to the policy:<span class="sdg8-text"><?php echo $total_ppa4; ?></span><br><br>
                    
                    <?php
                        // Check if the research array has data
                        if (!empty($sdg8_ppa4_details)) {
                            foreach ($sdg8_ppa4_details as $sdg8_ppa4): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_policy_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg8_ppa4['title']; ?>" value="<?php echo $sdg8_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa4['id'])): ?>data-row-id="<?php echo $sdg8_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Short Description of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_policy_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg8_ppa4['short_decsription']; ?>" value="<?php echo $sdg8_ppa4['short_decsription']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa4['id'])): ?>data-row-id="<?php echo $sdg8_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Total Cost: <input type="text" class="editable-field sdg8-text" data-table="tb_emp_policy_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg8_ppa4['cost']; ?>" value="<?php echo $sdg8_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa4['id'])): ?>data-row-id="<?php echo $sdg8_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Fund Source: <span class="sdg8-text"><?php echo $sdg8_ppa4['fund']; ?></span><br><br>
                        <?php endforeach;
                        } else {
                            echo "<em>No ppa data found.</em><br><br>";
                        }
                    ?>
                    


                    <b>8.2.8 Tracking pay scale for gender equity</b><br><br>
                    Total number of employees based on pay scale: (male/female) <br>
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 1: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade1" data-other-value="<?php echo $total_grade1; ?>" value="<?php echo $total_grade1; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade1" 
                    data-other-value="<?php echo $male_grade1; ?>" value="<?php echo $male_grade1; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade1" data-other-value="<?php echo $female_grade1; ?>" value="<?php echo $female_grade1; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 2: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade2" data-other-value="<?php echo $total_grade2; ?>" value="<?php echo $total_grade2; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade2" 
                    data-other-value="<?php echo $male_grade2; ?>" value="<?php echo $male_grade2; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade2" data-other-value="<?php echo $female_grade2; ?>" value="<?php echo $female_grade2; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 3: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade3" data-other-value="<?php echo $total_grade3; ?>" value="<?php echo $total_grade3; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade3" 
                    data-other-value="<?php echo $male_grade3; ?>" value="<?php echo $male_grade3; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade3" data-other-value="<?php echo $female_grade3; ?>" value="<?php echo $female_grade3; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 4: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade4" data-other-value="<?php echo $total_grade4; ?>" value="<?php echo $total_grade4; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade4" 
                    data-other-value="<?php echo $male_grade4; ?>" value="<?php echo $male_grade4; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade4" data-other-value="<?php echo $female_grade4; ?>" value="<?php echo $female_grade4; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 5: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade5" data-other-value="<?php echo $total_grade5; ?>" value="<?php echo $total_grade5; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade5" 
                    data-other-value="<?php echo $male_grade5; ?>" value="<?php echo $male_grade5; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade5" data-other-value="<?php echo $female_grade5; ?>" value="<?php echo $female_grade5; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 6: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade6" data-other-value="<?php echo $total_grade6; ?>" value="<?php echo $total_grade6; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade6" 
                    data-other-value="<?php echo $male_grade6; ?>" value="<?php echo $male_grade6; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade6" data-other-value="<?php echo $female_grade6; ?>" value="<?php echo $female_grade6; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 7: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade7" data-other-value="<?php echo $total_grade7; ?>" value="<?php echo $total_grade7; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade7" 
                    data-other-value="<?php echo $male_grade7; ?>" value="<?php echo $male_grade7; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade7" data-other-value="<?php echo $female_grade7; ?>" value="<?php echo $female_grade7; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 8: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade8" data-other-value="<?php echo $total_grade8; ?>" value="<?php echo $total_grade8; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade8" 
                    data-other-value="<?php echo $male_grade8; ?>" value="<?php echo $male_grade8; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade8" data-other-value="<?php echo $female_grade8; ?>" value="<?php echo $female_grade8; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 9: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade9" data-other-value="<?php echo $total_grade9; ?>" value="<?php echo $total_grade9; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade9" 
                    data-other-value="<?php echo $male_grade9; ?>" value="<?php echo $male_grade9; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade9" data-other-value="<?php echo $female_grade9; ?>" value="<?php echo $female_grade9; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 10: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade10" data-other-value="<?php echo $total_grade10; ?>" value="<?php echo $total_grade10; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade10" 
                    data-other-value="<?php echo $male_grade10; ?>" value="<?php echo $male_grade10; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade10" data-other-value="<?php echo $female_grade10; ?>" value="<?php echo $female_grade10; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 11: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade11" data-other-value="<?php echo $total_grade11; ?>" value="<?php echo $total_grade11; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade11" 
                    data-other-value="<?php echo $male_grade11; ?>" value="<?php echo $male_grade11; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade11" data-other-value="<?php echo $female_grade11; ?>" value="<?php echo $female_grade11; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 12: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade12" data-other-value="<?php echo $total_grade12; ?>" value="<?php echo $total_grade12; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade12" 
                    data-other-value="<?php echo $male_grade12; ?>" value="<?php echo $male_grade12; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade12" data-other-value="<?php echo $female_grade12; ?>" value="<?php echo $female_grade12; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 13: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade13" data-other-value="<?php echo $total_grade13; ?>" value="<?php echo $total_grade13; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade13" 
                    data-other-value="<?php echo $male_grade13; ?>" value="<?php echo $male_grade13; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade13" data-other-value="<?php echo $female_grade13; ?>" value="<?php echo $female_grade13; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 14: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade14" data-other-value="<?php echo $total_grade14; ?>" value="<?php echo $total_grade14; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade14" 
                    data-other-value="<?php echo $male_grade14; ?>" value="<?php echo $male_grade14; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade14" data-other-value="<?php echo $female_grade14; ?>" value="<?php echo $female_grade14; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 15: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade15" data-other-value="<?php echo $total_grade15; ?>" value="<?php echo $total_grade15; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade15" 
                    data-other-value="<?php echo $male_grade15; ?>" value="<?php echo $male_grade15; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade15" data-other-value="<?php echo $female_grade15; ?>" value="<?php echo $female_grade15; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 16: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade16" data-other-value="<?php echo $total_grade16; ?>" value="<?php echo $total_grade16; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade16" 
                    data-other-value="<?php echo $male_grade16; ?>" value="<?php echo $male_grade16; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade16" data-other-value="<?php echo $female_grade16; ?>" value="<?php echo $female_grade16; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 17: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade17" data-other-value="<?php echo $total_grade17; ?>" value="<?php echo $total_grade17; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade17" 
                    data-other-value="<?php echo $male_grade17; ?>" value="<?php echo $male_grade17; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade17" data-other-value="<?php echo $female_grade17; ?>" value="<?php echo $female_grade17; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 18: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade18" data-other-value="<?php echo $total_grade18; ?>" value="<?php echo $total_grade18; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade18" 
                    data-other-value="<?php echo $male_grade18; ?>" value="<?php echo $male_grade18; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade18" data-other-value="<?php echo $female_grade18; ?>" value="<?php echo $female_grade18; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 19: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade19" data-other-value="<?php echo $total_grade19; ?>" value="<?php echo $total_grade19; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade19" 
                    data-other-value="<?php echo $male_grade19; ?>" value="<?php echo $male_grade19; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade19" data-other-value="<?php echo $female_grade19; ?>" value="<?php echo $female_grade19; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 20: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade20" data-other-value="<?php echo $total_grade20; ?>" value="<?php echo $total_grade20; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade20" 
                    data-other-value="<?php echo $male_grade20; ?>" value="<?php echo $male_grade20; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade20" data-other-value="<?php echo $female_grade20; ?>" value="<?php echo $female_grade20; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 21: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade21" data-other-value="<?php echo $total_grade21; ?>" value="<?php echo $total_grade21; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade21" 
                    data-other-value="<?php echo $male_grade21; ?>" value="<?php echo $male_grade21; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade21" data-other-value="<?php echo $female_grade21; ?>" value="<?php echo $female_grade21; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 22: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade22" data-other-value="<?php echo $total_grade22; ?>" value="<?php echo $total_grade22; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade22" 
                    data-other-value="<?php echo $male_grade22; ?>" value="<?php echo $male_grade22; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade22" data-other-value="<?php echo $female_grade22; ?>" value="<?php echo $female_grade22; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 23: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade23" data-other-value="<?php echo $total_grade23; ?>" value="<?php echo $total_grade23; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade23" 
                    data-other-value="<?php echo $male_grade23; ?>" value="<?php echo $male_grade23; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade23" data-other-value="<?php echo $female_grade23; ?>" value="<?php echo $female_grade23; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 24: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade24" data-other-value="<?php echo $total_grade24; ?>" value="<?php echo $total_grade24; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade24" 
                    data-other-value="<?php echo $male_grade24; ?>" value="<?php echo $male_grade24; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade24" data-other-value="<?php echo $female_grade24; ?>" value="<?php echo $female_grade24; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 25: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade25" data-other-value="<?php echo $total_grade25; ?>" value="<?php echo $total_grade25; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade25" 
                    data-other-value="<?php echo $male_grade25; ?>" value="<?php echo $male_grade25; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade25" data-other-value="<?php echo $female_grade25; ?>" value="<?php echo $female_grade25; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 26: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade26" data-other-value="<?php echo $total_grade26; ?>" value="<?php echo $total_grade26; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade26" 
                    data-other-value="<?php echo $male_grade26; ?>" value="<?php echo $male_grade26; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade26" data-other-value="<?php echo $female_grade26; ?>" value="<?php echo $female_grade26; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 27: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade27" data-other-value="<?php echo $total_grade27; ?>" value="<?php echo $total_grade27; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade27" 
                    data-other-value="<?php echo $male_grade27; ?>" value="<?php echo $male_grade27; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade27" data-other-value="<?php echo $female_grade27; ?>" value="<?php echo $female_grade27; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 28: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade28" data-other-value="<?php echo $total_grade28; ?>" value="<?php echo $total_grade28; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade28" 
                    data-other-value="<?php echo $male_grade28; ?>" value="<?php echo $male_grade28; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade28" data-other-value="<?php echo $female_grade28; ?>" value="<?php echo $female_grade28; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 29: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade29" data-other-value="<?php echo $total_grade29; ?>" value="<?php echo $total_grade29; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade29" 
                    data-other-value="<?php echo $male_grade29; ?>" value="<?php echo $male_grade29; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade29" data-other-value="<?php echo $female_grade29; ?>" value="<?php echo $female_grade29; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 30: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade30" data-other-value="<?php echo $total_grade30; ?>" value="<?php echo $total_grade30; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade30" 
                    data-other-value="<?php echo $male_grade30; ?>" value="<?php echo $male_grade30; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade30" data-other-value="<?php echo $female_grade30; ?>" value="<?php echo $female_grade30; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 31: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade31" data-other-value="<?php echo $total_grade31; ?>" value="<?php echo $total_grade31; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade31" 
                    data-other-value="<?php echo $male_grade31; ?>" value="<?php echo $male_grade31; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade31" data-other-value="<?php echo $female_grade31; ?>" value="<?php echo $female_grade31; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 32: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade32" data-other-value="<?php echo $total_grade32; ?>" value="<?php echo $total_grade32; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade32" 
                    data-other-value="<?php echo $male_grade32; ?>" value="<?php echo $male_grade32; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade32" data-other-value="<?php echo $female_grade32; ?>" value="<?php echo $female_grade32; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br>
                    
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Salary Grade 33: <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" 
                    data-field="total_grade33" data-other-value="<?php echo $total_grade33; ?>" value="<?php echo $total_grade33; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" readonly style="background-color: #f5f5f5;" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>>
                    (male <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="male_grade33" 
                    data-other-value="<?php echo $male_grade33; ?>" value="<?php echo $male_grade33; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> / female <input type="number" class="editable-field sdg8-text" data-table="tb_track_pay_gender" data-other-table="" data-field="female_grade33" data-other-value="<?php echo $female_grade33; ?>" value="<?php echo $female_grade33; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>> )</div><br><br>
                    


                    <b>8.2.9 Employment practice appeal process</b><br><br>
                    Total number of employment practice appeal process:<input type="number" class="editable-field sdg8-text" data-table="tb_appeal" 
                    data-other-table="" data-field="total_emp_appeal" data-other-value="<?php echo $total_emp_appeal; ?>" value="<?php echo $total_emp_appeal; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br><br>
                    
                    Total number of PPAs implemented in accordance to the policy:<span class="sdg8-text"><?php echo $total_ppa5; ?></span><br><br>
                    
                    
                    <?php
                        // Check if the research array has data
                        if (!empty($sdg8_ppa5_details)) {
                            foreach ($sdg8_ppa5_details as $sdg8_ppa5): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_appeal_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg8_ppa5['title']; ?>" value="<?php echo $sdg8_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa5['id'])): ?>data-row-id="<?php echo $sdg8_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Short Description of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_appeal_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg8_ppa5['description']; ?>" value="<?php echo $sdg8_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa5['id'])): ?>data-row-id="<?php echo $sdg8_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Total Cost: <input type="text" class="editable-field sdg8-text" data-table="tb_appeal_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg8_ppa5['cost']; ?>" value="<?php echo $sdg8_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php if (!empty($sdg8_ppa5['id'])): ?>data-row-id="<?php echo $sdg8_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Fund Source: <span class="sdg8-text"><?php echo $sdg8_ppa5['fund']; ?></span><br><br>
                        <?php endforeach;
                        } else {
                            echo "<em>No ppa data found.</em><br><br>";
                        }
                    ?>
                    

                </td>
                <td><span class="sdg8-text"><?php echo $second_points; ?></span></td>
            </tr>

            <tr>
                <td>8.3</td>
                <td>Expenditure per employee</td>
                <td><b>8.3.1 Employee population</b><br><br>
                    Total number of employees: <span class="sdg8-text"><?php echo $total_employee; ?></span>
                    (male <span class="sdg8-text"><?php echo $male_employee; ?></span> / female <span class="sdg8-text"><?php echo $female_employee; ?></span> )<br>
                    Total number of teaching staff: <span class="sdg8-text"><?php echo $total_teach_staffs; ?></span> (male <span class="sdg8-text"><?php echo $male_teach_staffs; ?></span> / female <span class="sdg8-text"><?php echo $female_teach_staffs; ?></span>)<br>
                    Total number of non-teaching staff: <span class="sdg8-text"><?php echo $total_non_teach_staffs; ?></span> (male <span class="sdg8-text"><?php echo $male_non_teach_staffs; ?></span> / female <span class="sdg8-text"><?php echo $female_non_teach_staffs; ?></span>)<br><br>

                    <b>8.3.2 Campus expenditure</b><br><br>
                    Approved campus total budget: <input type="number" class="editable-field sdg8-text" data-table="tb_campus_expenditure" data-other-table="" 
                    data-field="approved_budget" data-other-value="<?php echo $approved_budget; ?>" value="<?php echo $approved_budget; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>

                    Total campus expenditure: <input type="number" class="editable-field sdg8-text" data-table="tb_campus_expenditure" data-other-table="" 
                    data-field="total_expenditure" data-other-value="<?php echo $total_expenditure; ?>" value="<?php echo $total_expenditure; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br><br>

                    Breakdown: <br>
                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Personnel services: <input type="number" class="editable-field sdg8-text" data-table="tb_campus_expenditure" data-other-table=""  data-field="personnel_services" data-other-value="<?php echo $personnel_services; ?>" value="<?php echo $personnel_services; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>></div><br>

                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;MOOE: <input type="number" class="editable-field sdg8-text" data-table="tb_campus_expenditure" data-other-table=""  
                    data-field="mooe" data-other-value="<?php echo $mooe; ?>" value="<?php echo $mooe; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>></div><br>

                    <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Capital expenditure: <input type="number" class="editable-field sdg8-text" data-table="tb_campus_expenditure" data-other-table="" data-field="capital_expenditure" data-other-value="<?php echo $capital_expenditure; ?>" value="<?php echo $capital_expenditure; ?>"
                    data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>></div><br><br>

                    <b>8.3.3 Campus expenditure per employee</b><br><br>
                    Campus expenditure per capita (month): <input type="number" class="editable-field sdg8-text" data-table="tb_campus_expenditure_employee" 
                    data-other-table="" data-field="campus_expenditure_monthly" data-other-value="<?php echo $campus_expenditure_monthly; ?>" value="<?php echo $campus_expenditure_monthly; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                    
                    Campus expenditure per capita (annum): <input type="number" class="editable-field sdg8-text" data-table="tb_campus_expenditure_employee" 
                    data-other-table="" data-field="campus_expenditure_annually" data-other-value="<?php echo $campus_expenditure_annually; ?>" value="<?php echo $campus_expenditure_annually; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="8" <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br><br>
                </td>
                <td></td>
            </tr>

            <tr>
                <td>8.4</td>
                <td>Proportion of students
                    taking work placements</td>
                <td><b>8.4.1 Proportion of OJT students </b><br><br>
                    Total number of OJTs working inside the campus: <span class="sdg8-text"><?php echo $ojts_inside_campus; ?></span> 
                    (male <span class="sdg8-text"><?php echo $male_ojts_inside_campus; ?></span> / female <span class="sdg8-text"><?php echo $female_ojts_inside_campus; ?></span> )<br><br>
                    Total number of OJTs working in outside organizations: <span class="sdg8-text"><?php echo $ojts_outside_orgs; ?></span>
                    (male <span class="sdg8-text"><?php echo $male_ojts_outside_orgs; ?></span> / female <span class="sdg8-text"><?php echo $female_ojts_outside_orgs; ?></span> )<br><br>
                    Total number of OJTs working in both inside and outside organizations: <span class="sdg8-text"><?php echo $ojts_both_orgs; ?></span>
                    (male <span class="sdg8-text"><?php echo $male_ojts_both_orgs; ?></span> / female <span class="sdg8-text"><?php echo $female_ojts_both_orgs; ?></span>)<br><br>
                    <span class="sdg8-text"><?php echo $percentage_with_work_placements; ?></span>% of the total student population of the campus has workplacements for over a month. 
                </td>
                <td></td>
            </tr>

            <tr>
                <td>8.5</td>
                <td>Proportion of employees on secure contracts</td>
                <td><b>8.5.1 Proportion of employees with secure contracts</b><br><br>
                    Total number of permanent employees: <span class="sdg8-text"><?php echo $total_permanent_emp; ?></span> 
                    (male <span class="sdg8-text"><?php echo $male_permanent_emp; ?></span> / female <span class="sdg8-text"><?php echo $female_permanent_emp; ?></span> )<br>
                    Total number of temporary employees: <span class="sdg8-text"><?php echo $total_temporary_emp; ?></span> (male <span class="sdg8-text"><?php echo $male_temporary_emp; ?></span> / female <span class="sdg8-text"><?php echo $female_temporary_emp; ?></span> )<br>
                    Total number of casual employees: <span class="sdg8-text"><?php echo $total_casual_emp; ?></span> (male <span class="sdg8-text"><?php echo $male_casual_emp; ?></span> / female <span class="sdg8-text"><?php echo $female_casual_emp; ?></span> )<br>
                    Total number of job order employees: <span class="sdg8-text"><?php echo $total_job_order_emp; ?></span> (male <span class="sdg8-text"><?php echo $male_job_order_emp; ?></span> / female <span class="sdg8-text"><?php echo $female_job_order_emp; ?></span> ) <br>
                    Total number of contract of service employees: <span class="sdg8-text"><?php echo $total_contract_service_emp; ?></span> (male <span class="sdg8-text"><?php echo $male_contract_service_emp; ?></span> / female <span class="sdg8-text"><?php echo $female_contract_service_emp; ?></span> ) <br><br>

                    Total number of non-permanent employees with over 2 years of
                    service: <span class="sdg8-text"><?php echo $total_non_perm; ?></span> (male <span class="sdg8-text"><?php echo $male_non_perm; ?></span> / female <span class="sdg8-text"><?php echo $female_non_perm; ?></span>) <br><br>
                    <span class="sdg8-text"><?php echo $percent_non_perm; ?></span>% of the total non-permanent employee population has over 2
                    years of service.<br><br>
                    Total number of teaching staff with over 2 years of service: <span class="sdg8-text"><?php echo $total_teach_staff; ?></span>
                    (male <span class="sdg8-text"><?php echo $male_teach_staff; ?></span> / female <span class="sdg8-text"><?php echo $female_teach_staff; ?></span>) <br><br>
                    <span class="sdg8-text"><?php echo $percent_teach_staff; ?></span>% of the total non-permanent teaching staff population has over 2
                    years of service. <br><br>
                    Total number of non-teaching staff with over 2 years of service: <span class="sdg8-text"><?php echo $total_non_teach; ?></span>
                    (male <span class="sdg8-text"><?php echo $male_non_teach; ?></span> / female <span class="sdg8-text"><?php echo $female_non_teach; ?></span>) <br><br>
                    <span class="sdg8-text"><?php echo $percent_non_teach; ?></span>% of the total non-permanent non-teaching staff population has
                    over 2 years of service. <br><br>
                </td>
                <td></td>
            </tr>

            <tr>
                <td>8.6</td>
                <td> Community employment</td>
                <td><b>8.6.1 Community employment</b><br><br>
                    Total number of extension PPAs related to community employment: <span class="sdg8-text"><?php echo $total_ppa6;?></span><br><br>
                    
                    <?php
                        // Check if the research array has data
                        if (!empty($sdg8_ppa6_details)) {
                            foreach ($sdg8_ppa6_details as $sdg8_ppa6): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg8_ppa6['title']; ?>" value="<?php echo $sdg8_ppa6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8.6.1" <?php if (!empty($sdg8_ppa6['id'])): ?>data-row-id="<?php echo $sdg8_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Short Description of the PPA: <input type="text" class="editable-field sdg8-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg8_ppa6['short_description']; ?>" value="<?php echo $sdg8_ppa6['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8.6.1" <?php if (!empty($sdg8_ppa6['id'])): ?>data-row-id="<?php echo $sdg8_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                        
                        Total Cost: <input type="text" class="editable-field sdg8-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg8_ppa6['cost']; ?>" value="<?php echo $sdg8_ppa6['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="8.6.1" <?php if (!empty($sdg8_ppa6['id'])): ?>data-row-id="<?php echo $sdg8_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG8ReportLockedAttributes($isSDG8ReportLocked); ?>><br>
                                
                        Fund Source: <span class="sdg8-text"><?php echo $sdg8_ppa6['fund']; ?></span><br><br>
                        <?php endforeach;
                        } else {
                            echo "<em>No ppa data found.</em><br><br>";
                        }
                    ?>
                    
                </td>
                <td><span class="sdg8-text"><?php echo $last_points; ?></span></td>
            </tr>
        </tbody>
    </table>

    </div>

    <button type="button" onclick="downloadPDF()" class="sdg8-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg8-back-btn"><i class="fas fa-arrow-left"></i></button>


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
            const subHeaderText = "SDG 8 Decent Work and Economic Growth";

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

            const spans = clonedTable.querySelectorAll('span.sdg8-text');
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
                    .replace(/(\d+)\.\s/g, '<div style="padding-left: 20px">$1. '); // Handle numbered lists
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

                        // "SDG 8 Decent Work and Economic Growth" with pink background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(216, 27, 96); // SDG 8 pink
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
            doc.save(`SDG 8 Report (FY ${year}).pdf`);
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
                inp.disabled = isGroup || <?php echo $isSDG8ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Save-on-edit for SDG8 inline fields
    document.addEventListener('change', async function(e) {
        const input = e.target;
        if (!input || !input.classList || !input.classList.contains('editable-field')) return;
        if (input.disabled) return;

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
    </script>

    <script>
        <?php if ($isSDG8ReportLocked): ?>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                Swal.fire({
                    title: '🔒 SDG8 Report Locked',
                    text: 'This report data is locked for the selected year and cannot be edited. The data is read-only when filtered by year.',
                    icon: 'info',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#D81B60',
                    background: '#fff'
                });
            }, 500);
        });
        <?php endif; ?>

        // Auto-calculate totals for pay scale gender equity fields
        document.addEventListener('change', function(e) {
            const input = e.target;
            if (!input || !input.classList || !input.classList.contains('editable-field')) return;
            
            // Check if this is a male or female grade field
            const fieldMatch = input.dataset.field && input.dataset.field.match(/^(male|female)_grade(\d+)$/);
            if (fieldMatch) {
                const [, gender, gradeNum] = fieldMatch;
                const otherGender = gender === 'male' ? 'female' : 'male';
                
                // Find the corresponding male and female inputs for this grade
                const maleInput = document.querySelector(`input[data-field="male_grade${gradeNum}"]`);
                const femaleInput = document.querySelector(`input[data-field="female_grade${gradeNum}"]`);
                const totalInput = document.querySelector(`input[data-field="total_grade${gradeNum}"]`);
                
                if (maleInput && femaleInput && totalInput) {
                    const maleValue = parseInt(maleInput.value) || 0;
                    const femaleValue = parseInt(femaleInput.value) || 0;
                    const total = maleValue + femaleValue;
                    
                    // Update the total field
                    totalInput.value = total;
                    
                    // Also update the data-other-value for consistency
                    totalInput.dataset.otherValue = total;
                    
                    // Trigger change event on total field to save it
                    const changeEvent = new Event('change', { bubbles: true });
                    totalInput.dispatchEvent(changeEvent);
                }
            }
        });
    </script>

</body>

</html>

