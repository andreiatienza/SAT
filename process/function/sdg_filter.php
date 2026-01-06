<?php
// Get filter parameters
$sdg_filter = isset($_GET['sdg_filter']) ? $_GET['sdg_filter'] : '';
$search_term = isset($_GET['search_term']) ? $_GET['search_term'] : '';

// Define all SDGs for the filter dropdown
$sdgs = [
    '1' => 'No Poverty',
    '2' => 'Zero Hunger',
    '3' => 'Good Health and Well-being',
    '4' => 'Quality Education',
    '5' => 'Gender Equality',
    '7' => 'Affordable and Clean Energy',
    '8' => 'Decent Work and Economic Growth',
    '9' => 'Industry, Innovation and Infrastructure',
    '10' => 'Reduced Inequalities',
    '11' => 'Sustainable Cities and Communities',
    '13' => 'Climate Action',
    '15' => 'Life on Land',
    '16' => 'Peace, Justice and Strong Institutions'
];

// Define your cards data (this would typically come from a database)
$cards = [
    [
        'sdg_id' => '1',
        'sdg_title' => 'No Poverty',
        'indicator_code' => '1.2.1',
        'indicator_text' => 'Tuition assistance',
        'link' => '../../../components/forms/sdgs/indicators/SDG1/1.2/1.2.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-01.jpg'
    ],
    [
        'sdg_id' => '1',
        'sdg_title' => 'No Poverty',
        'indicator_code' => '1.3.1',
        'indicator_text' => 'Admission target of low-income students',
        'link' => '../../../components/forms/sdgs/indicators/SDG1/1.3/admin_1.3.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-01.jpg'
    ],
    [
        'sdg_id' => '1',
        'sdg_title' => 'No Poverty',
        'indicator_code' => '1.3.3',
        'indicator_text' => 'Low-income student support (provided and directed by the institution)',
        'link' => '../../../components/forms/sdgs/indicators/SDG1/1.3/admin_1.3.3.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-01.jpg'
    ],
    [
        'sdg_id' => '1',
        'sdg_title' => 'No Poverty',
        'indicator_code' => '1.3.4',
        'indicator_text' => 'Student Employment',
        'link' => '../../../components/forms/sdgs/indicators/SDG1/1.3/1.3.4.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-01.jpg'
    ],
    [
        'sdg_id' => '1',
        'sdg_title' => 'No Poverty',
        'indicator_code' => '1.3.5',
        'indicator_text' => 'Student support from low-income countries',
        'link' => '../../../components/forms/sdgs/indicators/SDG1/1.3/1.3.5.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-01.jpg'
    ],
    [
        'sdg_id' => '2',
        'sdg_title' => 'Zero Hunger',
        'indicator_code' => '2.3.1',
        'indicator_text' => 'Proportion of students who experience hunger',
        'link' => '../../../components/forms/sdgs/indicators/SDG2/2.3/2.3.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-02.jpg'
    ],
    [
        'sdg_id' => '2',
        'sdg_title' => 'Zero Hunger',
        'indicator_code' => '2.3.3',
        'indicator_text' => 'Proportion of employees who experience hunger',
        'link' => '../../../components/forms/sdgs/indicators/SDG2/2.3/2.3.3.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-02.jpg'
    ],
    [
        'sdg_id' => '3',
        'sdg_title' => 'Good Health and Well-being',
        'indicator_code' => '3.2.4',
        'indicator_text' => 'Sexual and reproductive health care services for students',
        'link' => '../../../components/forms/sdgs/indicators/SDG3/3.2/admin_3.2.4.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-03.jpg'
    ],
    [
        'sdg_id' => '3',
        'sdg_title' => 'Good Health and Well-being',
        'indicator_code' => '3.2.5',
        'indicator_text' => 'Sexual and reproductive health care services for employees',
        'link' => '../../../components/forms/sdgs/indicators/SDG3/3.2/admin_3.2.5.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-03.jpg'
    ],
    [
        'sdg_id' => '3',
        'sdg_title' => 'Good Health and Well-being',
        'indicator_code' => '3.2.6',
        'indicator_text' => 'Mental health support for students and employees',
        'link' => '../../../components/forms/sdgs/indicators/SDG3/3.2/admin_3.2.6.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-03.jpg'
    ],
    [
        'sdg_id' => '4',
        'sdg_title' => 'Quality Education',
        'indicator_code' => '4.3.5',
        'indicator_text' => 'Lifelong learning access policy',
        'link' => '../../../components/forms/sdgs/indicators/SDG4/4.3/admin_4.3.5.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-04.jpg'
    ],
    [
        'sdg_id' => '4',
        'sdg_title' => 'Quality Education',
        'indicator_code' => '4.4.1',
        'indicator_text' => 'Proportion of graduates with relevant qualifications in each respective field',
        'link' => '../../../components/forms/sdgs/indicators/SDG4/4.4/4.4.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-04.jpg'
    ],
    [
        'sdg_id' => '5',
        'sdg_title' => 'Gender Equality',
        'indicator_code' => '5.2.1',
        'indicator_text' => 'Proportion of First-Generation Female Students',
        'link' => '../../../components/forms/sdgs/indicators/SDG5/5.2/5.2.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-05.jpg'
    ],
    [
        'sdg_id' => '5',
        'sdg_title' => 'Gender Equality',
        'indicator_code' => '5.3.4',
        'indicator_text' => 'Women\'s access schemes (Internal/External)',
        'link' => '../../../components/forms/sdgs/indicators/SDG5/5.3/admin_5.3.4.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-05.jpg'
    ],
    [
        'sdg_id' => '5',
        'sdg_title' => 'Gender Equality',
        'indicator_code' => '5.3.5',
        'indicator_text' => 'Women\'s application in underrepresented subjects',
        'link' => '../../../components/forms/sdgs/indicators/SDG5/5.3/admin_5.3.5.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-05.jpg'
    ],
    [
        'sdg_id' => '5',
        'sdg_title' => 'Gender Equality',
        'indicator_code' => '5.6.5',
        'indicator_text' => 'Solo parent',
        'link' => '../../../components/forms/sdgs/indicators/SDG5/5.6/admin_5.6.5.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-05.jpg'
    ],
    [
        'sdg_id' => '5',
        'sdg_title' => 'Gender Equality',
        'indicator_code' => '5.7.6.1',
        'indicator_text' => 'Statistics on abuse on Students',
        'link' => '../../../components/forms/sdgs/indicators/SDG5/5.7/5.7.6.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-05.jpg'
    ],
    [
        'sdg_id' => '5',
        'sdg_title' => 'Gender Equality',
        'indicator_code' => '5.7.6.2',
        'indicator_text' => 'Statistics on abuse on Employees',
        'link' => '../../../components/forms/sdgs/indicators/SDG5/5.7/5.7.6.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-05.jpg'
    ],
    [
        'sdg_id' => '7',
        'sdg_title' => 'Affordable and Clean Energy',
        'indicator_code' => '7.5.1',
        'indicator_text' => 'Number of students with access to electricity',
        'link' => '../../../components/forms/sdgs/indicators/SDG7/7.5/7.5.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-07.jpg'
    ],
    [
        'sdg_id' => '7',
        'sdg_title' => 'Affordable and Clean Energy',
        'indicator_code' => '7.5.2',
        'indicator_text' => 'Number of employees with access to electricity',
        'link' => '../../../components/forms/sdgs/indicators/SDG7/7.5/7.5.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-07.jpg'
    ],
    [
        'sdg_id' => '8',
        'sdg_title' => 'Decent Work and Economic Growth',
        'indicator_code' => '8.2.2',
        'indicator_text' => 'Employee benefits',
        'link' => '../../../components/forms/sdgs/indicators/SDG8/8.2/8.2.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-08.jpg'
    ],
    [
        'sdg_id' => '8',
        'sdg_title' => 'Decent Work and Economic Growth',
        'indicator_code' => '8.2.3',
        'indicator_text' => 'Employment practice union',
        'link' => '../../../components/forms/sdgs/indicators/SDG8/8.2/admin_8.2.3.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-08.jpg'
    ],
    [
        'sdg_id' => '8',
        'sdg_title' => 'Decent Work and Economic Growth',
        'indicator_code' => '8.3.1',
        'indicator_text' => 'Employee population',
        'link' => '../../../components/forms/sdgs/indicators/SDG8/8.3/admin_8.3.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-08.jpg'
    ],
    [
        'sdg_id' => '8',
        'sdg_title' => 'Decent Work and Economic Growth',
        'indicator_code' => '8.4.1',
        'indicator_text' => 'Proportion of OJT students',
        'link' => '../../../components/forms/sdgs/indicators/SDG8/8.4/8.4.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-08.jpg'
    ],
    [
        'sdg_id' => '9',
        'sdg_title' => 'Industry, Innovation and Infrastructure',
        'indicator_code' => '9.4.1',
        'indicator_text' => 'Proportion of students with access to the Internet',
        'link' => '../../../components/forms/sdgs/indicators/SDG9/9.4/9.4.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-09.jpg'
    ],
    [
        'sdg_id' => '9',
        'sdg_title' => 'Industry, Innovation and Infrastructure',
        'indicator_code' => '9.4.2',
        'indicator_text' => 'Proportion of employees with access to the Internet',
        'link' => '../../../components/forms/sdgs/indicators/SDG9/9.4/9.4.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-09.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.3.1',
        'indicator_text' => 'Proportion of students with disabilities',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.3/10.3.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.3.2',
        'indicator_text' => 'Proportion of employees with disabilities',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.3/10.3.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.4.1',
        'indicator_text' => 'Proportion of students who belong to IPs',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.4/10.4.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.4.2',
        'indicator_text' => 'Proportion of employees who belong to IPs',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.4/10.4.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.5.1',
        'indicator_text' => 'Proportion of students who are member of LGBTQIA+ group',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.5/10.5.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.5.2',
        'indicator_text' => 'Proportion of employees who are member of LGBTQIA+ group',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.5/10.5.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.6.1',
        'indicator_text' => 'Proportion of students based on religion',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.6/10.6.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.6.2',
        'indicator_text' => 'Proportion of employees students based on religion',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.6/10.6.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.7.1',
        'indicator_text' => 'Proportion of refugee students',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.7/10.7.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '10',
        'sdg_title' => 'Reduced Inequalities',
        'indicator_code' => '10.7.2',
        'indicator_text' => 'Proportion of refugee employees',
        'link' => '../../../components/forms/sdgs/indicators/SDG10/10.7/10.7.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-10.jpg'
    ],
    [
        'sdg_id' => '11',
        'sdg_title' => 'Sustainable Cities and Communities',
        'indicator_code' => '11.5.1.1',
        'indicator_text' => 'Student commuting practices',
        'link' => '../../../components/forms/sdgs/indicators/SDG11/11.5/11.5.1.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-11.jpg'
    ],
    [
        'sdg_id' => '11',
        'sdg_title' => 'Sustainable Cities and Communities',
        'indicator_code' => '11.5.1.2',
        'indicator_text' => 'Employee commuting practices',
        'link' => '../../../components/forms/sdgs/indicators/SDG11/11.5/11.5.1.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-11.jpg'
    ],
    [
        'sdg_id' => '11',
        'sdg_title' => 'Sustainable Cities and Communities',
        'indicator_code' => '11.5.1.3',
        'indicator_text' => 'Campus population commuting practices',
        'link' => '../../../components/forms/sdgs/indicators/SDG11/11.5/11.5.1.3.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-11.jpg'
    ],
    [
        'sdg_id' => '11',
        'sdg_title' => 'Sustainable Cities and Communities',
        'indicator_code' => '11.5.5',
        'indicator_text' => 'Affordable housing for employees',
        'link' => '../../../components/forms/sdgs/indicators/SDG11/11.5/admin_11.5.5.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-11.jpg'
    ],
    [
        'sdg_id' => '11',
        'sdg_title' => 'Sustainable Cities and Communities',
        'indicator_code' => '11.5.6',
        'indicator_text' => 'Affordable housing for students',
        'link' => '../../../components/forms/sdgs/indicators/SDG11/11.5/admin_11.5.6.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-11.jpg'
    ],
    [
        'sdg_id' => '13',
        'sdg_title' => 'Climate Action',
        'indicator_code' => '13.4.3',
        'indicator_text' => 'Proportion of students living in disaster prone area',
        'link' => '../../../components/forms/sdgs/indicators/SDG13/13.4/13.4.3.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-13.jpg'
    ],
    [
        'sdg_id' => '13',
        'sdg_title' => 'Climate Action',
        'indicator_code' => '13.4.4',
        'indicator_text' => 'Proportion of employees living in disaster prone area',
        'link' => '../../../components/forms/sdgs/indicators/SDG13/13.4/13.4.4.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-13.jpg'
    ],
    [
        'sdg_id' => '15',
        'sdg_title' => 'Life on Land',
        'indicator_code' => '15.2.1.1',
        'indicator_text' => 'Measures that promote sustainable land practices on Students',
        'link' => '../../../components/forms/sdgs/indicators/SDG15/15.2/15.2.1.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-15.jpg'
    ],
    [
        'sdg_id' => '15',
        'sdg_title' => 'Life on Land',
        'indicator_code' => '15.2.1.2',
        'indicator_text' => 'Measures that promote sustainable land practices on Employees',
        'link' => '../../../components/forms/sdgs/indicators/SDG15/15.2/15.2.1.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-15.jpg'
    ],
    [
        'sdg_id' => '16',
        'sdg_title' => 'Peace, Justice and Strong Institutions',
        'indicator_code' => '16.2.2',
        'indicator_text' => 'Students\' organizations',
        'link' => '../../../components/forms/sdgs/indicators/SDG16/16.2/admin_16.2.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-16.jpg'
    ],
    [
        'sdg_id' => '16',
        'sdg_title' => 'Peace, Justice and Strong Institutions',
        'indicator_code' => '16.4.1',
        'indicator_text' => 'Number of students that are in need of legal assistance',
        'link' => '../../../components/forms/sdgs/indicators/SDG16/16.4/16.4.1.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-16.jpg'
    ],
    [
        'sdg_id' => '16',
        'sdg_title' => 'Peace, Justice and Strong Institutions',
        'indicator_code' => '16.4.2',
        'indicator_text' => 'Number of employees that are in need of legal assistance',
        'link' => '../../../components/forms/sdgs/indicators/SDG16/16.4/16.4.2.php',
        'image' => '../../../assets/images/sdg-icons/E_SDG_inverted_CMYK-16.jpg'
    ],
];

// Apply filters
$filtered_cards = [];
foreach ($cards as $card) {
    // Apply SDG filter
    if (!empty($sdg_filter) && $card['sdg_id'] != $sdg_filter) {
        continue;
    }
    
    // Apply search term filter
    if (!empty($search_term) && 
        stripos($card['indicator_code'], $search_term) === false && 
        stripos($card['indicator_text'], $search_term) === false) {
        continue;
    }
    
    $filtered_cards[] = $card;
}