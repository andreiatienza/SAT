<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../../../process/server/conn.php';

// Get parameters
$sub_indicator = $_GET['sub_indicator'] ?? '';
$export_type = $_GET['export'] ?? 'csv';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? 'CSD';

// Define campus groups
$PABLO_BORBON_CAMPUSES = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
$ALANGILAN_CAMPUSES = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];

// Determine campus filter
$campusFilter = [];
$showAllCampuses = false;

if ($campus === 'CSD') {
    $showAllCampuses = true;
} elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
    $campusFilter = $PABLO_BORBON_CAMPUSES;
} elseif ($campus === 'ALANGILAN_CAMPUSES') {
    $campusFilter = $ALANGILAN_CAMPUSES;
} else {
    $campusFilter = [$campus];
}

// Function to get sub-indicator data
function getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses) {
    $data = [];
    
    switch ($sub_indicator) {
        case '2.1.1':
            // Research on Hunger
            if ($showAllCampuses) {
                $sql = "SELECT 
                            r.title_of_research as title, 
                            r.author, 
                            r.year_of_publication as year, 
                            r.total_citations as citations
                        FROM tb_research_content rc
                        JOIN tb_researches r ON rc.content_id = r.content_id
                        WHERE rc.sdg_ID = 2 AND rc.created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            r.title_of_research as title, 
                            r.author, 
                            r.year_of_publication as year, 
                            r.total_citations as citations
                        FROM tb_research_content rc
                        JOIN tb_researches r ON rc.content_id = r.content_id
                        WHERE rc.sdg_ID = 2 AND rc.campus IN ($placeholders) AND rc.created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'author' => $row['author'],
                    'year' => $row['year'],
                    'citations' => $row['citations']
                ];
            }
            break;
            
        case '2.2.1':
            // Total Campus Food Waste - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(jan_waste) as jan_waste, 
                            SUM(feb_waste) as feb_waste, 
                            SUM(mar_waste) as mar_waste, 
                            SUM(apr_waste) as apr_waste, 
                            SUM(may_waste) as may_waste, 
                            SUM(jun_waste) as jun_waste,
                            SUM(jul_waste) as jul_waste, 
                            SUM(aug_waste) as aug_waste, 
                            SUM(sep_waste) as sep_waste, 
                            SUM(oct_waste) as oct_waste, 
                            SUM(nov_waste) as nov_waste, 
                            SUM(dec_waste) as dec_waste,
                            SUM(total_food_waste) as total_food_waste
                        FROM tb_total_campus_food_waste 
                        WHERE sdg_ID = 2 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(jan_waste) as jan_waste, 
                            SUM(feb_waste) as feb_waste, 
                            SUM(mar_waste) as mar_waste, 
                            SUM(apr_waste) as apr_waste, 
                            SUM(may_waste) as may_waste, 
                            SUM(jun_waste) as jun_waste,
                            SUM(jul_waste) as jul_waste, 
                            SUM(aug_waste) as aug_waste, 
                            SUM(sep_waste) as sep_waste, 
                            SUM(oct_waste) as oct_waste, 
                            SUM(nov_waste) as nov_waste, 
                            SUM(dec_waste) as dec_waste,
                            SUM(total_food_waste) as total_food_waste
                        FROM tb_total_campus_food_waste 
                        WHERE sdg_ID = 2 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            // Create data structure to match table format exactly
            $data = [
                ['January', $row['jan_waste']],
                ['February', $row['feb_waste']],
                ['March', $row['mar_waste']],
                ['April', $row['apr_waste']],
                ['May', $row['may_waste']],
                ['June', $row['jun_waste']],
                ['July', $row['jul_waste']],
                ['August', $row['aug_waste']],
                ['September', $row['sep_waste']],
                ['October', $row['oct_waste']],
                ['November', $row['nov_waste']],
                ['December', $row['dec_waste']]
            ];
            break;

        case '2.2.1_population':
            // Campus Population (Total only) - use same sources as backend counts
            $total_students_pop = 0;
            $total_employee_pop = 0;
            if ($showAllCampuses) {
                // All campuses
                $sqlStud = "SELECT COUNT(*) AS cnt FROM tb_stud_personal";
                $stmt = $conn->prepare($sqlStud);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $row = $res->fetch_assoc()) { $total_students_pop = (int)$row['cnt']; }
                $stmt->close();

                $sqlEmp = "SELECT COUNT(*) AS cnt FROM tb_emp_personal";
                $stmt = $conn->prepare($sqlEmp);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $row = $res->fetch_assoc()) { $total_employee_pop = (int)$row['cnt']; }
                $stmt->close();
            } else {
                // Specific campus or campus groups
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $types = str_repeat('s', count($campusFilter));

                $sqlStud = "SELECT COUNT(*) AS cnt FROM tb_stud_personal WHERE campus IN ($placeholders)";
                $stmt = $conn->prepare($sqlStud);
                $stmt->bind_param($types, ...$campusFilter);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $row = $res->fetch_assoc()) { $total_students_pop = (int)$row['cnt']; }
                $stmt->close();

                $sqlEmp = "SELECT COUNT(*) AS cnt FROM tb_emp_personal WHERE campus IN ($placeholders)";
                $stmt = $conn->prepare($sqlEmp);
                $stmt->bind_param($types, ...$campusFilter);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $row = $res->fetch_assoc()) { $total_employee_pop = (int)$row['cnt']; }
                $stmt->close();
            }

            $total_population = $total_students_pop + $total_employee_pop;
            $data = [
                ['Category', 'Count'],
                ['Total Population', $total_population]
            ];
            break;
            
        case '2.2.2':
            // Food Waste Per Capita - Match table format exactly
            if ($showAllCampuses || count($campusFilter) > 1) {
                // Group campus view - sum values across campuses
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                SUM(capita_per_month) as capita_per_month,
                                SUM(capita_per_annum) as capita_per_annum
                            FROM tb_food_waste_capita 
                            WHERE sdg_ID = 2 AND created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                SUM(capita_per_month) as capita_per_month,
                                SUM(capita_per_annum) as capita_per_annum
                            FROM tb_food_waste_capita 
                            WHERE sdg_ID = 2 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
            } else {
                // Single campus view - use MAX to prevent double counting
                $sql = "SELECT 
                            COALESCE(MAX(capita_per_month), 0) as capita_per_month,
                            COALESCE(MAX(capita_per_annum), 0) as capita_per_annum
                        FROM tb_food_waste_capita 
                        WHERE sdg_ID = 2 AND campus = ? AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $campusFilter[0], $year);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            // Create data structure to match table format exactly
            $data = [
                ['Food Waste Per Capita (Month)', $row['capita_per_month']],
                ['Food Waste Per Capita (Year)', $row['capita_per_annum']]
            ];
            break;
            
        case '2.3.1':
            // Proportion of Students Who Experience Hunger - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(total_male_hunger) as total_male_hunger,
                            SUM(total_female_hunger) as total_female_hunger,
                            SUM(total_students_exp_hunger) as total_students_exp_hunger,
                            SUM(total_male_lose_weight) as total_male_lose_weight,
                            SUM(total_female_lose_weight) as total_female_lose_weight,
                            SUM(total_students_lose_weight) as total_students_lose_weight
                        FROM tb_proportion_studs_hunger 
                        WHERE sdg_ID = 2 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(total_male_hunger) as total_male_hunger,
                            SUM(total_female_hunger) as total_female_hunger,
                            SUM(total_students_exp_hunger) as total_students_exp_hunger,
                            SUM(total_male_lose_weight) as total_male_lose_weight,
                            SUM(total_female_lose_weight) as total_female_lose_weight,
                            SUM(total_students_lose_weight) as total_students_lose_weight
                        FROM tb_proportion_studs_hunger 
                        WHERE sdg_ID = 2 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            // Create data structure to match table format exactly
            $data = [
                ['Students who experienced hunger in the last 12 months', $row['total_male_hunger'], $row['total_female_hunger'], $row['total_students_exp_hunger']],
                ['Students who lost weight due to poverty in the last 12 months', $row['total_male_lose_weight'], $row['total_female_lose_weight'], $row['total_students_lose_weight']]
            ];
            break;
            
        case '2.3.1.percentage':
            // Percentage of Student Population - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            AVG(percent_exp_hunger) as percent_exp_hunger,
                            AVG(percent_losing_weight) as percent_losing_weight
                        FROM tb_proportion_studs_hunger 
                        WHERE sdg_ID = 2 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            AVG(percent_exp_hunger) as percent_exp_hunger,
                            AVG(percent_losing_weight) as percent_losing_weight
                        FROM tb_proportion_studs_hunger 
                        WHERE sdg_ID = 2 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            // Create data structure to match table format exactly
            $data = [
                ['Students who experienced hunger in the last 12 months', $row['percent_exp_hunger']],
                ['Students who lost weight due to poverty in the last 12 months', $row['percent_losing_weight']]
            ];
            break;
            
        case '2.3.2':
            // Student Food Insecurity and Hunger - PPA Details - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.3.2' AND pd.created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.3.2' AND pd.campus IN ($placeholders) AND pd.created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '2.3.3':
            // Proportion of Employees Who Experience Hunger - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(total_employees_hunger) as total_employees_hunger,
                            SUM(male_employees_hunger) as male_employees_hunger,
                            SUM(female_employees_hunger) as female_employees_hunger,
                            SUM(total_employees_weight_loss) as total_employees_weight_loss,
                            SUM(male_employees_weight_loss) as male_employees_weight_loss,
                            SUM(female_employees_weight_loss) as female_employees_weight_loss
                        FROM tb_employee_hunger_survey 
                        WHERE created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(total_employees_hunger) as total_employees_hunger,
                            SUM(male_employees_hunger) as male_employees_hunger,
                            SUM(female_employees_hunger) as female_employees_hunger,
                            SUM(total_employees_weight_loss) as total_employees_weight_loss,
                            SUM(male_employees_weight_loss) as male_employees_weight_loss,
                            SUM(female_employees_weight_loss) as female_employees_weight_loss
                        FROM tb_employee_hunger_survey 
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            // Create data structure to match table format exactly
            $data = [
                ['Employees who experienced hunger in the last 12 months', $row['male_employees_hunger'], $row['female_employees_hunger'], $row['total_employees_hunger']],
                ['Employees who lost weight due to poverty in the last 12 months', $row['male_employees_weight_loss'], $row['female_employees_weight_loss'], $row['total_employees_weight_loss']]
            ];
            break;
            
        case '2.3.3.percentage':
            // Percentage of Employee Population - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            AVG(hunger_percentage) as hunger_percentage,
                            AVG(poverty_percentage) as poverty_percentage
                        FROM tb_employee_hunger_survey 
                        WHERE created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            AVG(hunger_percentage) as hunger_percentage,
                            AVG(poverty_percentage) as poverty_percentage
                        FROM tb_employee_hunger_survey 
                        WHERE campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            // Create data structure to match table format exactly
            $data = [
                ['Employees who experienced hunger in the last 12 months', $row['hunger_percentage']],
                ['Employees who lost weight due to poverty in the last 12 months', $row['poverty_percentage']]
            ];
            break;
            
        case '2.3.4':
            // Students and Staff Hunger Interventions - PPA Details - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.3.4' AND pd.created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.3.4' AND pd.campus IN ($placeholders) AND pd.created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '2.3.5':
            // Sustainable, Healthy and Affordable Food Choices on Campus - PPA Details - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.3.5' AND pd.created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.3.5' AND pd.campus IN ($placeholders) AND pd.created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '2.4.1':
            // Access to Food Security Knowledge - PPA Details - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.4.1' AND pd.created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.4.1' AND pd.campus IN ($placeholders) AND pd.created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '2.4.2':
            // Events for Local Farmers and Food Producers - PPA Details - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.4.2' AND pd.created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            pd.title as title,
                            pd.short_description as description,
                            pd.total_cost as total_cost,
                            pd.fund_source as fund_source
                        FROM tb_ppa_contents pc
                        JOIN tb_ppa_details pd ON pc.ppa_contents_ID = pd.ppa_contents_ID
                        WHERE pc.sdg_ID = 2 AND pd.subindicator_no = '2.4.2' AND pd.campus IN ($placeholders) AND pd.created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'total_cost' => $row['total_cost'],
                    'fund_source' => $row['fund_source']
                ];
            }
            break;
            
        case '2.4.3':
            // Access of local farmers and food producers to University facilities - Match table format exactly
            if ($showAllCampuses) {
                $sql = "SELECT 
                            SUM(male) as male_farmers,
                            SUM(female) as female_farmers
                        FROM tb_local_farmers_producers
                        WHERE sdg_ID = 2 AND created_year = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $year);
            } else {
                $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                $sql = "SELECT 
                            SUM(male) as male_farmers,
                            SUM(female) as female_farmers
                        FROM tb_local_farmers_producers
                        WHERE sdg_ID = 2 AND campus IN ($placeholders) AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $params = array_merge($campusFilter, [$year]);
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $male_farmers = $row['male_farmers'] ?? 0;
                $female_farmers = $row['female_farmers'] ?? 0;
                $total_farmers = $male_farmers + $female_farmers; // Calculate total from male + female
                
                $data[] = [
                    'description' => 'Local farmers and food producers given access to university facilities',
                    'male' => $male_farmers,
                    'female' => $female_farmers,
                    'total' => $total_farmers
                ];
            }
            break;
            
        case '2.4.4':
            // Sustainable Food Purchases - Match table format exactly
            if ($showAllCampuses || count($campusFilter) > 1) {
                // Group campus view - sum values across campuses
                if ($showAllCampuses) {
                    $sql = "SELECT 
                                SUM(total_locally_purchase_food) as total_locally_purchase_food,
                                SUM(number_local_producers) as number_local_producers
                            FROM tb_sustainable_food
                            WHERE sdg_ID = 2 AND created_year = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $year);
                } else {
                    $placeholders = str_repeat('?,', count($campusFilter) - 1) . '?';
                    $sql = "SELECT 
                                SUM(total_locally_purchase_food) as total_locally_purchase_food,
                                SUM(number_local_producers) as number_local_producers
                            FROM tb_sustainable_food
                            WHERE sdg_ID = 2 AND campus IN ($placeholders) AND created_year = ?";
                    
                    $stmt = $conn->prepare($sql);
                    $params = array_merge($campusFilter, [$year]);
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
            } else {
                // Single campus view - use MAX to prevent double counting
                $sql = "SELECT 
                            COALESCE(MAX(total_locally_purchase_food), 0) as total_locally_purchase_food,
                            COALESCE(MAX(number_local_producers), 0) as number_local_producers
                        FROM tb_sustainable_food
                        WHERE sdg_ID = 2 AND campus = ? AND created_year = ?";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $campusFilter[0], $year);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $data[] = [
                    'description' => 'Total amount of locally purchased food (monthly)',
                    'value' => $row['total_locally_purchase_food']
                ];
                $data[] = [
                    'description' => 'No. of local producers whom the university purchased sustainable food',
                    'value' => $row['number_local_producers']
                ];
            }
            break;
    }
    
    return $data;
}

