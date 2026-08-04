<?php
// Crawl key pages, extract all local assets (href/src), verify each returns non-404.
function get($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_HEADER, false);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return array($code, $body);
}

$pages = array(
    'http://localhost/SmartLibrary/src/',
    'http://localhost/SmartLibrary/src/librarian/',
    'http://localhost/SmartLibrary/src/member/',
    'http://localhost/SmartLibrary/src/member/register.php',
    'http://localhost/SmartLibrary/src/librarian/borrowing_history.php',
    'http://localhost/SmartLibrary/src/librarian/due_date_reports.php',
);

$issues = array();
foreach ($pages as $page) {
    list($code, $body) = get($page);
    echo "PAGE: $page [HTTP $code]\n";
    if ($code != 200) {
        $issues[] = "$page returned HTTP $code (expected 200)";
        continue;
    }
    // Find local asset references (href="..." and src="...") that are relative or start with css/ img/ etc.
    preg_match_all('/(?:href|src)="([^"]+)"/', $body, $m);
    $base = rtrim(dirname($page), '/') . '/';
    foreach ($m[1] as $asset) {
        if (preg_match('#^https?://#', $asset)) continue; // external
        if ($asset === '#' || $asset === '') continue;
        if (strpos($asset, 'mailto:') === 0 || strpos($asset, 'tel:') === 0) continue;
        // Resolve relative URL
        $url = (strpos($asset, '/') === 0) ? 'http://localhost' . $asset : $base . $asset;
        if (strpos($url, '..') !== false) {
            // simplistic resolution
            $parts = explode('/', $url);
            $out = array();
            foreach ($parts as $p) {
                if ($p == '..') array_pop($out);
                elseif ($p != '.' && $p != '') $out[] = $p;
            }
            $url = implode('/', $out);
        }
        list($acode, $abody) = get($url);
        if ($acode == 404) {
            $issues[] = "  BROKEN: $url (referenced by $page)";
        } else {
            echo "  OK [$acode]: $url\n";
        }
    }
}

echo "\n=== ISSUES ===\n";
if (empty($issues)) echo "No broken links found.\n";
else echo implode("\n", $issues) . "\n";

