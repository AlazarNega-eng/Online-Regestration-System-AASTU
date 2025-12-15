<?php
// helpers.php

if (!function_exists('getValue')) { // Prevent redeclaration errors
    /**
     * Safely get a value from an array (like form data) and sanitize for HTML output.
     *
     * @param string $field The key to look for in the array.
     * @param array|null $data The array containing the data (e.g., $_POST, $db_row).
     * @param mixed $default The default value to return if the key is not found or data is not an array.
     * @return string The sanitized value or the sanitized default value.
     */
    function getValue(string $field, ?array $data, $default = ''): string
    {
        // Return default immediately if data isn't a valid array
        if (!is_array($data)) {
            return htmlspecialchars((string)$default); // Ensure default is string for htmlspecialchars
        }
        // Check if the key exists and the value is not null
        $value = $data[$field] ?? $default; // Use null coalescing operator

        // Ensure the value is treated as a string before sanitizing
        return htmlspecialchars((string)$value);
    }
}

if (!function_exists('get_setting')) {
    /**
     * Fetches a setting from the settings table.
     *
     * @param string $key The key of the setting to fetch.
     * @param mixed $default The default value to return if the setting is not found.
     * @param mysqli|null $db_conn An optional existing database connection. If null, uses global $conn.
     * @return mixed The setting value or the default value.
     */
    function get_setting(string $key, $default = null, ?mysqli $db_conn = null)
    {
        global $conn; // Use global $conn by default
        $value = $default;
        $local_conn_created = false;

        // Determine which connection to use
        $current_conn = $db_conn; // Prioritize passed connection
        if (!$current_conn || !($current_conn instanceof mysqli) || $current_conn->connect_errno) {
            // If no valid passed connection, try global $conn
            if (isset($conn) && $conn instanceof mysqli && !$conn->connect_errno) {
                $current_conn = $conn;
            } else {
                // If global $conn is also invalid, attempt to create a new one
                $current_conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
                if ($current_conn) {
                    mysqli_set_charset($current_conn, "utf8mb4");
                    $local_conn_created = true;
                } else {
                    error_log("get_setting: Failed to connect to database to fetch key: " . $key);
                    return $default; // Cannot proceed without a connection
                }
            }
        }


        if ($current_conn) {
            // Your column for the setting's key is 'setting_key'
            // Your column for the setting's value is 'setting_value'
            $stmt = $current_conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
            if ($stmt) {
                $stmt->bind_param("s", $key);
                if ($stmt->execute()) {
                    $result = $stmt->get_result();
                    if ($row = $result->fetch_assoc()) {
                        $value = $row['setting_value'];
                    }
                } else {
                    error_log("get_setting: Execute failed for key '{$key}': " . $stmt->error);
                }
                $stmt->close();
            } else {
                error_log("get_setting: Prepare failed for key '{$key}': " . $current_conn->error);
            }

            // Close connection only if it was created locally within this function
            if ($local_conn_created && $current_conn instanceof mysqli) {
                $current_conn->close();
            }
        }
        return $value;
    }
}