// Function to get headers for each sub-indicator
function getHeaders($sub_indicator) {
    switch ($sub_indicator) {
        case '2.1.1':
            return ['Title of Research', 'Author', 'Year of Publication', 'Total Citations'];
        case '2.2.1':
            return ['Month', 'Food Waste (kg)'];
        case '2.2.2':
            return ['Metric', 'Value (kg)'];
        case '2.3.1':
            return ['Category', 'Male', 'Female', 'Total'];
        case '2.3.1.percentage':
            return ['Category', '% of Student Population'];
        case '2.3.2':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '2.3.3':
            return ['Category', 'Total', 'Male', 'Female'];
        case '2.3.3.percentage':
            return ['Category', '% of Employee Population'];
        case '2.3.4':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '2.3.5':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '2.4.1':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '2.4.2':
            return ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source'];
        case '2.4.3':
            return ['Description', 'Male', 'Female', 'Total'];
        case '2.4.4':
            return ['Description', 'Value'];
        default:
            return [];
    }
}

// Function to get filename
function getFilename($sub_indicator, $year, $campus) {
    return "SDG2_{$sub_indicator}_{$year}_{$campus}";
}

// Get data
$data = getSubIndicatorData($conn, $sub_indicator, $year, $campusFilter, $showAllCampuses);

