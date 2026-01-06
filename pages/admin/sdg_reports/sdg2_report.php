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

// Check if SDG2 report should be locked when filtered by year
$isSDG2ReportLocked = isSDG2ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g2.png" type="image/x-icon">
    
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
            border: 2px solid #FFA000;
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
            border-color: #FFA000;
        }

        .filter-container select:focus {
            border-color: #FFA000;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #FFA000;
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
            background-color: #FFA000;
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
            border-bottom: 2px solid #FFA000;
        }

        .editable-field:hover {
            background-color: transparent;
            color: rgb(255, 152, 0);
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover {
            background-color: #FFA000;
            color: white;
        }

        /* Prevent hover effects when inputs are locked */
        .editable-field[disabled]:hover,
        .editable-field[readonly]:hover {
            background-color: transparent !important;
            color: rgb(255, 152, 0) !important;
            cursor: not-allowed !important;
        }

        .editable-field[disabled]:focus:hover,
        .editable-field[readonly]:focus:hover {
            background-color: transparent !important;
            color: rgb(255, 152, 0) !important;
        }

        /* Hide arrows in WebKit browsers (Chrome, Safari, Edge) */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Disabled input styles */
        input:disabled {
            background-color: #f0f0f0;
            cursor: not-allowed;
            color: #666;
        }

        input:disabled:hover {
            background-color: #f0f0f0;
            color: #666;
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

<?php include('sdg2_report_backend.php'); ?>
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
    // Define campus arrays
    $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    
    // Only show campus dropdown for CSD and main campuses with sub-campuses
    $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
    
    if ($showCampusDropdown): ?>
        <div class="campus-filter">
            <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
            <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #FFA000; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
<div id="report-content" <?php echo $isSDG2ReportLocked ? 'class="sdg2-report-locked"' : ''; ?>>
<h1 style="background-color: #FFA000; color: white;">SDG 2 Zero Hunger</h1> <!-- Moved outside the container -->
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
                <td>2.1</td>
                <td>Research on hunger</td>
                <td><b>2.1.1 Research on hunger</b><br><br>
                    Total number of published research on hunger:
                    <span class="sdg2-text"><?php echo $total_research_on_hunger; ?></span><br><br>
                    
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg2_research)) {
                        foreach ($sdg2_research as $research_sdg2): ?>
                            
                             Title of research:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_researches"
                                data-other-table="tb_researches" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg2['title']; ?>" value="<?php echo $research_sdg2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php if (!empty($research_sdg2['id'])): ?>data-row-id="<?php echo $research_sdg2['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Author:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_researches"
                                data-other-table="tb_researches" data-field="author"
                                data-other-value="<?php echo $research_sdg2['author']; ?>" value="<?php echo $research_sdg2['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php if (!empty($research_sdg2['id'])): ?>data-row-id="<?php echo $research_sdg2['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Year of publication:
                            <input type="number" class="editable-field sdg2-text" data-table="tb_researches"
                                data-other-table="tb_researches" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg2['year']; ?>" value="<?php echo $research_sdg2['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php if (!empty($research_sdg2['id'])): ?>data-row-id="<?php echo $research_sdg2['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Total number of citations:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_researches"
                                data-other-table="tb_researches" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg2['citations']; ?>" value="<?php echo $research_sdg2['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php if (!empty($research_sdg2['id'])): ?>data-row-id="<?php echo $research_sdg2['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br> <br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>

                   <!--List of research: <a-->
                   <!--     href="../../../components/forms/printing_form/printing_form_sdg2/form_sdg2_2.1.1.php">See Research-->
                   <!--     List</a><br><br>-->

                </td>
                <td><span class="sdg2-text"><?php echo $total_research_poverty_pts; ?></span></td>
            </tr>
            <tr>
                <td>2.2</td>
                <td>Campus food waste</td>
                <td><b>2.2.1 Total campus food waste</b><br><br>
                    This is the total food that is discarded or lost uneaten by all catering<br>
                    services on campus. <br><br>
                    Total food waste on campus (per month; kg):
                    <span class="sdg2-text" id="total-food-waste-display"><?php echo $total_food_waste; ?></span><br>
                    
                    
                    1. January
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="jan_waste" data-other-value="<?php echo $jan_waste; ?>" value="<?php echo $jan_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                   
                    2. February
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="feb_waste" data-other-value="<?php echo $feb_waste; ?>" value="<?php echo $feb_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    3. March 
                     <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="mar_waste" data-other-value="<?php echo $mar_waste; ?>" value="<?php echo $mar_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                            
                    
                    4. April 
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="apr_waste" data-other-value="<?php echo $apr_waste; ?>" value="<?php echo $apr_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    5. May 
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="may_waste" data-other-value="<?php echo $may_waste; ?>" value="<?php echo $may_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    6. June 
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="jun_waste" data-other-value="<?php echo $jun_waste; ?>" value="<?php echo $jun_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    7. July 
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="jul_waste" data-other-value="<?php echo $jul_waste; ?>" value="<?php echo $jul_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    8. August 
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="aug_waste" data-other-value="<?php echo $aug_waste; ?>" value="<?php echo $aug_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    9. September 
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="sep_waste" data-other-value="<?php echo $sep_waste; ?>" value="<?php echo $sep_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    10. October 
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="oct_waste" data-other-value="<?php echo $oct_waste; ?>" value="<?php echo $oct_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    11. November 
                    <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="nov_waste" data-other-value="<?php echo $nov_waste; ?>" value="<?php echo $nov_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    12. December 
                     <input type="number" class="editable-field sdg2-text monthly-waste-input" data-table="tb_total_campus_food_waste"
                    data-other-table="" data-field="dec_waste" data-other-value="<?php echo $dec_waste; ?>" value="<?php echo $dec_waste; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    
                    
                    Campus population: <span class="sdg2-text"><?php echo $total_population; ?></span> <br>
                    The sum of the number of students and number of employees
                    in the <br> campus. <br><br>

                    <b>2.2.2 Food waste per capita</b><br>
                    This calculates the food waste per person.<br><br> 
                    Food waste per capita (month):
                    <input type="number" class="editable-field sdg2-text" data-table="tb_food_waste_capita"
                    data-other-table="" data-field="capita_per_month" data-other-value="<?php echo $capita_per_month; ?>" value="<?php echo $capita_per_month; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                  
                    Food waste per capita (annum):
                    <input type="number" class="editable-field sdg2-text" data-table="tb_food_waste_capita"
                    data-other-table="" data-field="capita_per_annum" data-other-value="<?php echo $capita_per_annum; ?>" value="<?php echo $capita_per_annum; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                   
                </td>
                <td><span class="sdg2-text"><?php echo $second_points; ?></span></td>
            </tr>
            <tr>
                <td>2.3</td>
                <td>Student and employee
                    hunger</td>
                <td><b>2.3.1 Proportion of students who experience hunger</b><br><br>
                    A total number of students <span class="sdg2-text"><?php echo $total_students_exp_hunger; ?></span> 
                    (male <span class="sdg2-text"><?php echo $total_male_hunger; ?></span> / female <span class="sdg2-text"><?php echo $total_female_hunger; ?></span> ) from the campus<br>
                    experience hunger in the last 12 months, this equates to <span class="sdg2-text"><?php echo $percent_exp_hunger; ?></span> % of the<br>
                    student's population.<br><br>
                    A total number of students <span class="sdg2-text"><?php echo $total_students_lose_weight; ?></span>
                    (male <span class="sdg2-text"><?php echo $total_male_lose_weight; ?></span> / female <span class="sdg2-text"><?php echo $total_female_lose_weight; ?></span> ) from the campus<br>
                    lose weight in the last 12 months due to poverty, this equates to <span class="sdg2-text"><?php echo $percent_losing_weight; ?></span> %<br>
                    of the student's population.<br><br>

                    <b>2.3.2 Student food insecurity and hunger</b><br>
                    Have a long-term (usually a year and above) programme in place on student food insecurity<br><br>

                    Total number of long-term programme in place on student food
                    insecurity: <span class="sdg2-text"><?php echo $total_sdg2_ppa1; ?></span> <br><br>
                    
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg2_ppa1_details)) {
                        foreach ($sdg2_ppa1_details as $sdg2_ppa1): ?>
   
                         Title of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg2_ppa1['title']; ?>" value="<?php echo $sdg2_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.2" <?php if (!empty($sdg2_ppa1['id'])): ?>data-row-id="<?php echo $sdg2_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg2_ppa1['description']; ?>" value="<?php echo $sdg2_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.2" <?php if (!empty($sdg2_ppa1['id'])): ?>data-row-id="<?php echo $sdg2_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg2_ppa1['cost']; ?>" value="<?php echo $sdg2_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.2" <?php if (!empty($sdg2_ppa1['id'])): ?>data-row-id="<?php echo $sdg2_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg2_ppa1['fund']; ?>" value="<?php echo $sdg2_ppa1['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.2" <?php if (!empty($sdg2_ppa1['id'])): ?>data-row-id="<?php echo $sdg2_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>

                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em>";
                    }
                    ?> <br><br>
                    <b>2.3.3 Proportion of employees who experience hunger</b><br><br>
                    A total number of employees <span class="sdg2-text"><?php echo $total_employees_hunger; ?></span> ( male <span class="sdg2-text"><?php echo $male_employees_hunger; ?></span>
                    / female <span class="sdg2-text"><?php echo $female_employees_hunger; ?></span> ) from the<br>
                    campus experience hunger in the last 12 months, this equates to <span class="sdg2-text"><?php echo $hunger_percentage; ?></span> % of the employees
                    population.
                    <br><br>
                    A total number  employees <span class="sdg2-text"><?php echo $total_employees_weight_loss; ?></span>
                    ( male <span class="sdg2-text"><?php echo $male_employees_weight_loss; ?></span> / female <span class="sdg2-text"><?php echo $female_employees_weight_loss; ?></span>) from the campus
                    lose weight in the last 12 months due to poverty, this equates to <span class="sdg2-text"><?php echo $poverty_percentage; ?></span> % of the employee's
                    population<br><br>

                    <b>2.3.4 Students and staff hunger </b><br><br>
                    Have an intervention to prevent or alleviate hunger among students
                    and staff (e.g. including supply and access to food banks/pantries)<br><br>

                    Total number of hunger interventions: <span class="sdg2-text"><?php echo $total_sdg2_ppa2; ?></span> <br><br>
                    
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg2_ppa2_details)) {
                        foreach ($sdg2_ppa2_details as $sdg2_ppa2): ?>
                   
                            Title of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg2_ppa2['title']; ?>" value="<?php echo $sdg2_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.4" <?php if (!empty($sdg2_ppa2['id'])): ?>data-row-id="<?php echo $sdg2_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg2_ppa2['description']; ?>" value="<?php echo $sdg2_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.4" <?php if (!empty($sdg2_ppa2['id'])): ?>data-row-id="<?php echo $sdg2_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg2_ppa2['cost']; ?>" value="<?php echo $sdg2_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.4" <?php if (!empty($sdg2_ppa2['id'])): ?>data-row-id="<?php echo $sdg2_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg2_ppa2['fund']; ?>" value="<?php echo $sdg2_ppa2['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.4" <?php if (!empty($sdg2_ppa2['id'])): ?>data-row-id="<?php echo $sdg2_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>

                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em>";
                    }
                    ?>
                        
                    <br><br>
                    <b>2.3.5 Sustainable, healthy and affordable food choices on campus</b><br><br>
                    Provide sustainable, healthy and affordable food choices for all on<br>
                    campus, including vegetarian and vegan food<br><br>
                    
                    Total number of PPAs for sustainable food choices: <span class="sdg2-text"><?php echo $total_sdg2_ppa3; ?></span><br><br>
                    
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg2_ppa3_details)) {
                        foreach ($sdg2_ppa3_details as $sdg2_ppa3): ?>
                    
                            Title of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg2_ppa3['title']; ?>" value="<?php echo $sdg2_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.5" <?php if (!empty($sdg2_ppa3['id'])): ?>data-row-id="<?php echo $sdg2_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg2_ppa3['description']; ?>" value="<?php echo $sdg2_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.5" <?php if (!empty($sdg2_ppa3['id'])): ?>data-row-id="<?php echo $sdg2_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg2_ppa3['cost']; ?>" value="<?php echo $sdg2_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.5" <?php if (!empty($sdg2_ppa3['id'])): ?>data-row-id="<?php echo $sdg2_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg2_ppa3['fund']; ?>" value="<?php echo $sdg2_ppa3['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.3.5" <?php if (!empty($sdg2_ppa3['id'])): ?>data-row-id="<?php echo $sdg2_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>

                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?>
                    
                </td>
                <td><span class="sdg2-text"><?php echo $third_points; ?></span></td>
            </tr>
            <tr>
                <td>2.4</td>
                <td>National Hunger</td>
                <td><b>2.4.1 Access to food security knowledge</b><br><br>
                    Total number of extension activities that provide food security knowledge: <span class="sdg2-text"><?php echo $total_sdg2_ppa4; ?></span><br><br>
                    <?php
                    if (!empty($sdg2_ppa4_details)) {
                        foreach ($sdg2_ppa4_details as $sdg2_ppa4): ?>
        
                            Title of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg2_ppa4['title']; ?>" value="<?php echo $sdg2_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.4.1" <?php if (!empty($sdg2_ppa4['id'])): ?>data-row-id="<?php echo $sdg2_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg2_ppa4['description']; ?>" value="<?php echo $sdg2_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.4.1" <?php if (!empty($sdg2_ppa4['id'])): ?>data-row-id="<?php echo $sdg2_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg2_ppa4['cost']; ?>" value="<?php echo $sdg2_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.4.1" <?php if (!empty($sdg2_ppa4['id'])): ?>data-row-id="<?php echo $sdg2_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg2_ppa4['fund']; ?>" value="<?php echo $sdg2_ppa4['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.4.1" <?php if (!empty($sdg2_ppa4['id'])): ?>data-row-id="<?php echo $sdg2_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em>";
                    }
                    ?>
                    Total number of events provided: <span class="sdg2-text"><?php echo $total_sdg2_ppa5; ?></span> <br><br>
                    <?php
                    if (!empty($sdg2_ppa5_details)) {
                        foreach ($sdg2_ppa5_details as $sdg2_ppa5): ?>
                            Title of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg2_ppa5['title']; ?>" value="<?php echo $sdg2_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.4.2" <?php if (!empty($sdg2_ppa5['id'])): ?>data-row-id="<?php echo $sdg2_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg2_ppa5['description']; ?>" value="<?php echo $sdg2_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.4.2" <?php if (!empty($sdg2_ppa5['id'])): ?>data-row-id="<?php echo $sdg2_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg2_ppa5['cost']; ?>" value="<?php echo $sdg2_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.4.2" <?php if (!empty($sdg2_ppa5['id'])): ?>data-row-id="<?php echo $sdg2_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg2-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg2_ppa5['fund']; ?>" value="<?php echo $sdg2_ppa5['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="2.4.2" <?php if (!empty($sdg2_ppa5['id'])): ?>data-row-id="<?php echo $sdg2_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em>";
                    }
                    ?>
                    <br><br>
                    <b>2.4.3 Access of local farmers and food producers to University
                        facilities</b><br>
                    Provide access to university facilities to improve sustainable farming
                    practices.<br><br>
                    Total number of local farmers and producers who were given access
                    to university facilities:
                    <span class="sdg2-text" id="total-farmers-display"><?php echo $total_farmers; ?></span><br>
                    <span>(
                        male 
                        <input type="number" class="editable-field sdg2-text farmer-input" 
                            data-table="tb_local_farmers_producers"
                            data-other-table=""
                            data-field="male"
                            data-other-value="<?php echo $male_farmer; ?>"
                            value="<?php echo $male_farmer; ?>"
                            data-year="<?php echo $selectedYear; ?>"
                            data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                        / female 
                        <input type="number" class="editable-field sdg2-text farmer-input"
                            data-table="tb_local_farmers_producers"
                            data-other-table=""
                            data-field="female"
                            data-other-value="<?php echo $female_farmer; ?>"
                            value="<?php echo $female_farmer; ?>"
                            data-year="<?php echo $selectedYear; ?>"
                            data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>>
                    )</span>
                                    <br><br>
                    <b>2.4.4 Sustainable food purchases</b><br>
                    Prioritize purchase of products from local, sustainable sources.<br><br>
                    Total amount of locally purchased food (monthly): 
                    <input type="number" class="editable-field sdg2-text" data-table="tb_sustainable_food"
                    data-other-table="" data-field="total_locally_purchase_food" data-other-value="<?php echo $total_locally_purchase_food; ?>" value="<?php echo $total_locally_purchase_food; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                    No. of local producers whom the university purchased sustainable
                    food: 
                    <input type="number" class="editable-field sdg2-text" data-table="tb_sustainable_food"
                    data-other-table="<?php echo $last_points; ?>" data-field="number_local_producers" data-other-value="<?php echo $number_local_producers_farmer; ?>" value="<?php echo $number_local_producers_farmer; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="2" <?php echo getSDG2ReportLockedAttributes($isSDG2ReportLocked); ?>><br>
                </td>
                <td><span class="sdg2-text"><?php echo $last_points; ?></span></td>
            </tr>
        </tbody>
    </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg2-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg2-back-btn"><i class="fas fa-arrow-left"></i></button>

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
            const subHeaderText = "SDG 2 Zero Hunger";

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

            const spans = clonedTable.querySelectorAll('span.sdg2-text');
            spans.forEach(span => {
                const value = span.textContent || '-';
                const textNode = document.createTextNode(value);
                span.parentNode.replaceChild(textNode, span);
            });

            // Handle bullet points with proper spacing
            const bulletPoints = clonedTable.querySelectorAll('td');
            bulletPoints.forEach(td => {
                const content = td.innerHTML;
                // Convert &emsp;•&emsp; to div with padding-left style
                td.innerHTML = content.replace(/&emsp;•&emsp;/g, '<div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;');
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

                        // "SDG 2 Zero Hunger" with orange background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(255, 160, 0); // SDG 2 orange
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
            doc.save(`SDG 2 Report (FY ${year}).pdf`);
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
        // Campus filter logic for disabling inputs
        (function() {
            const campusSelect = document.getElementById('campusFilter');
            function toggleInputsForCampus() {
                const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
                const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
                document.querySelectorAll('input.editable-field').forEach(inp => {
                    inp.disabled = isGroup || <?php echo $isSDG2ReportLocked ? 'true' : 'false'; ?>;
                });
            }
            if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
            toggleInputsForCampus();
        })();

        // Function to calculate total food waste
        function calculateTotalFoodWaste() {
            const monthlyInputs = document.querySelectorAll('.monthly-waste-input');
            let total = 0;
            monthlyInputs.forEach(input => {
                const value = parseFloat(input.value) || 0;
                total += value;
            });
            const totalDisplay = document.getElementById('total-food-waste-display');
            if (totalDisplay) {
                totalDisplay.textContent = total.toFixed(2);
            }
        }

        // Function to calculate total farmers
        function calculateTotalFarmers() {
            const maleInput = document.querySelector('.farmer-input[data-field="male"]');
            const femaleInput = document.querySelector('.farmer-input[data-field="female"]');
            const totalDisplay = document.getElementById('total-farmers-display');
            
            if (maleInput && femaleInput && totalDisplay) {
                const maleValue = parseFloat(maleInput.value) || 0;
                const femaleValue = parseFloat(femaleInput.value) || 0;
                const total = maleValue + femaleValue;
                totalDisplay.textContent = total;
            }
        }

        // Save-on-edit for SDG2 inline fields
        document.addEventListener('change', async function(e) {
            const input = e.target;
            if (!input || !input.classList || !input.classList.contains('editable-field')) return;
            if (input.disabled || input.readOnly) return;

            // Calculate total food waste if a monthly input changed
            if (input.classList.contains('monthly-waste-input')) {
                calculateTotalFoodWaste();
            }
            
            // Calculate total farmers if a farmer input changed
            if (input.classList.contains('farmer-input')) {
                calculateTotalFarmers();
            }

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

        // Initialize total food waste calculation on page load
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotalFoodWaste();
            calculateTotalFarmers();
        });
    </script>
    <script>  // Add this script at the end of your page
    <?php if ($campus === 'CSD') : ?>
        document.querySelectorAll('input').forEach(input => {
        input.disabled = true;
      });
    <?php endif; ?>
    
    // Show SweetAlert2 modal if SDG2 report is locked
    <?php if ($isSDG2ReportLocked): ?>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            Swal.fire({
                title: '🔒 SDG2 Report Locked',
                text: 'This report data is locked for the selected year and cannot be edited. The data is read-only when filtered by year.',
                icon: 'info',
                confirmButtonText: 'OK',
                confirmButtonColor: '#FFA000',
                background: '#fff'
            });
        }, 500);
    });
    <?php endif; ?>
    </script>
</body>

</html>