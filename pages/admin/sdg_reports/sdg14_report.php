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

// Check if SDG14 report should be locked when filtered by year
$isSDG14ReportLocked = isSDG14ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g14.png" type="image/x-icon">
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
            border: 2px solid #03A9F4;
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
            border-color: #03A9F4;
        }

        .filter-container select:focus {
            border-color: #03A9F4;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #4CAF50;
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
            background-color: #03A9F4;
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
            color: #03A9F4;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #03A9F4;
        }

        .editable-field:hover {
            background-color: #03A9F4;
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
            background-color: rgba(10, 151, 217, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(10, 151, 217, 0.4);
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
<?php include('sdg14_report_backend.php'); ?>

<body>
    
     <div class="filter-container">
    <?php
    // Define campus arrays like in table page
    $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    // Show campus dropdown for CSD and selected main campuses with sub-campuses
    $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
    if ($showCampusDropdown): ?>
        <div class="campus-filter">
            <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
            <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #0A97D9; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
    
    <div id="report-content" <?php echo $isSDG14ReportLocked ? 'class="sdg14-report-locked"' : ''; ?>>
        <h1 style="background-color: #03A9F4; color: white;">SDG 14 Life Below Water</h1>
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
                    <td>14.1</td>
                    <td>Research on life below water</td>
                    <td><b>14.1.1 Research on life below water </b><br><br>
                        Total number of research on life below water: <span
                            class="sdg14-text"><?php echo $total_research_on_water; ?></span><br><br>
                        <?php
                        // Check if the research array has data
                        if (!empty($sdg14_research)) {
                            foreach ($sdg14_research as $research_sdg14): ?>
                                Title of research: <input type="text" class="editable-field sdg14-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg14['title']; ?>" value="<?php echo $research_sdg14['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($research_sdg14['id'])): ?>data-row-id="<?php echo $research_sdg14['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg14-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-other-value="<?php echo $research_sdg14['author']; ?>" value="<?php echo $research_sdg14['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($research_sdg14['id'])): ?>data-row-id="<?php echo $research_sdg14['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                                Year of publication: <input type="text" class="editable-field sdg14-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg14['year']; ?>" value="<?php echo $research_sdg14['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($research_sdg14['id'])): ?>data-row-id="<?php echo $research_sdg14['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="text" class="editable-field sdg14-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg14['citations']; ?>" value="<?php echo $research_sdg14['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($research_sdg14['id'])): ?>data-row-id="<?php echo $research_sdg14['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em><br><br>";
                        }
                        ?>
                    </td>
                    <td><span class="sdg14-text"><?php echo $total_research_points; ?></span></td>
                </tr>

                <tr>
                    <td>14.2</td>
                    <td>Supporting aquatic ecosystems through education</td>
                    <td><b> 14.2.1 Fresh-water ecosystems (community outreach)</b><br><br>
                        Offer educational programmes on freshwater ecosystems (water<br>
                        irrigation practices, water management/conservation) for local or<br>
                        national communities<br><br>
                        Total number of educational programs on freshwater ecosystems for<br>
                        community: <span class="sdg14-text"><?php echo $total_educational_programs; ?></span><br><br>
                         <?php
                         if (!empty($sdg14_ppa1_details)) {
                        foreach ($sdg14_ppa1_details as $sdg14_ppa1): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg14_ppa1['title']; ?>" value="<?php echo $sdg14_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.1" <?php if (!empty($sdg14_ppa1['id'])): ?>data-row-id="<?php echo $sdg14_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg14_ppa1['description']; ?>" value="<?php echo $sdg14_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.1" <?php if (!empty($sdg14_ppa1['id'])): ?>data-row-id="<?php echo $sdg14_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa1['cost']; ?>" value="<?php echo $sdg14_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.1" <?php if (!empty($sdg14_ppa1['id'])): ?>data-row-id="<?php echo $sdg14_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa1['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                   
                   <b>14.2.2 Sustainable fisheries (community outreach)</b><br><br>
                        Total number of educational programs on freshwater ecosystems for<br>
                        community:  <span class="sdg14-text"><?php echo $total_educational_programs_fish; ?></span><br><br>
                         <?php
                         if (!empty($sdg14_ppa2_details)) {
                        foreach ($sdg14_ppa2_details as $sdg14_ppa2): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg14_ppa2['title']; ?>" value="<?php echo $sdg14_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.2" <?php if (!empty($sdg14_ppa2['id'])): ?>data-row-id="<?php echo $sdg14_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg14_ppa2['description']; ?>" value="<?php echo $sdg14_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.2" <?php if (!empty($sdg14_ppa2['id'])): ?>data-row-id="<?php echo $sdg14_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa2['cost']; ?>" value="<?php echo $sdg14_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.2" <?php if (!empty($sdg14_ppa2['id'])): ?>data-row-id="<?php echo $sdg14_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa2['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    <b>14.2.3 Overfishing (community outreach)</b><br><br>
                        Total number of educational programs addressing overfishing: <span class="sdg14-text"><?php echo $total_educational_programs_ovr; ?></span><br><br>
                         <?php
                         if (!empty($sdg14_ppa3_details)) {
                        foreach ($sdg14_ppa3_details as $sdg14_ppa3): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg14_ppa3['title']; ?>" value="<?php echo $sdg14_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.3" <?php if (!empty($sdg14_ppa3['id'])): ?>data-row-id="<?php echo $sdg14_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg14_ppa3['description']; ?>" value="<?php echo $sdg14_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.3" <?php if (!empty($sdg14_ppa3['id'])): ?>data-row-id="<?php echo $sdg14_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa3['cost']; ?>" value="<?php echo $sdg14_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.2.3" <?php if (!empty($sdg14_ppa3['id'])): ?>data-row-id="<?php echo $sdg14_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa3['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    </td>
                    <td><span class="sdg14-text"><?php echo $second_points; ?></span></td>
                </tr>

                <tr>
                    <td>14.3</td>
                    <td>Supporting aquatic ecosystems through action</td>
                    <td><b>14.3.1 Conservation and sustainable utilization of the oceans(events)</b><br><br>
                        Total number of PPAs that promote conservation and sustainable utilization of the
                        oceans:  <span class="sdg14-text"><?php echo $total_ppas_conservation; ?></span><br><br>
                          <?php
                         if (!empty($sdg14_ppa4_details)) {
                        foreach ($sdg14_ppa4_details as $sdg14_ppa4): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg14_ppa4['title']; ?>" value="<?php echo $sdg14_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.3.1" <?php if (!empty($sdg14_ppa4['id'])): ?>data-row-id="<?php echo $sdg14_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg14_ppa4['description']; ?>" value="<?php echo $sdg14_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.3.1" <?php if (!empty($sdg14_ppa4['id'])): ?>data-row-id="<?php echo $sdg14_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa4['cost']; ?>" value="<?php echo $sdg14_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.3.1" <?php if (!empty($sdg14_ppa4['id'])): ?>data-row-id="<?php echo $sdg14_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa4['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                   
                   <b>14.3.2 Food from aquatic ecosystems (policy)</b><br><br>
                        Total number of policy for sustainable harvesting of aquatic ecosystem:  <input type="number" class="editable-field sdg14-text" 
                        data-table="tb_aquafood_policy" data-other-table="" data-field="total_policies" data-other-value="<?php echo $total_policies; ?>" 
                        value="<?php echo $total_policies; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="12"><br><br>
                        
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg14-text"><?php echo $total_ppa5; ?></span><br><br>
                         <?php
                         if (!empty($sdg14_ppa5_details)) {
                        foreach ($sdg14_ppa5_details as $sdg14_ppa5): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_aquafood_policy_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg14_ppa5['title']; ?>" value="<?php echo $sdg14_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa5['id'])): ?>data-row-id="<?php echo $sdg14_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_aquafood_policy_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg14_ppa5['description']; ?>" value="<?php echo $sdg14_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa5['id'])): ?>data-row-id="<?php echo $sdg14_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_aquafood_policy_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa5['cost']; ?>" value="<?php echo $sdg14_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa5['id'])): ?>data-row-id="<?php echo $sdg14_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa5['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                   
                   <b>14.3.3 Maintain ecosystems and their biodiversity (direct work)</b><br><br>
                        Total number of PPAs that aim to maintain ecosystems and
                        biodiversity:  <span class="sdg14-text"><?php echo $total_ppas_maintain_ecosystems; ?></span><br><br>
                         <?php
                         if (!empty($sdg14_ppa6_details)) {
                        foreach ($sdg14_ppa6_details as $sdg14_ppa6): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg14_ppa6['title']; ?>" value="<?php echo $sdg14_ppa6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.3.3" <?php if (!empty($sdg14_ppa6['id'])): ?>data-row-id="<?php echo $sdg14_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg14_ppa6['description']; ?>" value="<?php echo $sdg14_ppa6['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.3.3" <?php if (!empty($sdg14_ppa6['id'])): ?>data-row-id="<?php echo $sdg14_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa6['cost']; ?>" value="<?php echo $sdg14_ppa6['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.3.3" <?php if (!empty($sdg14_ppa6['id'])): ?>data-row-id="<?php echo $sdg14_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa6['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    <b>14.3.4 Technologies towards aquatic ecosystem damage prevention (direct work) </b><br><br>
                        Total number of technologies/practices that aims to minimize or
                        prevent damage to aquatic ecosystems:  <span class="sdg14-text"><?php echo $total_minimize_damage; ?></span><br><br>
                    
                         <?php
                         if (!empty($sdg14_ppa7_details)) {
                        foreach ($sdg14_ppa7_details as $sdg14_ppa7): ?>
                    Title of the PPA or Name of Technology: <input type="text" class="editable-field sdg14-text" data-table="tb_mini_damage_content"
                                data-other-table="" data-field="title_ppa"
                                data-other-value="<?php echo $sdg14_ppa7['title']; ?>" value="<?php echo $sdg14_ppa7['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa7['id'])): ?>data-row-id="<?php echo $sdg14_ppa7['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_mini_damage_content"
                                data-other-table="" data-field="description"
                                data-other-value="<?php echo $sdg14_ppa7['description']; ?>" value="<?php echo $sdg14_ppa7['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa7['id'])): ?>data-row-id="<?php echo $sdg14_ppa7['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_mini_damage_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa7['cost']; ?>" value="<?php echo $sdg14_ppa7['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa7['id'])): ?>data-row-id="<?php echo $sdg14_ppa7['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa7['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    </td>
                    <td><span class="sdg14-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>14.4</td>
                    <td>Water sensitive waste disposal</td>
                    <td><b>14.4.1 Water discharge guidelines and standards</b><br><br>
                        Does your campus have water quality standards and guidelines for<br>
                        water discharges? <span class="sdg14-text"><?php echo $ppa8_water_quality; ?></span><br><br>
                        Total number of PPAs implemented in accordance to the guidelines<br>
                        and standards: <span class="sdg14-text"><?php echo $ppa8_total_ppa; ?></span><br><br>
                         <?php
                         if (!empty($ppa8_details)) {
                        foreach ($ppa8_details as $sdg14_ppa8): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_water_discharge_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg14_ppa8['title']; ?>" value="<?php echo $sdg14_ppa8['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa8['id'])): ?>data-row-id="<?php echo $sdg14_ppa8['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_water_discharge_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg14_ppa8['description']; ?>" value="<?php echo $sdg14_ppa8['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa8['id'])): ?>data-row-id="<?php echo $sdg14_ppa8['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_water_discharge_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa8['cost']; ?>" value="<?php echo $sdg14_ppa8['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa8['id'])): ?>data-row-id="<?php echo $sdg14_ppa8['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa8['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    <b>14.4.2 Action plan to reducing plastic waste</b><br><br>
                        Does your campus have water quality standards and guidelines for<br>
                        water discharges? <span class="sdg14-text"><?php echo $ppa9_plastic_waste_action; ?></span><br><br>
                        Total number of PPAs implemented in accordance to the guidelines<br>
                        and standards: <span class="sdg14-text"><?php echo $ppa9_total_pps; ?></span><br><br>
                          <?php
                         if (!empty($ppa9_details)) {
                        foreach ($ppa9_details as $sdg14_ppa9): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_plastic_waste_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg14_ppa9['title']; ?>" value="<?php echo $sdg14_ppa9['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa9['id'])): ?>data-row-id="<?php echo $sdg14_ppa9['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_plastic_waste_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg14_ppa9['description']; ?>" value="<?php echo $sdg14_ppa9['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa9['id'])): ?>data-row-id="<?php echo $sdg14_ppa9['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_plastic_waste_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa9['cost']; ?>" value="<?php echo $sdg14_ppa9['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa9['id'])): ?>data-row-id="<?php echo $sdg14_ppa9['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa9['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    <b>14.4.3 Reducing marine pollution (policy) </b><br><br>
                        Does your campus have a policy on preventing and reducing marine<br>
                        pollution of all kinds, in particular from land-based activities? <span class="sdg14-text"><?php echo $ppa10_marine_pollution_policy; ?></span><br>
                        &emsp;•&emsp;Yes<br>
                        &emsp;•&emsp;No<br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg14-text"><?php echo $ppa10_total_policy; ?></span><br><br>
                          <?php
                         if (!empty($ppa10_details)) {
                        foreach ($ppa10_details as $sdg14_ppa10): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_marine_pollution_content"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg14_ppa10['title']; ?>" value="<?php echo $sdg14_ppa10['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa10['id'])): ?>data-row-id="<?php echo $sdg14_ppa10['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_marine_pollution_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg14_ppa10['description']; ?>" value="<?php echo $sdg14_ppa10['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa10['id'])): ?>data-row-id="<?php echo $sdg14_ppa10['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_marine_pollution_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa10['cost']; ?>" value="<?php echo $sdg14_ppa10['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa10['id'])): ?>data-row-id="<?php echo $sdg14_ppa10['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa10['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    </td>
                    <td><span class="sdg14-text"><?php echo $fourth_points; ?></span></td>
                </tr>

                <tr>
                    <td>14.5</td>
                    <td>Maintaining a local system</td>
                    <td><b>14.5.1 Minimizing alteration of aquatic ecosystems (plan)</b><br><br>
                        Does your campus have a plan to minimize physical, chemical and
                        biological alterations of related aquatic ecosystems? <span class="sdg14-text"><?php echo $alteration_plan; ?></span><br><br>
                    
                    <b>14.5.2 Monitoring the health of aquatic ecosystems</b><br><br>
                        Total number of monitoring PPAs for the health of nearby aquatic<br>
                        ecosystems: <span class="sdg14-text"><?php echo $total_monitoring_ppas; ?></span><br><br>
                        <?php
                         if (!empty($sdg14_ppa11_details)) {
                        foreach ($sdg14_ppa11_details as $sdg14_ppa11): ?>
                    Title of the PPA or Name of Technology: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg14_ppa11['title']; ?>" value="<?php echo $sdg14_ppa11['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.5.2" <?php if (!empty($sdg14_ppa11['id'])): ?>data-row-id="<?php echo $sdg14_ppa11['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg14_ppa11['description']; ?>" value="<?php echo $sdg14_ppa11['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.5.2" <?php if (!empty($sdg14_ppa11['id'])): ?>data-row-id="<?php echo $sdg14_ppa11['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa11['cost']; ?>" value="<?php echo $sdg14_ppa11['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14.5.2" <?php if (!empty($sdg14_ppa11['id'])): ?>data-row-id="<?php echo $sdg14_ppa11['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa11['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    <b>14.5.3 Programmes towards good aquatic stewardship practices</b><br><br>
                        Total number of programs offered towards good aquatic stewardship<br>
                        practices: <span class="sdg14-text"><?php echo $total_ppa12_projects; ?></span><br><br>
                         <?php
                         if (!empty($ppa12_details)) {
                        foreach ($ppa12_details as $sdg14_ppa12): ?>
                    Title of the program: <input type="text" class="editable-field sdg14-text" data-table="tb_aquatic_prog_content"
                                data-other-table="" data-field="project"
                                data-other-value="<?php echo $sdg14_ppa12['project']; ?>" value="<?php echo $sdg14_ppa12['project']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa12['id'])): ?>data-row-id="<?php echo $sdg14_ppa12['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Short Description of the PPA: <input type="text" class="editable-field sdg14-text" data-table="tb_aquatic_prog_content"
                                data-other-table="" data-field="short_decsription"
                                data-other-value="<?php echo $sdg14_ppa12['description']; ?>" value="<?php echo $sdg14_ppa12['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa12['id'])): ?>data-row-id="<?php echo $sdg14_ppa12['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Total enrollees(male): <input type="text" class="editable-field sdg14-text" data-table="tb_aquatic_prog_content"
                                data-other-table="" data-field="tol_male"
                                data-other-value="<?php echo $sdg14_ppa12['male']; ?>" value="<?php echo $sdg14_ppa12['male']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa12['id'])): ?>data-row-id="<?php echo $sdg14_ppa12['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Total enrollees(female): <input type="text" class="editable-field sdg14-text" data-table="tb_aquatic_prog_content"
                                data-other-table="" data-field="tol_female"
                                data-other-value="<?php echo $sdg14_ppa12['female']; ?>" value="<?php echo $sdg14_ppa12['female']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa12['id'])): ?>data-row-id="<?php echo $sdg14_ppa12['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_aquatic_prog_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa12['cost']; ?>" value="<?php echo $sdg14_ppa12['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa12['id'])): ?>data-row-id="<?php echo $sdg14_ppa12['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa12['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                   
                   <b>14.5.4 Collaboration for shared aquatic ecosystems</b><br><br>
                        Total number of collaborations with local community to maintain<br>
                        shared aquatic ecosystems: <span class="sdg14-text"><?php echo $total_ppa13_collab; ?></span><br><br>
                        <?php
                         if (!empty($ppa13_details)) {
                        foreach ($ppa13_details as $sdg14_ppa13): ?>
                    Title of the collaboration: <input type="text" class="editable-field sdg14-text" data-table="tb_aquatic_eco_content"
                                data-other-table="" data-field="title_collab"
                                data-other-value="<?php echo $sdg14_ppa13['title']; ?>" value="<?php echo $sdg14_ppa13['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa13['id'])): ?>data-row-id="<?php echo $sdg14_ppa13['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Short Description: <input type="text" class="editable-field sdg14-text" data-table="tb_aquatic_eco_content"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg14_ppa13['description']; ?>" value="<?php echo $sdg14_ppa13['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa13['id'])): ?>data-row-id="<?php echo $sdg14_ppa13['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg14-text" data-table="tb_aquatic_eco_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg14_ppa13['cost']; ?>" value="<?php echo $sdg14_ppa13['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php if (!empty($sdg14_ppa13['id'])): ?>data-row-id="<?php echo $sdg14_ppa13['id']; ?>"<?php endif; ?> <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg14-text"><?php echo $sdg14_ppa13['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                   
                   <b>14.5.5 Watershed management strategy </b><br><br>
                        Does your campus have a watershed management strategy based on<br>
                        location specific diversity of aquatic species? <span class="sdg14-text"><?php echo $aquatic_diversity; ?></span><br><br>
                        
                        Total number of strategies: <input type="number" class="editable-field sdg14-text" data-table="tb_water_manage" 
                        data-other-table="" data-field="total_strat" 
                        data-other-value="<?php echo $total_water_strat; ?>" value="<?php echo $total_water_strat; ?>" 
                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="14" <?php echo getSDG14ReportLockedAttributes($isSDG14ReportLocked); ?>><br>
                        
                    </td>
                    <td><span class="sdg14-text"><?php echo $last_points; ?></span></td>
                </tr>

            </tbody>
        </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg14-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg14-back-btn"><i class="fas fa-arrow-left"></i></button>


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
            const subHeaderText = "SDG 14 Life Below Water";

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

            const spans = clonedTable.querySelectorAll('span.sdg14-text');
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

                        // "SDG 14 Life Below Water" with blue background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(3, 169, 244); // SDG 14 blue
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
            doc.save(`SDG 14 Report (FY ${year}).pdf`);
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
                inp.disabled = isGroup || <?php echo $isSDG14ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Save-on-edit for SDG14 inline fields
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
                if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Save failed', text: msg, confirmButtonColor: '#0A97D9' });
                return;
            }
            input.dataset.otherValue = value;
            if (window.Swal && Swal.fire) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Saved', showConfirmButton: false, timer: 1000 });
            }
        } catch (err) {
            if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Network error', text: 'Please retry.', confirmButtonColor: '#0A97D9' });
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
    <?php if ($isSDG14ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '🔒 SDG14 Report Locked',
                text: 'This SDG14 report is currently locked for the selected year and campus. Data cannot be modified.',
                icon: 'warning',
                confirmButtonText: 'OK',
                confirmButtonColor: '#0A97D9',
                allowOutsideClick: false
            });
        });
    </script>
    <?php endif; ?>
</body>

</html>