if (empty($data)) {
    die("No data available for export.");
}

// Get headers
$headers = getHeaders($sub_indicator);

// Get filename
$filename = getFilename($sub_indicator, $year, $campus);
if ($campus === 'CSD') {
    $filename = preg_replace('/_' . preg_quote($campus, '/') . '$/', '_ALL CAMPUSES', $filename);
}

// Export based on type
if ($export_type === 'csv') {
    // CSV Export
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add headers (skip if none)
    if (!empty($headers)) {
    fputcsv($output, $headers);
    }
    
    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
} else {
    // Excel Export
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo '<table border="1">';
    
    // Add headers (skip if none)
    if (!empty($headers)) {
    echo '<tr>';
    foreach ($headers as $header) {
        $isBold = ($header === 'Category' || $header === 'Count');
        $content = $isBold ? '<b>' . htmlspecialchars($header) . '</b>' : htmlspecialchars($header);
        echo '<th>' . $content . '</th>';
    }
    echo '</tr>';
    }
    
    // Add data
    foreach ($data as $row) {
        // Check if this is the total row (for 2.2.1 and 2.3.2)
        $isTotalRow = (($sub_indicator === '2.2.1' && isset($row[0]) && $row[0] === 'Total') ||
                      ($sub_indicator === '2.3.2' && isset($row[0]) && $row[0] === 'Total Population'));
        
        if ($isTotalRow) {
            echo '<tr style="font-weight: bold;">';
        } else {
            echo '<tr>';
        }
        
        foreach ($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
}
?>
