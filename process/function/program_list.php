<?php
function generateProgramDropdown($id = 'program', $required = true, $selected_value = '') {
    $programs = [
        "College of Accountancy, Business and Economics",
        "College of Accountancy, Business, Economics and International Hospitality Management",
        "College of Arts and Sciences",
        "College of Agriculture and Forestry",
        "College of Architecture, Fine Arts and Design", 
        "College of Criminal Justice Education",
        "College of Engineering", 
        "College of Engineering Technology", 
        "College Health Sciences",
        "College of Informatics and Computing Sciences",
        "College of Industrial Technology",
        "College of Law",
        "College of Medicine",
        "College of Teacher Education"
       
    ];

    $requiredAttr = $required ? 'required' : '';
    
    // Add style attributes for better dropdown appearance
    echo '<select id="' . $id . '" class="program-select" name="' . $id . '" ' . $requiredAttr . ' style="width: 100%; min-width: 300px; max-width: 800px; margin-bottom: 10px;">';
    echo '<option selected hidden value="">Select a College</option>';
    
    foreach ($programs as $program) {
        $selected = ($program === $selected_value) ? 'selected' : '';
        echo '<option value="' . htmlspecialchars($program) . '" ' . $selected . '>' . htmlspecialchars($program) . '</option>';
    }
    
    echo '</select>';
}