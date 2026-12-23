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
$tt = $v ? invoice_totals($inv) : ['sub' => 0, 'rate' => 0, 'tax' => 0, 'total' => 0];
$total = $tt['total'];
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
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400..800&display=swap">
<style>
*{box-sizing:border-box;margin:0}
:root{--ink:#111110;--soft:#6b6964;--line:#e7e5e0;--orange:#f75d1f;--green:#1f8a4c}
body{background:#ecebe7;color:var(--ink);font:16px/1.5 "Schibsted Grotesk",system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.paper{max-width:800px;margin:28px auto 18px;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 1px 2px rgba(0,0,0,.05),0 18px 50px -20px rgba(0,0,0,.25);position:relative}
.band{background:var(--ink);color:#fff;padding:clamp(22px,4.5vw,40px) clamp(20px,5vw,48px);display:flex;justify-content:space-between;align-items:flex-end;gap:18px;flex-wrap:wrap;position:relative;overflow:hidden}
.band::after{content:"";position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:radial-gradient(circle,rgba(247,93,31,.35),transparent 70%)}
.brand{display:flex;gap:14px;align-items:center;position:relative;z-index:1}.brand svg{width:54px;flex-shrink:0}
.brand b{font-size:clamp(20px,3vw,25px);line-height:1.1;display:block;letter-spacing:-.01em}.brand span{font-size:13px;color:#b9b7b1;letter-spacing:.04em}
.title{text-align:right;position:relative;z-index:1}
.title small{display:block;font-size:12px;font-weight:700;letter-spacing:.22em;text-transform:uppercase;color:var(--orange)}
.title strong{font-size:clamp(26px,4.4vw,36px);font-weight:800;letter-spacing:-.02em;line-height:1.1}
.body{padding:clamp(20px,5vw,44px) clamp(20px,5vw,48px) clamp(22px,4vw,36px)}
.sum{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:14px;align-items:stretch}
.cell span,.lbl{display:block;font-size:11.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--soft);margin-bottom:4px}
.cell b{font-size:17px}.cell p{color:#3d3b37;font-size:14.5px}
.due{grid-column:1/-1;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:6px;padding:18px 22px;border-radius:14px;background:linear-gradient(120deg,#fff3ec,#ffe6d9);border:1px solid #ffd2bd}
.due .lbl{color:#b4400b}.due strong{font-size:clamp(28px,5vw,38px);font-weight:800;letter-spacing:-.02em;color:#b4400b;line-height:1}
.due em{font-style:normal;font-weight:700;font-size:14px;background:#fff;color:#b4400b;padding:6px 14px;border-radius:99px;border:1px solid #ffd2bd}
.due.paid{background:linear-gradient(120deg,#effaf3,#dcf3e5);border-color:#bfe6cd}.due.paid .lbl,.due.paid strong,.due.paid em{color:var(--green)}.due.paid em{border-color:#bfe6cd}
.svc{margin:26px 0 8px;font-size:14px;color:var(--soft)}
table{width:100%;border-collapse:collapse}
th{font-size:11.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--soft);text-align:left;padding:10px 12px;border-bottom:2px solid var(--ink)}
td{padding:14px 12px;border-bottom:1px solid var(--line);vertical-align:top}
tbody tr:nth-child(even) td{background:#faf9f7}
th:first-child,td:first-child{width:44px;color:var(--soft)}
th:last-child,td:last-child{text-align:right;white-space:nowrap}
.total{display:flex;justify-content:flex-end;margin-top:4px}
.sums{min-width:min(320px,100%)}
.sums p{display:flex;justify-content:space-between;gap:20px;padding:8px 12px;color:#3d3b37}.sums b{font-weight:600}
.sums .grand{align-items:baseline;padding:16px 12px;border-bottom:3px solid var(--orange);color:var(--ink)}
.grand span{font-weight:700}.grand strong{font-size:24px;font-weight:800}
.pay{margin-top:24px;display:flex;gap:12px;align-items:flex-start;background:#f6f5f2;border-radius:12px;padding:14px 16px;font-size:14.5px}
.pay svg{width:22px;flex-shrink:0;margin-top:1px}
.thanks{margin-top:26px;text-align:center;font-weight:600;font-size:17px}
.foot{border-top:1px solid var(--line);padding:16px clamp(20px,5vw,48px);display:flex;flex-wrap:wrap;gap:6px 20px;justify-content:center;font-size:13px;color:var(--soft);background:#fcfbfa}
.foot a{color:inherit;text-decoration:none}
.tools{max-width:800px;margin:0 auto 34px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap;padding:0 16px}
.tools a,.tools button{font:inherit;font-weight:700;font-size:15px;border:0;border-radius:99px;padding:12px 22px;cursor:pointer;text-decoration:none;background:var(--ink);color:#fff;display:inline-flex;gap:8px;align-items:center}
.tools a{background:#25d366;color:#06301a}.tools svg{width:18px}
.miss{max-width:520px;margin:90px auto;text-align:center;padding:0 20px}.miss h1{font-size:28px;margin-bottom:10px}
@media(max-width:600px){.paper{margin:12px 10px;border-radius:16px}.sum{grid-template-columns:1fr 1fr}.sum .to{grid-column:1/-1}.title{text-align:left}.band{align-items:flex-start}th:first-child,td:first-child{display:none}td,th{padding-left:8px;padding-right:8px}}
@media print{body{background:#fff;font-size:14px}.paper{box-shadow:none;margin:0;max-width:none;border-radius:0}.tools{display:none}@page{margin:8mm}.band{padding:18px 28px}.body{padding:20px 28px 16px}td{padding:8px 12px}.sums p{padding:5px 12px}.sums .grand{padding:10px 12px}.due{padding:12px 18px}.svc{margin:16px 0 4px}.pay{margin-top:14px;padding:10px 14px}.thanks{margin-top:14px}.foot{padding:10px 28px}}
</style>
</head>
<body>
<?php if (!$v || !$c): ?>
<div class="miss"><h1>Invoice not found</h1><p>Please check the link in your message, or call <?= e(COMPANY) ?> on <a href="tel:<?= e(preg_replace('/\D/', '', PHONE)) ?>"><?= e(PHONE) ?></a>.</p></div>
<?php else: $logo = '<svg viewBox="340 -10 860 430" aria-hidden="true"><path fill="#f75d1f" d="M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z"/></svg>'; ?>
<main class="paper">
  <header class="band">
    <div class="brand"><?= $logo ?><div><b><?= e(COMPANY) ?></b><span><?= GSTIN !== '' ? 'GSTIN ' . e(GSTIN) : 'Science. Safety. Protection.' ?></span></div></div>
    <div class="title"><small><?= $tt['rate'] > 0 ? 'Tax invoice' : 'Invoice' ?></small><strong><?= e($inv['no']) ?></strong></div>
  </header>
  <div class="body">
    <section class="sum">
      <div class="cell to"><span>Billed to</span><b><?= e($c['name']) ?></b><p><?= e(trim(($c['house'] ?? '') . ', ' . $c['address'], ', ')) ?><br><?= e($c['phone']) ?></p></div>
      <div class="cell"><span>Invoice date</span><b><?= e(nice_date($inv['date'])) ?></b></div>
      <div class="cell"><span><?= $paid ? 'Status' : 'Due date' ?></span><b><?= $paid ? 'Paid' : e(nice_date($inv['due'] ?? '') ?: 'On receipt') ?></b></div>
      <div class="due<?= $paid ? ' paid' : '' ?>"><div><span class="lbl"><?= $paid ? 'Amount paid' : 'Amount due' ?></span><strong><?= e(money($total)) ?></strong></div>
        <em><?= $paid ? '✓ Payment received' : (!empty($inv['due']) ? 'Please pay by ' . e(nice_date($inv['due'])) : 'Payment due') ?></em></div>
    </section>
    <p class="svc"><?= e($v['service']) ?> · service visit on <?= e(nice_date($v['date'])) ?></p>
    <table>
      <thead><tr><th>#</th><th>Description</th><th>Amount</th></tr></thead>
      <tbody><?php foreach ($inv['items'] as $i => [$desc, $amt]): ?><tr><td><?= $i + 1 ?></td><td><?= e($desc) ?></td><td><?= e(money($amt)) ?></td></tr><?php endforeach ?></tbody>
    </table>
    <div class="total"><div class="sums">
      <?php if ($tt['rate'] > 0): $half = rtrim(rtrim(number_format($tt['rate'] / 2, 1), '0'), '.'); ?>
      <p><span>Subtotal</span><b><?= e(money($tt['sub'])) ?></b></p>
      <p><span>CGST <?= e($half) ?>%</span><b><?= e(money($tt['tax'] / 2)) ?></b></p>
      <p><span>SGST <?= e($half) ?>%</span><b><?= e(money($tt['tax'] / 2)) ?></b></p>
      <?php endif ?>
      <p class="grand"><span>Total</span><strong><?= e(money($total)) ?></strong></p>
    </div></div>
    <?php if (($inv['note'] ?? '') !== '' && !$paid): ?><p class="pay"><svg viewBox="0 0 24 24" fill="none" stroke="#f75d1f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg><span><?= e($inv['note']) ?></span></p><?php endif ?>
    <p class="thanks">Thank you for choosing <?= e(COMPANY) ?>.</p>
  </div>
  <footer class="foot"><span><?= e(ADDRESS) ?></span><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', PHONE)) ?>"><?= e(PHONE) ?></a><a href="mailto:<?= e(EMAIL) ?>"><?= e(EMAIL) ?></a><?= GSTIN !== '' ? '<span>GSTIN ' . e(GSTIN) . '</span>' : '' ?></footer>
</main>
<div class="tools"><button onclick="print()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Print or save as PDF</button><a href="https://wa.me/91<?= e(substr(preg_replace('/\D/', '', PHONE), -10)) ?>"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.3-.8-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.2.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l2 .9c.3.2.5.2.5.3.1.2.1.7-.1 1.1z"/></svg>Question? WhatsApp us</a></div>
<?php endif ?>
</body>
</html>
