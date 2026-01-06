<?php
/**
 * Helper function to get campuses to check based on campus group
 * 
 * @param string $campus The campus name or group
 * @return array Array of individual campus names to check
 */
function getCampusesToCheck($campus) {
    if ($campus === 'ALANGILAN_CAMPUSES') {
        return ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
    } elseif ($campus === 'PABLO_BORBON_CAMPUSES') {
        return ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
    } elseif ($campus === 'CSD') {
        // For CSD, check all campuses
        return ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN', 'PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN', 'LIPA', 'JPLPC-MALVAR', 'ARASOF-NASUGBU'];
    } else {
        return [$campus]; // Single campus
    }
}

/**
 * Helper function to check if an indicator is locked for a specific campus and year
 * 
 * @param string $indicator The indicator code (e.g., '1.2.1', '2.3.1')
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked or not found
 */
function isIndicatorLocked($indicator, $campus, $year, $conn) {
    $sql = "SELECT is_locked FROM indicator_locks WHERE indicator = ? AND campus = ? AND year = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $indicator, $campus, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (bool)$row['is_locked'];
    }
    
    return false; // Default to unlocked if no record found
}

/**
 * Check if SDG1 report data should be locked when filtered by year
 * 
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG1ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        // 1) Honor an explicit meta-lock row for the whole report if present
        $sql = "SELECT is_locked FROM indicator_locks WHERE indicator = 'SDG1_REPORT' AND campus = ? AND year = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $row = $result->fetch_assoc()) {
            if ((bool)$row['is_locked']) {
                return true;
            }
        }

        // 2) Fallback: consider the report locked if any SDG1 (1.x.x) indicator is locked
        $sql2 = "SELECT COUNT(*) AS locked_count FROM indicator_locks 
                 WHERE indicator LIKE '1.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->bind_param('ss', $check_campus, $year);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        if ($result2 && $row2 = $result2->fetch_assoc()) {
            if ($row2['locked_count'] > 0) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Check if SDG2 report data should be locked when filtered by year
 * 
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG2ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        // Check if any SDG2 indicators that are managed in lockdata.php are locked for this campus and year
        // Only check for the specific indicators that are actually defined in lockdata.php
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks 
                WHERE indicator IN ('2.3.1', '2.3.3') AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    
    return false;
}

/**
 * Check if SDG3 report data should be locked when filtered by year
 * 
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG3ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        // Check if any SDG3 indicators are locked for this campus and year
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks 
                WHERE indicator LIKE '3.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    
    return false;
}

/**
 * Check if SDG4 report data should be locked when filtered by year
 * 
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG4ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        // Check if any SDG4 indicators are locked for this campus and year
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks 
                WHERE indicator LIKE '4.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    
    return false;
}

/**
 * Check if SDG5 report data should be locked when filtered by year
 * 
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG5ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        // Check if any SDG5 indicators are locked for this campus and year
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks 
                WHERE indicator LIKE '5.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    
    return false;
}

/**
 * Get lock status for multiple indicators
 * 
 * @param array $indicators Array of indicator codes
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return array Associative array with indicator codes as keys and lock status as values
 */
function getLockStatusForIndicators($indicators, $campus, $year, $conn) {
    $placeholders = str_repeat('?,', count($indicators) - 1) . '?';
    $sql = "SELECT indicator, is_locked FROM indicator_locks WHERE indicator IN ($placeholders) AND campus = ? AND year = ?";
    
    $params = array_merge($indicators, [$campus, $year]);
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $lock_status = [];
    while ($row = $result->fetch_assoc()) {
        $lock_status[$row['indicator']] = (bool)$row['is_locked'];
    }
    
    return $lock_status;
}

/**
 * Generate HTML attributes for disabled inputs when indicator is locked
 * 
 * @param bool $is_locked Whether the indicator is locked
 * @return string HTML attributes string
 */
function getLockedInputAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed;"';
    }
    return '';
}

/**
 * Generate HTML attributes for year selectors (allows filtering even when locked)
 * 
 * @param bool $is_locked Whether the indicator is locked
 * @return string HTML attributes string
 */
function getYearSelectorAttributes($is_locked) {
    // Year selectors should always be functional for filtering
    return '';
}

/**
 * Generate HTML attributes for SDG1 report inputs when filtered by year
 * 
 * @param bool $is_locked Whether the SDG1 report is locked
 * @return string HTML attributes string
 */
function getSDG1ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Generate HTML attributes for SDG2 report inputs when filtered by year
 * 
 * @param bool $is_locked Whether the SDG2 report is locked
 * @return string HTML attributes string
 */
function getSDG2ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Generate HTML attributes for SDG3 report inputs when filtered by year
 * 
 * @param bool $is_locked Whether the SDG3 report is locked
 * @return string HTML attributes string
 */
function getSDG3ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Generate HTML attributes for SDG4 report inputs when filtered by year
 * 
 * @param bool $is_locked Whether the SDG4 report is locked
 * @return string HTML attributes string
 */
function getSDG4ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Generate HTML attributes for SDG5 report inputs when filtered by year
 * 
 * @param bool $is_locked Whether the SDG5 report is locked
 * @return string HTML attributes string
 */
