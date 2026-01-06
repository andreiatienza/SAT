<?php
/**
 * Helper functions for determining user types based on campus
 */

/**
 * Get the main campuses (SDO campuses) and their sub-campuses
 * @return array
 */
function getMainCampuses() {
    return [
        'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
        'PABLO BORBON' => ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'],
        'LIPA' => ['LIPA'],
        'JPLPC-MALVAR' => ['JPLPC-MALVAR'],
        'ARASOF-NASUGBU' => ['ARASOF-NASUGBU'],
    ];
}

/**
 * Determine user type and office name based on campus
 * @param string $campus The campus value
 * @return array Array with 'user_type' and 'office_name' keys
 */
function determineUserType($campus) {
    $main_campuses = getMainCampuses();
    
    if ($campus === 'CSD') {
        return [
            'user_type' => 'CSD',
            'office_name' => null
        ];
    } elseif (array_key_exists($campus, $main_campuses)) {
        // If campus is a main campus (SDO), set user type to SDO
        return [
            'user_type' => 'SDO',
            'office_name' => $campus
        ];
    } else {
        // Check if campus is a sub-campus under any SDO
        foreach ($main_campuses as $main_campus => $sub_campuses) {
            if (in_array($campus, $sub_campuses)) {
                return [
                    'user_type' => 'SDO',
                    'office_name' => $campus // Use the actual campus as office name
                ];
            }
        }
        
        // If not found in any SDO group, it's an Office
        return [
            'user_type' => 'Office',
            'office_name' => $campus
        ];
    }
}

/**
 * Get all campuses under a specific SDO
 * @param string $sdo_campus The SDO campus
 * @return array Array of campuses under the SDO
 */
function getSdoCampuses($sdo_campus) {
    $main_campuses = getMainCampuses();
    return $main_campuses[$sdo_campus] ?? [$sdo_campus];
}
?>
