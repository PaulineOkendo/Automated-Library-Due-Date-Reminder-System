<?php
$base = 'http://localhost/SmartLibrary/src/librarian/';
$pages = array(
    'pending_registrations.php', 'pending_book_requests.php', 'insert_book.php',
    'update_copies.php', 'due_handler.php', 'overdue_books.php',
    'borrowing_history.php', 'book_returns.php', 'due_date_reports.php', 'update_balance.php'
);
foreach ($pages as $p) {
    $ch = curl_init($base . $p);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    // 200 = rendered, 302 = redirect to login (auth-required), 404 = missing
    echo str_pad($p, 34) . ' : ' . $code . "\n";
}
