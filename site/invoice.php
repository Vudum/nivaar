<?php
// The invoice a customer opens from the link in their WhatsApp message.
// Each invoice has a long random key in its link, so only people with the link can see it.
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
require __DIR__ . '/business.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return 'Rs. ' . number_format((float)$n, (float)$n == floor((float)$n) ? 0 : 2); }
function nice_date(string $d): string { return $d ? date('j M Y', strtotime($d)) : ''; }

$key = (string)($_GET['k'] ?? '');
$v = $c = null;
if (preg_match('/^[0-9a-f]{24}$/', $key)) {
    $file = data_dir() . '/dashboard.json';
    $d = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
    foreach (is_array($d) ? ($d['visits'] ?? []) : [] as $x) {
        if (!empty($x['invoice']['key']) && hash_equals($x['invoice']['key'], $key) && $x['status'] !== 'cancelled') { $v = $x; $c = $d['clients'][$x['client']] ?? null; break; }
    }
}
if (!$v || !$c) http_response_code(404);
$inv = $v['invoice'] ?? [];
$total = $v ? array_sum(array_map(fn($i) => (float)$i[1], $inv['items'])) : 0;
$paid = $v && $v['status'] === 'paid';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $v ? 'Invoice ' . e($inv['no']) . ' · ' : '' ?><?= e(COMPANY) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='340 -10 860 430'%3E%3Cpath fill='%23f75d1f' d='M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z'/%3E%3C/svg%3E">
<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f1ec;color:#1d1a16;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.paper{max-width:760px;margin:24px auto;background:#fff;padding:clamp(20px,5vw,48px);border-radius:14px;box-shadow:0 2px 18px rgba(0,0,0,.07);position:relative}
.head{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;align-items:flex-start;border-bottom:3px solid #f75d1f;padding-bottom:18px}
.co{display:flex;gap:12px;align-items:flex-start;flex:1 1 280px;max-width:430px}.meta{flex:0 0 auto}.co svg{width:46px;flex-shrink:0}
.co b{font-size:21px;display:block}.small{font-size:13.5px;color:#5c554c}
h1{margin:0;font-size:28px;letter-spacing:.06em;text-align:right}
.meta{text-align:right}
.to{margin:22px 0}.to span{display:block;font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:#8a8177}
table{width:100%;border-collapse:collapse;margin:8px 0 4px}
th,td{padding:11px 8px;text-align:left;border-bottom:1px solid #e8e2d9;vertical-align:top}
th{font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:#8a8177}
td:last-child,th:last-child{text-align:right;white-space:nowrap}
tfoot td{font-size:19px;font-weight:700;border-bottom:0}
.state{display:inline-block;margin-top:6px;padding:4px 12px;border-radius:99px;font-weight:700;font-size:14px;background:#fff1df;color:#9a4b00}
.state.paid{background:#e3f6e8;color:#13703a}
.stamp{position:absolute;right:clamp(20px,9%,70px);top:236px;transform:rotate(-12deg);border:4px solid #1f9d55;color:#1f9d55;font-weight:800;font-size:34px;padding:2px 16px;border-radius:10px;opacity:.75;letter-spacing:.1em}
.note{background:#faf7f2;border-radius:10px;padding:12px 14px;margin-top:18px}
.thanks{margin-top:22px;text-align:center;color:#5c554c}
.tools{max-width:760px;margin:0 auto 30px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap;padding:0 16px}
.tools a,.tools button{font:inherit;font-weight:600;border:0;border-radius:99px;padding:11px 22px;cursor:pointer;text-decoration:none;background:#1d1a16;color:#fff}
.tools a{background:#25d366;color:#08331a}
.miss{max-width:520px;margin:80px auto;text-align:center;padding:0 20px}
@media(max-width:560px){h1,.meta{text-align:left}.stamp{top:196px;right:22px;font-size:24px}}
@media print{body{background:#fff}.paper{box-shadow:none;margin:0;max-width:none;border-radius:0}.tools{display:none}}
</style>
</head>
<body>
<?php if (!$v || !$c): ?>
<div class="miss"><h1 style="text-align:center">Invoice not found</h1><p>Please check the link in your message, or call <?= e(COMPANY) ?> on <a href="tel:<?= e(preg_replace('/\D/', '', PHONE)) ?>"><?= e(PHONE) ?></a>.</p></div>
<?php else: ?>
<main class="paper">
  <div class="head">
    <div class="co"><svg viewBox="340 -10 860 430" aria-hidden="true"><path fill="#f75d1f" d="M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z"/></svg>
      <div><b><?= e(COMPANY) ?></b><span class="small"><?= e(ADDRESS) ?><br><?= e(PHONE) ?> · <?= e(EMAIL) ?><?= GSTIN !== '' ? '<br>GSTIN: ' . e(GSTIN) : '' ?></span></div></div>
    <div class="meta"><h1>INVOICE</h1><span class="small">No. <b><?= e($inv['no']) ?></b><br>Date: <?= e(nice_date($inv['date'])) ?><?php if (!$paid && !empty($inv['due'])): ?><br>Due date: <b><?= e(nice_date($inv['due'])) ?></b><?php endif ?></span><br>
      <span class="state<?= $paid ? ' paid' : '' ?>"><?= $paid ? 'Paid' : (!empty($inv['due']) ? 'Please pay by ' . e(nice_date($inv['due'])) : 'Payment due') ?></span></div>
  </div>
  <?php if ($paid): ?><div class="stamp" aria-hidden="true">PAID</div><?php endif ?>
  <div class="to"><span>Bill to</span><b><?= e($c['name']) ?></b><br><?= e(trim(($c['house'] ?? '') . ', ' . $c['address'], ', ')) ?><br><?= e($c['phone']) ?></div>
  <table>
    <thead><tr><th>Description</th><th>Amount</th></tr></thead>
    <tbody><?php foreach ($inv['items'] as [$desc, $amt]): ?><tr><td><?= e($desc) ?></td><td><?= e(money($amt)) ?></td></tr><?php endforeach ?></tbody>
    <tfoot><tr><td>Total</td><td><?= e(money($total)) ?></td></tr></tfoot>
  </table>
  <?php if (($inv['note'] ?? '') !== '' && !$paid): ?><p class="note"><?= e($inv['note']) ?></p><?php endif ?>
  <p class="thanks">Thank you for choosing <?= e(COMPANY) ?>.</p>
</main>
<div class="tools"><button onclick="print()">Print or save as PDF</button><a href="https://wa.me/91<?= e(substr(preg_replace('/\D/', '', PHONE), -10)) ?>">Question? WhatsApp us</a></div>
<?php endif ?>
</body>
</html>