if (!function_exists('update_setting')) {
    /**
     * Updates a setting in the settings table.
     * If the setting does not exist, it can optionally create it.
     *
     * @param string $settingKey The key of the setting (e.g., 'registration_open').
     * @param mixed $settingValue The new value for the setting.
     * @param mysqli $db The database connection object. Must be a valid, open connection.
     * @param bool $createIfNotExist If true, creates the setting if it doesn't exist. Defaults to true.
     * @return bool True on success, false on failure.
     */
    function update_setting(string $settingKey, $settingValue, mysqli $db, bool $createIfNotExist = true): bool
    {
        // Ensure the provided DB connection is valid
        if (!$db || !($db instanceof mysqli) || $db->connect_errno) {
            error_log("update_setting: Invalid database connection provided for key '{$settingKey}'.");
            return false;
        }

        // First, try to update an existing setting
        // Your column for the setting's key is 'setting_key'
        // Your column for the setting's value is 'setting_value'
        $stmt_update = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        if (!$stmt_update) {
            error_log("update_setting: Update prepare error for key '{$settingKey}': " . $db->error);
            return false;
        }
        // Assuming settingValue is string. If it can be other types, adjust bind_param accordingly.
        $stmt_update->bind_param("ss", $settingValue, $settingKey);

        if (!$stmt_update->execute()) {
            error_log("update_setting: Update execute error for key '{$settingKey}': " . $stmt_update->error);
            $stmt_update->close();
            return false;
        }

        $affected_rows = $stmt_update->affected_rows;
        $stmt_update->close();

        if ($affected_rows > 0) {
            return true; // Update was successful
        }

        // If no rows were affected by UPDATE, check if the key exists.
        $check_stmt = $db->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = ?");
        if (!$check_stmt) {
            error_log("update_setting: Check existence prepare error for key '{$settingKey}': " . $db->error);
            return false;
        }
        $check_stmt->bind_param("s", $settingKey);
        if (!$check_stmt->execute()) {
            error_log("update_setting: Check existence execute error for key '{$settingKey}': " . $check_stmt->error);
            $check_stmt->close();
            return false;
        }
        $check_stmt->bind_result($count);
        $check_stmt->fetch();
        $check_stmt->close();

        if ($count > 0) {
            // Setting exists, but value was the same (or update failed for a non-error reason)
            return true; // Consider this a success as the desired state is achieved or was already present
        }

        // If setting_key does not exist ($count == 0) and we are allowed to create it:
        if ($createIfNotExist) {
            // Corrected column name for INSERT: setting_key
            $stmt_insert = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
            if (!$stmt_insert) {
                error_log("update_setting: Insert prepare error for key '{$settingKey}': " . $db->error);
                return false;
            }
            // Note: The 'description' and 'updated_at' columns from your table image
            // 'description' is VARCHAR(255) NULL -> can be omitted or set.
            // 'updated_at' is TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() -> will be handled by DB.
            $stmt_insert->bind_param("ss", $settingKey, $settingValue);
            if ($stmt_insert->execute()) {
                $stmt_insert->close();
                return true; // Insert was successful
            } else {
                error_log("update_setting: Insert execute error for key '{$settingKey}': " . $stmt_insert->error);
                $stmt_insert->close();
                return false;
            }
        }

        // If we reach here, the setting did not exist and createIfNotExist was false.
        error_log("update_setting: Setting '{$settingKey}' not found and createIfNotExist is false.");
        return false;
    }
}


if (!function_exists('generate_academic_year_options')) {
    /**
     * Helper function to generate year options (e.g., for a dropdown).
     *
     * @param int $startYearOffset The year offset from current year to start (e.g., -1 for previous year).
     * @param int $numYearsForward The number of years to generate forward.
     * @return array An array of academic year strings (e.g., "2023/2024").
     */
    function generate_academic_year_options(int $startYearOffset = -1, int $numYearsForward = 5): array
    {
        $options = [];
        $currentActualYear = (int)date('Y');
        $startYear = $currentActualYear + $startYearOffset;

        for ($i = 0; $i < $numYearsForward; $i++) {
            $year1 = $startYear + $i;
            $year2 = $year1 + 1;
            $options[] = $year1 . '/' . $year2;
        }
        return $options;
    }
}

if (!function_exists('generate_semester_options')) {
    /**
     * Helper function to generate semester options for registration.
     *
     * @return array An array of semester strings (e.g., "Year I, Semester I").
     */
    function generate_semester_options(): array
    {
        $semesters = [];
        $romanYears = ['I', 'II', 'III', 'IV', 'V']; // Extend if you have more years
        $romanSemesters = ['I', 'II'];

        foreach ($romanYears as $year) {
            foreach ($romanSemesters as $sem) {
                $semesters[] = "Year " . $year . ", Semester " . $sem;
            }
        }
        return $semesters;
    }
}
function arabicToRoman($number)
{
    $map = [
        '1' => 'I',
        '2' => 'II',
        '3' => 'III',
        '4' => 'IV',
        '5' => 'V',
        '6' => 'VI',
        '7' => 'VII',
        '8' => 'VIII',
        '9' => 'IX',
        '10' => 'X'
    ];
    return isset($map[$number]) ? $map[$number] : $number;
}