function getSDG5ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Check if SDG6 report data should be locked when filtered by year
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG6ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '6.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Generate HTML attributes for SDG6 report inputs when filtered by year
 * @param bool $is_locked Whether the SDG6 report is locked
 * @return string HTML attributes string
 */
function getSDG6ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Check if SDG7 report data should be locked when filtered by year
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG7ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '7.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Generate HTML attributes for SDG7 report inputs when filtered by year
 * @param bool $is_locked Whether the SDG7 report is locked
 * @return string HTML attributes string
 */
function getSDG7ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Check if SDG12 report data should be locked when filtered by year
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG12ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '12.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Generate HTML attributes for SDG12 report inputs when filtered by year
 * @param bool $is_locked Whether the SDG12 report is locked
 * @return string HTML attributes string
 */
function getSDG12ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Check if SDG14 report data should be locked when filtered by year
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG14ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '14.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Generate HTML attributes for SDG14 report inputs when filtered by year
 * @param bool $is_locked Whether the SDG14 report is locked
 * @return string HTML attributes string
 */
function getSDG14ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Check if SDG17 report data should be locked when filtered by year
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG17ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '17.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Generate HTML attributes for SDG17 report inputs when filtered by year
 * @param bool $is_locked Whether the SDG17 report is locked
 * @return string HTML attributes string
 */
function getSDG17ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

/**
 * Generate CSS for locked inputs
 * 
 * @return string CSS styles
 */
function getLockedInputCSS() {
    return '
    
    <style>
        input[disabled], select[disabled], textarea[disabled] {
            background-color: #f8f9fa !important;
            cursor: not-allowed !important;
            opacity: 0.6;
        }
        
        .locked-indicator {
            position: relative;
        }
        
        .locked-indicator::before {
            content: "🔒 LOCKED";
            position: absolute;
            top: -10px;
            right: 10px;
            background: #dc3545;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .locked-message {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        
        .sdg1-report-locked::before {
            content: "🔒 SDG1 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #E5233D;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg2-report-locked::before {
            content: "🔒 SDG2 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #FFA000;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg3-report-locked::before {
            content: "🔒 SDG3 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #4CAF50;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg4-report-locked::before {
            content: "🔒 SDG4 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #F44336;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg5-report-locked::before {
            content: "🔒 SDG5 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #FF3A21;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg6-report-locked::before {
            content: "🔒 SDG6 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #03A9F4;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg7-report-locked::before {
            content: "🔒 SDG7 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #FFEB3B;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg12-report-locked::before {
            content: "🔒 SDG12 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #BF8B2E;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg14-report-locked::before {
            content: "🔒 SDG14 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #0A97D9;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg17-report-locked::before {
            content: "🔒 SDG17 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #19486A;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg8-report-locked::before {
            content: "🔒 SDG8 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #D81B60;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg9-report-locked::before {
            content: "🔒 SDG9 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #FF9800; /* SDG 9 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg10-report-locked::before {
            content: "🔒 SDG10 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #DD1367; /* SDG 10 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg11-report-locked::before {
            content: "🔒 SDG11 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #FD9800; /* SDG 11 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg12-report-locked::before {
            content: "🔒 SDG12 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #BF8B2E; /* SDG 12 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg13-report-locked::before {
            content: "🔒 SDG13 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #3F7E44; /* SDG 13 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg14-report-locked::before {
            content: "🔒 SDG14 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #0A97D9; /* SDG 14 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg15-report-locked::before {
            content: "🔒 SDG15 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #56C02B; /* SDG 15 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg16-report-locked::before {
            content: "🔒 SDG16 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #00689D; /* SDG 16 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
        
        .sdg17-report-locked::before {
            content: "🔒 SDG17 REPORT LOCKED";
            position: absolute;
            top: 5px;
            right: 10px;
            background: #19486A; /* SDG 17 color */
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 10;
        }
    </style>';
    
}

/**
 * Check if SDG8 report data should be locked when filtered by year
 * 
 * @param string $campus The campus name
 * @param string $year The year
 * @param object $conn Database connection object
 * @return bool True if locked, false if unlocked
 */
function isSDG8ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '8.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Get HTML attributes for locked inputs in SDG8 report
 * 
 * @param bool $is_locked Whether the report is locked
 * @return string HTML attributes string
 */
function getSDG8ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

function isSDG9ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '9.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

function getSDG9ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

function isSDG10ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '10.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

function getSDG10ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

function isSDG11ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '11.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

function getSDG11ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

function isSDG13ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '13.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

function getSDG13ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

function isSDG15ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '15.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

function getSDG15ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

function isSDG16ReportLocked($campus, $year, $conn) {
    // Get campuses to check (handles campus groups)
    $campuses_to_check = getCampusesToCheck($campus);

    // Check if ANY of the campuses in the group have locks
    foreach ($campuses_to_check as $check_campus) {
        $sql = "SELECT COUNT(*) as locked_count FROM indicator_locks
                WHERE indicator LIKE '16.%' AND campus = ? AND year = ? AND is_locked = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $check_campus, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_count'] > 0) {
                return true;
            }
        }
    }
    return false;
}

function getSDG16ReportLockedAttributes($is_locked) {
    if ($is_locked) {
        return 'disabled readonly style="background-color: #f8f9fa; cursor: not-allowed; opacity: 0.6;"';
    }
    return '';
}

?> 