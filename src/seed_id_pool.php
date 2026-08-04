<?php
/**
 * seed_id_pool.php
 * -----------------
 * Re-runnable seed/import script for the pre-assigned ID pool.
 *
 * Usage:
 *   1. Recreate & seed the pool (optional CSV import):
 *        php src/seed_id_pool.php
 *      or in browser:  http://localhost/SmartLibrary/src/seed_id_pool.php
 *
 *   2. Import IDs from a CSV/Excel-exported file:
 *        php src/seed_id_pool.php --file=path/to/ids.csv
 *
 * CSV format (first header row optional):
 *     id,role
 *     STU2024001,student
 *     LEC2024001,lecturer
 *
 * NOTE: This is a maintenance/CLI tool. When run via browser it will
 * refuse to execute unless the constant ALLOW_WEB_SEED is set to true.
 */

if (PHP_SAPI !== 'cli') {
    // Optional web guard
    if (!defined('ALLOW_WEB_SEED') || ALLOW_WEB_SEED !== true) {
        die('This script is intended to be run from the command line. ' .
            'Set ALLOW_WEB_SEED=true to run from the browser.');
    }
}

require __DIR__ . '/db_connect.php';

function out($msg) {
    echo $msg . (PHP_SAPI === 'cli' ? PHP_EOL : '<br>');
}

// ---- Parse CLI args -------------------------------------------------
$file = null;
foreach ($argv as $arg) {
    if (strpos($arg, '--file=') === 0) {
        $file = substr($arg, 7);
    }
}

// ---- Recreate the id_pool table -------------------------------------
$con->query("DROP TABLE IF EXISTS id_pool");
$con->query("CREATE TABLE id_pool (
    id VARCHAR(20) PRIMARY KEY,
    role ENUM('student','lecturer') NOT NULL,
    status ENUM('unused','used') DEFAULT 'unused',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1");

if (!$con->query("CREATE TABLE IF NOT EXISTS id_pool (
    id VARCHAR(20) PRIMARY KEY,
    role ENUM('student','lecturer') NOT NULL,
    status ENUM('unused','used') DEFAULT 'unused',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1")) {
    die("ERROR creating id_pool table: " . $con->error);
}

$inserted = 0;

if ($file) {
    // ---- Import from CSV -------------------------------------------
    if (!file_exists($file)) {
        die("ERROR: file not found: $file\n");
    }
    $handle = fopen($file, 'r');
    $first = true;
    $stmt = $con->prepare("INSERT INTO id_pool (id, role, status) VALUES (?, ?, 'unused')
                           ON DUPLICATE KEY UPDATE role = VALUES(role), status = 'unused'");
    while (($row = fgetcsv($handle)) !== false) {
        if ($first) {
            $first = false;
            // Skip header row if it looks like a header
            $head = strtolower(trim(($row[0] ?? '')));
            if ($head === 'id' || $head === 'student_id' || $head === 'lecturer_id') {
                continue;
            }
        }
        if (count($row) < 2) continue;
        $id = trim($row[0]);
        $role = strtolower(trim($row[1]));
        if (!in_array($role, ['student', 'lecturer'])) {
            $role = (stripos($id, 'LEC') === 0) ? 'lecturer' : 'student';
        }
        $stmt->bind_param("ss", $id, $role);
        $stmt->execute();
        $inserted++;
    }
    fclose($handle);
    $stmt->close();
    out("Imported $inserted IDs from $file");
} else {
    // ---- Generate default 100 IDs (50 students + 50 lecturers) -----
$stmt = $con->prepare("INSERT INTO id_pool (id, role, status) VALUES (?, ?, 'unused')");
    $studentRole = 'student';
    $lecturerRole = 'lecturer';
    for ($n = 1; $n <= 50; $n++) {
        $sid = 'STU2024' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
        $lid = 'LEC2024' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
        $stmt->bind_param("ss", $sid, $studentRole);
        $stmt->execute();
        $stmt->bind_param("ss", $lid, $lecturerRole);
        $stmt->execute();
        $inserted += 2;
    }
    $stmt->close();
    out("Generated $inserted IDs (STU2024001-050, LEC2024001-050)");
}

// ---- Mark any IDs already registered as 'used' ----------------------
$con->query("UPDATE id_pool p
             INNER JOIN member m ON m.username = p.id
             SET p.status = 'used'");
out("Marked already-registered IDs as 'used'");

$total = $con->query("SELECT COUNT(*) AS c FROM id_pool")->fetch_assoc()['c'];
$used  = $con->query("SELECT COUNT(*) AS c FROM id_pool WHERE status='used'")->fetch_assoc()['c'];
$unused = $total - $used;
out("Done. Total IDs: $total | Used: $used | Unused: $unused");
