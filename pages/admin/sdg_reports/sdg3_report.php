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

// Check if SDG3 report should be locked when filtered by year
$isSDG3ReportLocked = isSDG3ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g3.png" type="image/x-icon">
</head>
<?php include('sdg3_report_backend.php'); ?>

<body>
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
            border: 2px solid #4CAF50;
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
            border-color: #4CAF50;
        }

        .filter-container select:focus {
            border-color: #4CAF50;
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
            background-color: #4CAF50;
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
            color: #4CAF50;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #4CAF50;
        }

        .editable-field:hover {
            background-color: transparent;
            color: #4CAF50;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover {
            background-color: #4CAF50;
            color: white;
        }

        /* Prevent hover effects when inputs are locked */
        .editable-field[disabled]:hover,
        .editable-field[readonly]:hover {
            background-color: transparent !important;
            color: #4CAF50 !important;
            cursor: not-allowed !important;
        }

        .editable-field[disabled]:focus:hover,
        .editable-field[readonly]:focus:hover {
            background-color: transparent !important;
            color: #4CAF50 !important;
        }

        /* Hide arrows in WebKit browsers (Chrome, Safari, Edge) */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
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
        // Define campus arrays for better organization
        $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        
        // Only show campus dropdown for CSD and main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        
        if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #4CAF50; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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

    <div id="report-content" <?php echo $isSDG3ReportLocked ? 'class="sdg3-report-locked"' : ''; ?>>
        <h1 style="background-color: #4CAF50; color: white;">SDG 3 Good Health and Wellbeing</h1>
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
                    <td>3.1</td>
                    <td>Research on Health and Wellbeing</td>
                    <td><b>3.1.1 Research on health and wellbeing
                        </b><br><br>
                        Total number of published research on health and wellbeing: <span
                            class="sdg3-text"><?php echo $total_research_on_health_wellbeing; ?></span> <br><br>

                            <?php
                            // Check if the research array has data
                            if (!empty($sdg3_research)) {
                                foreach ($sdg3_research as $research_sdg3): ?>
                                    Title of research: <input type="text" class="editable-field sdg3-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg3['title']; ?>" value="<?php echo $research_sdg3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($research_sdg3['id']) ? $research_sdg3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>><br>
                                
                                    Author: <input type="text" class="editable-field sdg3-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-other-value="<?php echo $research_sdg3['author']; ?>" value="<?php echo $research_sdg3['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($research_sdg3['id']) ? $research_sdg3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>><br>
                                
                                    Year of publication: <input type="text" class="editable-field sdg3-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg3['year']; ?>" value="<?php echo $research_sdg3['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($research_sdg3['id']) ? $research_sdg3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>><br>
                                
                                     Total number of clinical citations: <input type="text" class="editable-field sdg3-text" data-table="tb_researches"
                                data-other-table="" data-field="total_clinical_citations"
                                data-other-value="<?php echo $research_sdg3['clinical']; ?>" value="<?php echo $research_sdg3['clinical']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($research_sdg3['id']) ? $research_sdg3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>><br>
                                     
                                    Total number of citations: <input type="text" class="editable-field sdg3-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg3['citations']; ?>" value="<?php echo $research_sdg3['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($research_sdg3['id']) ? $research_sdg3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>><br>
                                <?php endforeach;
                            } else {
                                echo "<em>No research data found.</em>";
                            }
                            ?>
                    </td>
                    <td><span class="sdg3-text"><?php echo $total_well_being_pts; ?></span></td>
                </tr>

                <tr>
                    <td>3.2</td>
                    <td>Collaborations and health
                        services</td>
                    <td><b>3.2.1 Current collaborations with health institutions </b><br><br>
                        Have current collaborations with local, national, or global health
                        institutions to improve health and well-being outcomes.<br>
                        Total number of collaborations with health institutions: <span
                            class="sdg3-text"><?php echo $total_collaborations; ?></span><br>
                        ● Total number of local collaborations: <span
                            class="sdg3-text"><?php echo $total_local; ?></span><br>
                        ● Total number of national collaborations: <span
                            class="sdg3-text"><?php echo $total_national; ?></span><br>
                        ● Total number of global collaborations: <span
                            class="sdg3-text"><?php echo $total_global; ?></span><br><br>
                            
                        <?php
                                // Check if the research array has data
                         if (!empty($list_collabs_health)) {
                            foreach ($list_collabs_health as $colab_health): ?>
                        List of collaborations with health institutions: <br>
                                ● Name of health institution: 
                                
                                <input type="text" class="editable-field sdg3-text" data-table="tb_list_collabs_health"
                                data-other-table="tb_current_collaborations" data-field="health_institutions" data-other-value="<?php echo $colab_health['title']; ?>" value="<?php echo $colab_health['title']; ?>"
                                data-year="<?php echo $colab_health['year']; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($colab_health['id']) ? $colab_health['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                                <br>
                                
                                ● Categorized as local, national, global: <span class="sdg3-text"><?php echo $colab_health['category']; ?></span><br> 
                                
                                ● Number of years in collaboration: 
                                  <input type="number" class="editable-field sdg3-text" data-table="tb_list_collabs_health"
                                data-other-table="tb_current_collaborations" data-field="number_years_collab" data-other-value="<?php echo $colab_health['year_colab']; ?>" value="<?php echo $colab_health['year_colab']; ?>"
                                data-year="<?php echo $colab_health['year']; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($colab_health['id']) ? $colab_health['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                                <br>
                                
                                ● Title and description of collab project: 
                                <input type="text" class="editable-field sdg3-text" data-table="tb_list_collabs_health"
                                data-other-table="tb_current_collaborations" data-field="project_title" data-other-value="<?php echo $colab_health['proj_title']; ?>" value="<?php echo $colab_health['proj_title']; ?>"
                                data-year="<?php echo $colab_health['year']; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($colab_health['id']) ? $colab_health['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                                <br>
                                
                                ● Total cost: 
                                 <input type="text" class="editable-field sdg3-text" data-table="tb_list_collabs_health"
                                data-other-table="tb_current_collaborations" data-field="total_cost" data-other-value="<?php echo $colab_health['total_cost']; ?>" value="<?php echo $colab_health['total_cost']; ?>"
                                data-year="<?php echo $colab_health['year']; ?>" data-sdg-id="3" data-row-id="<?php echo !empty($colab_health['id']) ? $colab_health['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                                <br>
                               
                                ● Fund source: <span class="sdg3-text"><?php echo $colab_health['fund_source']; ?></span><br>
                                
                         <?php endforeach;
                                } else {
                                    echo "<em>No List of collaborations found.</em><br><br>";
                                }
                            ?><br><br>



                        <b>3.2.2 Health outreach programmes (extension project/activity)</b><br>
                        Deliver outreach programmes and projects in the local community
                        (which can include student volunteering programmes) to improve or
                        promote health well-being including hygiene, nutrition, family planning,
                        sports, exercise, aging well, and other health and well-being related
                        topics.<br><br>
                        Total number of health outreach programmes/activity: <span
                            class="sdg3-text"><?php echo $total_total_health_outreach_programs; ?></span><br><br>

                            <?php
                                // Check if the research array has data
                                if (!empty($sdg3_ppa1_details)) {
                                    foreach ($sdg3_ppa1_details as $sdg3_ppa1): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg3_ppa1['title']; ?>" value="<?php echo $sdg3_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.2" data-row-id="<?php echo !empty($sdg3_ppa1['id']) ? $sdg3_ppa1['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Short Description of the PPA:  <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg3_ppa1['description']; ?>" value="<?php echo $sdg3_ppa1['description']; ?>" 
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.2" data-row-id="<?php echo !empty($sdg3_ppa1['id']) ? $sdg3_ppa1['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Total Cost: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg3_ppa1['cost']; ?>" value="<?php echo $sdg3_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.2" data-row-id="<?php echo !empty($sdg3_ppa1['id']) ? $sdg3_ppa1['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Fund Source:  <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source" data-other-value="<?php echo $sdg3_ppa1['fund']; ?>" value="<?php echo $sdg3_ppa1['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.2" data-row-id="<?php echo !empty($sdg3_ppa1['id']) ? $sdg3_ppa1['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                                <br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?><br><br>

                        <b>3.2.3 Shared sport facilities
                        </b><br>
                        Shared sports facilities (gymnasium, wellness gym, outdoor field) with
                        the local community, for instance with local schools or with the general
                        public.<br><br>
                        Does your campus share sports facilities to the general public: <span
                            class="sdg3-text"><?php echo $result; ?></span><br>
                        Total number of approved requests from the community on the use of 
                        sport facilities : <span
                            class="sdg3-text"><?php echo $total_approved_request; ?></span><br>
                        Total number of guests benefited from free access:
                        <span class="sdg3-text" id="total-guests"><?php echo $total_guest_free_access; ?></span><br>
                        (<input type="number" class="editable-field sdg3-text" data-table="tb_shared_sport_facility"
                        data-other-table="" data-field="male_guest" data-other-value="<?php echo $male_guest; ?>" value="<?php echo $male_guest; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="3" id="male-guests" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>male/ 
                            <input type="number" class="editable-field sdg3-text" data-table="tb_shared_sport_facility"
                        data-other-table="" data-field="female_guest" data-other-value="<?php echo $female_guest; ?>" value="<?php echo $female_guest; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="3" id="female-guests" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>female)<br>
                        Total amount generated from paid access to sport facilities: 
                        <input type="number" class="editable-field sdg3-text" data-table="tb_shared_sport_facility"
                        data-other-table="" data-field="amount_generated" data-other-value="<?php echo $amount_generated; ?>" value="<?php echo $amount_generated; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="3" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>><br><br>
                            
                            <!--● Facility type (Gymnasium, outdoor field, etc.) <br>-->
                            <!--● Level of Community (Local, regional, national) <br>-->
                            <!--● Title of Event/Type of Event <br>-->
                            <!--● No. of hours  <br>-->
                            

                        <b>3.2.4 Sexual and reproductive health care services for students</b><br>
                        Provide student access to sexual and reproductive health-care
                        services including information and education services.<br><br>

                        Total number of students that are sexually active: <span
                            class="sdg3-text"><?php echo $total_sexually_active; ?></span>(male/female)<br>
                        Total number of pregnant students: <span
                            class="sdg3-text"><?php echo $preg_stud; ?></span>(male/female)<br>
                        Total number of students have already given birth: <span
                            class="sdg3-text"><?php echo $given_birth_stud; ?></span><br>
                        Total number of students with pregnancy loss: <span
                            class="sdg3-text"><?php echo $preg_loss_stud; ?></span><br>
                        Total number of students who have impregnated someone: <span
                            class="sdg3-text"><?php echo $impreg_stud; ?></span><br>
                        Total number of students that has been tested for HIV/AIDS: <span
                            class="sdg3-text"><?php echo $tested_hiv_stud; ?></span><br><br>
                            
                        <span class="sdg3-text"><?php echo $percent_sexually_act_stud; ?></span>% of the student's population is sexually active.<br>
                       <span class="sdg3-text"><?php echo $percent_pregnant_stud; ?></span>% of the female student's population is currently pregnant.<br>
                        <span class="sdg3-text"><?php echo $percent_birth_stud; ?></span>% of the female student's population have already given birth.<br>
                        <span class="sdg3-text"><?php echo $percent_loss_stud; ?></span>% of the female student's population have experienced pregnancy
                        loss.<br>
                        <span class="sdg3-text"><?php echo $percent_impreg_stud; ?></span>% of the male student's population have impregnated someone<br>
                        <span class="sdg3-text"><?php echo $percent_hiv_stud; ?></span>% of the male/female student's population have been tested for
                        HIV/AIDS.<br><br>
                        
                        
                        Total number of sexual and reproductive health-care services for
                        students: <span class="sdg3-text"><?php echo $total_total_sexual_repro_stud; ?></span><br><br>
                        
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg3_sdg2_details)) {
                                    foreach ($sdg3_sdg2_details as $sdg3_ppa2): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg3_ppa2['title']; ?>" value="<?php echo $sdg3_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.4" data-row-id="<?php echo !empty($sdg3_ppa2['id']) ? $sdg3_ppa2['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg3_ppa2['description']; ?>" value="<?php echo $sdg3_ppa2['description']; ?>" 
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.4" data-row-id="<?php echo !empty($sdg3_ppa2['id']) ? $sdg3_ppa2['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>

                                Total Cost: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg3_ppa2['cost']; ?>" value="<?php echo $sdg3_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.4" data-row-id="<?php echo !empty($sdg3_ppa2['id']) ? $sdg3_ppa2['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>

                                Fund Source: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source" data-other-value="<?php echo $sdg3_ppa2['fund']; ?>" value="<?php echo $sdg3_ppa2['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.4" data-row-id="<?php echo !empty($sdg3_ppa2['id']) ? $sdg3_ppa2['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                                <br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?><br>

                        <br><b>3.2.5 Sexual and reproductive health care services for employees</b><br>
                        Provide employee access to sexual and reproductive health-care
                        services including information and education services.<br><br>

                        Total number of employees that are sexually active: <span
                            class="sdg3-text"><?php echo $total_sexually_active; ?></span><br>
                        Total number of pregnant employees: <span
                            class="sdg3-text"><?php echo $preg_emp; ?></span><br>
                        Total number of employees who have already given birth: <span
                            class="sdg3-text"><?php echo $given_birth_emp; ?></span><br>
                        Total number of employees with pregnancy loss: <span
                            class="sdg3-text"><?php echo $preg_loss_emp; ?></span><br>
                        Total number of employees who have impregnated someone: <span
                            class="sdg3-text"><?php echo $impreg_emp; ?></span><br>
                        Total number of employees that has been tested for HIV/AIDS: <span
                            class="sdg3-text"><?php echo $tested_hiv_emp; ?></span><br><br>
                            
                        <span class="sdg3-text"><?php echo $percent_sexually_act_emp; ?></span> % of
                        the employee's population is sexually active.<br>
                        <span class="sdg3-text"><?php echo $percent_pregnant_emp; ?></span> % of the
                        female
                        employee's population is currently pregnant.<br>
                        <span class="sdg3-text"><?php echo $percent_birth_emp; ?></span> % of the
                        female employee's population have already given birth.<br>
                        <span class="sdg3-text"><?php echo $percent_loss_emp; ?></span> % of
                        the
                        female employee's population have experienced
                        pregnancy loss.<br>
                        <span class="sdg3-text"><?php echo $percent_impreg_emp; ?></span> % of the
                        male employee's population have impregnated someone<br>
                        <span class="sdg3-text"><?php echo $percent_hiv_emp; ?></span> % of
                        the
                        male and female employee's population have been
                        tested for HIV/AIDS.<br><br>
                        
                        Total number of sexual and reproductive health-care services for
                        employees: <span class="sdg3-text"><?php echo $total_total_sexual_repro_stud; ?></span><br><br>
                             
                             <?php
                                // Check if the research array has data
                                if (!empty($sdg3_ppa3_details)) {
                                    foreach ($sdg3_ppa3_details as $sdg3_ppa3): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg3_ppa3['title']; ?>" value="<?php echo $sdg3_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.5" data-row-id="<?php echo !empty($sdg3_ppa3['id']) ? $sdg3_ppa3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg3_ppa3['description']; ?>" value="<?php echo $sdg3_ppa3['description']; ?>" 
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.5" data-row-id="<?php echo !empty($sdg3_ppa3['id']) ? $sdg3_ppa3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Total Cost: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg3_ppa3['cost']; ?>" value="<?php echo $sdg3_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.5" data-row-id="<?php echo !empty($sdg3_ppa3['id']) ? $sdg3_ppa3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Fund Source: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source" data-other-value="<?php echo $sdg3_ppa3['fund']; ?>" value="<?php echo $sdg3_ppa3['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.5" data-row-id="<?php echo !empty($sdg3_ppa3['id']) ? $sdg3_ppa3['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                                <br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>

                        <b>3.2.6 Mental health support for students and employees</b><br>
                        Provide students and staff with access to mental health support.<br><br>

                        Total number of students with psychiatric disorder: <span
                            class="sdg3-text"><?php echo $total_stud_psychiatric; ?></span><br>
                        Total number of employees with psychiatric disorder: <span
                            class="sdg3-text"><?php echo $total_emp_psychiatric; ?></span><br><br> 
                        
                        Total number of mental health support for students and employees: <span
                            class="sdg3-text"><?php echo $total_total_mental_health_support; ?></span><br><br>
                                  
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg3_ppa4_details)) {
                                    foreach ($sdg3_ppa4_details as $sdg3_ppa4): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg3_ppa4['title']; ?>" value="<?php echo $sdg3_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.6" data-row-id="<?php echo !empty($sdg3_ppa4['id']) ? $sdg3_ppa4['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg3_ppa4['description']; ?>" value="<?php echo $sdg3_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.6" data-row-id="<?php echo !empty($sdg3_ppa4['id']) ? $sdg3_ppa4['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Total Cost: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg3_ppa4['cost']; ?>" value="<?php echo $sdg3_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.6" data-row-id="<?php echo !empty($sdg3_ppa4['id']) ? $sdg3_ppa4['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg3-text"><?php echo $sdg3_ppa4['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>
                        <b>3.2.7 Smoke/vape-free policy</b><br><br>
                        Total Number of policy: <span class="sdg3-text"><?php echo $total_total_number_policy; ?></span><br>
                        Total number of PPAs implemented in accordance to the policy: <span class="sdg3-text"><?php echo $total_ppas_accordance_policy; ?></span><br><br>
                            
                            <?php
                                // Check if the research array has data
                                if (!empty($sdg3_ppa5_details)) {
                                    foreach ($sdg3_ppa5_details as $sdg3_ppa5): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg3_ppa5['title']; ?>" value="<?php echo $sdg3_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.7" data-row-id="<?php echo !empty($sdg3_ppa5['id']) ? $sdg3_ppa5['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg3_ppa5['description']; ?>" value="<?php echo $sdg3_ppa5['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.7" data-row-id="<?php echo !empty($sdg3_ppa5['id']) ? $sdg3_ppa5['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Total Cost: <input type="text" class="editable-field sdg3-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg3_ppa5['cost']; ?>" value="<?php echo $sdg3_ppa5['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="3.2.7" data-row-id="<?php echo !empty($sdg3_ppa5['id']) ? $sdg3_ppa5['id'] : ''; ?>" <?php echo getSDG3ReportLockedAttributes($isSDG3ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg3-text"><?php echo $sdg3_ppa5['fund']; ?></span><br><br>
                                <?php endforeach;
                                } else {
                                    echo "<em>No ppa data found.</em><br><br>";
                                }
                            ?>

                    </td>
                    <td><span class="sdg3-text"><?php echo $last_points; ?></span></td>
                </tr>
            </tbody>
        </table>

    </div>

    <button type="button" onclick="downloadPDF()" class="sdg3-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg3-back-btn"><i class="fas fa-arrow-left"></i></button>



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
            const subHeaderText = "SDG 3 Good Health and Wellbeing";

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

            const spans = clonedTable.querySelectorAll('span.sdg3-text');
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
                    .replace(/<br>\s*•/g, '<br><div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;');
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

                        // "SDG 3 Good Health and Wellbeing" with green background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(76, 175, 80); // SDG 3 green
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
            doc.save(`SDG 3 Report (FY ${year}).pdf`);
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
    <script src="sdg_update_report_JavaScript.js"></script>
    <script>
    // Campus filter logic to disable inputs for group campuses
    (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG3ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Auto-calculate total guests from male + female
    function updateTotalGuests() {
        const maleGuests = document.getElementById('male-guests');
        const femaleGuests = document.getElementById('female-guests');
        const totalGuests = document.getElementById('total-guests');
        
        if (maleGuests && femaleGuests && totalGuests) {
            const male = parseInt(maleGuests.value) || 0;
            const female = parseInt(femaleGuests.value) || 0;
            const total = male + female;
            totalGuests.textContent = total;
        }
    }

    // Add event listeners to male and female guest inputs
    document.addEventListener('DOMContentLoaded', function() {
        const maleGuests = document.getElementById('male-guests');
        const femaleGuests = document.getElementById('female-guests');
        
        if (maleGuests) {
            maleGuests.addEventListener('input', updateTotalGuests);
            maleGuests.addEventListener('change', updateTotalGuests);
        }
        if (femaleGuests) {
            femaleGuests.addEventListener('input', updateTotalGuests);
            femaleGuests.addEventListener('change', updateTotalGuests);
        }
        
        // Initial calculation
        updateTotalGuests();
    });

    // Save-on-edit for SDG3 inline fields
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
    
    // Show SweetAlert2 modal if SDG3 report is locked
    <?php if ($isSDG3ReportLocked): ?>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            Swal.fire({
                title: '🔒 SDG3 Report Locked',
                text: 'This report data is locked for the selected year and cannot be edited. The data is read-only when filtered by year.',
                icon: 'info',
                confirmButtonText: 'OK',
                confirmButtonColor: '#4CAF50',
                background: '#fff'
            });
        }, 500);
    });
    <?php endif; ?>
    </script>

</body>

</html>