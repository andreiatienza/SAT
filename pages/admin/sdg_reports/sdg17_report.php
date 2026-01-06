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

// Check if SDG17 report should be locked when filtered by year
$isSDG17ReportLocked = isSDG17ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g17.png" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <?php echo getLockedInputCSS(); ?>
    
    <style>
        /* Hover effects for editable fields */
        .editable-field:hover:not([disabled]):not([readonly]) {
            background-color: rgba(25, 72, 106, 0.4) !important; /* SDG17 theme color with transparency */
            border-color: #19486A !important;
        }
        
        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(25, 72, 106, 0.4) !important;
            border-color: #19486A !important;
        }
        
        /* Locked field hover effects - no white text */
        [disabled]:hover, [readonly]:hover {
            color: #6c757d !important; /* Keep text gray, not white */
            background-color: #f8f9fa !important;
        }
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
            border: 2px solid #18486a;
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
            border-color: #18486a;
        }

        .filter-container select:focus {
            border-color: #18486a;
            box-shadow: 0 0 0 2px rgba(33, 150, 243, 0.2);
        }

        .filter-button {
            background-color: #18486a;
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
            background-color: #18486a;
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
            color: #18486a;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #18486a;
        }

        .editable-field:hover {
            background-color: #18486a;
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
    </style>
    
</head>
<?php include('sdg17_report_backend.php'); ?>

<body>
    
    <div class="filter-container">
        <?php
        // Define campus arrays
        $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        
        // Show campus dropdown for CSD and selected main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #19486a; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
    
    <div id="report-content" <?php echo $isSDG17ReportLocked ? 'class="sdg17-report-locked"' : ''; ?>>
        <h1 style="background-color: #18486a; color: white;">SDG 17 Partnerships for the goals</h1>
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
                    <td>17.1</td>
                    <td>Research into partnership for the goals </td>
                    <td><b>17.1.1 Research into partnership for the goals </b><br><br>
                        Total number of research into partnership for the goals: <span
                            class="sdg17-text"><?php echo $total_research_on_partnership; ?></span><br>
                        Total number of research co-authored with low or lower-middle income
                        countries: <span
                            class="sdg17-text"><?php echo $total_coauthored_with_lmic; ?></span><br><br>
                        <?php
                        // Check if the research array has data
                        if (!empty($sdg17_research)) {
                            foreach ($sdg17_research as $research_sdg17): ?>
                                Title of research: <input type="text" class="editable-field sdg17-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-row-id="<?php echo $research_sdg17['id'] ?? ''; ?>"
                                data-other-value="<?php echo $research_sdg17['title']; ?>" value="<?php echo $research_sdg17['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg17-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-row-id="<?php echo $research_sdg17['id'] ?? ''; ?>"
                                data-other-value="<?php echo $research_sdg17['author']; ?>" value="<?php echo $research_sdg17['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                                Year of publication: <input type="number" class="editable-field sdg17-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-row-id="<?php echo $research_sdg17['id'] ?? ''; ?>"
                                data-other-value="<?php echo $research_sdg17['year']; ?>" value="<?php echo $research_sdg17['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="number" class="editable-field sdg17-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-row-id="<?php echo $research_sdg17['id'] ?? ''; ?>"
                                data-other-value="<?php echo $research_sdg17['citations']; ?>" value="<?php echo $research_sdg17['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em><br><br>";
                        }
                        ?>

                    </td>
                    <td><span class="sdg17-text"><?php echo $total_research_points; ?></span></td>
                </tr>

                <tr>
                    <td>17.2</td>
                    <td>Relationships to support the goals</td>
                    <td><b>17.2.1 Relationships with regional NGOs and government for SDG policy</b><br><br>
                        Total number of campus direct involvement with regional NGOs and
                        government for SDG policy: <span class="sdg17-text"><?php echo $total_sdg_involve; ?></span><br><br>
                         <?php 
                         if (!empty($sdg17_ppa1_details)) {
                        foreach ($sdg17_ppa1_details as $sdg17_ppa1): ?>
                    Title of the Policy: <input type="text" class="editable-field sdg17-text" data-table="tb_involvement_content"
                                data-other-table="" data-field="policy_title" data-row-id="<?php echo $sdg17_ppa1['id']; ?>" data-other-value="<?php echo $sdg17_ppa1['title']; ?>" value="<?php echo $sdg17_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_involvement_content"
                                data-other-table="" data-field="description" data-row-id="<?php echo $sdg17_ppa1['id']; ?>" data-other-value="<?php echo $sdg17_ppa1['description']; ?>" value="<?php echo $sdg17_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_involvement_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg17_ppa1['id']; ?>" data-other-value="<?php echo $sdg17_ppa1['cost']; ?>" value="<?php echo $sdg17_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                        <br>
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa1['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    <b>17.2.2 Cross sectoral dialogue about SDGs</b><br><br>
                        Total number of cross-sectoral SDG dialogue initiated and/or
                        participated: <span class="sdg17-text"><?php echo $total_sdg_dialogues; ?></span><br><br>
                         <?php 
                         if (!empty($sdg17_ppa2_details)) {
                        foreach ($sdg17_ppa2_details as $sdg17_ppa2): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-row-id="<?php echo $sdg17_ppa2['id']; ?>" data-other-value="<?php echo $sdg17_ppa2['title']; ?>" value="<?php echo $sdg17_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.2" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg17_ppa2['id']; ?>" data-other-value="<?php echo $sdg17_ppa2['description']; ?>" value="<?php echo $sdg17_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.2" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg17_ppa2['id']; ?>" data-other-value="<?php echo $sdg17_ppa2['cost']; ?>" value="<?php echo $sdg17_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.2" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa2['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                   <b>17.2.3 International collaboration data gathering for SDG </b><br><br>
                        Total number of international collaboration on SDG data gathering: <span class="sdg17-text"><?php echo $total_sdg_collaborations; ?></span><br><br>
                      <?php 
                         if (!empty($sdg17_ppa3_details)) {
                        foreach ($sdg17_ppa3_details as $sdg17_ppa3): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-row-id="<?php echo $sdg17_ppa3['id']; ?>" data-other-value="<?php echo $sdg17_ppa3['title']; ?>" value="<?php echo $sdg17_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.3" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg17_ppa3['id']; ?>" data-other-value="<?php echo $sdg17_ppa3['description']; ?>" value="<?php echo $sdg17_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.3" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg17_ppa3['id']; ?>" data-other-value="<?php echo $sdg17_ppa3['cost']; ?>" value="<?php echo $sdg17_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.3" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa3['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    <b>17.2.4 Collaboration for SDG best practice</b><br><br>
                        Total number of international collaboration for SDG best practice: <span class="sdg17-text"><?php echo $total_sdg_best_practices; ?></span><br><br>
                      <?php 
                         if (!empty($sdg17_ppa4_details)) {
                        foreach ($sdg17_ppa4_details as $sdg17_ppa4): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-row-id="<?php echo $sdg17_ppa4['id']; ?>" data-other-value="<?php echo $sdg17_ppa4['title']; ?>" value="<?php echo $sdg17_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.4" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg17_ppa4['id']; ?>" data-other-value="<?php echo $sdg17_ppa4['description']; ?>" value="<?php echo $sdg17_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.4" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg17_ppa4['id']; ?>" data-other-value="<?php echo $sdg17_ppa4['cost']; ?>" value="<?php echo $sdg17_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17.2.4" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                            <br>
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa4['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                   <b>17.2.5 Collaboration with NGOs for SDGs </b><br><br>
                        Total number of SDG projects in collaboration with NGOs: <span class="sdg17-text"><?php echo $total_ngos_collab; ?></span><br><br>
                        Total number of volunteering programmes: <span class="sdg17-text"><?php echo $total_volunteer_programs; ?></span><br>
                        Total number of research programmes: <span class="sdg17-text"><?php echo $total_research_programs; ?></span><br>
                        Total number of developed educational resources: <span class="sdg17-text"><?php echo $total_educational_resources; ?></span><br><br>
                      <?php 
                         if (!empty($sdg17_ppa5_details)) {
                        foreach ($sdg17_ppa5_details as $sdg17_ppa5): ?>
                    Title of the Policy: <input type="text" class="editable-field sdg17-text" data-table="tb_collaboration_content"
                                data-other-table="" data-field="title_ppa" data-row-id="<?php echo $sdg17_ppa5['id']; ?>" data-other-value="<?php echo $sdg17_ppa5['title']; ?>" value="<?php echo $sdg17_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_collaboration_content"
                                data-other-table="" data-field="description" data-row-id="<?php echo $sdg17_ppa5['id']; ?>" data-other-value="<?php echo $sdg17_ppa5['description']; ?>" value="<?php echo $sdg17_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_collaboration_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg17_ppa5['id']; ?>" data-other-value="<?php echo $sdg17_ppa5['cost']; ?>" value="<?php echo $sdg17_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>>
                        <br>
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa5['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    </td>
                    <td><span class="sdg17-text"><?php echo $second_points; ?></span></td>
                </tr>

                <tr>
                    <td>17.3</td>
                    <td>Publication of SDG Reports</td>
                    <td><b>17.3.1 Publication of SDG reports - per SDG</b><br><br>
                        Does your campus have separate publications per SDGs? <span class="sdg17-text"><?php echo $publication_status; ?></span><br>
                        &emsp;•&emsp;Yes<br>
                        &emsp;•&emsp;No<br><br>
                        If yes, kindly check all the SDGs with separate publications: <span class="sdg17-text"><?php echo $publication_list; ?></span><br>
                        &emsp;•&emsp;SDG 1<br>
                        &emsp;•&emsp;SDG 2<br>
                        &emsp;•&emsp;SDG 3…<br>

                    </td>
                    <td><span class="sdg17-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>17.4</td>
                    <td>Education for the SDGs</td>
                    <td><b>17.4.1. Education for SDGs commitment to meaningful education</b><br><br>
                        Does your campus have a commitment to meaningful education
                        around the SDGs that is relevant and applicable to all students? <span class="sdg17-text"><?php echo $sdg_commitment_status; ?></span><br>
                        &emsp;•&emsp;Yes<br>
                        &emsp;•&emsp;No<br><br>
                        Total number of PPAs implemented in accordance to the
                        commitment: <input type="number" class="editable-field sdg17-text" data-table="tb_education_pledges" 
                        data-other-table="" data-field="total_ppa" data-other-value="<?php echo $total_education_ppa; ?>" value="<?php echo $total_education_ppa; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br><br>
                    
                    <b>17.4.2 Education for SDGs: specific courses on sustainability</b><br><br>
                        Does your campus offer specific courses on sustainability? <span class="sdg17-text"><?php echo $sustainability_courses_status; ?></span><br>
                        &emsp;•&emsp;Yes<br>
                        &emsp;•&emsp;No<br><br>
                        Total number of specific courses on sustainability: <span class="sdg17-text"><?php echo $total_sustainability_courses; ?></span><br><br>
                         <?php 
                         if (!empty($sdg17_ppa6_courses)) {
                        foreach ($sdg17_ppa6_courses as $sdg17_ppa6): ?>
                    Title of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_specific_course_content"
                                data-other-table="" data-field="course_title"
                                data-other-value="<?php echo $sdg17_ppa6['title']; ?>" value="<?php echo $sdg17_ppa6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                    Type of course: <input type="text" class="editable-field sdg17-text" data-table="tb_specific_course_content"
                                data-other-table="" data-field="course_type"
                                data-other-value="<?php echo $sdg17_ppa6['type']; ?>" value="<?php echo $sdg17_ppa6['type']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                    Short Description: <input type="text" class="editable-field sdg17-text" data-table="tb_specific_course_content"
                                data-other-table="" data-field="description"
                                data-other-value="<?php echo $sdg17_ppa6['description']; ?>" value="<?php echo $sdg17_ppa6['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_specific_course_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg17_ppa6['cost']; ?>" value="<?php echo $sdg17_ppa6['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa6['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                   
                   <b>17.4.3 Education for SDGs in the wider community</b><br><br>
                        Total number of educational outreach activities for the wider
                        community: <span class="sdg17-text"><?php echo $total_community_outreach; ?></span> <br><br>
                        Total number of educational outreach activities for campus alumni: <span class="sdg17-text"><?php echo $total_alumni_outreach; ?></span><br>
                        Total number of educational outreach activities for local residents: <span class="sdg17-text"><?php echo $total_local_residents_outreach; ?></span><br>
                        Total number of educational outreach activities for displaced people: <span class="sdg17-text"><?php echo $total_displaced_people_outreach; ?></span><br><br>
                        <?php 
                         if (!empty($wider_community_partnerships)) {
                        foreach ($wider_community_partnerships as $sdg17_ppa7): ?>
                        
                    Title of the PPA: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_wider_community_contents"
                                data-other-table="" data-field="title_partnership" data-row-id="<?php echo $sdg17_ppa7['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa7['title']; ?>" value="<?php echo $sdg17_ppa7['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                    
                    Short Description: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_wider_community_contents"
                                data-other-table="" data-field="description" data-row-id="<?php echo $sdg17_ppa7['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa7['description']; ?>" value="<?php echo $sdg17_ppa7['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_ppa_wider_community_contents"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg17_ppa7['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa7['cost']; ?>" value="<?php echo $sdg17_ppa7['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa7['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    </td>
                    <td><span class="sdg17-text"><?php echo $fourth_points; ?></span></td>
                </tr>

                <tr>
                    <td>17.5</td>
                    <td>Local and international partnerships</td>
                    <td><b>17.5.1 Number of local partnerships </b><br><br>
                        Total number of local partnerships: <span class="sdg17-text"><?php echo $total_local_partnerships; ?></span><br><br>
                       <?php 
                         if (!empty($local_partnerships)) {
                        foreach ($local_partnerships as $sdg17_ppa8): ?>
                    Title of partership: <input type="text" class="editable-field sdg17-text" data-table="tb_local_partner_content"
                                data-other-table="" data-field="title_partnership" data-row-id="<?php echo $sdg17_ppa8['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa8['title']; ?>" value="<?php echo $sdg17_ppa8['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                    
                    Short Description: <input type="text" class="editable-field sdg17-text" data-table="tb_local_partner_content"
                                data-other-table="" data-field="description" data-row-id="<?php echo $sdg17_ppa8['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa8['description']; ?>" value="<?php echo $sdg17_ppa8['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                    Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_local_partner_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg17_ppa8['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa8['cost']; ?>" value="<?php echo $sdg17_ppa8['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa8['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                   <b>17.5.2 Number of international partnerships</b><br><br>
                        Total number of international partnerships: <span class="sdg17-text"><?php echo $total_inter_partners; ?></span><br><br>
                         <?php 
                         if (!empty($inter_partnerships)) {
                        foreach ($inter_partnerships as $sdg17_ppa9): ?>
                    Title of partership: <input type="text" class="editable-field sdg17-text" data-table="tb_inter_partner_content"
                                data-other-table="" data-field="title_partnership" data-row-id="<?php echo $sdg17_ppa9['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa9['title']; ?>" value="<?php echo $sdg17_ppa9['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                    
                    Short Description: <input type="text" class="editable-field sdg17-text" data-table="tb_inter_partner_content"
                                data-other-table="" data-field="description" data-row-id="<?php echo $sdg17_ppa9['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa9['description']; ?>" value="<?php echo $sdg17_ppa9['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                    
                    Total Cost: <input type="text" class="editable-field sdg17-text" data-table="tb_inter_partner_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg17_ppa9['id']; ?>"
                                data-other-value="<?php echo $sdg17_ppa9['cost']; ?>" value="<?php echo $sdg17_ppa9['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="17" <?php echo getSDG17ReportLockedAttributes($isSDG17ReportLocked); ?>><br>
                                
                    Fund Source: <span class="sdg17-text"><?php echo $sdg17_ppa9['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    </td>
                    <td><span class="sdg17-text"><?php echo $last_points; ?></span></td>
                </tr>

            </tbody>
        </table>

    </div>

    <button type="button" onclick="downloadPDF()" class="sdg17-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg17-back-btn"><i class="fas fa-arrow-left"></i></button>


    <script>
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
                alert("Please select a year before downloading the report.");
                return;
            }

            if (isCSD && !campus) {
                alert("Please select a campus before downloading the report.");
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
            const subHeaderText = "SDG 17 Partnerships for the Goals";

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

            const spans = clonedTable.querySelectorAll('span.sdg17-text');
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

                        // "SDG 17 Partnerships for the Goals" with blue background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(33, 150, 243); // SDG 17 blue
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
            doc.save(`SDG 17 Report (FY ${year}).pdf`);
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
     <script src="/backend/sdg_update_report_JavaScript"></script>
     <script>
     // Save-on-edit for SDG17 inline fields (same handler pattern as SDG1)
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
        if (input.dataset.rowId) {
            formData.append('row_id', input.dataset.rowId);
        }

        try {
            const res = await fetch('sdg_update_report_backend.php', { method: 'POST', body: formData });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) {
                const msg = data && data.error ? `Saving failed: ${data.error}` : 'Saving failed. Please try again.';
                if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Save failed', text: msg });
                return;
            }
            // Success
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

    <?php if ($isSDG17ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                Swal.fire({
                    title: 'Report Locked',
                    text: 'This SDG17 report is locked for the selected year and cannot be edited.',
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#19486A'
                });
            }, 500);
        });
    </script>
    <?php endif; ?>

</body>

</html>