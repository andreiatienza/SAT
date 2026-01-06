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

// Check if SDG16 report should be locked when filtered by year
$isSDG16ReportLocked = isSDG16ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g16.png" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <?php echo getLockedInputCSS(); ?>
    
    <style>
        /* Hover effects for editable fields */
        .editable-field:hover:not([disabled]):not([readonly]) {
            background-color: rgba(0, 104, 157, 0.4) !important; /* SDG16 theme color with transparency */
            border-color: #00689D !important;
        }
        
        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(0, 104, 157, 0.4) !important;
            border-color: #00689D !important;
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
            border: 2px solid #126A9F;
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
            border-color: #126A9F;
        }

        .filter-container select:focus {
            border-color: #126A9F;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #126A9F;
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
            background-color: #126A9F;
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
            color: #126A9F;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #126A9F;
        }

        .editable-field:hover {
            background-color: #126A9F;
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
<?php include('sdg16_report_backend.php'); ?>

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
    
    <div id="report-content" <?php if ($isSDG16ReportLocked): ?>class="sdg16-report-locked"<?php endif; ?>>
        <h1 style="background-color: #126A9F; color: white;">SDG 16 Peace, Justice and Strong Institutions</h1>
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
                    <td>16.1 </td>
                    <td>Research on peace and justice</td>
                    <td><b>16.1.1 Biodiversity in the community</b><br><br>
                        Total number of research on peace and justice: <span
                            class="sdg16-text"><?php echo $research_on_justice; ?></span><br><br>
                        <?php
                        // Check if the research array has data
                        if (!empty($sdg16_research)) {
                            foreach ($sdg16_research as $research_sdg16): ?>
                                Title of research: <input type="text" class="editable-field sdg16-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                <?php if (!empty($research_sdg16['id'])): ?>data-row-id="<?php echo $research_sdg16['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg16['title']; ?>" value="<?php echo $research_sdg16['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg16-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                <?php if (!empty($research_sdg16['id'])): ?>data-row-id="<?php echo $research_sdg16['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg16['author']; ?>" value="<?php echo $research_sdg16['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>><br>
                                
                                Year of publication: <input type="number" class="editable-field sdg16-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                <?php if (!empty($research_sdg16['id'])): ?>data-row-id="<?php echo $research_sdg16['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg16['year']; ?>" value="<?php echo $research_sdg16['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="number" class="editable-field sdg16-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                <?php if (!empty($research_sdg16['id'])): ?>data-row-id="<?php echo $research_sdg16['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg16['citations']; ?>" value="<?php echo $research_sdg16['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em><br><br>";
                        }
                        ?>
                    </td>
                    <td><span class="sdg16-text"><?php echo $research_points; ?></span></td>
                </tr>

                <tr>
                    <td>16.2 </td>
                    <td>University governance measures</td>
                    <td><b>16.2.1 Elected representation</b><br><br>
                        Does your campus have elected representation on the campus' highest governing body from students, faculty and staff: <span class="sdg16-text"><?php echo $gov_reps; ?></span><br><br>
                        <br>
                    
                        <b>16.2.2 Students' organizations</b><br><br>
                        Total number of recognized campus student organizations: <span class="sdg16-text"><?php echo $total_organization; ?></span><br><br>
                        Total number of students who are member of internal recognized
                        students organizations: <span class="sdg16-text"><?php echo $total_stud_internal; ?></span>
                        (male <span class="sdg16-text"><?php echo $male_stud_internal; ?></span> / female <span class="sdg16-text"><?php echo $female_stud_internal; ?></span>)<br><br>
                        Total number of students who are member of external
                        organizations: <span class="sdg16-text"><?php echo $total_stud_external; ?></span>
                        (male <span class="sdg16-text"><?php echo $male_stud_external; ?></span> / female <span class="sdg16-text"><?php echo $female_stud_external; ?></span>)<br><br>
                        <span class="sdg16-text"><?php echo $percent_internal_stud; ?></span>% of the student population are member or recognized campus
                        student organizations.<br><br>
                        <span class="sdg16-text"><?php echo $percent_external_stud; ?></span>% of the student population are affiliated with external
                        organizations.
                        
                        <br><br><br>
                        
                        <b>16.2.3 Identify and engage with local stakeholders</b><br><br>
                        Total number of policies and/or procedures for local and external stakeholders engagement: <span class="sdg16-text"><?php echo $policies_stakeholder; ?></span><br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg16-text"><?php echo $ppas_implemented; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg16_ppa1_details)) {
                                    foreach ($sdg16_ppa1_details as $sdg16_ppa1): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_stakeholders_content"
                                data-other-table="" data-field="title_ppa" data-row-id="<?php echo $sdg16_ppa1['id']; ?>" data-other-value="<?php echo $sdg16_ppa1['title']; ?>" value="<?php echo $sdg16_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_stakeholders_content"
                                data-other-table="" data-field="description" data-row-id="<?php echo $sdg16_ppa1['id']; ?>" data-other-value="<?php echo $sdg16_ppa1['description']; ?>" value="<?php echo $sdg16_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                               Total Cost: <input type="text" class="editable-field sdg16-text" data-table="tb_stakeholders_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg16_ppa1['id']; ?>" data-other-value="<?php echo $sdg16_ppa1['cost']; ?>" value="<?php echo $sdg16_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg16-text"><?php echo $sdg16_ppa1['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>

                        
                    
                        <b>16.2.4 Participatory bodies for stakeholder engagement</b><br><br>
                        Does your campus ensure that local stakeholders in the campus can
                        participate or has a meaningful mechanism in campus decision making: <span class="sdg16-text"><?php echo $stakeholder_participation; ?></span><br><br>
                        Total number of strategies to ensure that local stakeholders participate in the campus decision making:<input type="number" class="editable-field sdg16-text" data-table="tb_stakeholder_participation" data-field="total_strategies" data-other-value="<?php echo $total_strategies; ?>" value="<?php echo $total_strategies; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>><br>
                        
                        <br><br>
                        
                        <b>16.2.5 University principles on corruption and bribery</b><br><br>
                        Does your campus publish any campus principles and commitments
                        on organized crime, corruption and bribery: <span class="sdg16-text"><?php echo $principles_on_crime_corruption; ?></span> <br><br>
                        Number of published campus principles and commitments on
                        organized crime, corruption and bribery:<input type="number" class="editable-field sdg16-text" data-table="tb_corruption" data-field="total_commitments" data-other-value="<?php echo $total_commitments; ?>" value="<?php echo $total_commitments; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>><br>
                        
                        <br><br>
                        
                        <b>16.2.6 Academic freedom policy </b><br><br>
                        Does your campus as a body have a policy on supporting academic
                        freedom (freedom to choose areas of research and to speak and teach
                        publicly about the area of their research): <span class="sdg16-text"><?php echo $has_policy; ?></span><br><br>

                        Total number of PPAs implemented in accordance to the policy: <span class="sdg16-text"><?php echo $total_ppa2; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg16_ppa2_details)) {
                                    foreach ($sdg16_ppa2_details as $sdg16_ppa2): ?>
                                 Title of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_academic_policy_content"
                                data-other-table="" data-field="ppa_title" data-row-id="<?php echo $sdg16_ppa2['id']; ?>" data-other-value="<?php echo $sdg16_ppa2['title']; ?>" value="<?php echo $sdg16_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_academic_policy_content"
                                data-other-table="" data-field="short_decsription" data-row-id="<?php echo $sdg16_ppa2['id']; ?>" data-other-value="<?php echo $sdg16_ppa2['description']; ?>" value="<?php echo $sdg16_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                               Total Cost: <input type="text" class="editable-field sdg16-text" data-table="tb_academic_policy_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg16_ppa2['id']; ?>" data-other-value="<?php echo $sdg16_ppa2['cost']; ?>" value="<?php echo $sdg16_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg16-text"><?php echo $sdg16_ppa2['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                        
                        
                    
                        <b>16.2.7 Publish financial data</b><br><br>
                        Does your campus have a publication of campus financial data: <span class="sdg16-text"><?php echo $publication_data; ?></span><br><br>

                    </td>
                    <td><span class="sdg16-text"><?php echo $second_points; ?></span></td>
                </tr>

                <tr>
                    <td>16.3</td>
                    <td> Working with government </td>
                    <td><b>16.3.1 Provide expert advice to government</b><br><br>
                        Total number of campus stakeholders' participation in giving expert
                        advice to local, regional or national government: <span class="sdg16-text"><?php echo $total_participation; ?></span><br>
                        
                        <br>

                        <b>16.3.2 Policy and lawmakers outreach and education</b><br><br>
                        Total number of provided outreach and education to policy and
                        lawmakers: <span class="sdg16-text"><?php echo $total_ppa3; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg16_ppa3_details)) {
                                    foreach ($sdg16_ppa3_details as $sdg16_ppa3): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-row-id="<?php echo $sdg16_ppa3['id']; ?>" data-other-value="<?php echo $sdg16_ppa3['title']; ?>" value="<?php echo $sdg16_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16.3.2" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg16_ppa3['id']; ?>" data-other-value="<?php echo $sdg16_ppa3['description']; ?>" value="<?php echo $sdg16_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16.3.2" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                               Total Cost: <input type="text" class="editable-field sdg16-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg16_ppa3['id']; ?>" data-other-value="<?php echo $sdg16_ppa3['cost']; ?>" value="<?php echo $sdg16_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16.3.2" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg16-text"><?php echo $sdg16_ppa3['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                    
                        

                    <b>16.3.3 Participation in government research </b><br><br>
                        Total number of policy-focused research undertaken in collaboration
                        with government departments: <span class="sdg16-text"><?php echo $total_ppa4; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg16_ppa4_details)) {
                                    foreach ($sdg16_ppa4_details as $sdg16_ppa4): ?>
                                 Title of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_participation_content"
                                data-other-table="" data-field="title_ppa" data-row-id="<?php echo $sdg16_ppa4['id']; ?>" data-other-value="<?php echo $sdg16_ppa4['title']; ?>" value="<?php echo $sdg16_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_participation_content"
                                data-other-table="" data-field="description" data-row-id="<?php echo $sdg16_ppa4['id']; ?>" data-other-value="<?php echo $sdg16_ppa4['description']; ?>" value="<?php echo $sdg16_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                               Total Cost: <input type="text" class="editable-field sdg16-text" data-table="tb_participation_content"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg16_ppa4['id']; ?>" data-other-value="<?php echo $sdg16_ppa4['cost']; ?>" value="<?php echo $sdg16_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg16-text"><?php echo $sdg16_ppa4['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                        
                        

                    <b>16.3.4 Neutral platform to discuss issues</b><br><br>
                        Total number of neutral platforms provided by the campus to discuss
                        issues: <span class="sdg16-text"><?php echo $total_ppa5; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg16_ppa5_details)) {
                                    foreach ($sdg16_ppa5_details as $sdg16_ppa5): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-row-id="<?php echo $sdg16_ppa5['id']; ?>" data-other-value="<?php echo $sdg16_ppa5['title']; ?>" value="<?php echo $sdg16_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16.3.4" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg16-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-row-id="<?php echo $sdg16_ppa5['id']; ?>" data-other-value="<?php echo $sdg16_ppa5['description']; ?>" value="<?php echo $sdg16_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16.3.4" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                               Total Cost: <input type="text" class="editable-field sdg16-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-row-id="<?php echo $sdg16_ppa5['id']; ?>" data-other-value="<?php echo $sdg16_ppa5['cost']; ?>" value="<?php echo $sdg16_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="16.3.4" <?php echo getSDG16ReportLockedAttributes($isSDG16ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg16-text"><?php echo $sdg16_ppa5['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                    </td>
                    <td><span class="sdg16-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>16.4 </td>
                    <td>Proportion of students and employees that are in need of legal assistance</td>
                    <td><b>16.4.1 Number of students that are in need of legal assistance</b><br><br>
                        Total number of students that are in need of legal assistance: <span class="sdg16-text"><?php echo $total_stud_legal_assist; ?></span>
                        (male <span class="sdg16-text"><?php echo $male_stud_legal_assist; ?></span> / female <span class="sdg16-text"><?php echo $female_stud_legal_assist; ?></span>)<br><br>

                        <b>16.4.2 Number of employees that are in need of legal assistance</b><br><br>
                        Total number of employees that are in need of legal assistance: <span class="sdg16-text"><?php echo $total_emp_legal_assist; ?></span>
                        (male <span class="sdg16-text"><?php echo $male_emp_legal_assist; ?></span> / female <span class="sdg16-text"><?php echo $female_emp_legal_assist; ?></span>)<br><br>

                    </td>
                    <td></td>
                </tr>

            </tbody>
        </table>

    </div>

    <button type="button" onclick="downloadPDF()" class="sdg16-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg16-back-btn"><i class="fas fa-arrow-left"></i></button>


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
            const subHeaderText = "SDG 16 Peace, Justice and Strong Institutions";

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

            const spans = clonedTable.querySelectorAll('span.sdg16-text');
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

                        // "SDG 16 Peace, Justice and Strong Institutions" with blue background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(18, 106, 159); // SDG 16 blue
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
            doc.save(`SDG 16 Report (FY ${year}).pdf`);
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
     // Disable inputs when a campus group is selected (CSD or group options)
     (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG16ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
     })();

     // Save-on-edit for SDG16 inline fields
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

    <?php if ($isSDG16ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                Swal.fire({
                    title: 'Report Locked',
                    text: 'This SDG16 report is locked for the selected year and cannot be edited.',
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#00689D'
                });
            }, 500);
        });
    </script>
    <?php endif; ?>

</body>

</html>