<?php
// Business details for the login dashboard, invoices and the contact form.
// Only the starting values are here. The real ones (GST number, bank account, ...)
// are typed in the dashboard under "Business" and kept privately in
// nivaar-data/business.json on the hosting, never in GitHub.
// (Opening this file in a browser shows nothing.)

const GST_RATES = [0, 5, 12, 18];       // GST choices on an invoice (pest control is usually 18%)

// key => [label, starting value, help text]
const BIZ_FIELDS = [
    'company'  => ['Company name', 'Maxcure Pest Control', ''],
    'address'  => ['Address', 'H.No 2-99, Ground Floor, Behind Panchayat Office, Nizampet, Hyderabad 500090', ''],
    'phone'    => ['Phone', '72079 89304', ''],
    'email'    => ['Email', 'maxcurepco@gmail.com', ''],
    'gstin'    => ['GSTIN (GST number)', '', 'Leave empty if you are not registered for GST.'],
    'state'    => ['State (for GST)', '36-Telangana', 'State code and name, as on your GST certificate.'],
    'sac'      => ['HSN/SAC code', '998531', '998531 is the code for pest control services.'],
    'bank'     => ['Bank name', '', ''],
    'account'  => ['Bank account number', '', ''],
    'ifsc'     => ['IFSC code', '', ''],
    'holder'   => ["Account holder's name", '', ''],
    'upi'      => ['UPI ID', '', 'Optional. Shown under Pay To.'],
    'terms'    => ['Terms and conditions', 'Thank you for doing business with us.', 'Printed on every invoice.'],
    'pay_note' => ['Payment line in WhatsApp messages', 'You can pay by UPI, bank transfer or cash.', ''],
];

// Private folder for saved records, next to public_html, so the internet cannot open it
function data_dir(): string { return getenv('ENQUIRY_DIR') ?: dirname($_SERVER['DOCUMENT_ROOT']) . '/nivaar-data'; }

// One business detail, for example biz('company')
function biz(string $k): string {
    static $b = null;
    if ($b === null) {
        $f = data_dir() . '/business.json';
        $saved = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
        $b = [];
        foreach (BIZ_FIELDS as $key => $x) $b[$key] = is_array($saved) && isset($saved[$key]) && is_string($saved[$key]) ? $saved[$key] : $x[1];
    }
    return $b[$k] ?? '';
}
function save_biz(array $vals): bool {
    $dir = data_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) return false;
    $f = $dir . '/business.json';
    if (@file_put_contents($f . '.tmp', json_encode($vals, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) return false;
    @chmod($f . '.tmp', 0600);
    return @rename($f . '.tmp', $f);
}

// Stamp and signature image, uploaded in Settings and kept privately (never in GitHub)
function stamp_file(): string {
    foreach (['png', 'jpg'] as $x) if (is_file($f = data_dir() . "/stamp.$x")) return $f;
    return '';
}
function stamp_data_uri(): string {
    $f = stamp_file();
    if ($f === '') return '';
    return 'data:image/' . (str_ends_with($f, '.png') ? 'png' : 'jpeg') . ';base64,' . base64_encode((string)file_get_contents($f));
}

/* ================= invoices ================= */
// Financial year of a date, as on the invoice number: 2026-12-02 -> 26-27
function fy(string $date): string {
    $y = (int)substr($date, 0, 4); $m = (int)substr($date, 5, 2);
    $start = $m >= 4 ? $y : $y - 1;
    return sprintf('%02d-%02d', $start % 100, ($start + 1) % 100);
}
// The lines of an invoice: description, SAC code, quantity, price per unit, amount (before GST)
function inv_lines(array $inv): array {
    $out = [];
    foreach ($inv['items'] ?? [] as $i) {
        if (isset($i['d'])) { $q = (float)$i['q']; $p = (float)$i['p']; $out[] = ['d' => $i['d'], 's' => $i['s'], 'q' => $q, 'p' => $p, 'a' => round($q * $p, 2)]; }
        else $out[] = ['d' => $i[0], 's' => '', 'q' => 1.0, 'p' => (float)$i[1], 'a' => (float)$i[1]];   // older invoices
    }
    return $out;
}
// Subtotal, GST and total. GST is shown split as CGST + SGST (half each).
function invoice_totals(array $inv): array {
    $sub = array_sum(array_column(inv_lines($inv), 'a'));
    $rate = (float)($inv['gst'] ?? 0);
    $tax = round($sub * $rate / 100, 2);
    return ['sub' => $sub, 'rate' => $rate, 'tax' => $tax, 'total' => $sub + $tax];
}
// ₹ 1,23,456.00 (Indian grouping)
function inr(float $n): string {
    [$int, $dec] = explode('.', number_format(abs($n), 2, '.', ''));
    $last = substr($int, -3); $rest = substr($int, 0, -3);
    if ($rest !== '') $rest = preg_replace('/\B(?=(\d{2})+$)/', ',', $rest) . ',';
    return '₹ ' . ($n < 0 ? '-' : '') . $rest . $last . '.' . $dec;
}
// 9440 -> "Nine Thousand Four Hundred and Forty Rupees only"
function in_words(float $amount): string {
    $w = function (int $n) use (&$w): string {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $two = fn(int $x) => $x < 20 ? $ones[$x] : $tens[intdiv($x, 10)] . ($x % 10 ? ' ' . $ones[$x % 10] : '');
        $parts = [];
        if ($n >= 10000000) { $parts[] = $w(intdiv($n, 10000000)) . ' Crore'; $n %= 10000000; }
        if ($n >= 100000) { $parts[] = $two(intdiv($n, 100000)) . ' Lakh'; $n %= 100000; }
        if ($n >= 1000) { $parts[] = $two(intdiv($n, 1000)) . ' Thousand'; $n %= 1000; }
        if ($n >= 100) { $parts[] = $ones[intdiv($n, 100)] . ' Hundred'; $n %= 100; }
        $s = implode(' ', $parts);
        return $n ? ($s !== '' ? "$s and " : '') . $two($n) : $s;
    };
    $r = (int)floor(round($amount, 2)); $p = (int)round((round($amount, 2) - $r) * 100);
    return ($r ? $w($r) : 'Zero') . ' Rupees' . ($p ? ' and ' . $w($p) . ' Paise' : '') . ' only';
}
