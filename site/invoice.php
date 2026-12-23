<?php
// The invoice a customer opens from the link in their WhatsApp message.
// Each invoice has a long random key in its link, so only people with the link can see it.
// Layout follows the business's usual tax invoice.
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
require __DIR__ . '/business.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function dmy(string $d): string { return $d ? date('d-m-Y', strtotime($d)) : ''; }
function qty(float $q): string { return rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.'); }
function pct(float $r): string { return number_format($r, 1) . '%'; }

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
$lines = $v ? inv_lines($inv) : [];
$t = $v ? invoice_totals($inv) : ['sub' => 0, 'rate' => 0, 'tax' => 0, 'total' => 0];
$gst = $t['rate'] > 0;
$paid = $v && $v['status'] === 'paid';
$co = biz('company');
$phoneDigits = preg_replace('/\D/', '', biz('phone'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $v ? 'Invoice ' . e($inv['no']) . ' · ' : '' ?><?= e($co) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='340 -10 860 430'%3E%3Cpath fill='%23f75d1f' d='M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400..800&display=swap">
<style>
*{box-sizing:border-box;margin:0}
:root{--ink:#16150f;--soft:#5f5d57;--line:#dcdad4;--accent:#e0521a;--tint:#fff2eb}
body{background:#ecebe7;color:var(--ink);font:15px/1.45 "Schibsted Grotesk",system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.paper{max-width:820px;margin:26px auto 16px;background:#fff;padding:clamp(20px,4.5vw,44px);border-radius:6px;box-shadow:0 1px 2px rgba(0,0,0,.05),0 16px 44px -18px rgba(0,0,0,.25)}
.co{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;padding-bottom:14px;border-bottom:2px solid var(--accent)}
.co h1{font-size:clamp(21px,3.4vw,27px);font-weight:800;text-transform:uppercase;letter-spacing:.01em;line-height:1.15;margin-bottom:4px}
.co p{font-size:14px;line-height:1.6}
.co svg{width:64px;flex-shrink:0;margin-top:4px}
.title{text-align:center;color:var(--accent);font-size:clamp(22px,3.4vw,27px);font-weight:700;margin:14px 0 18px}
.parties{display:flex;justify-content:space-between;gap:20px 32px;flex-wrap:wrap}
.parties h2{font-size:15px;font-weight:700;margin-bottom:6px}
.parties p{line-height:1.7}.parties b{font-weight:700}
.details{text-align:right}
.badge{display:inline-block;margin-top:6px;padding:3px 12px;border-radius:99px;font-weight:700;font-size:13px;background:var(--tint);color:#a63a0e}
.badge.paid{background:#e3f5ea;color:#17703c}
table{width:100%;border-collapse:collapse;margin:22px 0 0}
th{background:var(--accent);color:#fff;font-weight:700;text-align:left;padding:9px 10px;font-size:14.5px}
td{padding:10px;vertical-align:top;border-bottom:1px solid var(--line)}
td.n,th.n{text-align:right;white-space:nowrap}
td.item{font-weight:700}
tr.tot td{font-weight:700;border-bottom:2px solid #8d8a83;border-top:2px solid #8d8a83}
.below{display:grid;grid-template-columns:1fr 1fr;gap:22px 44px;margin-top:18px}
.below h3{font-size:15px;font-weight:700;margin:0 0 4px}
.below .blk{margin-bottom:16px}.below .blk p{line-height:1.7}
.sums p{display:flex;justify-content:space-between;padding:4px 6px}
.sums .grand{background:var(--accent);color:#fff;font-weight:700;padding:6px;margin-top:4px}
.sign{text-align:center;margin-top:28px}.sign .space{height:66px}.sign b{display:block}
.tools{max-width:820px;margin:0 auto 34px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap;padding:0 16px}
.tools a,.tools button{font:inherit;font-weight:700;font-size:15px;border:0;border-radius:99px;padding:12px 22px;cursor:pointer;text-decoration:none;background:var(--ink);color:#fff;display:inline-flex;gap:8px;align-items:center}
.tools a{background:#25d366;color:#06301a}.tools svg{width:18px}
.miss{max-width:520px;margin:90px auto;text-align:center;padding:0 20px}.miss h1{font-size:28px;margin-bottom:10px}
@media(max-width:640px){
 .paper{margin:10px 8px;border-radius:10px}.co svg{width:44px}
 .details{text-align:left}
 .below{grid-template-columns:1fr}
 thead{display:none}
 tbody tr{display:grid;grid-template-columns:1fr auto;gap:2px 12px;padding:10px 0;border-bottom:1px solid var(--line)}
 tbody td{border:0;padding:0}
 tbody td:first-child{display:none}
 tbody td.item{grid-column:1/-1}
 tbody td[data-l]{font-size:13.5px;color:var(--soft);text-align:left}
 tbody td[data-l]::before{content:attr(data-l) ": "}
 tbody td[data-l] br{display:none}
 tbody td.amount{grid-column:2;grid-row:2/span 4;align-self:center;font-size:16px;font-weight:700;color:var(--ink)}
 tr.tot{display:none}
}
@media print{body{background:#fff}.paper{box-shadow:none;margin:0;max-width:none;border-radius:0;padding:0}.tools{display:none}@page{margin:12mm}}
</style>
</head>
<body>
<?php if (!$v || !$c): ?>
<div class="miss"><h1>Invoice not found</h1><p>Please check the link in your message, or call <?= e($co) ?> on <a href="tel:<?= e($phoneDigits) ?>"><?= e(biz('phone')) ?></a>.</p></div>
<?php else: ?>
<main class="paper">
  <header class="co">
    <div>
      <h1><?= e($co) ?></h1>
      <p><?= e(biz('address')) ?><br>Phone no.: <?= e(biz('phone')) ?><br>Email: <?= e(biz('email')) ?>
      <?php if (biz('gstin') !== ''): ?><br>GSTIN: <?= e(biz('gstin')) ?><?php endif ?>
      <?php if (biz('state') !== ''): ?><br>State: <?= e(biz('state')) ?><?php endif ?></p>
    </div>
    <svg viewBox="340 -10 860 430" aria-hidden="true"><path fill="#f75d1f" d="M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z"/></svg>
  </header>

  <h2 class="title"><?= $gst ? 'Tax Invoice' : 'Invoice' ?></h2>

  <section class="parties">
    <div>
      <h2>Bill To</h2>
      <p><b><?= e(mb_strtoupper($c['name'])) ?></b><br><?= e(trim(($c['house'] ?? '') . ', ' . $c['address'], ', ')) ?><br>Contact No.: <?= e($c['phone']) ?>
      <?php if (!empty($c['gstin'])): ?><br>GSTIN Number: <?= e($c['gstin']) ?><?php endif ?></p>
    </div>
    <div class="details">
      <h2>Invoice Details</h2>
      <p>Invoice No.: <?= e($inv['no']) ?><br>Date: <?= e(dmy($inv['date'])) ?>
      <?php if (!$paid && !empty($inv['due'])): ?><br>Due Date: <?= e(dmy($inv['due'])) ?><?php endif ?>
      <?php if (!empty($inv['pos'])): ?><br>Place of Supply: <?= e($inv['pos']) ?><?php endif ?></p>
      <span class="badge<?= $paid ? ' paid' : '' ?>"><?= $paid ? '✓ Paid' : 'Payment due' ?></span>
    </div>
  </section>

  <table>
    <thead><tr><th>#</th><th>Item name</th><th>HSN/ SAC</th><th class="n">Quantity</th><th class="n">Price/ unit</th><?php if ($gst): ?><th class="n">GST</th><?php endif ?><th class="n">Amount</th></tr></thead>
    <tbody>
    <?php $qsum = 0; foreach ($lines as $i => $l): $tax = round($l['a'] * $t['rate'] / 100, 2); $qsum += $l['q']; ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td class="item"><?= e($l['d']) ?></td>
        <td data-l="HSN/SAC"><?= e($l['s']) ?></td>
        <td class="n" data-l="Qty"><?= e(qty($l['q'])) ?></td>
        <td class="n" data-l="Price/unit"><?= e(inr($l['p'])) ?></td>
        <?php if ($gst): ?><td class="n" data-l="GST"><?= e(inr($tax)) ?><br> (<?= e(pct($t['rate'])) ?>)</td><?php endif ?>
        <td class="n amount"><?= e(inr($l['a'] + $tax)) ?></td>
      </tr>
    <?php endforeach ?>
      <tr class="tot"><td></td><td>Total</td><td></td><td class="n"><?= e(qty($qsum)) ?></td><td></td><?php if ($gst): ?><td class="n"><?= e(inr($t['tax'])) ?></td><?php endif ?><td class="n"><?= e(inr($t['total'])) ?></td></tr>
    </tbody>
  </table>

  <section class="below">
    <div>
      <div class="blk"><h3>Invoice Amount In Words</h3><p><?= e(in_words($t['total'])) ?></p></div>
      <?php if (($inv['note'] ?? '') !== ''): ?><div class="blk"><h3>Description</h3><p><?= e($inv['note']) ?></p></div><?php endif ?>
      <?php if (biz('terms') !== ''): ?><div class="blk"><h3>Terms And Conditions</h3><p><?= e(biz('terms')) ?></p></div><?php endif ?>
      <?php if (!$paid && (biz('account') !== '' || biz('upi') !== '')): ?>
      <div class="blk"><h3>Pay To:</h3><p>
        <?php if (biz('bank') !== ''): ?>Bank Name: <?= e(biz('bank')) ?><br><?php endif ?>
        <?php if (biz('account') !== ''): ?>Bank Account No.: <?= e(biz('account')) ?><br><?php endif ?>
        <?php if (biz('ifsc') !== ''): ?>Bank IFSC code: <?= e(biz('ifsc')) ?><br><?php endif ?>
        <?php if (biz('holder') !== ''): ?>Account Holder's Name: <?= e(biz('holder')) ?><br><?php endif ?>
        <?php if (biz('upi') !== ''): ?>UPI ID: <?= e(biz('upi')) ?><?php endif ?></p></div>
      <?php endif ?>
    </div>
    <div>
      <div class="sums">
        <p><span>Sub Total</span><span><?= e(inr($t['sub'])) ?></span></p>
        <?php if ($gst): ?>
        <p><span>SGST@<?= e(pct($t['rate'] / 2)) ?></span><span><?= e(inr($t['tax'] / 2)) ?></span></p>
        <p><span>CGST@<?= e(pct($t['rate'] / 2)) ?></span><span><?= e(inr($t['tax'] / 2)) ?></span></p>
        <?php endif ?>
        <p class="grand"><span>Total</span><span><?= e(inr($t['total'])) ?></span></p>
        <?php if ($paid): ?><p><span>Received</span><span><?= e(inr($t['total'])) ?></span></p><p><b>Balance</b><b><?= e(inr(0)) ?></b></p><?php endif ?>
      </div>
      <div class="sign"><p>For: <?= e(mb_strtoupper($co)) ?></p><div class="space"></div><b>Authorized Signatory</b></div>
    </div>
  </section>
</main>
<div class="tools"><button onclick="print()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Print or save as PDF</button><a href="https://wa.me/91<?= e(substr($phoneDigits, -10)) ?>"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.3-.8-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.2.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l2 .9c.3.2.5.2.5.3.1.2.1.7-.1 1.1z"/></svg>Question? WhatsApp us</a></div>
<?php endif ?>
</body>
</html>
