<?php
// Receives the request form. Saves each enquiry outside the public folder and emails the business.
const TO = 'maxcurepco@gmail.com';
$json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', "application/json") !== false;
function reply(int $code, bool $ok): void {
    global $json;
    http_response_code($code);
    if ($json) { header('Content-Type: application/json'); echo json_encode(['ok' => $ok]); }
    else { header('Content-Type: text/html; charset=utf-8'); echo '<p>' . ($ok ? 'Thank you. We have your request and will call you.' : 'Your request was not sent. Please call 72079 89304.') . '</p><p><a href="contact_us.html">Back</a></p>'; }
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') reply(405, false);
$get = function (string $k, int $max, bool $lines = false): string {
    $v = $_POST[$k] ?? '';
    if (!is_string($v)) return '';
    $v = preg_replace($lines ? '/[^\P{C}\n]/u' : '/\p{C}+/u', $lines ? '' : ' ', str_replace("\r", '', $v)) ?? '';
    return trim(mb_substr($v, 0, $max));
};
if ($get('website', 50) !== '') reply(200, true);              // filled only by bots
$row = ['Name' => $get('name', 80), 'Phone' => $get('phone', 20), 'Property' => $get('place', 40), 'Service' => $get('pest', 60), 'Area' => $get('area', 80), 'Message' => $get('msg', 1500, true)];
if ($row['Name'] === '' || $row['Area'] === '' || !preg_match('/^[0-9+ ]{8,20}$/', $row['Phone'])) reply(422, false);

$dir = getenv('ENQUIRY_DIR') ?: dirname($_SERVER['DOCUMENT_ROOT']) . '/nivaar-data';
$saved = false;
if (is_dir($dir) || @mkdir($dir, 0700, true)) {
    // at most 5 requests an hour from one address
    $lim = $dir . '/limit.json';
    if ($h = @fopen($lim, 'c+')) {
        flock($h, LOCK_EX);
        $seen = array_filter(json_decode(stream_get_contents($h) ?: '[]', true) ?: [], fn($x) => $x[1] > time() - 3600);
        $me = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
        $n = count(array_filter($seen, fn($x) => $x[0] === $me));
        if ($n < 5) $seen[] = [$me, time()];
        ftruncate($h, 0); rewind($h); fwrite($h, json_encode(array_values($seen))); fclose($h);
        if ($n >= 5) reply(429, false);
    }
    $file = $dir . '/enquiries.csv';
    $new = !file_exists($file);
    if ($h = @fopen($file, 'a')) {
        flock($h, LOCK_EX);
        if ($new) fputcsv($h, ['Time', ...array_keys($row)], ',', '"', '');
        $safe = array_map(fn($v) => preg_match('/^[=+\-@\t]/', $v) ? "'" . $v : $v, array_values($row));   // stop spreadsheets running it as a formula
        $saved = fputcsv($h, [date('Y-m-d H:i'), ...$safe], ',', '"', '') !== false;
        fclose($h);
    }
}
$body = '';
foreach ($row as $k => $v) $body .= "$k: $v\n";
$mailed = @mail(TO, 'New pest control request', $body, ['From' => 'Maxcure website <no-reply@lvudum.com>', 'Content-Type' => 'text/plain; charset=utf-8']);
if (!$saved && !$mailed) reply(500, false);
reply(200, true);
