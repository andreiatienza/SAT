<?php
require_once '../../../process/server/conn.php';
require_once '../../../process/function/sdg_filter.php';

// Get parameters
$sub_indicator = $_GET['sub_indicator'] ?? '';
$format = $_GET['format'] ?? 'csv';
$year = $_GET['year'] ?? date('Y');
$campus = $_GET['campus'] ?? 'all';

// Validate sub-indicator
if (empty($sub_indicator)) {
    die('Error: No sub-indicator specified');
}

// Get campus condition (supports campus groups similar to SDG 11)
function getCampusCondition($campus, $tableAlias = '') {
    global $conn;
    $campusColumn = $tableAlias ? ($tableAlias . '.campus') : 'campus';
    
    if ($campus === 'PABLO_BORBON_CAMPUSES') {
        return "$campusColumn IN ('PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN')";
    } elseif ($campus === 'ALANGILAN_CAMPUSES') {
        return "$campusColumn IN ('ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN')";
    } elseif ($campus === 'CSD' || $campus === 'all') {
        return '1=1';
    } else {
        return $campusColumn . " = '" . mysqli_real_escape_string($conn, $campus) . "'";
    }
}

// Get sub-indicator data
function getSubIndicatorData($sub_indicator, $year, $campus, $conn) {
    $campusWhere = getCampusCondition($campus);
    
    switch ($sub_indicator) {
        case '5.1.1':
            // Research on Gender Equality - details (match backend tables)
            $campusWhereRc = getCampusCondition($campus, 'rc');
            $sql = "SELECT 
                        r.title_of_research AS title,
                        r.author,
                        r.year_of_publication AS year,
                        r.total_citations AS citations
                    FROM tb_research_content rc
                    JOIN tb_researches r ON rc.content_id = r.content_id
                    WHERE rc.sdg_ID = 5 AND $campusWhereRc";
            
            if ($year) {
                $sql .= " AND rc.created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'author' => $row['author'],
                    'year' => $row['year'],
                    'citations' => $row['citations']
                ];
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Title of Research', 'Author', 'Year of Publication', 'Total Number of Citations']
            ];
            
        case '5.2.1.1':
            // Proportion of First-Generation Female Students - counts
            $sql = "SELECT 
                        SUM(male_studs) AS male_studs,
                        SUM(female_studs) AS female_studs,
                        SUM(total_studs_degree) AS total_studs_degree,
                        SUM(male_gen_degree) AS male_gen_degree,
                        SUM(female_gen_degree) AS female_gen_degree,
                        SUM(total_first_gen_degree) AS total_first_gen_degree
                    FROM tb_proportion_first_gen_female_studs
                    WHERE $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();

            $row = $result->fetch_assoc();
            $stmt->close();

            $male_studs = (int)($row['male_studs'] ?? 0);
            $female_studs = (int)($row['female_studs'] ?? 0);
            $male_gen_degree = (int)($row['male_gen_degree'] ?? 0);
            $female_gen_degree = (int)($row['female_gen_degree'] ?? 0);

            $data = [
                [
                    'description' => 'Total number of students starting a degree',
                    'male' => $male_studs,
                    'female' => $female_studs,
                    'total' => $male_studs + $female_studs
                ],
                [
                    'description' => 'Total number of first-generation students starting a degree',
                    'male' => $male_gen_degree,
                    'female' => $female_gen_degree,
                    'total' => $male_gen_degree + $female_gen_degree
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Male', 'Female', 'Total']
            ];
            
        case '5.2.1.2':
            // Students Starting a Degree and First-Generation Students - Percentages (combined per category)
            $sql = "SELECT 
                        AVG(percent_studs_degree_male) AS percent_studs_degree_male,
                        AVG(percent_studs_degree_female) AS percent_studs_degree_female,
                        AVG(percent_first_gen_degree_male) AS percent_first_gen_degree_male,
                        AVG(percent_first_gen_degree_female) AS percent_first_gen_degree_female
                    FROM tb_proportion_first_gen_female_studs
                    WHERE $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();

            $row = $result->fetch_assoc();
            $stmt->close();

            $data = [
                [
                    'category' => 'Students Starting a Degree',
                    'male_percentage' => $row['percent_studs_degree_male'] ?? 0,
                    'female_percentage' => $row['percent_studs_degree_female'] ?? 0
                ],
                [
                    'category' => 'First-Generation Students',
                    'male_percentage' => $row['percent_first_gen_degree_male'] ?? 0,
                    'female_percentage' => $row['percent_first_gen_degree_female'] ?? 0
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Category', 'Male (%)', 'Female (%)']
            ];
            
        case '5.3.1.1':
            // Tracking Access Measures for Students (counts) - match table rows
            $sql = "SELECT 
                        SUM(total_collage_applicants) AS total_collage_applicants,
                        SUM(total_collage_male) AS total_collage_male,
                        SUM(total_collage_female) AS total_collage_female,
                        SUM(total_admitted_collage) AS total_admitted_collage,
                        SUM(total_admitted_male) AS total_admitted_male,
                        SUM(total_admitted_female) AS total_admitted_female
                    FROM tb_tracking_measures
                    WHERE sdg_ID = '5' AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();

            $row = $result->fetch_assoc();
            $stmt->close();

            $total_collage_male = (int)($row['total_collage_male'] ?? 0);
            $total_collage_female = (int)($row['total_collage_female'] ?? 0);
            $total_admitted_male = (int)($row['total_admitted_male'] ?? 0);
            $total_admitted_female = (int)($row['total_admitted_female'] ?? 0);

            $data = [
                [
                    'description' => 'College Applicants',
                    'male' => $total_collage_male,
                    'female' => $total_collage_female,
                    'total' => $total_collage_male + $total_collage_female
                ],
                [
                    'description' => 'Admitted College Applicants',
                    'male' => $total_admitted_male,
                    'female' => $total_admitted_female,
                    'total' => $total_admitted_male + $total_admitted_female
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Male', 'Female', 'Total']
            ];
            
        case '5.3.1.2':
            // Percentage Breakdown - match backend logic exactly
            $sql = "SELECT 
                        AVG(percent_collage_male) AS percent_collage_male,
                        AVG(percent_collage_female) AS percent_collage_female,
                        AVG(percent_admitted_male) AS percent_admitted_male,
                        AVG(percent_admitted_female) AS percent_admitted_female,
                        SUM(total_collage_applicants) AS total_collage_applicants,
                        SUM(total_collage_male) AS total_collage_male,
                        SUM(total_collage_female) AS total_collage_female,
                        SUM(total_admitted_collage) AS total_admitted_collage,
                        SUM(total_admitted_male) AS total_admitted_male,
                        SUM(total_admitted_female) AS total_admitted_female
                    FROM tb_tracking_measures
                    WHERE sdg_ID = '5' AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $tm_res = $stmt->get_result();
            $tm = $tm_res->fetch_assoc() ?: [];
            $stmt->close();

            // Calculate percentages dynamically if they are zero or null (match backend logic)
            $percent_collage_male = (float)($tm['percent_collage_male'] ?? 0);
            $percent_collage_female = (float)($tm['percent_collage_female'] ?? 0);
            $percent_admitted_male = (float)($tm['percent_admitted_male'] ?? 0);
            $percent_admitted_female = (float)($tm['percent_admitted_female'] ?? 0);
            
            $total_collage_applicants = (float)($tm['total_collage_applicants'] ?? 0);
            $total_collage_male = (float)($tm['total_collage_male'] ?? 0);
            $total_collage_female = (float)($tm['total_collage_female'] ?? 0);
            $total_admitted_collage = (float)($tm['total_admitted_collage'] ?? 0);
            $total_admitted_male = (float)($tm['total_admitted_male'] ?? 0);
            $total_admitted_female = (float)($tm['total_admitted_female'] ?? 0);

            // Calculate percentages dynamically if they are zero or null
            if ($percent_collage_male == 0 && $total_collage_applicants > 0) {
                $percent_collage_male = round(($total_collage_male / $total_collage_applicants) * 100, 2);
            }
            if ($percent_collage_female == 0 && $total_collage_applicants > 0) {
                $percent_collage_female = round(($total_collage_female / $total_collage_applicants) * 100, 2);
            }
            if ($percent_admitted_male == 0 && $total_admitted_collage > 0) {
                $percent_admitted_male = round(($total_admitted_male / $total_admitted_collage) * 100, 2);
            }
            if ($percent_admitted_female == 0 && $total_admitted_collage > 0) {
                $percent_admitted_female = round(($total_admitted_female / $total_admitted_collage) * 100, 2);
            }

            // Percent of admitted students who enrolled
            $sql = "SELECT 
                        SUM(total_enrollees) AS total_enrollees,
                        SUM(total_male_enrollees) AS total_male_enrollees,
                        SUM(total_female_enrollees) AS total_female_enrollees
                    FROM tb_number_enrollees
                    WHERE $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $enr_res = $stmt->get_result();
            $enr = $enr_res->fetch_assoc() ?: [];
            $stmt->close();

            $total_enrollees = (float)($enr['total_enrollees'] ?? 0);
            $male_enrollees = (float)($enr['total_male_enrollees'] ?? 0);
            $female_enrollees = (float)($enr['total_female_enrollees'] ?? 0);
            $percent_enrolled_male = $total_enrollees > 0 ? round(($male_enrollees / $total_enrollees) * 100, 2) : 0;
            $percent_enrolled_female = $total_enrollees > 0 ? round(($female_enrollees / $total_enrollees) * 100, 2) : 0;

            $data = [
                [
                    'metric' => 'Percentage of college applicants',
                    'male_pct' => $percent_collage_male,
                    'female_pct' => $percent_collage_female
                ],
                [
                    'metric' => 'Percentage of admitted college Applicants',
                    'male_pct' => $percent_admitted_male,
                    'female_pct' => $percent_admitted_female
                ],
                [
                    'metric' => 'Percentage of admitted students who enrolled',
                    'male_pct' => $percent_enrolled_male,
                    'female_pct' => $percent_enrolled_female
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Metric', 'Male (%)', 'Female (%)']
            ];
            
        case '5.3.1.3':
            // Number of Enrollees by Program - match backend queries exactly
            $programs = [
                // [display_name, database_name]
                ['Bachelor of Public Administration', 'Bachelor of Public Administration'],
                ['BSBA major in Human Resource Management', 'Bachelor of Science Business Administration Major in Human Resource Management'],
                ['BSBA major in Marketing Management', 'Bachelor of Science Business Administration Major in Marketing Management'],
                ['BSBA major in Operations Management', 'Bachelor of Science Business Administration Major in Operations Management'],
                ['BS in Management Accounting', 'Bachelor of Science in Management Accounting'],
                ['BS in Psychology', 'Bachelor of Science in Psychology'],
                ['BA in Communication', 'Bachelor of Arts in Communication'],
                ['BS in Industrial Technology', 'Bachelor of Science in Industrial Technology'],
                ['BS in Industrial Engineering', 'Bachelor of Science in Industrial Engineering'],
                ['BIT - Electrical Technology', 'Bachelor of Industrial Technology - Electrical Technology'],
                ['BIT - Electronics Technology', 'Bachelor of Industrial Technology - Electronics Technology'],
                ['BIT - Instrumental & Control Technology', 'Bachelor of Industrial Technology - Instrumental and Control Technology'],
                ['BS in Computer Science', 'Bachelor of Science in Computer Science'],
                ['BS in Information Technology', 'Bachelor of Science in Information Technology'],
                ['BSE Major in English', 'Bachelor of Secondary Education Major in English'],
                ['BSE Major in Mathematics', 'Bachelor of Secondary Education Major in Mathematics'],
                ['BSE Major in Sciences', 'Bachelor of Secondary Education Major in Sciences']
            ];

            $data = [];
            $sql = "SELECT 
                        SUM(total_male_enrollees) AS male,
                        SUM(total_female_enrollees) AS female,
                        SUM(total_enrollees) AS total
                    FROM tb_number_enrollees
                    WHERE sdg_ID = '5' AND $campusWhere AND program = ?";
            if ($year) { $sql .= " AND created_year = ?"; }
            
            foreach ($programs as $program) {
                $display_name = $program[0];
                $db_name = $program[1];
                
                if ($year) {
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("si", $db_name, $year);
                } else {
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("s", $db_name);
                }
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res->fetch_assoc() ?: [];
                $stmt->close();
                $male = (int)($row['male'] ?? 0);
                $female = (int)($row['female'] ?? 0);
                $total = (int)($row['total'] ?? 0);
                $data[] = [
                    'program' => $display_name,
                    'male' => $male,
                    'female' => $female,
                    'total' => $total
                ];
            }

            return [
                'data' => $data,
                'headers' => ['Degree Program', 'Male', 'Female', 'Total']
            ];
            
        case '5.3.2':
            // Job Applicants and Hired from Applicants - Percentages
            $sql = "SELECT 
                        AVG(percent_male_applicants) AS percent_male_applicants,
                        AVG(percent_female_applicants) AS percent_female_applicants,
                        AVG(percent_male_hired) AS percent_male_hired,
                        AVG(percent_female_hired) AS percent_female_hired
                    FROM tb_tracking_measures_emp
                    WHERE sdg_ID = '5' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Job Applicants (per month)',
                    'male_pct' => (float)($row['percent_male_applicants'] ?? 0),
                    'female_pct' => (float)($row['percent_female_applicants'] ?? 0)
                ],
                [
                    'category' => 'Hired from Applicants',
                    'male_pct' => (float)($row['percent_male_hired'] ?? 0),
                    'female_pct' => (float)($row['percent_female_hired'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Male (%)', 'Female (%)']
            ];
            
        case '5.3.3':
            // Policy for Women Applications and Entry - PPA details only (matching table structure)
            $sql = "SELECT 
                        title, 
                        short_description, 
                        total_cost, 
                        fund_source
                    FROM tb_accordance_ppas 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Title', 'Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.3.4.1':
            // Scholarship Statistics - percentages
            $sql = "SELECT 
                        AVG(percent_scholar_female) AS percent_scholar_female,
                        AVG(percent_scholar_male) AS percent_scholar_male,
                        AVG(percent_private_female) AS percent_private_female,
                        AVG(percent_govern_female) AS percent_govern_female,
                        AVG(percent_priv_gov_female) AS percent_priv_gov_female,
                        AVG(percent_rec_other_female) AS percent_rec_other_female
                    FROM tb_womens_access_schemes 
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Female scholarship recipients (overall)',
                    'percentage' => round((float)($row['percent_scholar_female'] ?? 0), 2)
                ],
                [
                    'category' => 'Male scholarship recipients (overall)',
                    'percentage' => round((float)($row['percent_scholar_male'] ?? 0), 2)
                ],
                [
                    'category' => 'Female recipients of private-funded scholarships (based on total student pop.)',
                    'percentage' => round((float)($row['percent_private_female'] ?? 0), 2)
                ],
                [
                    'category' => 'Female recipients of government-funded scholarships (based on total female pop.)',
                    'percentage' => round((float)($row['percent_govern_female'] ?? 0), 2)
                ],
                [
                    'category' => 'Female recipients of both private and government-funded scholarships',
                    'percentage' => round((float)($row['percent_priv_gov_female'] ?? 0), 2)
                ],
                [
                    'category' => 'Female recipients of other available scholarships',
                    'percentage' => round((float)($row['percent_rec_other_female'] ?? 0), 2)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Percentage']
            ];
            
        case '5.3.4.2':
            // Other Provisions for Women and Details of the Internal PPA
            // 1) Get summary data
            $sql = "SELECT 
                        SUM(total_ppas_exclusive_women) AS total_ppas_exclusive_women,
                        SUM(number_internal_ppa) AS number_internal_ppa,
                        SUM(number_external_ppa) AS number_external_ppa
                    FROM tb_women_access_scheme
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $summary_row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            // 2) Get PPA details
            $sql = "SELECT 
                        title, 
                        short_description, 
                        total_cost, 
                        fund_source
                    FROM tb_women_access_scheme_ppa 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $ppa_details = [];
            while ($row = $result->fetch_assoc()) {
                $ppa_details[] = [
                    'title' => $row['title'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();
            
            // Export only PPA details (matching table structure)
            $data = [];
            foreach ($ppa_details as $ppa) {
                $data[] = [
                    'title' => $ppa['title'],
                    'description' => $ppa['description'],
                    'cost' => $ppa['cost'],
                    'fund' => $ppa['fund']
                ];
            }
            
            return [
                'data' => $data,
                'headers' => ['Title of the PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.3.5.1':
            // Top 5 Male-Dominated Courses
            $sql = "SELECT 
                        SUM(CAST(male_dom_one AS UNSIGNED)) AS male_dom_one,
                        GROUP_CONCAT(DISTINCT male_dom_one_program) AS male_dom_one_program,
                        SUM(CAST(male_dom_two AS UNSIGNED)) AS male_dom_two,
                        GROUP_CONCAT(DISTINCT male_dom_two_program) AS male_dom_two_program,
                        SUM(CAST(male_dom_three AS UNSIGNED)) AS male_dom_three,
                        GROUP_CONCAT(DISTINCT male_dom_three_program) AS male_dom_three_program,
                        SUM(CAST(male_dom_four AS UNSIGNED)) AS male_dom_four,
                        GROUP_CONCAT(DISTINCT male_dom_four_program) AS male_dom_four_program,
                        SUM(CAST(male_dom_five AS UNSIGNED)) AS male_dom_five,
                        GROUP_CONCAT(DISTINCT male_dom_five_program) AS male_dom_five_program
                    FROM tb_dominant_cources 
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [];
            $courses = [
                ['program' => $row['male_dom_one_program'] ?? '', 'students' => (int)($row['male_dom_one'] ?? 0)],
                ['program' => $row['male_dom_two_program'] ?? '', 'students' => (int)($row['male_dom_two'] ?? 0)],
                ['program' => $row['male_dom_three_program'] ?? '', 'students' => (int)($row['male_dom_three'] ?? 0)],
                ['program' => $row['male_dom_four_program'] ?? '', 'students' => (int)($row['male_dom_four'] ?? 0)],
                ['program' => $row['male_dom_five_program'] ?? '', 'students' => (int)($row['male_dom_five'] ?? 0)]
            ];
            
            foreach ($courses as $i => $course) {
                if (!empty($course['program'])) {
                    $data[] = [
                        'rank' => $i + 1,
                        'college' => $course['program'],
                        'male_students' => $course['students']
                    ];
                }
            }
            
            return [
                'data' => $data,
                'headers' => ['Rank', 'College', 'Male Students']
            ];
            
        case '5.3.5.2':
            // Top 5 Female-Dominated Courses
            $sql = "SELECT 
                        SUM(CAST(female_dom_one AS UNSIGNED)) AS female_dom_one,
                        GROUP_CONCAT(DISTINCT female_dom_one_program) AS female_dom_one_program,
                        SUM(CAST(female_dom_two AS UNSIGNED)) AS female_dom_two,
                        GROUP_CONCAT(DISTINCT female_dom_two_program) AS female_dom_two_program,
                        SUM(CAST(female_dom_three AS UNSIGNED)) AS female_dom_three,
                        GROUP_CONCAT(DISTINCT female_dom_three_program) AS female_dom_three_program,
                        SUM(CAST(female_dom_four AS UNSIGNED)) AS female_dom_four,
                        GROUP_CONCAT(DISTINCT female_dom_four_program) AS female_dom_four_program,
                        SUM(CAST(female_dom_five AS UNSIGNED)) AS female_dom_five,
                        GROUP_CONCAT(DISTINCT female_dom_five_program) AS female_dom_five_program
                    FROM tb_dominant_cources 
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [];
            $courses = [
                ['program' => $row['female_dom_one_program'] ?? '', 'students' => (int)($row['female_dom_one'] ?? 0)],
                ['program' => $row['female_dom_two_program'] ?? '', 'students' => (int)($row['female_dom_two'] ?? 0)],
                ['program' => $row['female_dom_three_program'] ?? '', 'students' => (int)($row['female_dom_three'] ?? 0)],
                ['program' => $row['female_dom_four_program'] ?? '', 'students' => (int)($row['female_dom_four'] ?? 0)],
                ['program' => $row['female_dom_five_program'] ?? '', 'students' => (int)($row['female_dom_five'] ?? 0)]
            ];
            
            foreach ($courses as $i => $course) {
                if (!empty($course['program'])) {
                    $data[] = [
                        'rank' => $i + 1,
                        'college' => $course['program'],
                        'female_students' => $course['students']
                    ];
                }
            }
            
            return [
                'data' => $data,
                'headers' => ['Rank', 'College', 'Female Students']
            ];
            
        case '5.3.5.3':
            // Courses with Least Male Representation
            $sql = "SELECT 
                        SUM(CAST(male_least_one AS UNSIGNED)) AS male_least_one,
                        GROUP_CONCAT(DISTINCT male_least_one_program) AS male_least_one_program,
                        SUM(CAST(male_least_two AS UNSIGNED)) AS male_least_two,
                        GROUP_CONCAT(DISTINCT male_least_two_program) AS male_least_two_program,
                        SUM(CAST(male_least_three AS UNSIGNED)) AS male_least_three,
                        GROUP_CONCAT(DISTINCT male_least_three_program) AS male_least_three_program,
                        SUM(CAST(male_least_four AS UNSIGNED)) AS male_least_four,
                        GROUP_CONCAT(DISTINCT male_least_four_program) AS male_least_four_program,
                        SUM(CAST(male_least_five AS UNSIGNED)) AS male_least_five,
                        GROUP_CONCAT(DISTINCT male_least_five_program) AS male_least_five_program
                    FROM tb_dominant_cources 
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [];
            $courses = [
                ['program' => $row['male_least_one_program'] ?? '', 'students' => (int)($row['male_least_one'] ?? 0)],
                ['program' => $row['male_least_two_program'] ?? '', 'students' => (int)($row['male_least_two'] ?? 0)],
                ['program' => $row['male_least_three_program'] ?? '', 'students' => (int)($row['male_least_three'] ?? 0)],
                ['program' => $row['male_least_four_program'] ?? '', 'students' => (int)($row['male_least_four'] ?? 0)],
                ['program' => $row['male_least_five_program'] ?? '', 'students' => (int)($row['male_least_five'] ?? 0)]
            ];
            
            foreach ($courses as $i => $course) {
                if (!empty($course['program'])) {
                    $data[] = [
                        'rank' => $i + 1,
                        'college' => $course['program'],
                        'male_students' => $course['students']
                    ];
                }
            }
            
            return [
                'data' => $data,
                'headers' => ['Rank', 'College', 'Male Students']
            ];
            
        case '5.3.5.4':
            // Courses with Least Female Representation
            $sql = "SELECT 
                        SUM(CAST(female_least_one AS UNSIGNED)) AS female_least_one,
                        GROUP_CONCAT(DISTINCT female_least_one_program) AS female_least_one_program,
                        SUM(CAST(female_least_two AS UNSIGNED)) AS female_least_two,
                        GROUP_CONCAT(DISTINCT female_least_two_program) AS female_least_two_program,
                        SUM(CAST(female_least_three AS UNSIGNED)) AS female_least_three,
                        GROUP_CONCAT(DISTINCT female_least_three_program) AS female_least_three_program,
                        SUM(CAST(female_least_four AS UNSIGNED)) AS female_least_four,
                        GROUP_CONCAT(DISTINCT female_least_four_program) AS female_least_four_program,
                        SUM(CAST(female_least_five AS UNSIGNED)) AS female_least_five,
                        GROUP_CONCAT(DISTINCT female_least_five_program) AS female_least_five_program
                    FROM tb_dominant_cources 
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [];
            $courses = [
                ['program' => $row['female_least_one_program'] ?? '', 'students' => (int)($row['female_least_one'] ?? 0)],
                ['program' => $row['female_least_two_program'] ?? '', 'students' => (int)($row['female_least_two'] ?? 0)],
                ['program' => $row['female_least_three_program'] ?? '', 'students' => (int)($row['female_least_three'] ?? 0)],
                ['program' => $row['female_least_four_program'] ?? '', 'students' => (int)($row['female_least_four'] ?? 0)],
                ['program' => $row['female_least_five_program'] ?? '', 'students' => (int)($row['female_least_five'] ?? 0)]
            ];
            
            foreach ($courses as $i => $course) {
                if (!empty($course['program'])) {
                    $data[] = [
                        'rank' => $i + 1,
                        'college' => $course['program'],
                        'female_students' => $course['students']
                    ];
                }
            }
            
            return [
                'data' => $data,
                'headers' => ['Rank', 'College', 'Female Students']
            ];
            
        case '5.3.5.5':
            // Women's Application Details and List of PPAs - PPA details only (matching table structure)
            $sql = "SELECT 
                        ppa_title, 
                        ppa_desc, 
                        total_cost, 
                        fund_source
                    FROM tb_women_app_under_subject_ppa 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['ppa_title'],
                    'description' => $row['ppa_desc'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();
            
            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.4.1.1':
            // Proportion of Senior Female Academics
            $sql = "SELECT 
                        SUM(male_employees) AS male_employees, 
                        SUM(female_employees) AS female_employees, 
                        SUM(total_employees) AS total_employees,
                        SUM(male_academic_staff) AS male_academic_staff, 
                        SUM(female_academic_staff) AS female_academic_staff, 
                        SUM(total_academic_staff) AS total_academic_staff,
                        SUM(male_senior_academic_staff) AS male_senior_academic_staff, 
                        SUM(female_senior_academic_staff) AS female_senior_academic_staff, 
                        SUM(total_senior_academic_staff) AS total_senior_academic_staff
                    FROM tb_proportion_senior_academics 
                    WHERE sdg_ID = '5' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Employees',
                    'male' => (int)($row['male_employees'] ?? 0),
                    'female' => (int)($row['female_employees'] ?? 0),
                    'total' => (int)($row['total_employees'] ?? 0)
                ],
                [
                    'category' => 'Academic/Teaching Staff',
                    'male' => (int)($row['male_academic_staff'] ?? 0),
                    'female' => (int)($row['female_academic_staff'] ?? 0),
                    'total' => (int)($row['total_academic_staff'] ?? 0)
                ],
                [
                    'category' => 'Senior Academic Staff',
                    'male' => (int)($row['male_senior_academic_staff'] ?? 0),
                    'female' => (int)($row['female_senior_academic_staff'] ?? 0),
                    'total' => (int)($row['total_senior_academic_staff'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Male', 'Female', 'Total']
            ];
            
        case '5.4.1.2':
            // Percentage Breakdown
            $sql = "SELECT 
                        AVG(percentage_women_employees) AS percentage_women_employees,
                        AVG(percentage_senior_academic_roles) AS percentage_senior_academic_roles,
                        AVG(percentage_women_senior_academic_staff) AS percentage_women_senior_academic_staff,
                        SUM(total_employees) AS total_employees,
                        SUM(total_academic_staff) AS total_academic_staff,
                        SUM(female_senior_academic_staff) AS female_senior_academic_staff,
                        SUM(total_senior_academic_staff) AS total_senior_academic_staff
                    FROM tb_proportion_senior_academics 
                    WHERE sdg_ID = '5' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'metric' => 'Percentage of women in total employee population',
                    'value' => round((float)($row['percentage_women_employees'] ?? 0), 2)
                ],
                [
                    'metric' => 'Percentage of academic staff in senior roles (out of ' . (int)($row['total_academic_staff'] ?? 0) . ' total)',
                    'value' => round((float)($row['percentage_senior_academic_roles'] ?? 0), 2)
                ],
                [
                    'metric' => 'Percentage of senior academic staff who are women (' . (int)($row['female_senior_academic_staff'] ?? 0) . ' out of ' . (int)($row['total_senior_academic_staff'] ?? 0) . ')',
                    'value' => round((float)($row['percentage_women_senior_academic_staff'] ?? 0), 2)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Metric', 'Value']
            ];
            
        case '5.5.1.1':
            // Proportion of Women Receiving Degrees
            $sql = "SELECT 
                        SUM(total_graduates) AS total_graduates, 
                        SUM(total_grads_male) AS total_grads_male, 
                        SUM(total_grads_female) AS total_grads_female
                    FROM tb_proportion_female_grads 
                    WHERE sdg_ID = '5' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Graduates',
                    'male' => (int)($row['total_grads_male'] ?? 0),
                    'female' => (int)($row['total_grads_female'] ?? 0),
                    'total' => (int)($row['total_graduates'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Male', 'Female', 'Total']
            ];
            
        case '5.5.1.2':
            // Percentage Breakdown
            $sql = "SELECT 
                        AVG(percentage_male_grads) AS percentage_male_grads,
                        AVG(percentage_female_grads) AS percentage_female_grads
                    FROM tb_proportion_female_grads 
                    WHERE sdg_ID = '5' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Graduates',
                    'male' => round((float)($row['percentage_male_grads'] ?? 0), 2),
                    'female' => round((float)($row['percentage_female_grads'] ?? 0), 2)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Male', 'Female']
            ];
            
        case '5.5.2.1':
            // Proportion of Applicants for Graduation to Total Number of Graduates
            $sql = "SELECT 
                        SUM(total_applicants) AS total_applicants, 
                        SUM(total_male) AS total_male, 
                        SUM(total_female) AS total_female
                    FROM tb_proportion_applicants_grads 
                    WHERE sdg_ID = '5' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Applicants for Graduation',
                    'male' => (int)($row['total_male'] ?? 0),
                    'female' => (int)($row['total_female'] ?? 0),
                    'total' => (int)($row['total_applicants'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Male', 'Female', 'Total']
            ];
            
        case '5.5.2.2':
            // Percentage Breakdown
            $sql = "SELECT 
                        AVG(percentage_grads_graduate) AS percentage_grads_graduate
                    FROM tb_proportion_applicants_grads 
                    WHERE sdg_ID = '5' AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Applicants who graduated',
                    'percentage' => round((float)($row['percentage_grads_graduate'] ?? 0), 2)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Percentage']
            ];
            
        case '5.5.3':
            // Number of Graduates by Broad Subject Areas
            $sql = "SELECT 
                        SUM(male_stem) AS male_stem, 
                        SUM(female_stem) AS female_stem, 
                        SUM(total_stem) AS total_stem,
                        SUM(male_med) AS male_med, 
                        SUM(female_med) AS female_med, 
                        SUM(total_med) AS total_med, 
                        SUM(male_arts) AS male_arts,
                        SUM(female_arts) AS female_arts, 
                        SUM(total_arts) AS total_arts
                    FROM tb_grad_subj_area 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'subject_area' => 'STEM',
                    'male' => (int)($row['male_stem'] ?? 0),
                    'female' => (int)($row['female_stem'] ?? 0),
                    'total' => (int)($row['total_stem'] ?? 0)
                ],
                [
                    'subject_area' => 'Medicine',
                    'male' => (int)($row['male_med'] ?? 0),
                    'female' => (int)($row['female_med'] ?? 0),
                    'total' => (int)($row['total_med'] ?? 0)
                ],
                [
                    'subject_area' => 'Arts and Humanities / Social Sciences',
                    'male' => (int)($row['male_arts'] ?? 0),
                    'female' => (int)($row['female_arts'] ?? 0),
                    'total' => (int)($row['total_arts'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Subject Area', 'Male', 'Female', 'Total']
            ];
            
        case '5.5.4':
            // Proportion of Female Graduates by Broad Subject Areas
            $sql = "SELECT 
                        AVG(fem_stem) AS fem_stem, 
                        AVG(fem_meds) AS fem_meds, 
                        AVG(fem_arts) AS fem_arts
                    FROM tb_female_grad 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'subject_area' => 'STEM',
                    'female_percentage' => round((float)($row['fem_stem'] ?? 0), 2)
                ],
                [
                    'subject_area' => 'Medicine',
                    'female_percentage' => round((float)($row['fem_meds'] ?? 0), 2)
                ],
                [
                    'subject_area' => 'Arts and Humanities / Social Sciences',
                    'female_percentage' => round((float)($row['fem_arts'] ?? 0), 2)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Subject Area', '% Female Graduates']
            ];
            
        case '5.6.1':
            // Policy of Non-Discrimination Against Women - PPA details only
            $sql = "SELECT
                        title,
                        short_description,
                        total_cost,
                        fund_source
                    FROM tb_policy_non_dis_women_ppa
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.6.2':
            // Non-Discrimination Policies for Transgender - PPA details only
            $sql = "SELECT
                        ppa_title,
                        ppa_description,
                        total_cost,
                        fund_source
                    FROM tb_transgender_ppas
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['ppa_title'],
                    'description' => $row['ppa_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.6.3':
            // Maternity and Paternity Policies - PPA details only
            $sql = "SELECT
                        ppa_title,
                        ppa_description,
                        total_cost,
                        fund_source
                    FROM tb_maternity_paternity_ppas
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['ppa_title'],
                    'description' => $row['ppa_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.6.4':
            // Leave Privileges of Employees
            $sql = "SELECT 
                        SUM(total_paternity_leave) AS total_paternity_leave, 
                        SUM(total_amount_paternity_leave) AS total_amount_paternity_leave, 
                        SUM(total_maternity_leave) AS total_maternity_leave,
                        SUM(total_amount_maternity_leave) AS total_amount_maternity_leave, 
                        SUM(total_solo_parent_leave) AS total_solo_parent_leave, 
                        SUM(total_amount_solo_parent_leave) AS total_amount_solo_parent_leave,
                        SUM(total_ten_day_leave_vawc) AS total_ten_day_leave_vawc, 
                        SUM(total_amount_ten_day_leave_vawc) AS total_amount_ten_day_leave_vawc, 
                        SUM(total_special_leave) AS total_special_leave, 
                        SUM(total_amount_special_leave) AS total_amount_special_leave
                    FROM tb_leave_statistics 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'type_of_leave' => 'Paternity Leave',
                    'number_availed' => (int)($row['total_paternity_leave'] ?? 0),
                    'equivalent_amount' => (int)($row['total_amount_paternity_leave'] ?? 0)
                ],
                [
                    'type_of_leave' => 'Maternity Leave',
                    'number_availed' => (int)($row['total_maternity_leave'] ?? 0),
                    'equivalent_amount' => (int)($row['total_amount_maternity_leave'] ?? 0)
                ],
                [
                    'type_of_leave' => 'Solo Parent Leave',
                    'number_availed' => (int)($row['total_solo_parent_leave'] ?? 0),
                    'equivalent_amount' => (int)($row['total_amount_solo_parent_leave'] ?? 0)
                ],
                [
                    'type_of_leave' => '10-Day VAWC (Violence Against Women and Children) Leave',
                    'number_availed' => (int)($row['total_ten_day_leave_vawc'] ?? 0),
                    'equivalent_amount' => (int)($row['total_amount_ten_day_leave_vawc'] ?? 0)
                ],
                [
                    'type_of_leave' => 'Special Leave Benefits for Women',
                    'number_availed' => (int)($row['total_special_leave'] ?? 0),
                    'equivalent_amount' => (int)($row['total_amount_special_leave'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Type of Leave', 'Number Availed', 'Equivalent Amount']
            ];
            
        case '5.6.5.1':
            // Solo Parent
            $sql = "SELECT 
                        SUM(solo_parent_emp) AS solo_parent_emp,
                        SUM(solo_parent_emp_male) AS solo_parent_emp_male,
                        SUM(solo_parent_emp_female) AS solo_parent_emp_female,
                        SUM(solo_emp_id) AS solo_emp_id,
                        SUM(solo_emp_id_male) AS solo_emp_id_male,
                        SUM(solo_emp_id_female) AS solo_emp_id_female,
                        SUM(solo_parent_stud) AS solo_parent_stud,
                        SUM(solo_parent_stud_male) AS solo_parent_stud_male,
                        SUM(solo_parent_stud_female) AS solo_parent_stud_female,
                        SUM(solo_stud_id) AS solo_stud_id,
                        SUM(solo_stud_id_male) AS solo_stud_id_male,
                        SUM(solo_stud_id_female) AS solo_stud_id_female
                    FROM tb_solo_parent 
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Solo parent employees',
                    'male' => (int)($row['solo_parent_emp_male'] ?? 0),
                    'female' => (int)($row['solo_parent_emp_female'] ?? 0),
                    'total' => (int)($row['solo_parent_emp'] ?? 0)
                ],
                [
                    'category' => 'Solo parent employees with solo parent ID',
                    'male' => (int)($row['solo_emp_id_male'] ?? 0),
                    'female' => (int)($row['solo_emp_id_female'] ?? 0),
                    'total' => (int)($row['solo_emp_id'] ?? 0)
                ],
                [
                    'category' => 'Solo parent students',
                    'male' => (int)($row['solo_parent_stud_male'] ?? 0),
                    'female' => (int)($row['solo_parent_stud_female'] ?? 0),
                    'total' => (int)($row['solo_parent_stud'] ?? 0)
                ],
                [
                    'category' => 'Solo parent students with solo parent ID',
                    'male' => (int)($row['solo_stud_id_male'] ?? 0),
                    'female' => (int)($row['solo_stud_id_female'] ?? 0),
                    'total' => (int)($row['solo_stud_id'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Male', 'Female', 'Total']
            ];
            
        case '5.6.5.2':
            // Children of Solo Parents
            $sql = "SELECT 
                        SUM(child_solo_emp) AS child_solo_emp,
                        SUM(child_solo_stud) AS child_solo_stud
                    FROM tb_solo_parent 
                    WHERE $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Employees who are children of solo parents',
                    'total' => (int)($row['child_solo_emp'] ?? 0)
                ],
                [
                    'category' => 'Students who are children of solo parents',
                    'total' => (int)($row['child_solo_stud'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Total']
            ];
            
        case '5.6.6.1':
            // Childcare Facilities for Students
            $sql = "SELECT 
                        SUM(total_studs_childcare_facility) AS total_studs_childcare_facility
                    FROM tb_childcare_facility_studs 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Total number of students using childcare facilities',
                    'value' => (int)($row['total_studs_childcare_facility'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Value']
            ];
            
        case '5.6.6.2':
            // Childcare Compensation (Students)
            $sql = "SELECT 
                        CASE 
                            WHEN (SUM(CASE WHEN compensated = 'Paid' THEN 1 ELSE 0 END) = 0 
                                  AND SUM(CASE WHEN compensated = 'Free' THEN 1 ELSE 0 END) = 0) THEN 'N/A'
                            WHEN SUM(CASE WHEN compensated = 'Paid' THEN 1 ELSE 0 END) 
                                 >= SUM(CASE WHEN compensated = 'Free' THEN 1 ELSE 0 END) THEN 'Paid'
                            ELSE 'Free'
                        END AS compensated
                    FROM tb_childcare_facility_studs 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Compensation',
                    'value' => $row['compensated'] ?? 'N/A'
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Value']
            ];
            
        case '5.6.6.3':
            // Childcare Income from Paid Usage (Students)
            $sql = "SELECT 
                        SUM(total_amount_income) AS total_amount_income
                    FROM tb_childcare_facility_studs 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Total amount of income from paid usage',
                    'value' => (int)($row['total_amount_income'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Value']
            ];
            
        case '5.6.7.1':
            // Childcare Facilities for Staff and Faculty
            $sql = "SELECT 
                        SUM(total_staff_faculty_childcare_facility) AS total_staff_faculty_childcare_facility
                    FROM tb_childcare_facility_staff_faculty 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Total number of staff and faculty using childcare facilities',
                    'value' => (int)($row['total_staff_faculty_childcare_facility'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Value']
            ];
            
        case '5.6.7.2':
            // Childcare Compensation (Staff and Faculty)
            $sql = "SELECT 
                        CASE 
                            WHEN (SUM(CASE WHEN compensated = 'Paid' THEN 1 ELSE 0 END) = 0 
                                  AND SUM(CASE WHEN compensated = 'Free' THEN 1 ELSE 0 END) = 0) THEN 'N/A'
                            WHEN SUM(CASE WHEN compensated = 'Paid' THEN 1 ELSE 0 END) 
                                 >= SUM(CASE WHEN compensated = 'Free' THEN 1 ELSE 0 END) THEN 'Paid'
                            ELSE 'Free'
                        END AS emp_compensated
                    FROM tb_childcare_facility_staff_faculty 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Compensation',
                    'value' => $row['emp_compensated'] ?? 'N/A'
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Value']
            ];
            
        case '5.6.7.3':
            // Childcare Income from Paid Usage (Staff and Faculty)
            $sql = "SELECT 
                        SUM(total_amount_income) AS emp_total_amount_income
                    FROM tb_childcare_facility_staff_faculty 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'category' => 'Total amount of income from paid usage',
                    'value' => (int)($row['emp_total_amount_income'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Category', 'Value']
            ];
            
        case '5.6.8.1':
            // For Female Students and List of PPAs for Female Students - PPA details only
            $sql = "SELECT
                        title_ppa,
                        short_description,
                        total_cost,
                        fund_source
                    FROM tb_women_mentor_schemes_ppa
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title_ppa'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.6.8.2':
            // Female Students Participation Percentage
            $sql = "SELECT 
                        AVG(percent_number_female_participate) AS percent_number_female_participate
                    FROM tb_women_mentor_schemes 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'description' => 'Percentage of total female students',
                    'percentage' => round((float)($row['percent_number_female_participate'] ?? 0), 2)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage (%)']
            ];
            
        case '5.6.8.3':
            // For Female Employees and List of PPAs for Female Employees - PPA details only
            $sql = "SELECT
                        title_ppa,
                        short_description,
                        total_cost,
                        fund_source
                    FROM tb_women_mentor_schemes_emp_ppa
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title_ppa'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.6.8.4':
            // Female Employees Participation Percentage
            $sql = "SELECT 
                        AVG(percent_number_female_participate) AS percent_number_emp_female_participate
                    FROM tb_women_mentor_schemes_emp 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'description' => 'Percentage of total female employees',
                    'percentage' => round((float)($row['percent_number_emp_female_participate'] ?? 0), 2)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage (%)']
            ];
            
        case '5.6.9':
            // Policies Protecting Those Reporting Discrimination - PPA details only
            $sql = "SELECT
                        title_ppa,
                        short_description,
                        total_cost,
                        fund_source
                    FROM tb_ppas_policies_report_discrimination
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title_ppa'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.6.10.1':
            // Reports Against Discrimination
            $sql = "SELECT 
                        SUM(total_filed_reports) AS total_filed_reports, 
                        SUM(total_resolved_discrimination) AS total_resolved_discrimination
                    FROM tb_reports_discrimination 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'description' => 'Total number of filed reports against discrimination',
                    'value' => (int)($row['total_filed_reports'] ?? 0)
                ],
                [
                    'description' => 'Total number of resolved discrimination cases',
                    'value' => (int)($row['total_resolved_discrimination'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Value']
            ];
            
        case '5.6.10.2':
            // Discrimination Cases Resolution Percentage
            $sql = "SELECT 
                        AVG(percent_discrimination_resolved) AS percent_discrimination_resolved,
                        SUM(total_filed_reports) AS total_filed_reports, 
                        SUM(total_resolved_discrimination) AS total_resolved_discrimination
                    FROM tb_reports_discrimination 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            // Calculate percentage if not provided or zero
            $percent = (float)($row['percent_discrimination_resolved'] ?? 0);
            if ($percent == 0 && ($row['total_filed_reports'] ?? 0) > 0) {
                $percent = round((($row['total_resolved_discrimination'] ?? 0) / ($row['total_filed_reports'] ?? 1)) * 100, 2);
            }
            
            $data = [
                [
                    'description' => '% of filed discrimination cases resolved',
                    'percentage' => $percent
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage (%)']
            ];
            
        case '5.7.1':
            // GAD Focal Point System
            $sql = "SELECT 
                        level_function_fat AS level_function_fat
                    FROM tb_gad_fps 
                    WHERE sdg_ID = 5 AND $campusWhere";
            
            if ($year) {
                $sql .= " AND created_year = ?";
            }
            
            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();
            
            $data = [
                [
                    'description' => 'Level of Functionality based on the FAT',
                    'value' => (int)($row['level_function_fat'] ?? 0)
                ]
            ];
            
            return [
                'data' => $data,
                'headers' => ['Description', 'Value']
            ];
            
        case '5.7.2':
            // Committee on Decorum and Investigation (CODI) - PPA details only
            $sql = "SELECT
                        title,
                        short_description,
                        total_cost,
                        fund_source
                    FROM tb_ppa_details
                    WHERE subindicator_no = '5.7.2' AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Total Cost', 'Fund Source']
            ];
            
        case '5.7.3.1':
            // Reports Against Sexual Harassment
            $sql = "SELECT
                        SUM(total_files_sa_cases) AS total_files_sa_cases,
                        SUM(total_resolved_sa_cases) AS total_resolved_sa_cases
                    FROM tb_reports_sexual_harassment
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                [
                    'indicator' => 'Total number of filed sexual harassment cases',
                    'value' => (int)($row['total_files_sa_cases'] ?? 0)
                ],
                [
                    'indicator' => 'Total number of resolved sexual harassment cases',
                    'value' => (int)($row['total_resolved_sa_cases'] ?? 0)
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Indicator', 'Value']
            ];
            
        case '5.7.3.2':
            // Sexual Harassment Cases Resolution Percentage
            $sql = "SELECT
                        SUM(total_files_sa_cases) AS total_files_sa_cases,
                        SUM(total_resolved_sa_cases) AS total_resolved_sa_cases,
                        AVG(percent_sa_cases_filed_resolved) AS percent_sa_cases_filed_resolved
                    FROM tb_reports_sexual_harassment
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $total_files = (int)($row['total_files_sa_cases'] ?? 0);
            $total_resolved = (int)($row['total_resolved_sa_cases'] ?? 0);
            $percent_resolved = (float)($row['percent_sa_cases_filed_resolved'] ?? 0);
            
            // Calculate percentage if not available or zero
            if (($percent_resolved == 0 || $percent_resolved === null) && $total_files > 0) {
                $percent_resolved = round(($total_resolved / $total_files) * 100, 2);
            }

            $data = [
                [
                    'description' => 'Percentage of resolved cases',
                    'percentage' => number_format($percent_resolved, 2)
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage (%)']
            ];
            
        case '5.7.4':
            // VAW Desk and Officer
            $sql = "SELECT
                        GROUP_CONCAT(DISTINCT NULLIF(vawc_officer, '') SEPARATOR ', ') AS vawc_officer
                    FROM tb_vawc_desk_officer
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $vawc_officer = $row['vawc_officer'] ?? '';

            $data = [
                [
                    'description' => 'VAW Desk Officer',
                    'details' => $vawc_officer
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Details']
            ];
            
        case '5.7.5.1':
            // Reports on VAWC Cases
            $sql = "SELECT
                        SUM(total_files_vawc_cases) AS total_files_vawc_cases,
                        SUM(total_resolved_vawc_cases) AS total_resolved_vawc_cases
                    FROM tb_reports_vawc_cases
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                [
                    'description' => 'Total number of filed VAWC cases',
                    'total' => (int)($row['total_files_vawc_cases'] ?? 0)
                ],
                [
                    'description' => 'Total number of resolved VAWC cases',
                    'total' => (int)($row['total_resolved_vawc_cases'] ?? 0)
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Total']
            ];
            
        case '5.7.5.2':
            // VAWC Cases Resolution Percentage
            $sql = "SELECT
                        SUM(total_files_vawc_cases) AS total_files_vawc_cases,
                        SUM(total_resolved_vawc_cases) AS total_resolved_vawc_cases,
                        AVG(percent_vawc_filed_resolve) AS percent_vawc_filed_resolve
                    FROM tb_reports_vawc_cases
                    WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $total_files = (int)($row['total_files_vawc_cases'] ?? 0);
            $total_resolved = (int)($row['total_resolved_vawc_cases'] ?? 0);
            $percent_resolved = (float)($row['percent_vawc_filed_resolve'] ?? 0);
            
            // Calculate percentage if not available or zero
            if (($percent_resolved == 0 || $percent_resolved === null) && $total_files > 0) {
                $percent_resolved = round(($total_resolved / $total_files) * 100, 2);
            }

            $data = [
                [
                    'description' => 'Percentage of VAWC cases filed in the campus resolved',
                    'percentage' => number_format($percent_resolved, 2)
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage (%)']
            ];
            
        case '5.7.6.1.1':
            // Student Population Who Experienced Abuse
            $sql = "SELECT
                        SUM(abuse_fam_stud) AS abuse_fam_stud,
                        SUM(abuse_fam_stud_male) AS abuse_fam_stud_male,
                        SUM(abuse_fam_stud_female) AS abuse_fam_stud_female,
                        SUM(abuse_former_stud) AS abuse_former_stud,
                        SUM(abuse_former_stud_male) AS abuse_former_stud_male,
                        SUM(abuse_former_stud_female) AS abuse_former_stud_female,
                        SUM(abuse_other_stud) AS abuse_other_stud,
                        SUM(abuse_other_stud_male) AS abuse_other_stud_male,
                        SUM(abuse_other_stud_female) AS abuse_other_stud_female,
                        SUM(report_stud) AS report_stud,
                        SUM(report_stud_male) AS report_stud_male,
                        SUM(report_stud_female) AS report_stud_female,
                        SUM(confide_stud) AS confide_stud,
                        SUM(confide_stud_male) AS confide_stud_male,
                        SUM(confide_stud_female) AS confide_stud_female
                    FROM tb_stat_abuse_student
                    WHERE $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                [
                    'type' => 'Experienced abuse from family members',
                    'male' => (int)($row['abuse_fam_stud_male'] ?? 0),
                    'female' => (int)($row['abuse_fam_stud_female'] ?? 0),
                    'total' => (int)($row['abuse_fam_stud'] ?? 0)
                ],
                [
                    'type' => 'Experienced abuse from former or current partner',
                    'male' => (int)($row['abuse_former_stud_male'] ?? 0),
                    'female' => (int)($row['abuse_former_stud_female'] ?? 0),
                    'total' => (int)($row['abuse_former_stud'] ?? 0)
                ],
                [
                    'type' => 'Experienced abuse from other people',
                    'male' => (int)($row['abuse_other_stud_male'] ?? 0),
                    'female' => (int)($row['abuse_other_stud_female'] ?? 0),
                    'total' => (int)($row['abuse_other_stud'] ?? 0)
                ],
                [
                    'type' => 'Reported the abuse to the authorities',
                    'male' => (int)($row['report_stud_male'] ?? 0),
                    'female' => (int)($row['report_stud_female'] ?? 0),
                    'total' => (int)($row['report_stud'] ?? 0)
                ],
                [
                    'type' => 'Confided the abuse to a trusted person',
                    'male' => (int)($row['confide_stud_male'] ?? 0),
                    'female' => (int)($row['confide_stud_female'] ?? 0),
                    'total' => (int)($row['confide_stud'] ?? 0)
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Type of Abuse', 'Male', 'Female', 'Total']
            ];
            
        case '5.7.6.1.2':
            // Percentage of Student Population Who Experienced Abuse
            $sql = "SELECT
                        AVG(percent_fam_stud) AS percent_fam_stud,
                        AVG(percent_former_stud) AS percent_former_stud,
                        AVG(percent_other_stud) AS percent_other_stud
                    FROM tb_stat_abuse_student
                    WHERE $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                [
                    'type' => 'From family members',
                    'percentage' => number_format((float)($row['percent_fam_stud'] ?? 0), 2)
                ],
                [
                    'type' => 'From former or current partners',
                    'percentage' => number_format((float)($row['percent_former_stud'] ?? 0), 2)
                ],
                [
                    'type' => 'From other people',
                    'percentage' => number_format((float)($row['percent_other_stud'] ?? 0), 2)
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Type of Abuse', 'Percentage (%)']
            ];
            
        case '5.7.6.2.1':
            // Employee Population Who Experienced Abuse
            $sql = "SELECT
                        SUM(abuse_fam_emp) AS abuse_fam_emp,
                        SUM(abuse_fam_emp_male) AS abuse_fam_emp_male,
                        SUM(abuse_fam_emp_female) AS abuse_fam_emp_female,
                        SUM(abuse_former_emp) AS abuse_former_emp,
                        SUM(abuse_former_emp_male) AS abuse_former_emp_male,
                        SUM(abuse_former_emp_female) AS abuse_former_emp_female,
                        SUM(abuse_other_emp) AS abuse_other_emp,
                        SUM(abuse_other_emp_male) AS abuse_other_emp_male,
                        SUM(abuse_other_emp_female) AS abuse_other_emp_female,
                        SUM(report_emp) AS report_emp,
                        SUM(report_emp_male) AS report_emp_male,
                        SUM(report_emp_female) AS report_emp_female,
                        SUM(confide_emp) AS confide_emp,
                        SUM(confide_emp_male) AS confide_emp_male,
                        SUM(confide_emp_female) AS confide_emp_female
                    FROM tb_stat_abuse_employee
                    WHERE $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                [
                    'type' => 'Experienced abuse from family members',
                    'male' => (int)($row['abuse_fam_emp_male'] ?? 0),
                    'female' => (int)($row['abuse_fam_emp_female'] ?? 0),
                    'total' => (int)($row['abuse_fam_emp'] ?? 0)
                ],
                [
                    'type' => 'Experienced abuse from former or current partner',
                    'male' => (int)($row['abuse_former_emp_male'] ?? 0),
                    'female' => (int)($row['abuse_former_emp_female'] ?? 0),
                    'total' => (int)($row['abuse_former_emp'] ?? 0)
                ],
                [
                    'type' => 'Experienced abuse from other people',
                    'male' => (int)($row['abuse_other_emp_male'] ?? 0),
                    'female' => (int)($row['abuse_other_emp_female'] ?? 0),
                    'total' => (int)($row['abuse_other_emp'] ?? 0)
                ],
                [
                    'type' => 'Reported the abuse to the authorities',
                    'male' => (int)($row['report_emp_male'] ?? 0),
                    'female' => (int)($row['report_emp_female'] ?? 0),
                    'total' => (int)($row['report_emp'] ?? 0)
                ],
                [
                    'type' => 'Confided the abuse to a trusted person',
                    'male' => (int)($row['confide_emp_male'] ?? 0),
                    'female' => (int)($row['confide_emp_female'] ?? 0),
                    'total' => (int)($row['confide_emp'] ?? 0)
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Type of Abuse', 'Male', 'Female', 'Total']
            ];
            
        case '5.7.6.2.2':
            // Percentage of Employee Population Who Experienced Abuse
            $sql = "SELECT
                        AVG(percent_fam_emp) AS percent_fam_emp,
                        AVG(percent_former_emp) AS percent_former_emp,
                        AVG(percent_other_emp) AS percent_other_emp
                    FROM tb_stat_abuse_employee
                    WHERE $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                [
                    'type' => 'From family members',
                    'percentage' => number_format((float)($row['percent_fam_emp'] ?? 0), 2)
                ],
                [
                    'type' => 'From former or current partners',
                    'percentage' => number_format((float)($row['percent_former_emp'] ?? 0), 2)
                ],
                [
                    'type' => 'From other people',
                    'percentage' => number_format((float)($row['percent_other_emp'] ?? 0), 2)
                ]
            ];

            return [
                'data' => $data,
                'headers' => ['Type of Abuse', 'Percentage (%)']
            ];
            
        case '5.8.1.1':
            // GAD Plan and Budget
            $sql = "SELECT 
                        SUM(total_gaa) AS total_gaa, 
                        AVG(percent_gaa) AS percent_gaa,
                        SUM(total_gad) AS total_gad, 
                        AVG(percent_gad) AS percent_gad
                    FROM tb_gad_plan WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $total_gaa = (float)($row['total_gaa'] ?? 0);
            $percent_gaa = (float)($row['percent_gaa'] ?? 0);
            $total_gad = (float)($row['total_gad'] ?? 0);
            $percent_gad = (float)($row['percent_gad'] ?? 0);

            if (($percent_gad == 0 || $percent_gad === null) && $total_gaa > 0) {
                $percent_gad = round(($total_gad / $total_gaa) * 100, 2);
            }

            $data = [
                ['description' => 'Total campus GAA', 'value' => $total_gaa],
                ['description' => '5% of total GAA', 'value' => $percent_gaa],
                ['description' => 'Total GAD fund allotted in the GPB', 'value' => $total_gad],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Value']
            ];

        case '5.8.1.2':
            // Percentage of GAD Fund Allotted
            $sql = "SELECT 
                        SUM(total_gaa) AS total_gaa, 
                        SUM(total_gad) AS total_gad, 
                        AVG(percent_gad) AS percent_gad
                    FROM tb_gad_plan WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $total_gaa = (float)($row['total_gaa'] ?? 0);
            $total_gad = (float)($row['total_gad'] ?? 0);
            $percent_gad = (float)($row['percent_gad'] ?? 0);
            if (($percent_gad == 0 || $percent_gad === null) && $total_gaa > 0) {
                $percent_gad = round(($total_gad / $total_gaa) * 100, 2);
            }

            $data = [
                ['description' => 'Percentage of GAD fund allotted in the GPB for gender mainstreaming', 'percentage' => number_format($percent_gad, 2)],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage (%)']
            ];

        case '5.8.2.1':
            // GAD Accomplishment Report
            $sql = "SELECT 
                        SUM(total_gad_utilized) AS total_gad_utilized,
                        AVG(percentage_gaa_utilized) AS percentage_gaa_utilized
                    FROM tb_gad_accomplishment WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                ['description' => 'Total GAD fund utilized', 'value' => (float)($row['total_gad_utilized'] ?? 0)],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Value']
            ];

        case '5.8.2.2':
            // Percentage of GAA Utilized for Gender Mainstreaming
            $sql = "SELECT 
                        AVG(percentage_gaa_utilized) AS percentage_gaa_utilized
                    FROM tb_gad_accomplishment WHERE sdg_ID = 5 AND $campusWhere";

            if ($year) {
                $sql .= " AND created_year = ?";
            }

            $stmt = $conn->prepare($sql);
            if ($year) {
                $stmt->bind_param("i", $year);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $percent_utilized = (float)($row['percentage_gaa_utilized'] ?? 0);

            $data = [
                ['description' => 'Percentage of total campus GAA utilized for gender mainstreaming of the campus', 'percentage' => number_format($percent_utilized, 2)],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage (%)']
            ];

        case '5.9.1':
            // Capacity Development Sessions - export PPA details only
            $sql = "SELECT title_ppa, short_description, total_cost, fund_source FROM tb_ppa_capacity_dev_session";
            if ($year) { $sql .= " WHERE created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title_ppa'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title of the PPA', 'Short Description', 'Total Cost', 'Fund Source']
            ];

        case '5.9.2':
            // GAD Observances - export PPA details only
            $sql = "SELECT title, short_description, total_cost, fund_source FROM tb_ppa_details WHERE subindicator_no = '5.9.2' AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $row['title'],
                    'description' => $row['short_description'],
                    'cost' => $row['total_cost'],
                    'fund' => $row['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title of the PPA', 'Short Description of the PPA', 'Total Cost', 'Fund Source']
            ];

        case '5.9.3.1':
            // GAD IEC Materials - totals
            $sql = "SELECT 
                        SUM(total_materials_prod) AS total_materials_prod,
                        SUM(total_materials_rev) AS total_materials_rev
                    FROM tb_gad_iec_materials WHERE sdg_ID = 5 AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                ['description' => 'Total number of GAD IEC materials produced and disseminated', 'value' => (int)($row['total_materials_prod'] ?? 0)],
                ['description' => 'Total number of other IEC materials reviewed for gender-fair language/images', 'value' => (int)($row['total_materials_rev'] ?? 0)],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Value']
            ];

        case '5.9.3.2':
            // GAD IEC Materials Cost
            $sql = "SELECT 
                        SUM(total_cost) AS total_cost
                    FROM tb_gad_iec_materials WHERE sdg_ID = 5 AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                ['description' => 'Total cost', 'amount' => number_format((float)($row['total_cost'] ?? 0), 2, '.', '')],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Amount']
            ];

        case '5.9.4.1':
            // Library Resources
            $sql = "SELECT 
                        SUM(total_purchase_gad_printed_books) AS total_purchase_gad_printed_books,
                        SUM(total_purchase_gad_resources) AS total_purchase_gad_resources
                    FROM tb_libray_resources WHERE sdg_ID = 5 AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                ['description' => 'Total number of purchased GAD-related printed books (per title)', 'value' => (int)($row['total_purchase_gad_printed_books'] ?? 0)],
                ['description' => 'Total number of purchased GAD-related e-source books (per title)', 'value' => (int)($row['total_purchase_gad_resources'] ?? 0)],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Value']
            ];

        case '5.9.4.2':
            // Library Resources Utilization
            $sql = "SELECT 
                        SUM(total_amount) AS total_amount
                    FROM tb_libray_resources WHERE sdg_ID = 5 AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                ['description' => 'Total amount utilized', 'amount' => number_format((float)($row['total_amount'] ?? 0), 2, '.', '')],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Amount']
            ];

        case '5.9.4.3':
            // GAD-related Resources Percentage
            $sql = "SELECT 
                        SUM(total_purchase_gad_printed_books) AS total_purchase_gad_printed_books,
                        SUM(total_purchase_gad_resources) AS total_purchase_gad_resources,
                        AVG(percent_gad_related_library) AS percent_gad_related_library
                    FROM tb_libray_resources WHERE sdg_ID = 5 AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $printed = (float)($row['total_purchase_gad_printed_books'] ?? 0);
            $eres = (float)($row['total_purchase_gad_resources'] ?? 0);
            $percent = (float)($row['percent_gad_related_library'] ?? 0);
            if (($percent == 0 || $percent === null) && ($printed + $eres) > 0) {
                $percent = round(($eres / ($printed + $eres)) * 100, 2);
            }

            $data = [
                ['description' => 'Percentage of GAD-related resources in the library', 'percentage' => number_format($percent, 2)]
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Percentage (%)']
            ];

        case '5.10.1':
            // Courses Integrated with Gender Perspective
            $sql = "SELECT 
                        SUM(total_courses) AS total_courses
                    FROM tb_courses_gender_perspective WHERE sdg_ID = 5 AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc() ?: [];
            $stmt->close();

            $data = [
                ['description' => 'Total number of courses integrated with gender perspective', 'value' => (int)($row['total_courses'] ?? 0)],
            ];

            return [
                'data' => $data,
                'headers' => ['Description', 'Value']
            ];

        case '5.11.1':
            // Extension PPAs Integrated with Gender Perspective - export PPA details only
            $sql = "SELECT title, short_description, number_of_beneficiaries_male, number_of_beneficiaries_female, total_cost, fund_source 
                    FROM tb_ppa_details WHERE subindicator_no = '5.11.1' AND $campusWhere";
            if ($year) { $sql .= " AND created_year = ?"; }
            $stmt = $conn->prepare($sql);
            if ($year) { $stmt->bind_param("i", $year); }
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($r = $result->fetch_assoc()) {
                $data[] = [
                    'title' => $r['title'],
                    'description' => $r['short_description'],
                    'male_beneficiaries' => $r['number_of_beneficiaries_male'],
                    'female_beneficiaries' => $r['number_of_beneficiaries_female'],
                    'cost' => $r['total_cost'],
                    'fund' => $r['fund_source']
                ];
            }
            $stmt->close();

            return [
                'data' => $data,
                'headers' => ['Title', 'Short Description', 'Male Beneficiaries', 'Female Beneficiaries', 'Total Cost', 'Fund Source']
            ];
            
        default:
            return [
                'data' => [],
                'headers' => ['No Data Available']
            ];
    }
}

// Get data
$result = getSubIndicatorData($sub_indicator, $year, $campus, $conn);
$data = $result['data'];
$headers = $result['headers'];

// Generate filename with custom naming
$campusName = $campus === 'all' ? 'All_Campuses' : $campus;

// Custom filename generation based on sub-indicator
if ($sub_indicator === '5.1.1') {
    $filename = 'sdg5_5.1.1_Research on Gender Equality_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.2.1.1') {
    $filename = 'sdg5_5.2.1_Proportion of First-Generation Female Students_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.2.1.2') {
    $filename = 'sdg5_5.2.1_Students Starting a Degree and First-Generation Students_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.1.1') {
    $filename = 'sdg5_5.3.1_Tracking Access Measures for Students_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.1.2') {
    $filename = 'sdg5_5.3.1_Percentage Breakdown_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.1.3') {
    $filename = 'sdg5_5.3.1_Number of Enrollees by Program_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.2') {
    $filename = 'sdg5_5.3.2_Job Applicants and Hired from Applicants - Percentages_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.3') {
    $filename = 'sdg5_5.3.3_Policy for Women Applications and Entry_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.4.1') {
    $filename = 'sdg5_5.3.4_Scholarship Statistics_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.4.2') {
    $filename = 'sdg5_5.3.4_Other Provisions for Women and Details of the Internal PPA_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.5.1') {
    $filename = 'sdg5_5.3.5_Top 5 Male-Dominated Courses_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.5.2') {
    $filename = 'sdg5_5.3.5_Top 5 Female-Dominated Courses_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.5.3') {
    $filename = 'sdg5_5.3.5_Courses with Least Male Representation_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.5.4') {
    $filename = 'sdg5_5.3.5_Courses with Least Female Representation_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.3.5.5') {
    $filename = 'sdg5_5.3.5_Women\'s Application Details and List of PPAs_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.4.1.1') {
    $filename = 'sdg5_5.4.1_Proportion of Senior Female Academics_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.4.1.2') {
    $filename = 'sdg5_5.4.1_Percentage Breakdown_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.5.1.1') {
    $filename = 'sdg5_5.5.1_Proportion of Women Receiving Degrees_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.5.1.2') {
    $filename = 'sdg5_5.5.1_Percentage Breakdown_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.5.2.1') {
    $filename = 'sdg5_5.5.2_Proportion of Applicants for Graduation to Total Number of Graduates_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.5.2.2') {
    $filename = 'sdg5_5.5.2_Percentage Breakdown_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.5.3') {
    $filename = 'sdg5_5.5.3_Number of Graduates by Broad Subject Areas_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.5.4') {
    $filename = 'sdg5_5.5.4_Proportion of Female Graduates by Broad Subject Areas_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.1') {
    $filename = 'sdg5_5.6.1_Policy of Non-Discrimination Against Women_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.2') {
    $filename = 'sdg5_5.6.2_Non-Discrimination Policies for Transgender_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.3') {
    $filename = 'sdg5_5.6.3_Maternity and Paternity Policies_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.4') {
    $filename = 'sdg5_5.6.4_Leave Privileges of Employees_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.5.1') {
    $filename = 'sdg5_5.6.5_Solo Parent_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.5.2') {
    $filename = 'sdg5_5.6.5_Children of Solo Parents_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.6.1') {
    $filename = 'sdg5_5.6.6_Childcare Facilities for Students_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.6.2') {
    $filename = 'sdg5_5.6.6_Childcare Compensation (Students)_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.6.3') {
    $filename = 'sdg5_5.6.6_Childcare Income from Paid Usage (Students)_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.7.1') {
    $filename = 'sdg5_5.6.7_Childcare Facilities for Staff and Faculty_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.7.2') {
    $filename = 'sdg5_5.6.7_Childcare Compensation_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.7.3') {
    $filename = 'sdg5_5.6.7_Childcare Income from Paid Usage_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.8.1') {
    $filename = 'sdg5_5.6.8_For Female Students and List of PPAs for Female Students_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.8.2') {
    $filename = 'sdg5_5.6.8_Female Students Participation Percentage_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.8.3') {
    $filename = 'sdg5_5.6.8_For Female Employees and List of PPAs for Female Employees_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.8.4') {
    $filename = 'sdg5_5.6.8_Female Employees Participation Percentage_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.9') {
    $filename = 'sdg5_5.6.9_Policies Protecting Those Reporting Discrimination_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.10.1') {
    $filename = 'sdg5_5.6.10_Reports Against Discrimination_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.6.10.2') {
    $filename = 'sdg5_5.6.10_Discrimination Cases Resolution Percentage_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.1') {
    $filename = 'sdg5_5.7.1_GAD Focal Point System_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.2') {
    $filename = 'sdg5_5.7.2_Committee on Decorum and Investigation (CODI)_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.3.1') {
    $filename = 'sdg5_5.7.3_Reports Against Sexual Harassment_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.3.2') {
    $filename = 'sdg5_5.7.3_Sexual Harassment Cases Resolution Percentage_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.4') {
    $filename = 'sdg5_5.7.4_VAW Desk and Officer_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.5.1') {
    $filename = 'sdg5_5.7.5_Reports on VAWC Cases_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.5.2') {
    $filename = 'sdg5_5.7.5_VAWC Cases Resolution Percentage_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.6.1.1') {
    $filename = 'sdg5_5.7.6_5.7.6.1_Student Population Who Experienced Abuse_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.6.1.2') {
    $filename = 'sdg5_5.7.6_5.7.6.1_Percentage of Student Population Who Experienced Abuse_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.6.2.1') {
    $filename = 'sdg5_5.7.6_5.7.6.2_Employee Population Who Experienced Abuse_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.7.6.2.2') {
    $filename = 'sdg5_5.7.6_5.7.6.2_Percentage of Employee Population Who Experienced Abuse_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.8.1.1') {
    $filename = 'sdg5_5.8.1_GAD Plan and Budget_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.8.1.2') {
    $filename = 'sdg5_5.8.1_Percentage of GAD Fund Allotted_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.8.2.1') {
    $filename = 'sdg5_5.8.2_GAD Accomplishment Report_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.8.2.2') {
    $filename = 'sdg5_5.8.2_Percentage of GAA Utilized_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.9.1') {
    $filename = 'sdg5_5.9.1_Capacity Development Sessions_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.9.2') {
    $filename = 'sdg5_5.9.2_GAD Observances_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.9.3.1') {
    $filename = 'sdg5_5.9.3_GAD IEC Materials_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.9.3.2') {
    $filename = 'sdg5_5.9.3_GAD IEC Materials Cost_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.9.4.1') {
    $filename = 'sdg5_5.9.4_Library Resources_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.9.4.2') {
    $filename = 'sdg5_5.9.4_Library Resources Utilization_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.9.4.3') {
    $filename = 'sdg5_5.9.4_GAD-related Resources Percentage_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.10.1') {
    $filename = 'sdg5_5.10.1_Courses Integrated with Gender Perspective_' . $year . '_' . $campusName;
} elseif ($sub_indicator === '5.11.1') {
    $filename = 'sdg5_5.11.1_Extension PPAs Integrated with Gender Perspective_' . $year . '_' . $campusName;
} else {
    $filename = 'SDG5_' . $sub_indicator . '_' . $year . '_' . $campusName;
}

// Override campus name in filename for CSD → ALL CAMPUSES
if ($campus === 'CSD') {
    $filename = preg_replace('/_' . preg_quote($campusName, '/') . '$/', '_ALL CAMPUSES', $filename);
}

if ($format === 'csv') {
    // Set CSV headers
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    // Create CSV output
    $output = fopen('php://output', 'w');
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        fputcsv($output, array_values($row));
    }
    
    fclose($output);
    
} else {
    // Set Excel headers
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    
    // Create HTML table for Excel
    echo '<table border="1">';
    
    // Write headers
    echo '<tr>';
    foreach ($headers as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>';
    
    // Write data
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $value) {
            echo '<td>' . htmlspecialchars($value) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
}
?>
