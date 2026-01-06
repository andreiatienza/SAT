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

// Check if SDG15 report should be locked when filtered by year
$isSDG15ReportLocked = isSDG15ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g15.png" type="image/x-icon">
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
            border: 2px solid #62b134;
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
            border-color: #62b134;
        }

        .filter-container select:focus {
            border-color: #62b134;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #62b134;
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
            background-color: #62b134;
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
            color: #62b134;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #62b134;
        }

        .editable-field:hover {
            background-color: #62b134;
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
            background-color: rgba(86, 192, 43, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(86, 192, 43, 0.4);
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
<?php include('sdg15_report_backend.php'); ?>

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
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #56C02B; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
    
    <div id="report-content" <?php echo $isSDG15ReportLocked ? 'class="sdg15-report-locked"' : ''; ?>>
        <h1 style="background-color: #62b134; color: white;">SDG 15 Life on Land</h1>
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
                    <td>15.1</td>
                    <td>Research on land ecosystems</td>
                    <td><b>15.1.1 Research on land ecosystems</b><br><br>
                        Total number of research on land ecosystems: <span
                            class="editable-field sdg15-text"><?php echo $research_on_land; ?></span><br><br>
                        <?php
                        // Check if the research array has data
                        if (!empty($sdg15_research)) {
                            foreach ($sdg15_research as $research_sdg15): ?>

                            Title of research: <input type="text" class="editable-field sdg15-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                <?php if (!empty($research_sdg15['id'])): ?>data-row-id="<?php echo $research_sdg15['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg15['title']; ?>" value="<?php echo $research_sdg15['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15" <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                             Author: <input type="text" class="editable-field sdg15-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                <?php if (!empty($research_sdg15['id'])): ?>data-row-id="<?php echo $research_sdg15['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg15['author']; ?>" value="<?php echo $research_sdg15['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15" <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                             Year of publication: <input type="text" class="editable-field sdg15-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                <?php if (!empty($research_sdg15['id'])): ?>data-row-id="<?php echo $research_sdg15['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg15['year']; ?>" value="<?php echo $research_sdg15['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15" <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                                
                                <br>
                             Total number of citations: <input type="text" class="editable-field sdg15-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                <?php if (!empty($research_sdg15['id'])): ?>data-row-id="<?php echo $research_sdg15['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg15['citations']; ?>" value="<?php echo $research_sdg15['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15" <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                            <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em><br><br>";
                        }
                        ?>

                    </td>
                    <td><span class="editable-field sdg15-text"><?php echo $research_points; ?></span></td>
                </tr>

                <tr>
                    <td>15.2</td>
                    <td>Sustainable land practices</td>
                    <td><b>15.2.1 Measures that promote sustainable land practices</b><br><br>
                        <b>15.2.1.1 Students</b><br><br>
                        Total number of students with available space at home for gardening: <span class="editable-field sdg15-text"><?php echo $total_stud_gardening; ?></span>
                        (male <span class="editable-field sdg15-text"><?php echo $male_stud_gardening; ?></span> / female <span class="editable-field sdg15-text"><?php echo $female_stud_gardening; ?></span>)<br><br>
                        Total number of students with available space at home for vertical gardening: <span class="editable-field sdg15-text"><?php echo $total_stud_vertical_garden; ?></span>
                        (male <span class="editable-field sdg15-text"><?php echo $male_stud_vertical_garden; ?></span> / female <span class="editable-field sdg15-text"><?php echo $female_stud_vertical_garden; ?></span>)<br><br>
                        
                        <span class="editable-field sdg15-text"><?php echo $percent_stud_gardening; ?></span>% of the student population has available space at home for gardening.<br>
                        <span class="editable-field sdg15-text"><?php echo $percent_stud_vertical_garden; ?></span>% of the student population has available space at home for vertical gardening.<br><br>
                        
                        <b>15.2.1.2 Employees</b><br><br>
                        Total number of employees with available space at home for gardening: <span class="editable-field sdg15-text"><?php echo $total_emp_gardening; ?></span>
                        (male <span class="editable-field sdg15-text"><?php echo $male_emp_gardening; ?></span> / female <span class="editable-field sdg15-text"><?php echo $female_emp_gardening;
                        ?></span>)<br><br>
                        

                        Total number of employees with available space at home for vertical gardening: <span class="editable-field sdg15-text"><?php echo $total_vertical_gardening_space; ?></span>
                        (male <span class="editable-field sdg15-text"><?php echo $male_emp_vertical_garden; ?></span> / female <span class="editable-field sdg15-text"><?php echo $female_emp_vertical_garden; ?></span>)<br><br>
                        
                        <span class="editable-field sdg15-text"><?php echo $percent_emp_gardening; ?></span>% of the employee population has available space at home for gardening.<br>
                        <span class="editable-field sdg15-text"><?php echo $percent_emp_vertical_garden; ?></span>% of the employee population has available space at home for vertical gardening.<br><br>
                        
                        
                        Total number of sustainable land practices implemented: <span class="editable-field sdg15-text"><?php echo $total_ppa1; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg15_ppa1_details)) {
                                    foreach ($sdg15_ppa1_details as $sdg15_ppa1): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg15_ppa1['title']; ?>" value="<?php echo $sdg15_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.2.1" <?php if (!empty($sdg15_ppa1['id'])): ?>data-row-id="<?php echo $sdg15_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg15_ppa1['short_description']; ?>" value="<?php echo $sdg15_ppa1['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.2.1" <?php if (!empty($sdg15_ppa1['id'])): ?>data-row-id="<?php echo $sdg15_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg15_ppa1['cost']; ?>" value="<?php echo $sdg15_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.2.1" <?php if (!empty($sdg15_ppa1['id'])): ?>data-row-id="<?php echo $sdg15_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                                Fund Source: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source" data-other-value="<?php echo $sdg15_ppa1['fund']; ?>" value="<?php echo $sdg15_ppa1['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.2.1" <?php if (!empty($sdg15_ppa1['id'])): ?>data-row-id="<?php echo $sdg15_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                    </td>
                    <td><span class="editable-field sdg15-text"><?php echo $second_points; ?></span></td>
                </tr>

                <tr>
                    <td>15.3</td>
                    <td> Proportion of endangered flora and fauna in the campus</td>
                    <td><b>15.3.1 Number of endangered flora/fauna in the campus </b><br><br>
                        Total number of endangered flora/fauna in the campus:<input type="number" class="editable-field sdg15-text" data-table="tb_flora_fauna" data-field="total_fauna" data-other-value="<?php echo $total_fauna; ?>" value="<?php echo $total_fauna; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="15" <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>><br><br>
                        
                        <b>15.3.2 Measures to conserve the endangered species</b><br><br>
                        Total number of conservation measures for endangered species: <span class="editable-field sdg15-text"><?php echo $total_ppa2; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg15_ppa2_details)) {
                                    foreach ($sdg15_ppa2_details as $sdg15_ppa2): ?>
                                 Title of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg15_ppa2['title']; ?>" value="<?php echo $sdg15_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.3.2" <?php if (!empty($sdg15_ppa2['id'])): ?>data-row-id="<?php echo $sdg15_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg15_ppa2['short_description']; ?>" value="<?php echo $sdg15_ppa2['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.3.2" <?php if (!empty($sdg15_ppa2['id'])): ?>data-row-id="<?php echo $sdg15_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg15_ppa2['cost']; ?>" value="<?php echo $sdg15_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.3.2" <?php if (!empty($sdg15_ppa2['id'])): ?>data-row-id="<?php echo $sdg15_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="editable-field sdg15-text"><?php echo $sdg15_ppa2['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                            

                    </td>
                    <td><span class="editable-field sdg15-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>15.4</td>
                    <td>Sustainable use of land</td>
                    <td><b>15.4.1 Events about sustainable use of land</b><br>
                        Total number of events organized/supported by the campus: <span class="editable-field sdg15-text"><?php echo $total_ppa3; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg15_ppa3_details)) {
                                    foreach ($sdg15_ppa3_details as $sdg15_ppa3): ?>
                                 Title of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg15_ppa3['title']; ?>" value="<?php echo $sdg15_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.4.1" <?php if (!empty($sdg15_ppa3['id'])): ?>data-row-id="<?php echo $sdg15_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg15_ppa3['short_description']; ?>" value="<?php echo $sdg15_ppa3['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.4.1" <?php if (!empty($sdg15_ppa3['id'])): ?>data-row-id="<?php echo $sdg15_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg15_ppa3['cost']; ?>" value="<?php echo $sdg15_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.4.1" <?php if (!empty($sdg15_ppa3['id'])): ?>data-row-id="<?php echo $sdg15_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="editable-field sdg15-text"><?php echo $sdg15_ppa3['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>

                    <b>15.4.2 Sustainably farmed food on campus</b><br><br>
                        Total number of policies ensuring that food on campus is sustainably farmed: <span class="editable-field sdg15-text"><?php echo $total_locally_purchase_food; ?></span><br><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="editable-field sdg15-text"><?php echo $number_local_producers; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg15_ppa4_details)) {
                                    foreach ($sdg15_ppa4_details as $sdg15_ppa4): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_sustainable_food_content"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg15_ppa4['title']; ?>" value="<?php echo $sdg15_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15" <?php if (!empty($sdg15_ppa4['id'])): ?>data-row-id="<?php echo $sdg15_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_sustainable_food_content"
                                data-other-table="" data-field="short_decsription" data-other-value="<?php echo $sdg15_ppa4['short_description']; ?>" value="<?php echo $sdg15_ppa4['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15" <?php if (!empty($sdg15_ppa4['id'])): ?>data-row-id="<?php echo $sdg15_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg15-text" data-table="tb_sustainable_food_content"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg15_ppa4['cost']; ?>" value="<?php echo $sdg15_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15" <?php if (!empty($sdg15_ppa4['id'])): ?>data-row-id="<?php echo $sdg15_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="editable-field sdg15-text"><?php echo $sdg15_ppa4['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                    
                    <b>15.4.3 Maintain and extend current ecosystems biodiversity</b><br><br>
                        Total number of campus initiatives to maintain and extend current<br>
                        ecosystem biodiversity: <span class="editable-field sdg15-text"><?php echo $total_ppa5; ?></span><br><br>

                            <?php
                                // Check if the research array has data
                                if (!empty($sdg15_ppa5_details)) {
                                    foreach ($sdg15_ppa5_details as $sdg15_ppa5): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg15_ppa5['title']; ?>" value="<?php echo $sdg15_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.4.3" <?php if (!empty($sdg15_ppa5['id'])): ?>data-row-id="<?php echo $sdg15_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg15_ppa5['short_description']; ?>" value="<?php echo $sdg15_ppa5['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.4.3" <?php if (!empty($sdg15_ppa5['id'])): ?>data-row-id="<?php echo $sdg15_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg15_ppa5['cost']; ?>" value="<?php echo $sdg15_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.4.3" <?php if (!empty($sdg15_ppa5['id'])): ?>data-row-id="<?php echo $sdg15_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="editable-field sdg15-text"><?php echo $sdg15_ppa5['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>

                    </td>
                    <td><span class="editable-field sdg15-text"><?php echo $fourth_points; ?></span></td>
                </tr>

                <tr>
                    <td>15.5 </td>
                    <td>Sustaining biodiversity of the community</td>
                    <td><b>15.5.1 Biodiversity in the community</b><br><br>
                        Total number of extension PPAs that sustain the biodiversity of the community: <span class="editable-field sdg15-text"><?php echo $total_ppa6; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg15_ppa6_details)) {
                                    foreach ($sdg15_ppa6_details as $sdg15_ppa6): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg15_ppa6['title']; ?>" value="<?php echo $sdg15_ppa6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.5.1" <?php if (!empty($sdg15_ppa6['id'])): ?>data-row-id="<?php echo $sdg15_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg15_ppa6['short_description']; ?>" value="<?php echo $sdg15_ppa6['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.5.1" <?php if (!empty($sdg15_ppa6['id'])): ?>data-row-id="<?php echo $sdg15_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg15-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg15_ppa6['cost']; ?>" value="<?php echo $sdg15_ppa6['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="15.5.1" <?php if (!empty($sdg15_ppa6['id'])): ?>data-row-id="<?php echo $sdg15_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG15ReportLockedAttributes($isSDG15ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="editable-field sdg15-text"><?php echo $sdg15_ppa6['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                            
                    </td>
                    <td><span class="editable-field sdg15-text"><?php echo $last_points; ?></span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg15-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg15-back-btn"><i class="fas fa-arrow-left"></i></button>
    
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
            const subHeaderText = "SDG 15 Life on Land";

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

            const spans = clonedTable.querySelectorAll('span.sdg15-text');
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

                        // "SDG 15 Life on Land" with green background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(105, 240, 174); // SDG 15 green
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
            doc.save(`SDG 15 Report (FY ${year}).pdf`);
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
                inp.disabled = isGroup || <?php echo $isSDG15ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Save-on-edit for SDG15 inline fields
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
    </script>

    <!-- SweetAlert2 Modal for Lock Notification -->
    <?php if ($isSDG15ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '🔒 SDG15 Report Locked',
                text: 'This SDG15 report is currently locked for the selected year and campus. Data cannot be modified.',
                icon: 'warning',
                confirmButtonText: 'OK',
                confirmButtonColor: '#56C02B',
                allowOutsideClick: false
            });
        });
    </script>
    <?php endif; ?>

</body>

</html>