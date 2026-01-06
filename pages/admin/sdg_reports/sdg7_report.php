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

// Check if SDG7 report should be locked
$isSDG7ReportLocked = isSDG7ReportLocked($campus, $selectedYear, $conn);

// Define main campuses and sub-campuses (dynamic campus filter logic)
$main_campuses = getMainCampuses();
$current_main = $_SESSION['campus'];

// Define campus arrays for optgroups
$pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
$alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];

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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g7.png" type="image/x-icon">
    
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
            border: 2px solid #FFEB3B;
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
            border-color: #FFEB3B;
        }

        .filter-container select:focus {
            border-color: #FFEB3B;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .campus-filter {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-button {
            background-color: #FFEB3B;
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
            background-color: #FFEB3B;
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
            color: #FFEB3B;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #FFEB3B;
        }

        .editable-field:hover {
            background-color: #FFEB3B;
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        /* Prevent hover effects on disabled/readonly fields */
        [disabled]:hover,
        [readonly]:hover {
            background-color: transparent !important;
            color: inherit !important;
            cursor: not-allowed !important;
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
    </style>
</head>
<?php include('sdg7_report_backend.php'); ?>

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
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select name="campus" id="campusFilter" onchange="filterData()">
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
                        <option value="PABLO_BORBON_CAMPUSES" <?php if($campus == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                        <?php foreach ($pablo_borbon_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($campus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($current_main === 'ALANGILAN'): ?>
                        <option value="ALANGILAN_CAMPUSES" <?php if($campus == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach ($alangilan_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if($campus == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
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
    
    <div id="report-content" <?php echo $isSDG7ReportLocked ? 'class="sdg7-report-locked"' : ''; ?>>
        <h1 style="background-color: #FFEB3B; color: white;">SDG 7 Affordable and Clean Energy</h1>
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
                    <td>7.1</td>
                    <td>Research on clean energy</td>
                    <td><b>7.1.1 Research on clean energy</b><br><br>
                        Total number of research on clean energy: <span
                            class="sdg7-text"><?php echo $total_research_on_energy; ?></span><br><br>
                        
                        <?php
                    // Check if the research array has data
                    if (!empty($sdg7_research)) {
                        foreach ($sdg7_research as $research_sdg7): ?>
                            Title of research: <input type="text" class="editable-field sdg7-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg7['title']; ?>" value="<?php echo $research_sdg7['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $research_sdg7['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                                
                            Author: <input type="text" class="editable-field sdg7-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-other-value="<?php echo $research_sdg7['author']; ?>" value="<?php echo $research_sdg7['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $research_sdg7['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                            
                            Year of publication: <input type="number" class="editable-field sdg7-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg7['year']; ?>" value="<?php echo $research_sdg7['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $research_sdg7['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                            
                            Total number of citations: <input type="number" class="editable-field sdg7-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg7['citations']; ?>" value="<?php echo $research_sdg7['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $research_sdg7['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em><br><br>";
                    }
                    ?>
                    </td>
                    <td><span class="sdg7-text"><?php echo $first_points; ?></span></td>
                </tr>

                <tr>
                    <td>7.2</td>
                    <td>Campus measures towards
                        affordable and clean energy</td>
                    <td><b> 7.2.1 Energy-efficient renovation and building </b><br><br>
                        Total number of energy efficient policy:<input type="number" class="editable-field sdg7-text" data-table="tb_emp_renovation" data-field="total_renovation" data-other-value="<?php echo $total_renovation; ?>" value="<?php echo $total_renovation; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>
                        Total number of PPAs implemented in accordance to the policy: <span
                            class="sdg7-text"><?php echo $total_sdg7_ppa1; ?></span><br><br>

                         <?php
                    // Check if the research array has data
                    if (!empty($sdg7_ppa1_details)) {
                        foreach ($sdg7_ppa1_details as $sdg7_ppa1): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_emp_renovation_content"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg7_ppa1['ppa_title']; ?>" value="<?php echo $sdg7_ppa1['ppa_title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_ppa1['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_emp_renovation_content"
                                data-other-table="" data-field="short_decsription" data-other-value="<?php echo $sdg7_ppa1['description']; ?>" value="<?php echo $sdg7_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_ppa1['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_emp_renovation_content"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_ppa1['cost']; ?>" value="<?php echo $sdg7_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_ppa1['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                        <br>
                    Fund Source: <span class="sdg7-text"><?php echo $sdg7_ppa1['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> <br>

                        <b>7.2.2 Upgrade buildings to higher energy efficiency
                        </b><br><br>
                        Total number of plans to upgrade buildings to higher energy
                        efficiency:<input type="number" class="editable-field sdg7-text" data-table="tb_efficiency_upgrade" data-field="total_plan" data-other-value="<?php echo $total_sdg7_plan; ?>" value="<?php echo $total_sdg7_plan; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>
                        Total number of PPAs implemented in accordance to the plan: <span
                            class="sdg7-text"><?php echo $total_sdg7_ppa2; ?></span><br><br>

                       <?php
                        // Check if the research array has data
                        if (!empty($sdg7_ppa2_details)) {
                            foreach ($sdg7_ppa2_details as $sdg7_ppa2): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_efficiency_upgrade_content"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg7_ppa2['ppa_title']; ?>" value="<?php echo $sdg7_ppa2['ppa_title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_ppa2['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_efficiency_upgrade_content"
                                data-other-table="" data-field="short_decsription" data-other-value="<?php echo $sdg7_ppa2['description']; ?>" value="<?php echo $sdg7_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_ppa2['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_efficiency_upgrade_content"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_ppa2['cost']; ?>" value="<?php echo $sdg7_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_ppa2['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg7-text"><?php echo $sdg7_ppa2['fund']; ?></span><br><br>
                        <?php endforeach;
                        } else {
                            echo "<em>No ppa data found.</em><br><br>";
                        }
                        ?> <br>

                        <b>7.2.3 Carbon reduction and emission process</b><br><br>
                        Total number of PPAs targeted to reduce carbon dioxide
                        emissions: <span class="sdg7-text"><?php echo $total_ppas_reduce_co2_emissions; ?></span><br><br>
                        
                           <?php 
                             // Check if the research array has data
                            if (!empty($sdg7_ppa3_details)) {
                                foreach ($sdg7_ppa3_details as $sdg7_ppa3): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg7_ppa3['title']; ?>" value="<?php echo $sdg7_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7.2.3" data-row-id="<?php echo $sdg7_ppa3['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg7_ppa3['description']; ?>" value="<?php echo $sdg7_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7.2.3" data-row-id="<?php echo $sdg7_ppa3['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_ppa3['cost']; ?>" value="<?php echo $sdg7_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7.2.3" data-row-id="<?php echo $sdg7_ppa3['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg7-text"><?php echo $sdg7_ppa3['fund']; ?></span><br><br>
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?> <br>

                        <b>7.2.4 Plan to reduce energy consumption</b><br><br>
                        Total energy consumption last year:<input type="number" class="editable-field sdg7-text" data-table="tb_plan_reduce_energy" data-field="last_year_consumption" data-other-value="<?php echo $last_year_consumption; ?>" value="<?php echo $last_year_consumption; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>(kWh)<br>
                        Total energy consumption of the current year:<input type="number" class="editable-field sdg7-text" data-table="tb_plan_reduce_energy" data-field="current_year_consumption" data-other-value="<?php echo $current_year_consumption; ?>" value="<?php echo $current_year_consumption; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>(kWh)<br>

                        The energy consumption of the current year is<input type="number" class="editable-field sdg7-text" data-table="tb_plan_reduce_energy" data-field="percentage_change" data-other-value="<?php echo $percentage_change; ?>" value="<?php echo $percentage_change; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>
                        Target energy consumption reduction in the following year:<input type="number" class="editable-field sdg7-text" data-table="tb_plan_reduce_energy" data-field="target_reduction" data-other-value="<?php echo $target_reduction; ?>" value="<?php echo $target_reduction; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>

                        <b>7.2.5 Energy wasted identification</b><br><br>
                        Undergo energy reviews to identify areas where energy waste is
                        highest? <span class="sdg7-text"><?php echo $energy_audit; ?></span><br><br>

                        <b>7.2.6 Divestment Policy</b><br><br>
                        Total number of divestment policies:<input type="number" class="editable-field sdg7-text" data-table="tb_divestment" data-field="total_policy" data-other-value="<?php echo $total_policy; ?>" value="<?php echo $total_policy; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg7-text"><?php echo $total_ppa_policy; ?></span><br><br>
                        
                           <?php 
                             // Check if the research array has data
                            if (!empty($sdg7_ppa4_details)) {
                                foreach ($sdg7_ppa4_details as $sdg7_pp4): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_divestment_content"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg7_pp4['title']; ?>" value="<?php echo $sdg7_pp4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp4['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_divestment_content"
                                data-other-table="" data-field="short_decsription" data-other-value="<?php echo $sdg7_pp4['description']; ?>" value="<?php echo $sdg7_pp4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp4['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_divestment_content"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_pp4['cost']; ?>" value="<?php echo $sdg7_pp4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp4['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg7-text"><?php echo $sdg7_pp4['fund']; ?></span><br>
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?> <br>

                    </td>
                    <td><span class="sdg7-text"><?php echo $second_points; ?></span></td>
                </tr>

                <tr>
                    <td>7.3</td>
                    <td>Energy use density</td>
                    <td><b>7.3.1 Total energy used</b><br><br>
                        Monthly average usage of energy in the campus:<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="energy_ay_mth" data-other-value="<?php echo $energy_ay_mth; ?>" value="<?php echo $energy_ay_mth; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>(kWh)<br>
                        Total energy used in the campus: (monthly)<br>
                        1. January<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_jan" data-other-value="<?php echo $en_jan; ?>" value="<?php echo $en_jan; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        2. February<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_feb" data-other-value="<?php echo $en_feb; ?>" value="<?php echo $en_feb; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        3. March<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_mar" data-other-value="<?php echo $en_mar; ?>" value="<?php echo $en_mar; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        4. April<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_apr" data-other-value="<?php echo $en_apr; ?>" value="<?php echo $en_apr; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        5. May<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_may" data-other-value="<?php echo $en_may; ?>" value="<?php echo $en_may; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        6. June<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_jun" data-other-value="<?php echo $en_jun; ?>" value="<?php echo $en_jun; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        7. July<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_jul" data-other-value="<?php echo $en_jul; ?>" value="<?php echo $en_jul; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        8. August<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_aug" data-other-value="<?php echo $en_aug; ?>" value="<?php echo $en_aug; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        9. September<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_sep" data-other-value="<?php echo $en_sep; ?>" value="<?php echo $en_sep; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        10. October<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_oct" data-other-value="<?php echo $en_oct; ?>" value="<?php echo $en_oct; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        11. November<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_nov" data-other-value="<?php echo $en_nov; ?>" value="<?php echo $en_nov; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        12. December<input type="number" class="editable-field sdg7-text" data-table="tb_energy_used" data-field="en_dec" data-other-value="<?php echo $en_dec; ?>" value="<?php echo $en_dec; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>
                        
                        <b>Monthly Energy Consumption Average:</b><br>
                        Monthly average: <span class="sdg7-text"><?php echo number_format($energy_ay_mth, 2); ?> kWh</span><br><br>

                        <b>7.3.2 Energy from non-renewable sources</b><br><br>
                        <b>7.3.2.1 (Electricity Consumption)</b><br>
                        Monthly average electricity consumption:<input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="monthly_average_electricity" data-other-value="<?php echo $monthly_average_electricity; ?>" value="<?php echo $monthly_average_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>(in kWh)<br>
                        Electricity consumption in kWh (monthly) <br>
                        1. January <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="january_electricity" data-other-value="<?php echo $january_electricity; ?>" value="<?php echo $january_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        2. February <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="february_electricity" data-other-value="<?php echo $february_electricity; ?>" value="<?php echo $february_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        3. March <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="march_electricity" data-other-value="<?php echo $march_electricity; ?>" value="<?php echo $march_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        4. April <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="april_electricity" data-other-value="<?php echo $april_electricity; ?>" value="<?php echo $april_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        5. May <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="may_electricity" data-other-value="<?php echo $may_electricity; ?>" value="<?php echo $may_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        6. June <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="june_electricity" data-other-value="<?php echo $june_electricity; ?>" value="<?php echo $june_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        7. July <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="july_electricity" data-other-value="<?php echo $july_electricity; ?>" value="<?php echo $july_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        8. August <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="august_electricity" data-other-value="<?php echo $august_electricity; ?>" value="<?php echo $august_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        9. September <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="september_electricity" data-other-value="<?php echo $september_electricity; ?>" value="<?php echo $september_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        10. October <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="october_electricity" data-other-value="<?php echo $october_electricity; ?>" value="<?php echo $october_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        11. November <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="november_electricity" data-other-value="<?php echo $november_electricity; ?>" value="<?php echo $november_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>

                        12. December <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="december_electricity" data-other-value="<?php echo $december_electricity; ?>" value="<?php echo $december_electricity; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>


                        <input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="electricity_percentage" data-other-value="<?php echo $electricity_percentage; ?>" value="<?php echo $electricity_percentage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>% of the campus total energy consumption was electricity
                        consumption as billed by the electric company provider.<br><br>
                        Campus population:<input type="number" class="editable-field sdg7-text" data-table="tb_water_consumption_tracking" data-field="campus_population" data-other-value="<?php echo $campus_population; ?>" value="<?php echo $campus_population; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        The sum of the number of students and number of employees in the
                        campus.<br>

                        <b>Electricity consumption per capita</b>
                        This calculates the electricity consumption per person.<br><br>
                        Electricity consumption per capita (month):<input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="electricity_consumption_per_capita_month" data-other-value="<?php echo $electricity_consumption_per_capita_month; ?>" value="<?php echo $electricity_consumption_per_capita_month; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        Electricity consumption per capita (annum):<input type="number" class="editable-field sdg7-text" data-table="tb_electricity_consumption" data-field="electricity_consumption_per_capita_annum" data-other-value="<?php echo $electricity_consumption_per_capita_annum; ?>" value="<?php echo $electricity_consumption_per_capita_annum; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>

                        <b>7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption)</b><br><br>
                        Total number of campus-owned vehicle:<input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle_count" data-field="total_vehicles" data-other-value="<?php echo $total_vehicles ?>" value="<?php echo $total_vehicles; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        Total number of approved and served vehicle requests (per vehicle,
                        per month) <br>
                        1. January 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="january" data-other-value="<?php echo $january; ?>" value="<?php echo $january; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        2. February 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="february" data-other-value="<?php echo $february; ?>" value="<?php echo $february; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        3. March 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="march" data-other-value="<?php echo $march; ?>" value="<?php echo $march; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        4. April 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="april" data-other-value="<?php echo $april; ?>" value="<?php echo $april; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        5. May 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="may" data-other-value="<?php echo $may; ?>" value="<?php echo $may; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        6. June 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="june" data-other-value="<?php echo $june; ?>" value="<?php echo $june; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        7. July 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="july" data-other-value="<?php echo $july; ?>" value="<?php echo $july; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        8. August 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="august" data-other-value="<?php echo $august; ?>" value="<?php echo $august; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        9. September 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="september" data-other-value="<?php echo $september; ?>" value="<?php echo $september; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        10. October 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="october" data-other-value="<?php echo $october; ?>" value="<?php echo $october; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        11. November 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="november" data-other-value="<?php echo $november; ?>" value="<?php echo $november; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        12. December 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_campus_owned_vehicle" data-field="december" data-other-value="<?php echo $december; ?>" value="<?php echo $december; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>

                        Fuel consumption of campus-owned vehicles (per vehicle, per month) <br>
                        1. January 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="january" data-other-value="<?php echo $jan_fuel; ?>" value="<?php echo $jan_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        2. February 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="february" data-other-value="<?php echo $feb_fuel; ?>" value="<?php echo $feb_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        3. March 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="march" data-other-value="<?php echo $mar_fuel; ?>" value="<?php echo $mar_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        4. April 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="april" data-other-value="<?php echo $apr_fuel; ?>" value="<?php echo $apr_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        5. May 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="may" data-other-value="<?php echo $may_fuel; ?>" value="<?php echo $may_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        6. June 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="june" data-other-value="<?php echo $jun_fuel; ?>" value="<?php echo $jun_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        7. July 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="july" data-other-value="<?php echo $jul_fuel; ?>" value="<?php echo $jul_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        8. August 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="august" data-other-value="<?php echo $aug_fuel; ?>" value="<?php echo $aug_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        9. September 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="september" data-other-value="<?php echo $sep_fuel; ?>" value="<?php echo $sep_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        10. October 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="october" data-other-value="<?php echo $oct_fuel; ?>" value="<?php echo $oct_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        11. November 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="november" data-other-value="<?php echo $nov_fuel; ?>" value="<?php echo $nov_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        12. December 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="december" data-other-value="<?php echo $dec_fuel; ?>" value="<?php echo $dec_fuel; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>


                        <input type="number" class="editable-field sdg7-text" data-table="tb_fuel_consumption" data-field="percentage" data-other-value="<?php echo $fuel_percent; ?>" value="<?php echo $fuel_percent; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>% of the campus total energy consumption was used as fuel for
                        campus-owned vehicles.<br><br>
                        Total number of private vehicles entering in the campus (per month)<br>
                        1. January 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="january" data-other-value="<?php echo $jan_private; ?>" value="<?php echo $jan_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        2. February 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="february" data-other-value="<?php echo $feb_private; ?>" value="<?php echo $feb_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        3. March 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="march" data-other-value="<?php echo $mar_private; ?>" value="<?php echo $mar_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        4. April 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="april" data-other-value="<?php echo $apr_private; ?>" value="<?php echo $apr_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        5. May 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="may" data-other-value="<?php echo $may_private; ?>" value="<?php echo $may_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        6. June 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="june" data-other-value="<?php echo $jun_private; ?>" value="<?php echo $jun_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        7. July 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="july" data-other-value="<?php echo $jul_private; ?>" value="<?php echo $jul_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        8. August 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="august" data-other-value="<?php echo $aug_private; ?>" value="<?php echo $aug_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        9. September 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="september" data-other-value="<?php echo $sep_private; ?>" value="<?php echo $sep_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        10. October 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="october" data-other-value="<?php echo $oct_private; ?>" value="<?php echo $oct_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        11. November 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="november" data-other-value="<?php echo $nov_private; ?>" value="<?php echo $nov_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        12. December 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_private_vehicles" data-field="december" data-other-value="<?php echo $dec_private; ?>" value="<?php echo $dec_private; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>


                        <b>7.3.3 Energy from renewable sources</b><br><br>
                        Monthly average generation of solar energy in the campus:<input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="ave_solar_energy" data-other-value="<?php echo $ave_solar_energy; ?>" value="<?php echo $ave_solar_energy; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>(kWh)<br>
                        Total solar electricity generated: (monthly)<br>
                        1. January 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="january_solar_generation" data-other-value="<?php echo $jan_solar_gen; ?>" value="<?php echo $jan_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        2. February 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="february_solar_generation" data-other-value="<?php echo $feb_solar_gen; ?>" value="<?php echo $feb_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        3. March 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="march_solar_generation" data-other-value="<?php echo $mar_solar_gen; ?>" value="<?php echo $mar_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        4. April 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="april_solar_generation" data-other-value="<?php echo $apr_solar_gen; ?>" value="<?php echo $apr_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        5. May 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="may_solar_generation" data-other-value="<?php echo $may_solar_gen; ?>" value="<?php echo $may_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        6. June 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="june_solar_generation" data-other-value="<?php echo $jun_solar_gen; ?>" value="<?php echo $jun_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        7. July 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="july_solar_generation" data-other-value="<?php echo $jul_solar_gen; ?>" value="<?php echo $jul_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        8. August 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="august_solar_generation" data-other-value="<?php echo $aug_solar_gen; ?>" value="<?php echo $aug_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        9. September 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="september_solar_generation" data-other-value="<?php echo $sep_solar_gen; ?>" value="<?php echo $sep_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        10. October 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="october_solar_generation" data-other-value="<?php echo $oct_solar_gen; ?>" value="<?php echo $oct_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        11. November 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="november_solar_generation" data-other-value="<?php echo $nov_solar_gen; ?>" value="<?php echo $nov_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        12. December 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="december_solar_generation" data-other-value="<?php echo $dec_solar_gen; ?>" value="<?php echo $dec_solar_gen; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>


                        Monthly average usage of solar energy:<input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="monthly_avg_solar_usage" data-other-value="<?php echo $monthly_avg_solar_usage; ?>" value="<?php echo $monthly_avg_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>(kWh)<br>
                        Total solar electricity used: (monthly)<br>
                        1. January 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="january_solar_usage" data-other-value="<?php echo $jan_solar_usage; ?>" value="<?php echo $jan_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        2. February 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="february_solar_usage" data-other-value="<?php echo $feb_solar_usage; ?>" value="<?php echo $feb_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        3. March 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="march_solar_usage" data-other-value="<?php echo $mar_solar_usage; ?>" value="<?php echo $mar_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        4. April 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="april_solar_usage" data-other-value="<?php echo $apr_solar_usage; ?>" value="<?php echo $apr_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        5. May 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="may_solar_usage" data-other-value="<?php echo $may_solar_usage; ?>" value="<?php echo $may_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        6. June 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="june_solar_usage" data-other-value="<?php echo $jun_solar_usage; ?>" value="<?php echo $jun_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        7. July 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="july_solar_usage" data-other-value="<?php echo $jul_solar_usage; ?>" value="<?php echo $jul_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        8. August 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="august_solar_usage" data-other-value="<?php echo $aug_solar_usage; ?>" value="<?php echo $aug_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        9. September 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="september_solar_usage" data-other-value="<?php echo $sep_solar_usage; ?>" value="<?php echo $sep_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        10. October 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="october_solar_usage" data-other-value="<?php echo $oct_solar_usage; ?>" value="<?php echo $oct_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        11. November 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="november_solar_usage" data-other-value="<?php echo $nov_solar_usage; ?>" value="<?php echo $nov_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br>
                        
                        12. December 
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="december_solar_usage" data-other-value="<?php echo $dec_solar_usage; ?>" value="<?php echo $dec_solar_usage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>

                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="energy_use_renew" data-other-value="<?php echo $en_use_renew; ?>" value="<?php echo $en_use_renew; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>% of total energy used by the campus was generated from non-renewable sources.<br><br>
                        <input type="number" class="editable-field sdg7-text" data-table="tb_solar_energy_data" data-field="energy_use_non_renew" data-other-value="<?php echo $en_non_renew; ?>" value="<?php echo $en_non_renew; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>% of total energy used by the campus was generated from renewable sources.
                    </td>
                    <td><span class="sdg7-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>7.4</td>
                    <td>Energy and the community</td>
                    <td><b>7.4.1 Local community outreach for energy efficiency
                        </b><br><br>
                        Total number of PPAs for local community about energy efficiency and
                        clean energy: <span class="sdg7-text"><?php echo $ppas_energy_efficiency_clean_energy; ?></span><br><br>
                        <?php 
                             // Check if the research array has data
                            if (!empty($sdg7_ppa5_details)) {
                                foreach ($sdg7_ppa5_details as $sdg7_pp5): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg7_pp5['title']; ?>" value="<?php echo $sdg7_pp5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7.4.1" data-row-id="<?php echo $sdg7_pp5['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg7_pp5['description']; ?>" value="<?php echo $sdg7_pp5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7.4.1" data-row-id="<?php echo $sdg7_pp5['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_pp5['cost']; ?>" value="<?php echo $sdg7_pp5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7.4.1" data-row-id="<?php echo $sdg7_pp5['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg7-text"><?php echo $sdg7_pp5['fund']; ?></span><br>
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?> <br>

                        <b>7.4.2 100% renewable energy pledge</b><br><br>
                        Does your campus promote this promise/agreement by gathering
                        petitions, setting up meetings with most relevant people, and/or by
                        holding events and discussions? <span class="sdg7-text"><?php echo $engagement_activities; ?></span><br><br>

                        Total number of PPAs for the renewable energy pledge: <span class="sdg7-text"><?php echo $total_ppa6; ?></span><br><br>
                          <?php 
                             // Check if the research array has data
                                if (!empty($sdg7_ppa6_details)) {
                                    foreach ($sdg7_ppa6_details as $sdg7_pp6): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_renewable_pledge_content"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg7_pp6['title']; ?>" value="<?php echo $sdg7_pp6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp6['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_renewable_pledge_content"
                                data-other-table="" data-field="short_decsription" data-other-value="<?php echo $sdg7_pp6['description']; ?>" value="<?php echo $sdg7_pp6['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp6['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_renewable_pledge_content"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_pp6['cost']; ?>" value="<?php echo $sdg7_pp6['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp6['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg7-text"><?php echo $sdg7_pp6['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em> <br><br>";
                                }
                                ?>


                        <b>7.4.3 Energy efficiency services for industry</b><br><br>
                        Total number of energy efficiency services provided for industry: <span
                            class="sdg7-text"><?php echo $total_energy_efficiency_services_industry; ?></span><br><br>
                                <?php 
                             // Check if the research array has data
                                if (!empty($sdg7_ppa7_details)) {
                                    foreach ($sdg7_ppa7_details as $sdg7_pp7): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg7_pp7['title']; ?>" value="<?php echo $sdg7_pp7['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp7['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg7_pp7['description']; ?>" value="<?php echo $sdg7_pp7['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp7['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_pp7['cost']; ?>" value="<?php echo $sdg7_pp7['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp7['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg7-text"><?php echo $sdg7_pp7['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                                ?> 

                        <b>7.4.4 Policy development for clean energy technology</b><br><br>
                        Total number assistance provided in policy development for clean
                        energy technology: <span class="sdg7-text"><?php echo $total_assistance_prov; ?></span><br><br>
                                    <?php 
                             // Check if the research array has data
                            if (!empty($sdg7_ppa8_details)) {
                                foreach ($sdg7_ppa8_details as $sdg7_pp8): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_clean_tech_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg7_pp8['title']; ?>" value="<?php echo $sdg7_pp8['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp8['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_clean_tech_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg7_pp8['description']; ?>" value="<?php echo $sdg7_pp8['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp8['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_clean_tech_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_pp8['cost']; ?>" value="<?php echo $sdg7_pp8['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp8['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg7-text"><?php echo $sdg7_pp8['fund']; ?></span><br><br>
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?> 

                        <b>7.4.5 Assistance to low-carbon innovation</b><br><br>
                        Total number of assistance provided to low-carbon innovation
                        startups:  <span class="sdg7-text"><?php echo $total_assist_lowcarb; ?></span><br><br>
                                     <?php 
                             // Check if the research array has data
                            if (!empty($sdg7_ppa9_details)) {
                                foreach ($sdg7_ppa9_details as $sdg7_pp9): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_lowcarb_inno_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg7_pp9['title']; ?>" value="<?php echo $sdg7_pp9['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp9['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg7-text" data-table="tb_lowcarb_inno_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg7_pp9['description']; ?>" value="<?php echo $sdg7_pp9['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp9['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg7-text" data-table="tb_lowcarb_inno_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg7_pp9['cost']; ?>" value="<?php echo $sdg7_pp9['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" data-row-id="<?php echo $sdg7_pp9['id']; ?>" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg7-text"><?php echo $sdg7_pp9['fund']; ?></span><br><br>
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?> 
                    </td>
                    <td><span class="sdg7-text"><?php echo $fourth_points; ?></span></td>
                </tr>

                <tr>
                    <td>7.5</td>
                    <td> Proportion of students and
                        employees with access to
                        electricity</td>
                    <td><b> 7.5.1 Number of students with access to electricity</b><br><br>

                        Total number of students with access to electricity:<input type="number" class="editable-field sdg7-text" data-table="tb_student_access_electricity" data-field="total_students" data-other-value="<?php echo $total_students; ?>" value="<?php echo $total_students; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>
                        % of student population with access to electricity:<input type="number" class="editable-field sdg7-text" data-table="tb_student_access_electricity" data-field="percentage_access" data-other-value="<?php echo $percentage_access; ?>" value="<?php echo $percentage_access; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>

                        <b>7.5.2 Number of employees with access to electricity</b><br><br>
                        Total number of employees with access to electricity:<input type="number" class="editable-field sdg7-text" data-table="tb_employee_access_electricity" data-field="total_employees" data-other-value="<?php echo $total_employees; ?>" value="<?php echo $total_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>
                        % of employee population with access to electricity:<input type="number" class="editable-field sdg7-text" data-table="tb_employee_access_electricity" data-field="percentage_access" data-other-value="<?php echo $emp_percentage_access; ?>" value="<?php echo $emp_percentage_access; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="7" <?php echo getSDG7ReportLockedAttributes($isSDG7ReportLocked); ?>><br><br>

                    </td>
                    <!--<td>Statistics only</td>-->
                </tr>
            </tbody>
        </table>

    </div>

    <button type="button" onclick="downloadPDF()" class="sdg7-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg7-back-btn"><i class="fas fa-arrow-left"></i></button>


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
            const campusFilter = document.getElementById('campusFilter');
            const campus = campusFilter ? campusFilter.value : null;
            const isCSD = '<?php echo $_SESSION['campus']; ?>' === 'CSD';
            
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
            const selectedCampus = campus || '<?php echo $_SESSION['campus']; ?>';
            const headerText = `Sustainability @ ${selectedCampus} Campus (FY ${year})`;
            const subHeaderText = "SDG 7 Affordable and Clean Energy";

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

            const spans = clonedTable.querySelectorAll('span.sdg7-text');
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
                    0: { cellWidth: 10 },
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

                        // "SDG 7 Affordable and Clean Energy" with yellow background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(255, 235, 59); // SDG 7 yellow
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
            doc.save(`SDG 7 Report (FY ${year}).pdf`);
        }

        function goBack() {
            window.location.href = "report.php";
        }
        
        function filterData() {
            // Get selected year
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
            
            // Handle campus parameter for all users who have campus dropdown
            if (campusFilter) {
                if (campus) {
                    url.searchParams.set('campus', campus);
                } else {
                    url.searchParams.delete('campus');
                }
                
                // Add loading state to campus select
                campusFilter.style.opacity = '0.7';
                campusFilter.style.cursor = 'wait';
            }
            
            // Add loading state to year select
            const yearSelect = document.getElementById('year');
            yearSelect.style.opacity = '0.7';
            yearSelect.style.cursor = 'wait';
            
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
    
    <script>
    // Disable inputs when a campus group is selected (CSD or group options)
    (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG7ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Save-on-edit for SDG7 inline fields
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

    <!-- SweetAlert2 Script -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Show lock notification if report is locked
        <?php if ($isSDG7ReportLocked): ?>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                Swal.fire({
                    title: '🔒 SDG7 Report Locked',
                    text: 'This report data is locked for the selected year and cannot be edited. The data is read-only when filtered by year.',
                    icon: 'info',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#FFEB3B',
                    background: '#fff'
                });
            }, 500);
        });
        <?php endif; ?>
    </script>


</body>

</html>