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

// Check if SDG12 report should be locked when filtered by year
$isSDG12ReportLocked = isSDG12ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g12.png" type="image/x-icon">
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
            border: 2px solid #c7982c;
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
            border-color: #c7982c;
        }

        .filter-container select:focus {
            border-color: #c7982c;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #c7982c;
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
            background-color: #c7982c;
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
            color: #c7982c;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #c7982c;
        }

        .editable-field:hover {
            background-color: #c7982c;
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

        /* Hover effects for editable and locked fields */
        .editable-field:hover:not([disabled]):not([readonly]) {
            background-color: rgba(191, 139, 46, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(191, 139, 46, 0.4);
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
</head>
<?php include('sdg12_report_backend.php'); ?>

<body>
    
    <div class="filter-container">
        <?php
        // Define campus arrays to mirror table filter
        $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        // Show campus dropdown for CSD and selected main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #BF8B2E; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
                            <option value="MALVAR" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'MALVAR') echo 'selected'; ?>>MALVAR</option>
                            <option value="NASUGBU" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'NASUGBU') echo 'selected'; ?>>NASUGBU</option>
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
    
    <div id="report-content" <?php echo $isSDG12ReportLocked ? 'class="sdg12-report-locked"' : ''; ?>>
        <h1 style="background-color: #c7982c; color: white;">SDG 12 Responsible Consumption and Production </h1>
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
                    <td>12.1</td>
                    <td>Research on responsible consumption and production</td>
                    <td><b>12.1.1 Research on responsible consumption and production</b><br><br>
                        Total number of research on responsible consumption and<br>
                        production: <span class="sdg12-text"><?php echo $total_research_on_consumption; ?></span><br><br>
                        <?php
                        // Check if the research array has data
                        if (!empty($sdg12_research)) {
                            foreach ($sdg12_research as $research_sdg12): ?>
                                Title of research: <input type="text" class="editable-field sdg12-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg12['title']; ?>" value="<?php echo $research_sdg12['title']; ?>"
                                <?php if (!empty($research_sdg12['id'])): ?>data-row-id="<?php echo $research_sdg12['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg12-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-other-value="<?php echo $research_sdg12['author']; ?>" value="<?php echo $research_sdg12['author']; ?>"
                                <?php if (!empty($research_sdg12['id'])): ?>data-row-id="<?php echo $research_sdg12['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                                Year of publication: <input type="text" class="editable-field sdg12-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg12['year']; ?>" value="<?php echo $research_sdg12['year']; ?>"
                                <?php if (!empty($research_sdg12['id'])): ?>data-row-id="<?php echo $research_sdg12['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="text" class="editable-field sdg12-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg12['citations']; ?>" value="<?php echo $research_sdg12['citations']; ?>"
                                <?php if (!empty($research_sdg12['id'])): ?>data-row-id="<?php echo $research_sdg12['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em>";
                        }
                        ?>
                    </td>
                    <td><span class="sdg12-text"><?php echo $first_points; ?></span></td>
                </tr>

                <tr>
                    <td>12.2</td>
                    <td> Operational measures</td>
                    <td><b> 12.2.1 Ethical sourcing policy</b><br><br>
                        Have a policy on ethical sourcing of food and supplies<br><br>
                        Total number of ethical sourcing policy: <input type="number" class="editable-field sdg12-text" data-table="tb_ethical_source" 
                        data-other-table="" data-field="total_source" data-other-value="<?php echo $total_sources; ?>" value="<?php echo $total_sources; ?>" 
                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br><br>
                        (Ex. OUP Memo)<br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg12-text"><?php echo $total_ppas; ?></span><br><br>
                        <?php
                         if (!empty($sdg12_ppa1_details)) {
                        foreach ($sdg12_ppa1_details as $sdg12_ppa1): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_ethical_src_content"
                                data-other-table="" data-field="title_ppa"
                                data-other-value="<?php echo $sdg12_ppa1['title']; ?>" value="<?php echo $sdg12_ppa1['title']; ?>"
                                <?php if (!empty($sdg12_ppa1['id'])): ?>data-row-id="<?php echo $sdg12_ppa1['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_ethical_src_content"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg12_ppa1['description']; ?>" value="<?php echo $sdg12_ppa1['description']; ?>"
                                <?php if (!empty($sdg12_ppa1['id'])): ?>data-row-id="<?php echo $sdg12_ppa1['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg12-text" data-table="tb_ethical_src_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg12_ppa1['cost']; ?>" value="<?php echo $sdg12_ppa1['cost']; ?>"
                                <?php if (!empty($sdg12_ppa1['id'])): ?>data-row-id="<?php echo $sdg12_ppa1['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg12-text"><?php echo $sdg12_ppa1['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
   
                    <b>12.2.2 Policy waste disposal -hazardous materials</b><br><br>
                        Have a policy, process or practice on waste disposal covering<br>
                        hazardous materials<br><br>
                        Total number of waste disposal policy for hazardous waste: <input type="number" class="editable-field sdg12-text" 
                        data-table="tb_hazardous_policy" data-other-table="" data-field="total_policy" data-other-value="<?php echo $total_policies_ppa2; ?>" 
                        value="<?php echo $total_policies_ppa2; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br><br>
                        (Ex. OUP Memo, proof of dissemination)<br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg12-text"><?php echo $total_ppas_ppa2; ?></span><br><br>
                         <?php
                         if (!empty($sdg12_ppa2_details)) {
                        foreach ($sdg12_ppa2_details as $sdg12_ppa2): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_hazardous_policy_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg12_ppa2['title']; ?>" value="<?php echo $sdg12_ppa2['title']; ?>"
                                <?php if (!empty($sdg12_ppa2['id'])): ?>data-row-id="<?php echo $sdg12_ppa2['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    
                    Short Description of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_hazardous_policy_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg12_ppa2['description']; ?>" value="<?php echo $sdg12_ppa2['description']; ?>"
                                <?php if (!empty($sdg12_ppa2['id'])): ?>data-row-id="<?php echo $sdg12_ppa2['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg12-text" data-table="tb_hazardous_policy_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg12_ppa2['cost']; ?>" value="<?php echo $sdg12_ppa2['cost']; ?>"
                                <?php if (!empty($sdg12_ppa2['id'])): ?>data-row-id="<?php echo $sdg12_ppa2['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    Fund Source: <span class="sdg12-text"><?php echo $sdg12_ppa2['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                  
                    <b>12.2.3 Policy waste disposal -landfill policy</b><br><br>
                        Have a policy on waste disposal to measure the amount of waste sent<br>
                        to landfill and recycled<br><br>
                        Total number of waste disposal policy for landfill waste: <input type="number" class="editable-field sdg12-text" 
                        data-table="tb_landfill_policy" data-other-table="" data-field="total_policy" data-other-value="<?php echo $total_policies_ppa3; ?>" 
                        value="<?php echo $total_policies_ppa3; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br><br>
                        (Ex. OUP Memo)<br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg12-text"><?php echo $total_ppas_ppa3; ?></span><br><br>
                         <?php
                         if (!empty($sdg12_ppa3_details)) {
                        foreach ($sdg12_ppa3_details as $sdg12_ppa3): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_landfill_policy_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg12_ppa3['title']; ?>" value="<?php echo $sdg12_ppa3['title']; ?>"
                                <?php if (!empty($sdg12_ppa3['id'])): ?>data-row-id="<?php echo $sdg12_ppa3['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_landfill_policy_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg12_ppa3['description']; ?>" value="<?php echo $sdg12_ppa3['description']; ?>"
                                <?php if (!empty($sdg12_ppa3['id'])): ?>data-row-id="<?php echo $sdg12_ppa3['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg12-text" data-table="tb_landfill_policy_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg12_ppa3['cost']; ?>" value="<?php echo $sdg12_ppa3['cost']; ?>"
                                <?php if (!empty($sdg12_ppa3['id'])): ?>data-row-id="<?php echo $sdg12_ppa3['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg12-text"><?php echo $sdg12_ppa3['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
             
                    <b>12.2.4 Policy for minimization of plastic use </b><br>
                        Have policies around for minimization of plastic use<br><br>
                        Total number of minimization policy for plastic use: <input type="number" class="editable-field sdg12-text" data-table="tb_min_plastics" 
                        data-other-table="" data-field="total_use" data-other-value="<?php echo $total_use_ppa4; ?>" value="<?php echo $total_use_ppa4; ?>" 
                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br><br>
                        (Ex. OUP Memo)<br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg12-text"><?php echo $total_ppas_ppa4; ?></span><br><br>
                          <?php
                         if (!empty($sdg12_ppa4_details)) {
                        foreach ($sdg12_ppa4_details as $sdg12_ppa4): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_min_plastics_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg12_ppa4['title']; ?>" value="<?php echo $sdg12_ppa4['title']; ?>"
                                <?php if (!empty($sdg12_ppa4['id'])): ?>data-row-id="<?php echo $sdg12_ppa4['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_min_plastics_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg12_ppa4['description']; ?>" value="<?php echo $sdg12_ppa4['description']; ?>"
                                <?php if (!empty($sdg12_ppa4['id'])): ?>data-row-id="<?php echo $sdg12_ppa4['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg12-text" data-table="tb_min_plastics_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg12_ppa4['cost']; ?>" value="<?php echo $sdg12_ppa4['cost']; ?>"
                                <?php if (!empty($sdg12_ppa4['id'])): ?>data-row-id="<?php echo $sdg12_ppa4['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg12-text"><?php echo $sdg12_ppa4['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                  
                  <b>12.2.5 Policy for minimization of disposable items </b><br>
                        Have policies around for minimization of disposable items<br>
                        Total number of minimization policy for disposable items: <input type="number" class="editable-field sdg12-text" data-table="tb_min_disposables" data-other-table="" 
                    data-field="total_policy" data-other-value="<?php echo $total_policies_ppa5; ?>" value="<?php echo $total_policies_ppa5; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>></span><br><br>
                        (Ex. OUP Memo)<br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg12-text"><?php echo $total_ppas_ppa5; ?></span><br><br>
                          <?php
                         if (!empty($sdg12_ppa5_details)) {
                        foreach ($sdg12_ppa5_details as $sdg12_ppa5): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_min_disposables_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg12_ppa5['title']; ?>" value="<?php echo $sdg12_ppa5['title']; ?>"
                                <?php if (!empty($sdg12_ppa5['id'])): ?>data-row-id="<?php echo $sdg12_ppa5['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    
                    Short Description of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_min_disposables_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg12_ppa5['description']; ?>" value="<?php echo $sdg12_ppa5['description']; ?>"
                                <?php if (!empty($sdg12_ppa5['id'])): ?>data-row-id="<?php echo $sdg12_ppa5['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg12-text" data-table="tb_min_disposables_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg12_ppa5['cost']; ?>" value="<?php echo $sdg12_ppa5['cost']; ?>"
                                <?php if (!empty($sdg12_ppa5['id'])): ?>data-row-id="<?php echo $sdg12_ppa5['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    Fund Source: <span class="sdg12-text"><?php echo $sdg12_ppa5['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                  
                   <b>12.2.6 Disposable policy: extensions to services</b><br>
                        Ensuring these policies extend to outsourced services and the supply<br>
                        chain<br><br>

                        Total number of disposable policy for external suppliers: <input type="number" class="editable-field sdg12-text" 
                        data-table="tb_service_policies" data-other-table="" data-field="disposable" data-other-value="<?php echo $total_disposable_ppa6; ?>" 
                        value="<?php echo $total_disposable_ppa6; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br><br>
                        (Ex. OUP Memo)<br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg12-text"><?php echo $total_policies_ppa6; ?></span><br><br>
                          <?php
                         if (!empty($sdg12_ppa6_details)) {
                        foreach ($sdg12_ppa6_details as $sdg12_ppa6): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_service_policies_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg12_ppa6['title']; ?>" value="<?php echo $sdg12_ppa6['title']; ?>"
                                <?php if (!empty($sdg12_ppa6['id'])): ?>data-row-id="<?php echo $sdg12_ppa6['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_service_policies_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg12_ppa6['description']; ?>" value="<?php echo $sdg12_ppa6['description']; ?>"
                                <?php if (!empty($sdg12_ppa6['id'])): ?>data-row-id="<?php echo $sdg12_ppa6['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg12-text" data-table="tb_service_policies_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg12_ppa6['cost']; ?>" value="<?php echo $sdg12_ppa6['cost']; ?>"
                                <?php if (!empty($sdg12_ppa6['id'])): ?>data-row-id="<?php echo $sdg12_ppa6['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg12-text"><?php echo $sdg12_ppa6['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                   
                   <b>12.2.7 Minimization policies extended to suppliers </b><br>
                        Ensuring these policies extend to outsourced suppliers and the supply<br>
                        chain- (suppliers of equipment, stationary, building contracts)<br><br>

                        Total number of minimization policy extended to external suppliers: <input type="number" class="editable-field sdg12-text" 
                        data-table="tb_supplier_policies" data-other-table="" data-field="total_policy" data-other-value="<?php echo $total_policies_ppa7; ?>" 
                        value="<?php echo $total_policies_ppa7; ?>" data-year="<?php echo $selectedYear; ?>" 
                    data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br><br>
                    
                        (Ex. OUP Memo)<br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg12-text"><?php echo $total_ppas_ppa7; ?></span><br><br>
                          <?php
                         if (!empty($sdg12_ppa7_details)) {
                        foreach ($sdg12_ppa7_details as $sdg12_ppa7): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_supplier_policies_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg12_ppa7['title']; ?>" value="<?php echo $sdg12_ppa7['title']; ?>"
                                <?php if (!empty($sdg12_ppa7['id'])): ?>data-row-id="<?php echo $sdg12_ppa7['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    
                    Short Description of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_supplier_policies_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg12_ppa7['description']; ?>" value="<?php echo $sdg12_ppa7['description']; ?>"
                                <?php if (!empty($sdg12_ppa7['id'])): ?>data-row-id="<?php echo $sdg12_ppa7['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg12-text" data-table="tb_supplier_policies_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg12_ppa7['cost']; ?>" value="<?php echo $sdg12_ppa7['cost']; ?>"
                                <?php if (!empty($sdg12_ppa7['id'])): ?>data-row-id="<?php echo $sdg12_ppa7['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                    Fund Source: <span class="sdg12-text"><?php echo $sdg12_ppa7['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    </td>
                    <td><span class="sdg12-text"><?php echo $second_points; ?></span></td>
                </tr>

                <tr>
                    <td>12.3</td>
                    <td>Proportion of recycled waste</td>
                    <td><b>12.3.1 Waste tracking </b><br>
                        Measure the amount of waste generated and recycled across the<br>
                        university<br><br>

                        Total amount of campus waste generated: <input type="number" class="editable-field sdg12-text" data-table="tb_campus_waste_management" 
                        data-other-table="" data-field="total_campus_waste" data-other-value="<?php echo $total_waste; ?>" value="<?php echo $total_waste; ?>" 
                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>> (in kilograms, per month)<br><br>
                        
                        Municipal Solid Waste (MSW): <span class="sdg12-text"><?php echo $total_municipal_solid; ?></span><br>
                        
                        <div class="bullet-point-list">
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Biodegradable: </div>
                                <span class="value-text sdg12-text"><?php echo $total_biodegradable; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Recyclable waste: </div>
                                <span class="value-text sdg12-text"><?php echo $total_recyclable; ?></span>
                            </div>
                        </div>
                        <br>
                        
                        <div class="bullet-point-list">
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Agricultural Waste: </div>
                                <span class="value-text sdg12-text"><?php echo $total_agricultural; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Special Waste: </div>
                                <span class="value-text sdg12-text"><?php echo $total_special; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Industrial Waste: </div>
                                <span class="value-text sdg12-text"><?php echo $total_industrial; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Residual Waste: </div>
                                <span class="value-text sdg12-text"><?php echo $total_residual; ?></span>
                            </div>
                        </div>
                        <br>

                        <input type="number" class="editable-field sdg12-text" data-table="tb_campus_waste_management" data-other-table="" 
                        data-field="biodegradable_percentage" data-other-value="<?php echo number_format($avg_biodegradable_percentage, 2); ?>" 
                        value="<?php echo number_format($avg_biodegradable_percentage, 2); ?>" data-year="<?php echo $selectedYear; ?>" 
                        data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>> % of total campus waste is biodegradable.<br>

                        <input type="number" class="editable-field sdg12-text" data-table="tb_campus_waste_management" data-other-table="" 
                            data-field="recyclable_percentage" data-other-value="<?php echo number_format($avg_recyclable_percentage, 2); ?>" 
                            value="<?php echo number_format($avg_recyclable_percentage, 2); ?>" data-year="<?php echo $selectedYear; ?>" 
                            data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>>% of total campus waste is recyclable.<br>

                        <input type="number" class="editable-field sdg12-text" data-table="tb_campus_waste_management" data-other-table="" 
                            data-field="residual_percentage" data-other-value="<?php echo number_format($avg_residual_percentage, 2); ?>" 
                            value="<?php echo number_format($avg_residual_percentage, 2); ?>" data-year="<?php echo $selectedYear; ?>" 
                            data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>>% of total campus waste is residual.<br><br>

                        
                        Total amount of waste recycled: <span class="sdg12-text"><?php echo $total_recycled; ?></span> (in kilograms, per month)<br>
                        
                        <div class="bullet-point-list">
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;January: </div>
                                <span class="value-text sdg12-text"><?php echo $jan_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;February: </div>
                                <span class="value-text sdg12-text"><?php echo $feb_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;March: </div>
                                <span class="value-text sdg12-text"><?php echo $mar_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;April: </div>
                                <span class="value-text sdg12-text"><?php echo $apr_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;May: </div>
                                <span class="value-text sdg12-text"><?php echo $may_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;June: </div>
                                <span class="value-text sdg12-text"><?php echo $jun_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;July: </div>
                                <span class="value-text sdg12-text"><?php echo $jul_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;August: </div>
                                <span class="value-text sdg12-text"><?php echo $aug_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;September: </div>
                                <span class="value-text sdg12-text"><?php echo $sep_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;October: </div>
                                <span class="value-text sdg12-text"><?php echo $oct_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;November: </div>
                                <span class="value-text sdg12-text"><?php echo $nov_recycled; ?></span>
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;December: </div>
                                <span class="value-text sdg12-text"><?php echo $dec_recycled; ?></span>
                            </div>
                        </div>
                        <br>

                        Total amount of waste sent to landfill: <span class="sdg12-text"><?php echo $total_landfill; ?></span> (in kilograms, per month)<br>
                        
                        <div class="bullet-point-list">
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;January: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($jan_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;February: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($feb_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;March: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($mar_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;April: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($apr_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;May: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($may_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;June: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($jun_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;July: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($jul_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;August: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($aug_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;September: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($sep_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;October: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($oct_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;November: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($nov_landfill, 2); ?></span> (kg)
                            </div>
                            <div class="bullet-point-item">
                                <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;December: </div>
                                <span class="value-text sdg12-text"><?php echo number_format($dec_landfill, 2); ?></span> (kg)
                            </div>
                        </div>
                        <br>

                        Total campus income from recyclables: <span class="sdg12-text"><?php echo $total_income; ?></span> (per month)<br>
                        
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;January: <span class="sdg12-text"><?php echo number_format($jan_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;February: <span class="sdg12-text"><?php echo number_format($feb_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;March: <span class="sdg12-text"><?php echo number_format($mar_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;April: <span class="sdg12-text"><?php echo number_format($apr_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;May: <span class="sdg12-text"><?php echo number_format($may_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;June: <span class="sdg12-text"><?php echo number_format($jun_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;July: <span class="sdg12-text"><?php echo number_format($jul_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;August: <span class="sdg12-text"><?php echo number_format($aug_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;September: <span class="sdg12-text"><?php echo number_format($sep_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;October: <span class="sdg12-text"><?php echo number_format($oct_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;November: <span class="sdg12-text"><?php echo number_format($nov_income, 2); ?></span></div>
                        <div class="bullet-point-item" style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;December: <span class="sdg12-text"><?php echo number_format($dec_income, 2); ?></span></div><br>

                        <input type="number" class="editable-field sdg12-text" data-table="tb_campus_waste_management" data-other-table="" 
                        data-field="recycled_percentage_total" data-other-value="<?php echo number_format ($avg_recycled_percentage, 2); ?>" value="<?php echo number_format ($avg_recycled_percentage, 2); ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>>% of total campus waste is recycled.<br>
                        
                        <input type="number" class="editable-field sdg12-text" data-table="tb_campus_waste_management" data-other-table="" 
                        data-field="landfill_percentage_total" data-other-value="<?php echo number_format ($avg_landfill_percentage, 2); ?>" value="<?php echo number_format ($avg_landfill_percentage, 2); ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="12" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>>% of total campus waste was sent to landfill. <br>
                        
                    </td>
                    <td><span class="sdg12-text"><?php echo $waste_total_points; ?></span></td>
                </tr>

                <tr>
                    <td>12.4</td>
                    <td>Publication of a sustainability report</td>
                    <td><b>12.4.1 Publication of a campus sustainability report</b><br>
                        Have a localized annual campus sustainability report that reflects the<br>
                        campus initiatives and efforts on sustainability.<br>

                    </td>
                    <td><span class="sdg12-text"><?php echo $total_points_evidence; ?></span></td>
                </tr>

                <tr>
                    <td>12.5</td>
                    <td>Campus Procurement</td>
                    <td><b>12.5.1 Campus Procurement</b><br>
                        Total amount incurred in the the procurement of:<br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Common-Use Supplies and Equipment (CSE): <span class="sdg12-text"><?php echo $total_cse; ?></span></div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Non-CSE Goods: <span class="sdg12-text"><?php echo $total_non_cse; ?></span></div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Infrastructure Projects: <span class="sdg12-text"><?php echo $total_infrac_proj; ?></span></div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Services: <span class="sdg12-text"><?php echo $total_service; ?></span></div><br>

                    </td>
                   
                </tr>

                <tr>
                    <td>12.6</td>
                    <td>Responsible consumption and production in the community</td>
                    <td><b> 12.6.1 Responsible consumption and production in the community</b><br>
                        Total number of extension PPAs related to responsible consumption<br>
                        and production: <span class="sdg12-text"><?php echo $total_extension_ppas_responsible_consumption; ?></span><br><br>
                        <?php
                         if (!empty($sdg12_ppa8_details)) {
                        foreach ($sdg12_ppa8_details as $sdg12_ppa8): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg12_ppa8['title']; ?>" value="<?php echo $sdg12_ppa8['title']; ?>"
                                <?php if (!empty($sdg12_ppa8['id'])): ?>data-row-id="<?php echo $sdg12_ppa8['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12.6.1" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg12-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg12_ppa8['description']; ?>" value="<?php echo $sdg12_ppa8['description']; ?>"
                                <?php if (!empty($sdg12_ppa8['id'])): ?>data-row-id="<?php echo $sdg12_ppa8['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12.6.1" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg12-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg12_ppa8['cost']; ?>" value="<?php echo $sdg12_ppa8['cost']; ?>"
                                <?php if (!empty($sdg12_ppa8['id'])): ?>data-row-id="<?php echo $sdg12_ppa8['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="12.6.1" <?php echo getSDG12ReportLockedAttributes($isSDG12ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg12-text"><?php echo $sdg12_ppa8['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
   

                    </td>
                    <td><span class="sdg12-text"><?php echo $last_points; ?></span></td>
                </tr>
                </tbody>
        </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg12-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg12-back-btn"><i class="fas fa-arrow-left"></i></button>


    <script>
        function downloadPDF() {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                alert("Error: jsPDF library is not loaded!");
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
            const year = document.getElementById('year').value || new Date().getFullYear();
            const selectedCampusForHeader = (function(){
                const isCSD = '<?php echo $_SESSION['campus']; ?>' === 'CSD';
                const campusFilter = document.getElementById('campusFilter');
                return isCSD ? (campusFilter?.value || '') : '<?php echo $_SESSION['campus']; ?>';
            })();
            const headerText = `Sustainability @ ${selectedCampusForHeader} Campus (FY ${year})`;
            const subHeaderText = "SDG 12 Responsible Consumption and Production";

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

            const spans = clonedTable.querySelectorAll('span.sdg12-text');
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

                        // "SDG 12 Responsible Consumption and Production" with yellow background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(253, 216, 53); // SDG 12 yellow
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
            doc.save(`SDG 12 Report (FY ${year}).pdf`);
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
    
    <script src="/backend/sdg_update_report_JavaScript"></script>
    <script>
    // Disable inputs when a campus group is selected (CSD or group options)
    (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG12ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Global save-on-change handler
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
                if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Save failed', text: msg, confirmButtonColor: '#BF8B2E' });
                return;
            }
            input.dataset.otherValue = value;
            if (window.Swal && Swal.fire) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Saved', showConfirmButton: false, timer: 1000 });
            }
        } catch (err) {
            if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Network error', text: 'Please retry.', confirmButtonColor: '#BF8B2E' });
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
    <?php if ($isSDG12ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '🔒 SDG12 Report Locked',
                text: 'This SDG12 report is currently locked for the selected year and campus. Data cannot be modified.',
                icon: 'warning',
                confirmButtonText: 'OK',
                confirmButtonColor: '#BF8B2E',
                allowOutsideClick: false
            });
        });
    </script>
    <?php endif; ?>
</body>

</html>