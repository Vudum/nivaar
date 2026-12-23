<?php
// The invoice a customer opens from the link in their WhatsApp message.
// Each invoice has a long random key in its link, so only people with the link can see it.
// Content follows the business's usual tax invoice; the look matches the website.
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
$hasBank = biz('account') !== '' || biz('upi') !== '';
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
:root{--ink:#111110;--soft:#67655f;--line:#e6e4df;--orange:#f75d1f;--deep:#b4400b;--green:#1f8a4c;--pale:#f6f5f2}
body{background:#ecebe7;color:var(--ink);font:15px/1.5 "Schibsted Grotesk",system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.paper{max-width:840px;margin:28px auto 18px;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 1px 2px rgba(0,0,0,.05),0 18px 50px -20px rgba(0,0,0,.25)}
.pad{padding-left:clamp(18px,4.5vw,44px);padding-right:clamp(18px,4.5vw,44px)}

/* dark header: company on the left, Tax Invoice and number on the right */
.band{background:var(--ink);color:#fff;padding-top:clamp(22px,4vw,34px);padding-bottom:clamp(20px,3.6vw,30px);display:flex;justify-content:space-between;gap:18px 24px;flex-wrap:wrap;position:relative;overflow:hidden}
.band::after{content:"";position:absolute;right:-70px;top:-70px;width:240px;height:240px;border-radius:50%;background:radial-gradient(circle,rgba(247,93,31,.35),transparent 70%)}
.co{display:flex;gap:14px;align-items:flex-start;position:relative;z-index:1;flex:1 1 360px}
.co svg{width:50px;flex-shrink:0;margin-top:3px}
.co h1{font-size:clamp(20px,3vw,25px);font-weight:800;letter-spacing:.01em;text-transform:uppercase;line-height:1.15}
.co p{font-size:13px;color:#c9c7c1;line-height:1.65;margin-top:6px}.co p b{color:#fff;font-weight:600}
.title{text-align:right;position:relative;z-index:1;flex:0 0 auto}
.title small{display:block;font-size:12px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--orange)}
.title strong{display:block;font-size:clamp(24px,4vw,32px);font-weight:800;letter-spacing:-.01em;line-height:1.15}
.title span{font-size:13px;color:#c9c7c1}

/* Bill To and Invoice Details */
.parties{display:grid;grid-template-columns:1.2fr 1fr;gap:14px;padding-top:26px}
.box{background:var(--pale);border-radius:14px;padding:16px 18px}
.lbl{display:block;font-size:11.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--soft);margin-bottom:6px}
.box b.name{font-size:17px;display:block}
.box p{line-height:1.7;font-size:14.5px}
.kv{display:grid;grid-template-columns:auto 1fr;gap:3px 14px;font-size:14.5px}.kv dt{color:var(--soft)}.kv dd{margin:0;font-weight:600;text-align:right}

/* amount due / paid */
.due{margin-top:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:16px 20px;border-radius:14px;background:linear-gradient(120deg,#fff3ec,#ffe6d9);border:1px solid #ffd2bd}
.due .lbl{color:var(--deep);margin:0}.due strong{display:block;font-size:clamp(26px,4.6vw,34px);font-weight:800;color:var(--deep);line-height:1.1}
.due em{font-style:normal;font-weight:700;font-size:14px;background:#fff;color:var(--deep);padding:6px 14px;border-radius:99px;border:1px solid #ffd2bd}
.due.paid{background:linear-gradient(120deg,#effaf3,#dcf3e5);border-color:#bfe6cd}.due.paid .lbl,.due.paid strong,.due.paid em{color:var(--green)}.due.paid em{border-color:#bfe6cd}

/* items */
table{width:100%;border-collapse:collapse;margin-top:24px}
th{font-size:11.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--soft);text-align:left;padding:10px;border-bottom:2px solid var(--ink)}
td{padding:13px 10px;border-bottom:1px solid var(--line);vertical-align:top}
tbody tr:nth-child(even) td{background:#fbfaf8}
td.n,th.n{text-align:right;white-space:nowrap}
td.item{font-weight:700}
td.num{color:var(--soft);width:34px}
td small{display:block;color:var(--soft);font-size:12.5px}
tr.tot td{font-weight:800;background:#fff!important;border-bottom:2px solid var(--ink)}

/* words, terms, pay to | totals, stamp */
.below{display:grid;grid-template-columns:1.15fr 1fr;gap:20px 40px;padding-top:22px;padding-bottom:28px}
.blk{margin-bottom:16px}.blk p{line-height:1.65}
.words{font-weight:600}
.pay{background:var(--pale);border-radius:14px;padding:14px 16px}
.pay .kv{font-size:14px}.pay .kv dd{text-align:left}
.sums p{display:flex;justify-content:space-between;gap:16px;padding:6px 4px;border-bottom:1px solid var(--line)}
.sums .grand{border:0;margin-top:8px;padding:12px 16px;border-radius:12px;background:var(--orange);color:#fff;font-weight:800;font-size:18px}
.sums .bal{font-weight:700}
.sign{text-align:center;margin-top:20px}
.sign img{display:block;margin:4px auto;max-width:180px;max-height:110px}
.sign .space{height:70px}
.sign b{display:block;border-top:1px solid #bdbab3;padding-top:6px;margin:0 auto;max-width:220px}
.foot{background:var(--pale);border-top:1px solid var(--line);padding-top:12px;padding-bottom:12px;text-align:center;font-size:13px;color:var(--soft)}

.tools{max-width:840px;margin:0 auto 34px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap;padding:0 16px}
.tools a,.tools button{font:inherit;font-weight:700;font-size:15px;border:0;border-radius:99px;padding:12px 22px;cursor:pointer;text-decoration:none;background:var(--ink);color:#fff;display:inline-flex;gap:8px;align-items:center}
.tools a{background:#25d366;color:#06301a}.tools svg{width:18px}
.miss{max-width:520px;margin:90px auto;text-align:center;padding:0 20px}.miss h1{font-size:28px;margin-bottom:10px}

@media(max-width:640px){
 .paper{margin:10px 8px;border-radius:16px}
 .title{text-align:left}
 .parties,.below{grid-template-columns:1fr}
 thead{display:none}
 tbody tr{display:grid;grid-template-columns:1fr auto;gap:2px 12px;padding:12px 0;border-bottom:1px solid var(--line)}
 tbody tr:nth-child(even) td{background:none}
 tbody td{border:0;padding:0}
 td.num{display:none}
 tbody td.item{grid-column:1/-1}
 tbody td[data-l]{font-size:13.5px;color:var(--soft);text-align:left}
 tbody td[data-l]::before{content:attr(data-l) ": "}
 tbody td[data-l] small{display:inline;font-size:inherit}
 tbody td.amount{grid-column:2;grid-row:2/span 4;align-self:center;font-size:16px;font-weight:700}
 tr.tot{display:none}
}
@media print{body{background:#fff;font-size:13.5px}.paper{box-shadow:none;margin:0;max-width:none;border-radius:0}.tools{display:none}@page{margin:8mm}
 .band{padding-top:18px;padding-bottom:16px}.parties{padding-top:16px}.due{padding:10px 16px}table{margin-top:14px}td{padding:8px 10px}.below{padding-top:14px;padding-bottom:14px}.blk{margin-bottom:10px}.sign{margin-top:12px}}
</style>
</head>
<body>
<?php if (!$v || !$c): ?>
<div class="miss"><h1>Invoice not found</h1><p>Please check the link in your message, or call <?= e($co) ?> on <a href="tel:<?= e($phoneDigits) ?>"><?= e(biz('phone')) ?></a>.</p></div>
<?php else: $stamp = stamp_data_uri(); ?>
<main class="paper">
  <header class="band pad">
    <div class="co">
      <svg viewBox="340 -10 860 430" aria-hidden="true"><path fill="#f75d1f" d="M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z"/></svg>
      <div>
        <h1><?= e($co) ?></h1>
        <p><?= e(biz('address')) ?><br>Phone no.: <?= e(biz('phone')) ?> · Email: <?= e(biz('email')) ?>
        <?php if (biz('gstin') !== ''): ?><br>GSTIN: <b><?= e(biz('gstin')) ?></b><?php endif ?><?php if (biz('state') !== ''): ?> · State: <?= e(biz('state')) ?><?php endif ?></p>
      </div>
    </div>
    <div class="title"><small><?= $gst ? 'Tax Invoice' : 'Invoice' ?></small><strong><?= e($inv['no']) ?></strong><span>Date: <?= e(dmy($inv['date'])) ?></span></div>
  </header>

  <section class="parties pad">
    <div class="box">
      <span class="lbl">Bill To</span>
      <b class="name"><?= e(mb_strtoupper($c['name'])) ?></b>
      <p><?= e(trim(($c['house'] ?? '') . ', ' . $c['address'], ', ')) ?><br>Contact No.: <?= e($c['phone']) ?>
      <?php if (!empty($c['gstin'])): ?><br>GSTIN Number: <b><?= e($c['gstin']) ?></b><?php endif ?></p>
    </div>
    <div class="box">
      <span class="lbl">Invoice Details</span>
      <dl class="kv">
        <dt>Invoice No.</dt><dd><?= e($inv['no']) ?></dd>
        <dt>Date</dt><dd><?= e(dmy($inv['date'])) ?></dd>
        <?php if (!$paid && !empty($inv['due'])): ?><dt>Due Date</dt><dd><?= e(dmy($inv['due'])) ?></dd><?php endif ?>
        <?php if (!empty($inv['pos'])): ?><dt>Place of Supply</dt><dd><?= e($inv['pos']) ?></dd><?php endif ?>
      </dl>
    </div>
  </section>

  <div class="pad">
    <div class="due<?= $paid ? ' paid' : '' ?>">
      <div><span class="lbl"><?= $paid ? 'Amount paid' : 'Amount due' ?></span><strong><?= e(inr($t['total'])) ?></strong></div>
      <em><?= $paid ? '✓ Payment received' : (!empty($inv['due']) ? 'Please pay by ' . e(date('j M Y', strtotime($inv['due']))) : 'Payment due') ?></em>
    </div>

    <table>
      <thead><tr><th>#</th><th>Item name</th><th>HSN/ SAC</th><th class="n">Qty</th><th class="n">Price/ unit</th><?php if ($gst): ?><th class="n">GST</th><?php endif ?><th class="n">Amount</th></tr></thead>
      <tbody>
      <?php $qsum = 0; foreach ($lines as $i => $l): $tax = round($l['a'] * $t['rate'] / 100, 2); $qsum += $l['q']; ?>
        <tr>
          <td class="num"><?= $i + 1 ?></td>
          <td class="item"><?= e($l['d']) ?></td>
          <td data-l="HSN/SAC"><?= e($l['s']) ?></td>
          <td class="n" data-l="Qty"><?= e(qty($l['q'])) ?></td>
          <td class="n" data-l="Price/unit"><?= e(inr($l['p'])) ?></td>
          <?php if ($gst): ?><td class="n" data-l="GST"><?= e(inr($tax)) ?> <small>(<?= e(pct($t['rate'])) ?>)</small></td><?php endif ?>
          <td class="n amount"><?= e(inr($l['a'] + $tax)) ?></td>
        </tr>
      <?php endforeach ?>
        <tr class="tot"><td></td><td>Total</td><td></td><td class="n"><?= e(qty($qsum)) ?></td><td></td><?php if ($gst): ?><td class="n"><?= e(inr($t['tax'])) ?></td><?php endif ?><td class="n"><?= e(inr($t['total'])) ?></td></tr>
      </tbody>
    </table>
  </div>

  <section class="below pad">
    <div>
      <div class="blk"><span class="lbl">Invoice Amount In Words</span><p class="words"><?= e(in_words($t['total'])) ?></p></div>
      <?php if (($inv['note'] ?? '') !== ''): ?><div class="blk"><span class="lbl">Description</span><p><?= e($inv['note']) ?></p></div><?php endif ?>
      <?php if (biz('terms') !== ''): ?><div class="blk"><span class="lbl">Terms And Conditions</span><p><?= e(biz('terms')) ?></p></div><?php endif ?>
      <?php if (!$paid && $hasBank): ?>
      <div class="pay"><span class="lbl">Pay To</span><dl class="kv">
        <?php if (biz('bank') !== ''): ?><dt>Bank Name</dt><dd><?= e(biz('bank')) ?></dd><?php endif ?>
        <?php if (biz('account') !== ''): ?><dt>Account No.</dt><dd><?= e(biz('account')) ?></dd><?php endif ?>
        <?php if (biz('ifsc') !== ''): ?><dt>IFSC code</dt><dd><?= e(biz('ifsc')) ?></dd><?php endif ?>
        <?php if (biz('holder') !== ''): ?><dt>Account Holder</dt><dd><?= e(biz('holder')) ?></dd><?php endif ?>
        <?php if (biz('upi') !== ''): ?><dt>UPI ID</dt><dd><?= e(biz('upi')) ?></dd><?php endif ?>
      </dl></div>
      <?php endif ?>
    </div>
    <div>
      <div class="sums">
        <p><span>Sub Total</span><span><?= e(inr($t['sub'])) ?></span></p>
        <?php if ($gst): ?>
        <p><span>CGST@<?= e(pct($t['rate'] / 2)) ?></span><span><?= e(inr($t['tax'] / 2)) ?></span></p>
        <p><span>SGST@<?= e(pct($t['rate'] / 2)) ?></span><span><?= e(inr($t['tax'] / 2)) ?></span></p>
        <?php endif ?>
        <p class="grand"><span>Total</span><span><?= e(inr($t['total'])) ?></span></p>
        <?php if ($paid): ?><p><span>Received</span><span><?= e(inr($t['total'])) ?></span></p><p class="bal"><span>Balance</span><span><?= e(inr(0)) ?></span></p><?php endif ?>
      </div>
      <div class="sign">
        <p>For: <?= e(mb_strtoupper($co)) ?></p>
        <?php if ($stamp !== ''): ?><img src="<?= e($stamp) ?>" alt="Stamp and signature"><?php else: ?><div class="space"></div><?php endif ?>
        <b>Authorized Signatory</b>
      </div>
    </div>
  </section>
  <footer class="foot pad">Thank you for choosing <?= e($co) ?>.</footer>
</main>
<div class="tools"><button onclick="print()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Print or save as PDF</button><a href="https://wa.me/91<?= e(substr($phoneDigits, -10)) ?>"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.3-.8-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.2.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l2 .9c.3.2.5.2.5.3.1.2.1.7-.1 1.1z"/></svg>Question? WhatsApp us</a></div>
<?php endif ?>
</body>
</html>