// Normalize year/semester to both formats
function normalizeYearSemester($str)
{
    // Match "Year 5" or "Semester 2"
    if (preg_match('/(Year|Semester)\s+(\d+)/i', $str, $m)) {
        $roman = arabicToRoman($m[2]);
        return $m[1] . ' ' . $roman;
    }
    // Already Roman or unknown format
    return $str;
}

if (!function_exists('normalize_academic_year')) {
    function normalize_academic_year($year) {
        if (preg_match('/^(\d{4})[\/\-]?(\d{4})$/', $year, $matches)) {
            return $matches[1] . '/' . $matches[2];
        }
        if (preg_match('/^(\d{4})$/', $year)) {
            return $year;
        }
        return $year;
    }
}
// Normalize semester input to a standard format
// This function converts various formats of semester input to a standard format like "Year I, Semester I".
// It handles Arabic numerals, Roman numerals, and different phrasing variations.
if (!function_exists('normalize_semester')) {
    function normalize_semester($semester) {
        // Convert Arabic numerals to English
        $semester = str_replace(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
                              ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
                              $semester);

        // Convert Roman numerals to English
        $semester = str_replace(['I', 'II', 'III', 'IV', 'V'],
                              ['1', '2', '3', '4', '5'],
                              $semester);

        // Convert to standard format
        if (preg_match('/Year\s*(\d+)/i', $semester, $year_matches) &&
            preg_match('/Semester\s*(\d+)/i', $semester, $sem_matches)) {
            return 'Year ' . $year_matches[1] . ', Semester ' . $sem_matches[1];
        }

        return $semester;
    }
}

/**
 * Log an action to the audit log
 * 
 * @param string $action_type The type of action (login, create, update, delete, approve, reject)
 * @param string $action A brief description of the action
 * @param string $details Additional details about the action
 * @param int|null $user_id The ID of the user performing the action (null for system actions)
 * @return bool True if the log was created successfully, false otherwise
 */
function logAction($action_type, $action, $details = '', $user_id = null) {
    global $conn;
    
    // If user_id is not provided, try to get it from the session
    if ($user_id === null && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    
    // Get IP address
    $ip_address = $_SERVER['REMOTE_ADDR'];
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    
    // Prepare and execute the query
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action_type, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("issss", $user_id, $action_type, $action, $details, $ip_address);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    return false;
}

/**
 * Clean up old audit logs
 * 
 * @param int $days_to_keep Number of days to keep logs (default: 90 days)
 * @return bool True if cleanup was successful, false otherwise
 */
function cleanupAuditLogs($days_to_keep = 90) {
    global $conn;
    
    $stmt = $conn->prepare("DELETE FROM audit_logs WHERE timestamp < DATE_SUB(NOW(), INTERVAL ? DAY)");
    if ($stmt) {
        $stmt->bind_param("i", $days_to_keep);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    return false;
}

/**
 * Get audit log statistics
 * 
 * @return array Statistics about audit logs
 */
function getAuditLogStats() {
    global $conn;
    
    $stats = [
        'total_logs' => 0,
        'logs_today' => 0,
        'logs_by_type' => [],
        'logs_by_user' => []
    ];
    
    // Get total logs
    $result = $conn->query("SELECT COUNT(*) as total FROM audit_logs");
    if ($result) {
        $stats['total_logs'] = $result->fetch_assoc()['total'];
    }
    
    // Get today's logs
    $result = $conn->query("SELECT COUNT(*) as total FROM audit_logs WHERE DATE(timestamp) = CURDATE()");
    if ($result) {
        $stats['logs_today'] = $result->fetch_assoc()['total'];
    }
    
    // Get logs by type
    $result = $conn->query("SELECT action_type, COUNT(*) as count FROM audit_logs GROUP BY action_type");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $stats['logs_by_type'][$row['action_type']] = $row['count'];
        }
    }
    
    // Get top users by log count
    $result = $conn->query("
        SELECT u.username, COUNT(*) as count 
        FROM audit_logs al 
        JOIN users u ON al.user_id = u.id 
        GROUP BY al.user_id 
        ORDER BY count DESC 
        LIMIT 5
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $stats['logs_by_user'][$row['username']] = $row['count'];
        }
    }
    
    return $stats;
}