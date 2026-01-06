<?php
session_start();

// Check if user is logged in and has valid session
if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus'])) {
    header('Location: ../../../not_authorized.php');
    exit();
}

require_once '../../../process/server/conn.php';
require_once '../../../process/helpers/user_type_helper.php';
require_once '../../../process/helpers/lock_helper.php';

// Get the selected campus from URL parameter, default to user's campus if not set
$campus = isset($_GET['campus']) ? $_GET['campus'] : (isset($_SESSION['campus']) ? $_SESSION['campus'] : null);

// Get selected year from URL parameter
$selectedYear = isset($_GET['year']) ? $_GET['year'] : date("Y");

// Check if SDG6 report should be locked when filtered by year
$isSDG6ReportLocked = isSDG6ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g6.png" type="image/x-icon">
    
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
            background-color: #03A9F4;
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
<?php include('sdg6_report_backend.php'); ?>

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
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #03A9F4; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
    
    <div id="report-content" <?php echo $isSDG6ReportLocked ? 'class="sdg6-report-locked"' : ''; ?>>
        <h1 style="background-color: #03A9F4; color: white;">SDG 6 Clean Water and Sanitation</h1>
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
                    <td>6.1</td>
                    <td>Research on clean water and sanitation</td>
                    <td><b>6.1.1 Research on clean water and sanitation</b><br><br>
                        Total number of research on clean water and sanitation: <span
                            class="sdg6-text"><?php echo $total_research_on_clean_water; ?></span><br><br>
                            
                         <?php
                            // Check if the research array has data
                            if (!empty($sdg6_research)) {
                                foreach ($sdg6_research as $research_sdg6): ?>
                                Title of research: <input type="text" class="editable-field sdg6-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg6['title']; ?>" value="<?php echo $research_sdg6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $research_sdg6['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg6-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-other-value="<?php echo $research_sdg6['author']; ?>" value="<?php echo $research_sdg6['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $research_sdg6['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Year of publication: <input type="text" class="editable-field sdg6-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg6['year']; ?>" value="<?php echo $research_sdg6['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $research_sdg6['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="text" class="editable-field sdg6-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg6['citations']; ?>" value="<?php echo $research_sdg6['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $research_sdg6['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>
                            <?php endforeach;
                            } else {
                                echo "<em>No research data found.</em><br><br>";
                            }
                            ?>
                        

                    </td>
                    <td><span class="sdg6-text"><?php echo $total_clean_water_pts; ?></span></td>
                </tr>

                <tr>
                    <td>6.2</td>
                    <td> Water consumption per capita</td>
                    <td><b> 6.2.1 Water consumption tracking</b><br><br>
                        Monthly average water consumption: <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" 
                        data-other-table="" data-field="monthly_average_water_consumption" data-other-value="<?php echo $monthly_average_water_consumption; ?>" 
                        value="<?php echo $monthly_average_water_consumption; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>>(in cubic meter)<br>
                        Water consumption: (monthly)<br>
                        1. January <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="january_water" data-other-value="<?php echo $january_water; ?>" value="<?php echo $january_water; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        2. February <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="february_water" data-other-value="<?php echo $february_water; ?>" value="<?php echo $february_water; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        3. March <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="march_water" data-other-value="<?php echo $march_water; ?>" value="<?php echo $march_water; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        4. April <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="april_water" data-other-value="<?php echo $april_water; ?>" value="<?php echo $april_water; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        5. May <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="may_water" data-other-value="<?php echo $may_water; ?>" value="<?php echo $may_water; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        6. June <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="june_water" data-other-value="<?php echo $june_water; ?>" value="<?php echo $june_water; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        7. July <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="july_water" data-other-value="<?php echo $july_water; ?>" value="<?php echo $july_water; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        8. August <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="august_water" data-other-value="<?php echo $august_water; ?>" value="<?php echo $august_water; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        9. September <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="september_water" data-other-value="<?php echo $september_water; ?>" value="<?php echo $september_water; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        10. October <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="october_water" data-other-value="<?php echo $october_water; ?>" value="<?php echo $october_water; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        11. November <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="november_water" data-other-value="<?php echo $november_water; ?>" value="<?php echo $november_water; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        12. December <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="december_water" data-other-value="<?php echo $december_water; ?>" value="<?php echo $december_water; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>
                        
                        Monthly average drinking water consumption: <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="monthly_average_drinking_water_consumption" data-other-value="<?php echo $monthly_average_drinking_water_consumption; ?>" value="<?php echo $monthly_average_drinking_water_consumption; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>>(in liters)<br>
                        
                        Drinking water consumption: (monthly)<br>
                        1. January <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="january_drinking" data-other-value="<?php echo $january_drinking; ?>" value="<?php echo $january_drinking; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        2. February <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table=""           data-field="february_drinking" data-other-value="<?php echo $february_drinking; ?>" value="<?php echo $february_drinking; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        3. March <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="march_drinking" data-other-value="<?php echo $march_drinking; ?>" value="<?php echo $march_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        4. April <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="april_drinking" data-other-value="<?php echo $april_drinking; ?>" value="<?php echo $april_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        5. May <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="may_drinking" data-other-value="<?php echo $may_drinking; ?>" value="<?php echo $may_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        6. June <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="june_drinking" data-other-value="<?php echo $june_drinking; ?>" value="<?php echo $june_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        7. July <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="july_drinking" data-other-value="<?php echo $july_drinking; ?>" value="<?php echo $july_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        8. August <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="august_drinking" data-other-value="<?php echo $august_drinking; ?>" value="<?php echo $august_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        9. September <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="september_drinking" data-other-value="<?php echo $september_drinking; ?>" value="<?php echo $september_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        10. October <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="october_drinking" data-other-value="<?php echo $october_drinking; ?>" value="<?php echo $october_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        11. November <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="november_drinking" data-other-value="<?php echo $november_drinking; ?>" value="<?php echo $november_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        12. December <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="december_drinking" data-other-value="<?php echo $december_drinking; ?>" value="<?php echo $december_drinking; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>
                        
                        Campus population: <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_tracking" data-other-table="" data-field="campus_population" data-other-value="<?php echo $campus_population; ?>" value="<?php echo $campus_population; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        The sum of the number of students and number of employees in the
                        campus<br><br>


                        <b>6.2.2 Water consumption per capita</b><br>
                        This calculates the water consumption per person.<br><br>
                        Water consumption per capita in liters (month): <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_capita" data-other-table="" data-field="water_consumpt_capita_month" data-other-value="<?php echo $water_consumpt_capita_month; ?>" value="<?php echo $water_consumpt_capita_month; ?>" data-year="<?php echo $selectedYear; ?>" 
                        data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        Water consumption per capita in liters (annum): <input type="number" class="editable-field sdg6-text" 
                        data-table="tb_water_consumption_capita" data-other-table="" data-field="water_consumpt_capita_annum" data-other-value="<?php echo $water_consumpt_capita_annum; ?>" value="<?php echo $water_consumpt_capita_annum; ?>" data-year="<?php echo $selectedYear; ?>" 
                        data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        Water consumption per capita in liters (day): <input type="number" class="editable-field sdg6-text" data-table="tb_water_consumption_capita" data-other-table="" data-field="water_consumpt_capita_day" data-other-value="<?php echo $water_consumpt_capita_day; ?>" value="<?php echo $water_consumpt_capita_day; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                    </td>
                    <td><span class="sdg6-text"><?php echo $second_points; ?></span></td>
                </tr>

                <tr>
                    <td>6.3</td>
                    <td>Water usage and care</td>
                    <td><b> 6.3.1 Wastewater treatment</b><br><br>
                        Does your campus have a wastewater/sewage treatment plant? <span
                            class="sdg6-text"><?php echo $wastewater_treatment_plant; ?></span><br><br>

                        Monthly average volume of treated wastewater: <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" 
                        data-other-table="" data-field="monthly_average_treated_wastewater" data-other-value="<?php echo $monthly_average_treated_wastewater; ?>" value="<?php echo $monthly_average_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>>(in cubic
                        meter)<br>
                        Volume of treated wastewater: (monthly)<br>
                        1. January <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="january_treated_wastewater" data-other-value="<?php echo $january_treated_wastewater; ?>" value="<?php echo $january_treated_wastewater; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        2. February <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="february_treated_wastewater" data-other-value="<?php echo $february_treated_wastewater; ?>" value="<?php echo $february_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        3. March <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="march_treated_wastewater" data-other-value="<?php echo $march_treated_wastewater; ?>" value="<?php echo $march_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        4. April <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="april_treated_wastewater" data-other-value="<?php echo $april_treated_wastewater; ?>" value="<?php echo $april_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        5. May <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="may_treated_wastewater" data-other-value="<?php echo $may_treated_wastewater; ?>" value="<?php echo $may_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        6. June <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="june_treated_wastewater" data-other-value="<?php echo $june_treated_wastewater; ?>" value="<?php echo $june_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>> <br>
                        
                        7. July <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="july_treated_wastewater" data-other-value="<?php echo $july_treated_wastewater; ?>" value="<?php echo $july_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        8. August <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="august_treated_wastewater" data-other-value="<?php echo $august_treated_wastewater; ?>" value="<?php echo $august_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        9. September <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="september_treated_wastewater" data-other-value="<?php echo $september_treated_wastewater; ?>" value="<?php echo $september_treated_wastewater; ?>"
                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        10. October <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="october_treated_wastewater" data-other-value="<?php echo $october_treated_wastewater; ?>" value="<?php echo $october_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        11. November <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="november_treated_wastewater" data-other-value="<?php echo $november_treated_wastewater; ?>" value="<?php echo $november_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        12. December <input type="number" class="editable-field sdg6-text" data-table="tb_wastewater_treatment" data-other-table="" 
                        data-field="december_treated_wastewater" data-other-value="<?php echo $december_treated_wastewater; ?>" value="<?php echo $december_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>


                        <b>6.3.2 Preventing water system pollution</b><br><br>
                        Total number of processes to prevent polluted water: <span
                            class="sdg6-text"><?php echo $total_process_prevent_polluted_water; ?></span><br><br>
                            
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg6_ppa1_details)) {
                                    foreach ($sdg6_ppa1_details as $sdg6_ppa1): ?>
                                Process: <input type="text" class="editable-field sdg3-text" data-table="tb_prevent_water_pollution_process"
                                data-other-table="" data-field="processes"
                                data-other-value="<?php echo $sdg6_ppa1['processes']; ?>" value="<?php echo $sdg6_ppa1['processes']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa1['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Short description of the process: <input type="text" class="editable-field sdg3-text" data-table="tb_prevent_water_pollution_process"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg6_ppa1['description']; ?>" value="<?php echo $sdg6_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa1['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg3-text" data-table="tb_prevent_water_pollution_process"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg6_ppa1['cost']; ?>" value="<?php echo $sdg6_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa1['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Fund Source: <span class="sdg6-text"><?php echo $sdg6_ppa1['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>


                        <b>6.3.3 Free drinking water provided</b><br><br>
                        Total number of drinking water fountains, bottle refilling station, water
                        dispensers in the campus: <input type="number" class="editable-field sdg6-text" data-table="tb_free_drinking_water" data-other-table="" 
                        data-field="total_drinking_water_fountains" data-other-value="<?php echo $total_drinking_water_fountains; ?>" value="<?php echo $total_drinking_water_fountains; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>
                            

                        <b>6.3.4 Water-conscious building standards</b><br><br>
                        Total number of building standards applied to minimize water use: <span
                            class="sdg6-text"><?php echo $total_building_standards_water_use; ?></span><br><br>
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg6_ppa2_details)) {
                                    foreach ($sdg6_ppa2_details as $sdg6_ppa2): ?>
                                    
                                Process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg6_ppa2['title']; ?>" value="<?php echo $sdg6_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.3.4" data-row-id="<?php echo $sdg6_ppa2['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Short description of the process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg6_ppa2['description']; ?>" value="<?php echo $sdg6_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.3.4" data-row-id="<?php echo $sdg6_ppa2['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg6_ppa2['cost']; ?>" value="<?php echo $sdg6_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.3.4" data-row-id="<?php echo $sdg6_ppa2['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Fund Source: <span class="sdg6-text"><?php echo $sdg6_ppa2['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>


                        <b>6.3.5 Water-conscious planting</b><br><br>
                        Total number of trees in the campus: <input type="number" class="editable-field sdg6-text" data-table="tb_water_conscious_planting" 
                        data-other-table="" data-field="total_trees_campus" data-other-value="<?php echo $total_trees_campus; ?>" value="<?php echo $total_trees_campus; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        Total number of native trees in the campus: <input type="number" class="editable-field sdg6-text" data-table="tb_water_conscious_planting" data-other-table="" data-field="total_native_trees_campus" data-other-value="<?php echo $total_native_trees_campus; ?>" value="<?php echo $total_native_trees_campus; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        Proportion of native trees in the campus: <input type="number" class="editable-field sdg6-text" data-table="tb_water_conscious_planting" 
                        data-other-table="" data-field="proportion_native_trees_campus" data-other-value="<?php echo $proportion_native_trees_campus; ?>" value="<?php echo $proportion_native_trees_campus; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>
                        
                        Total number of plants in the campus: <input type="number" class="editable-field sdg6-text" data-table="tb_plants_campus" data-other-table="" data-field="total_plants_campus" data-other-value="<?php echo $total_plants_campus; ?>" value="<?php echo $total_plants_campus; ?>"   data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        Total number of native plants in the campus: <input type="number" class="editable-field sdg6-text" data-table="tb_plants_campus" 
                        data-other-table="" data-field="total_native_plants_campus" data-other-value="<?php echo $total_native_plants_campus; ?>" value="<?php echo $total_native_plants_campus; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                        
                        Proportion of native plants in the campus: <input type="number" class="editable-field sdg6-text" data-table="tb_plants_campus" 
                        data-other-table="" data-field="proportion_native_plants_campus" data-other-value="<?php echo $proportion_native_plants_campus; ?>" value="<?php echo $proportion_native_plants_campus; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>
                        
                        Total number of drip irrigation/smart irrigation in the campus: <input type="number" class="editable-field sdg6-text" 
                        data-table="tb_irrigation_campus" data-other-table="" data-field="total_irrigation_smart_campus" data-other-value="<?php echo $total_irrigation_smart_campus; ?>" value="<?php echo $total_irrigation_smart_campus; ?>" data-year="<?php echo $selectedYear; ?>" 
                        data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>
                        
                        Total number of campus soil conservation practices: <span class="sdg6-text"><?php echo $total_campus_soil_conservation; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg6_ppa8_details)) {
                                    foreach ($sdg6_ppa8_details as $sdg6_ppa8): ?>
                                Process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppas_campus_soil_conservation"
                                data-other-table="" data-field="title_ppa"
                                data-other-value="<?php echo $sdg6_ppa8['title']; ?>" value="<?php echo $sdg6_ppa8['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa8['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Short description of the process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppas_campus_soil_conservation"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg6_ppa8['description']; ?>" value="<?php echo $sdg6_ppa8['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa8['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg6-text" data-table="tb_ppas_campus_soil_conservation"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg6_ppa8['cost']; ?>" value="<?php echo $sdg6_ppa8['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa8['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Fund Source: <span class="sdg6-text"><?php echo $sdg6_ppa8['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                    </td>
                    <td><span class="sdg6-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>6.4</td>
                    <td>Water Reuse</td>
                    <td><b>6.4.1 Water reuse policy</b><br><br>
                        Total number of water reuse policy: <input type="number" class="editable-field sdg6-text" data-table="tb_water_reuse_policy" 
                        data-other-table="" data-field="total_water_reuse_policies" data-other-value="<?php echo $total_water_reuse_policies; ?>" value="<?php echo $total_water_reuse_policies; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>

                        <b>6.4.2 Water reuse measurement</b><br><br>
                        Monthly average volume of treated wastewater being reused: <input type="number" class="editable-field sdg6-text" 
                        data-table="tb_treated_wastewater" data-other-table="" data-field="average_treated_wastewater" data-other-value="<?php echo $average_treated_wastewater; ?>" value="<?php echo $average_treated_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" 
                        data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>>(in cubic meter)<br>
                        
                        Volume of treated wastewater being reused (monthly)<br>
                        1. January: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="jan_wastewater" data-other-value="<?php echo $jan_wastewater; ?>" value="<?php echo $jan_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        2. February: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="feb_wastewater" data-other-value="<?php echo $feb_wastewater; ?>" value="<?php echo $feb_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        3. March: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="mar_wastewater" data-other-value="<?php echo $mar_wastewater; ?>" value="<?php echo $mar_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        4. April: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="apr_wastewater" data-other-value="<?php echo $apr_wastewater; ?>" value="<?php echo $apr_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        5. May: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="may_wastewater" data-other-value="<?php echo $may_wastewater; ?>" value="<?php echo $may_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        6. June: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="jun_wastewater" data-other-value="<?php echo $jun_wastewater; ?>" value="<?php echo $jun_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>> <br>

                        7. July: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table=""  
                        data-field="jul_wastewater" data-other-value="<?php echo $jul_wastewater; ?>" value="<?php echo $jul_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        8. August: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="aug_wastewater" data-other-value="<?php echo $aug_wastewater; ?>" value="<?php echo $aug_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        9. September: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="sep_wastewater" data-other-value="<?php echo $sep_wastewater; ?>" value="<?php echo $sep_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        10. October: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="oct_wastewater" data-other-value="<?php echo $oct_wastewater; ?>" value="<?php echo $oct_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        11. November: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="nov_wastewater" data-other-value="<?php echo $nov_wastewater; ?>" value="<?php echo $nov_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>

                        12. December: <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table=""  
                        data-field="dec_wastewater" data-other-value="<?php echo $dec_wastewater; ?>" value="<?php echo $dec_wastewater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br><br>
                        
                        <input type="number" class="editable-field sdg6-text" data-table="tb_treated_wastewater" data-other-table="" 
                        data-field="percent_wastewater_reused" data-other-value="<?php echo $percent_wastewater_reused; ?>" value="<?php echo $percent_wastewater_reused; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>> % of treated wastewater
                        was reused.
                    </td>
                    <td> <span class="sdg6-text"><?php echo $fourth_points; ?></span></td>
                </tr>

                <tr>
                    <td>6.5</td>
                    <td>Water in the community</td>
                    <td><b>6.5.1 Water management educational opportunities</b><br><br>
                        Total number of water management educational opportunities: <span
                            class="sdg6-text"><?php echo $total_water_management_education; ?></span><br><br>
                            
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg6_ppa3_details)) {
                                    foreach ($sdg6_ppa3_details as $sdg6_ppa3): ?>
                                    
                                Process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg6_ppa3['title']; ?>" value="<?php echo $sdg6_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.1" data-row-id="<?php echo $sdg6_ppa3['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Short description of the process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg6_ppa3['description']; ?>" value="<?php echo $sdg6_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.1" data-row-id="<?php echo $sdg6_ppa3['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg6_ppa3['cost']; ?>" value="<?php echo $sdg6_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.1" data-row-id="<?php echo $sdg6_ppa3['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Fund Source: <span class="sdg6-text"><?php echo $sdg6_ppa3['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>

                        <b>6.5.2 Promoting conscious water usage</b><br><br>
                        Total number of PPAs related to promotion of conscious water usage in
                        the campus: <span class="sdg6-text"><?php echo $total_ppas_promote_conscious_water_usage; ?></span><br><br>
                    
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg6_ppa4_details)) {
                                    foreach ($sdg6_ppa4_details as $sdg6_ppa4): ?>
                                Process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg6_ppa4['title']; ?>" value="<?php echo $sdg6_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.2" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Short description of the process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg6_ppa4['description']; ?>" value="<?php echo $sdg6_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.2" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg6_ppa4['cost']; ?>" value="<?php echo $sdg6_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.2" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Fund Source: <span class="sdg6-text"><?php echo $sdg6_ppa4['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>

                        <b>6.5.3 Off-campus water conservation support</b><br><br>
                        Total number of off campus program that supports water
                        conservation: <span class="sdg6-text"><?php echo $total_off_campus_water_conservation; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg6_ppa5_details)) {
                                    foreach ($sdg6_ppa5_details as $sdg6_ppa5): ?>
                                Process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg6_ppa5['title']; ?>" value="<?php echo $sdg6_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.3" data-row-id="<?php echo $sdg6_ppa5['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Short description of the process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg6_ppa5['description']; ?>" value="<?php echo $sdg6_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.3" data-row-id="<?php echo $sdg6_ppa5['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg6_ppa5['cost']; ?>" value="<?php echo $sdg6_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.3" data-row-id="<?php echo $sdg6_ppa5['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Fund Source: <span class="sdg6-text"><?php echo $sdg6_ppa5['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>


                        <b>6.5.4 Sustainable water extraction on campus</b><br><br>
                        Total number of sustainable water extraction technologies used in the
                        campus: <span class="sdg6-text"><?php echo $total_technology; ?></span><br><br>
                        
                        <?php
                                // Check if the research array has data
                                if (!empty($sdg6_ppa6_details)) {
                                    foreach ($sdg6_ppa6_details as $sdg6_ppa6): ?>
                                Process: <input type="text" class="editable-field sdg6-text" data-table="tb_water_content"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg6_ppa6['title']; ?>" value="<?php echo $sdg6_ppa6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa6['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Short description of the process: <input type="text" class="editable-field sdg6-text" data-table="tb_water_content"
                                data-other-table="" data-field="description"
                                data-other-value="<?php echo $sdg6_ppa6['description']; ?>" value="<?php echo $sdg6_ppa6['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa6['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg6-text" data-table="tb_water_content"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg6_ppa6['cost']; ?>" value="<?php echo $sdg6_ppa6['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6" data-row-id="<?php echo $sdg6_ppa6['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Fund Source: <span class="sdg6-text"><?php echo $sdg6_ppa6['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>


                        <b>6.5.5 Cooperation on water security</b><br><br>
                        Total number of programs partnered with local, regional, national or
                        global movements on water security: <span
                            class="sdg6-text"><?php echo $total_programs_partnership_water_security; ?></span><br><br>
                            
                                <?php
                                // Check if the research array has data
                                if (!empty($sdg6_ppa7_details)) {
                                    foreach ($sdg6_ppa7_details as $sdg6_ppa7): ?>
                                Process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg6_ppa7['title']; ?>" value="<?php echo $sdg6_ppa7['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.5" data-row-id="<?php echo $sdg6_ppa7['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Short description of the process: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg6_ppa7['description']; ?>" value="<?php echo $sdg6_ppa7['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.5" data-row-id="<?php echo $sdg6_ppa7['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg6-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg6_ppa7['cost']; ?>" value="<?php echo $sdg6_ppa7['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="6.5.5" data-row-id="<?php echo $sdg6_ppa7['id']; ?>" <?php echo getSDG6ReportLockedAttributes($isSDG6ReportLocked); ?>><br>
                                
                                Fund Source: <span class="sdg6-text"><?php echo $sdg6_ppa7['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>

                    </td>
                    <td><span class="sdg6-text"><?php echo $last_points; ?></span></td>

                </tr>

            </tbody>

        </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg6-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg6-back-btn"><i class="fas fa-arrow-left"></i></button>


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
            const selectedCampus = campus;
            const headerText = `Sustainability @ ${selectedCampus} Campus (FY ${year})`;
            const subHeaderText = "SDG 6 Clean Water and Sanitation";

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

            const spans = clonedTable.querySelectorAll('span.sdg6-text');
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

                        // "SDG 6 Clean Water and Sanitation" with blue background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(3, 169, 244); // SDG 6 blue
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
            doc.save(`SDG 6 Report (FY ${year}).pdf`);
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
    // Disable inputs when a campus group is selected (CSD or group options)
    (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG6ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Save-on-edit for SDG6 inline fields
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
    
    <!-- Show SweetAlert2 modal if SDG6 report is locked -->
    <script>
    <?php if ($isSDG6ReportLocked): ?>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            Swal.fire({
                title: '🔒 SDG6 Report Locked',
                text: 'This report data is locked for the selected year and cannot be edited. The data is read-only when filtered by year.',
                icon: 'info',
                confirmButtonText: 'OK',
                confirmButtonColor: '#03A9F4',
                background: '#fff'
            });
        }, 500);
    });
    <?php endif; ?>
    </script>

</body>
</html>