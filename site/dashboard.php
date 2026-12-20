<?php
// Maxcure dashboard
// Log in, add a client and their service visit, then move the visit through
//   Planned -> Completed -> Payment requested -> Payment received
// After each step the dashboard offers a ready WhatsApp message for the client.
// Records are saved in one file, dashboard.json, in the private nivaar-data folder
// next to public_html (the same folder that keeps the website's enquiries).
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');

// Demo login. Change both before real customers' details go in.
const USER = 'nivaar';
const PASS = 'nivaar';
const PHONE = '72079 89304';

const STATUS = ['planned' => 'Planned', 'completed' => 'Completed', 'pay_requested' => 'Payment requested', 'paid' => 'Payment received'];
const NEXT = ['planned' => ['completed', 'Mark completed'], 'completed' => ['pay_requested', 'Request payment'], 'pay_requested' => ['paid', 'Mark paid']];
const SERVICES = ['Termite control', 'Cockroach control', 'Rats and mice', 'Bed bugs', 'Mosquito control', 'House flies', 'Wood borer', 'Honey bee removal', 'Bird netting', 'Ant control', 'General pest control', 'Other'];
const KINDS = ['New service', 'Complaint', 'Annual contract (AMC)', 'Follow-up'];
const KIND_TAG = ['New service' => ['new', 'New'], 'Complaint' => ['complaint', 'Complaint'], 'Annual contract (AMC)' => ['amc', 'AMC'], 'Follow-up' => ['follow', 'Follow-up']];
const REPEAT = [0 => 'Does not repeat', 1 => 'Every month', 3 => 'Every 3 months', 4 => 'Every 4 months', 6 => 'Every 6 months', 12 => 'Every year'];

$DIR = getenv('ENQUIRY_DIR') ?: dirname($_SERVER['DOCUMENT_ROOT']) . '/nivaar-data';
$FILE = $DIR . '/dashboard.json';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
session_name('maxcure_dash');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

/* ---------- small helpers ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function go(string $q = ''): never { header('Location: dashboard.php' . ($q ? '?' . $q : '')); exit; }
function flash(string $t): void { $_SESSION['flash'] = $t; }
function field(string $k, int $max = 120): string {
    $v = $_POST[$k] ?? '';
    return is_string($v) ? trim(mb_substr(preg_replace('/\p{C}+/u', ' ', $v) ?? '', 0, $max)) : '';
}
function nice_date(string $d): string { return $d ? date('j M Y', strtotime($d)) : ''; }
function add_months(string $d, int $n): string {          // 31 Jan + 1 month = 28 Feb, not 3 Mar
    $t = new DateTime($d);
    $day = (int)$t->format('j');
    $t->modify('first day of this month')->modify("+$n month");
    $t->setDate((int)$t->format('Y'), (int)$t->format('n'), min($day, (int)$t->format('t')));
    return $t->format('Y-m-d');
}
function wa_number(string $p): string {                      // 98480 12345 -> 919848012345
    $d = preg_replace('/\D/', '', $p);
    if (strlen($d) === 11 && $d[0] === '0') $d = substr($d, 1);
    return strlen($d) === 10 ? '91' . $d : $d;
}

/* ---------- saving and reading the records ---------- */
function blank(): array { return ['next' => 1, 'clients' => [], 'visits' => [], 'hidden' => []]; }
function load(): array {
    global $FILE;
    $d = is_file($FILE) ? json_decode((string)file_get_contents($FILE), true) : null;
    return is_array($d) ? $d + blank() : blank();
}
// Every change goes through here: the file is locked, changed and written back in one go.
function change(callable $fn) {
    global $DIR, $FILE;
    if (!is_dir($DIR) && !@mkdir($DIR, 0700, true)) { flash('Could not save. The data folder is missing.'); go(); }
    $h = fopen($FILE, 'c+');
    flock($h, LOCK_EX);
    $d = json_decode(stream_get_contents($h) ?: '', true);
    $d = is_array($d) ? $d + blank() : blank();
    $out = $fn($d);
    ftruncate($h, 0); rewind($h);
    fwrite($h, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fflush($h); flock($h, LOCK_UN); fclose($h);
    return $out;
}
// Changes a visit's status and notes when it happened. A repeating visit that is
// completed gets its next visit planned automatically.
function set_status(array &$d, string $id, string $s): void {
    $v = &$d['visits'][$id];
    if ($v['status'] === $s) return;
    $v['status'] = $s;
    $v['log'][] = [$s, date('Y-m-d H:i')];
    if ($s === 'completed' && $v['repeat'] > 0 && empty($v['next_id'])) {
        $n = (string)$d['next']++;
        $d['visits'][$n] = ['id' => $n, 'client' => $v['client'], 'service' => $v['service'], 'kind' => $v['kind'],
            'date' => add_months($v['date'], (int)$v['repeat']), 'status' => 'planned', 'amount' => $v['amount'],
            'repeat' => $v['repeat'], 'note' => '', 'log' => [['planned', date('Y-m-d H:i')]]];
        $v['next_id'] = $n;
        flash('Next visit planned automatically for ' . nice_date($d['visits'][$n]['date']) . '.');
    }
}

/* ---------- the WhatsApp message for each status ---------- */
function message(array $d, array $v): string {
    $c = $d['clients'][$v['client']];
    $rs = $v['amount'] !== '' ? ' of Rs. ' . $v['amount'] : '';
    $date = nice_date($v['date']);
    $where = trim($c['house'] . ', ' . $c['address'], ', ');
    switch ($v['status']) {
        case 'planned':
            return "Hello {$c['name']}, this is Maxcure Pest Control. Your {$v['service']} visit is planned for $date at $where. Our technician will call you before coming. To change the date, call " . PHONE . '.';
        case 'completed':
            $next = !empty($v['next_id']) && isset($d['visits'][$v['next_id']]) ? ' Your next visit is planned for ' . nice_date($d['visits'][$v['next_id']]['date']) . '.' : '';
            return "Hello {$c['name']}, your {$v['service']} service was completed on $date. Please follow the safety advice our technician gave you.$next Thank you for choosing Maxcure Pest Control.";
        case 'pay_requested':
            return "Hello {$c['name']}, the payment$rs for your {$v['service']} service on $date is now due. You can pay by UPI, bank transfer or cash. For any question, call " . PHONE . '. Thank you, Maxcure Pest Control.';
        default:
            return "Hello {$c['name']}, we have received your payment$rs for the {$v['service']} service on $date. Thank you for choosing Maxcure Pest Control.";
    }
}

/* ---------- website requests (from the contact form) ---------- */
function requests(array $d): array {
    global $DIR;
    $f = $DIR . '/enquiries.csv';
    if (!is_file($f) || !($h = fopen($f, 'r'))) return [];
    $head = fgetcsv($h, null, ',', '"', '');
    $out = [];
    while (($r = fgetcsv($h, null, ',', '"', '')) !== false) {
        if (!$head || count($r) !== count($head)) continue;
        $r = array_combine($head, array_map(fn($x) => ltrim($x, "'"), $r));
        $k = substr(sha1(implode('|', $r)), 0, 12);
        if (!in_array($k, $d['hidden'], true)) $out[$k] = $r;
    }
    fclose($h);
    return array_slice(array_reverse($out, true), 0, 10, true);
}

/* ---------- sample records, so the demo is not empty ---------- */
function sample(array &$d): void {
    $t = fn(int $days) => date('Y-m-d', strtotime("$days days"));
    $rows = [
        ['Ravi Kumar (sample)', '90000 00001', 'Flat 302, Sai Residency', 'Nizampet', 'Cockroach control', 'New service', $t(1), 'planned', '1500', 0],
        ['Lakshmi Hostel (sample)', '90000 00002', 'Plot 14', 'Pragathi Nagar', 'Bed bugs', 'Complaint', $t(0), 'planned', '4000', 0],
        ['Green Leaf Restaurant (sample)', '90000 00003', 'Shop 5, Main Road', 'Kukatpally', 'General pest control', 'Annual contract (AMC)', $t(-2), 'completed', '6000', 3],
        ['Anitha Reddy (sample)', '90000 00004', 'H.No 7-45', 'Bachupally', 'Termite control', 'New service', $t(-6), 'pay_requested', '12000', 12],
        ['Suresh Traders (sample)', '90000 00005', 'Godown 2', 'Miyapur', 'Rats and mice', 'Follow-up', $t(-12), 'paid', '2500', 0],
    ];
    foreach ($rows as [$name, $phone, $house, $addr, $svc, $kind, $date, $st, $amt, $rep]) {
        $c = (string)$d['next']++;
        $d['clients'][$c] = ['id' => $c, 'name' => $name, 'phone' => $phone, 'house' => $house, 'address' => $addr, 'created' => date('Y-m-d H:i')];
        $v = (string)$d['next']++;
        $d['visits'][$v] = ['id' => $v, 'client' => $c, 'service' => $svc, 'kind' => $kind, 'date' => $date, 'status' => 'planned',
            'amount' => $amt, 'repeat' => $rep, 'note' => '', 'log' => [['planned', date('Y-m-d H:i')]]];
        foreach (array_keys(STATUS) as $s) { if ($s === 'planned') { if ($st === 'planned') break; continue; } set_status($d, $v, $s); if ($s === $st) break; }
    }
    unset($_SESSION['flash']);
}

/* ---------- log in and out ---------- */
$in = !empty($_SESSION['in']);
if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16));
$TOKEN = $_SESSION['t'];
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals($TOKEN, (string)($_POST['t'] ?? ''))) { flash('The page was open too long. Please try again.'); go(); }
    $do = (string)($_POST['do'] ?? '');

    if ($do === 'login') {
        $tries = array_filter($_SESSION['tries'] ?? [], fn($x) => $x > time() - 900);
        if (count($tries) >= 5) $error = 'Too many tries. Wait 15 minutes and try again.';
        elseif (hash_equals(USER, field('user')) && hash_equals(PASS, (string)($_POST['pass'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['in'] = true; unset($_SESSION['tries']);
            go();
        } else { sleep(1); $tries[] = time(); $error = 'Wrong username or password.'; }
        $_SESSION['tries'] = $tries;
    }
    elseif (!$in) go();
    elseif ($do === 'logout') { session_destroy(); go(); }

    // Add a new client and visit, or save changes to one
    elseif ($do === 'save') {
        $f = ['name' => field('name', 80), 'phone' => field('phone', 20), 'house' => field('house', 80), 'address' => field('address', 160),
              'service' => field('service', 60), 'kind' => field('kind', 40), 'date' => field('date', 10), 'status' => field('status', 20),
              'amount' => preg_replace('/[^0-9.]/', '', field('amount', 12)), 'repeat' => (int)field('repeat', 3), 'note' => field('note', 500)];
        $bad = [];
        if ($f['name'] === '') $bad[] = 'name';
        if (strlen(preg_replace('/\D/', '', $f['phone'])) < 10) $bad[] = 'a 10-digit WhatsApp number';
        if ($f['address'] === '') $bad[] = 'address or area';
        if (!in_array($f['service'], SERVICES, true)) $bad[] = 'service';
        if (!in_array($f['kind'], KINDS, true)) $bad[] = 'type of visit';
        if (!DateTime::createFromFormat('!Y-m-d', $f['date'])) $bad[] = 'date';
        if (!isset(STATUS[$f['status']])) $f['status'] = 'planned';
        if (!isset(REPEAT[$f['repeat']])) $f['repeat'] = 0;
        if ($bad) { $_SESSION['form'] = $_POST; flash('Please fill in: ' . implode(', ', $bad) . '.'); go('form=' . urlencode(field('vid', 12) ?: 'new') . '&again=' . urlencode(field('cid', 12)) . '&req=' . urlencode(field('req', 12))); }

        [$id, $isNew] = change(function (&$d) use ($f) {
            $vid = field('vid', 12);
            $cid = isset($d['visits'][$vid]) ? $d['visits'][$vid]['client'] : field('cid', 12);
            if (!isset($d['clients'][$cid])) {                // same phone number = same client
                $cid = '';
                foreach ($d['clients'] as $c) if (wa_number($c['phone']) === wa_number($f['phone'])) $cid = $c['id'];
            }
            if ($cid === '') { $cid = (string)$d['next']++; $d['clients'][$cid] = ['id' => $cid, 'created' => date('Y-m-d H:i')]; }
            $d['clients'][$cid] = ['name' => $f['name'], 'phone' => $f['phone'], 'house' => $f['house'], 'address' => $f['address']] + $d['clients'][$cid];
            $isNew = !isset($d['visits'][$vid]);
            if ($isNew) { $vid = (string)$d['next']++; $d['visits'][$vid] = ['id' => $vid, 'client' => $cid, 'status' => 'planned', 'log' => [['planned', date('Y-m-d H:i')]]]; }
            foreach (['service', 'kind', 'date', 'amount', 'repeat', 'note'] as $k) $d['visits'][$vid][$k] = $f[$k];
            $req = field('req', 12);
            if ($req !== '' && !in_array($req, $d['hidden'], true)) $d['hidden'][] = $req;
            $before = $d['visits'][$vid]['status'];
            set_status($d, $vid, $f['status']);
            return [$vid, $isNew || $before !== $f['status']];
        });
        if ($isNew) go('msg=' . $id);                         // offer the WhatsApp message straight away
        $back = field('back', 12);
        if ($back !== '' && isset(load()['visits'][$back])) { flash('Date changed. The message below now uses the new date.'); go('msg=' . $back); }
        flash('Saved.'); go('client=' . load()['visits'][$id]['client']);
    }

    // The one-tap button on each row: Planned -> Completed -> Payment requested -> Payment received
    elseif ($do === 'status') {
        $vid = field('vid', 12); $s = field('status', 20);
        if (isset(STATUS[$s])) change(function (&$d) use ($vid, $s) { if (isset($d['visits'][$vid])) set_status($d, $vid, $s); });
        go('msg=' . urlencode($vid));
    }
    elseif ($do === 'delete') {
        if (($_POST['sure'] ?? '') !== 'yes') { flash('Tick the box to confirm, then press Delete.'); go('form=' . urlencode(field('vid', 12))); }
        change(function (&$d) {
            $vid = field('vid', 12);
            if (!isset($d['visits'][$vid])) return;
            $cid = $d['visits'][$vid]['client'];
            unset($d['visits'][$vid]);
            if (!array_filter($d['visits'], fn($v) => $v['client'] === $cid)) unset($d['clients'][$cid]);
        });
        flash('Visit deleted.'); go();
    }
    elseif ($do === 'hide') { change(function (&$d) { $d['hidden'][] = field('req', 12); }); go(); }
    elseif ($do === 'sample') { change(function (&$d) { if (!$d['visits']) sample($d); }); flash('Sample records added. Delete them before real use.'); go(); }
    else go();
}

$D = $in ? load() : blank();
$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$today = date('Y-m-d');

function chip(string $s): string { return '<span class="chip ' . e($s) . '">' . e(STATUS[$s]) . '</span>'; }
function tags(array $v): string {          // coloured labels: type of visit, and repeat
    [$cls, $label] = KIND_TAG[$v['kind']] ?? ['new', $v['kind']];
    $t = '<span class="tag ' . $cls . '">' . e($label) . '</span>';
    if ($v['repeat']) $t .= '<span class="tag repeat">↻ ' . e(REPEAT[$v['repeat']]) . '</span>';
    return $t;
}
function when(array $v, string $today): string {
    if ($v['status'] !== 'planned') return '';
    if ($v['date'] === $today) return ' <span class="flag today">Today</span>';
    return $v['date'] < $today ? ' <span class="flag late">Overdue</span>' : '';
}
function hidden_fields(string $do, array $more = []): string {
    global $TOKEN;
    $h = '<input type="hidden" name="t" value="' . e($TOKEN) . '"><input type="hidden" name="do" value="' . e($do) . '">';
    foreach ($more as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h;
}
function options(array $list, string $sel, bool $keys = false): string {
    $o = '';
    foreach ($list as $k => $v) { $val = $keys ? (string)$k : $v; $o .= '<option value="' . e($val) . '"' . ($val === $sel ? ' selected' : '') . '>' . e($v) . '</option>'; }
    return $o;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Dashboard · Maxcure Pest Control</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='340 -10 860 430'%3E%3Cpath fill='%23f75d1f' d='M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z'/%3E%3C/svg%3E">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400..700&display=swap">
<link rel="stylesheet" href="dash.css?v=<?= e(substr(md5_file(__DIR__ . '/dash.css') ?: '', 0, 8)) ?>">
</head>
<body>
<header class="bar">
  <a class="brand" href="dashboard.php"><svg viewBox="340 -10 860 430" aria-hidden="true"><path fill="#f75d1f" d="M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z"/></svg><span>Maxcure<br><b>Dashboard</b></span></a>
  <?php if ($in): ?>
  <nav><a class="btn main" href="?form=new">+ Add client</a><form method="post"><?= hidden_fields('logout') ?><button class="btn plain">Log out</button></form></nav>
  <?php else: ?><a class="site" href="index.html">Back to website</a><?php endif ?>
</header>
<main>
<?php if ($flash): ?><p class="note"><?= e($flash) ?></p><?php endif ?>

<?php if (!$in): /* ---------------- login ---------------- */ ?>
<form class="card login" method="post">
  <h1>Dashboard login</h1>
  <p class="soft">For Maxcure staff. Demo login: <b>nivaar</b> / <b>nivaar</b></p>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?>
  <?= hidden_fields('login') ?>
  <label>Username<input name="user" autocomplete="username" required autofocus></label>
  <label>Password<input name="pass" type="password" autocomplete="current-password" required></label>
  <button class="btn main wide">Log in</button>
</form>

<?php elseif (isset($_GET['msg'], $D['visits'][$_GET['msg']])): /* ---------- WhatsApp message ---------- */
  $v = $D['visits'][$_GET['msg']]; $c = $D['clients'][$v['client']]; $text = message($D, $v); $num = wa_number($c['phone']); ?>
<section class="card send">
  <p class="soft">Status is now <?= chip($v['status']) ?></p>
  <?php if ($v['status'] === 'completed' && !empty($v['next_id']) && isset($D['visits'][$v['next_id']])): ?>
  <div class="next"><span>↻ Next visit planned for <b><?= e(nice_date($D['visits'][$v['next_id']]['date'])) ?></b></span><a class="btn plain" href="?form=<?= e($v['next_id']) ?>&back=<?= e($v['id']) ?>">Change date</a></div>
  <?php elseif ($v['status'] === 'completed'): ?>
  <div class="next"><span>No next visit planned for this client.</span><a class="btn plain" href="?form=new&again=<?= e($c['id']) ?>">Plan next visit</a></div>
  <?php endif ?>
  <h1>Send a WhatsApp message to <?= e($c['name']) ?>?</h1>
  <p class="soft">You can change the message before sending. It goes to <?= e($c['phone']) ?>.</p>
  <textarea id="text" rows="6"><?= e($text) ?></textarea>
  <div class="row">
    <a id="wa" class="btn wa" target="_blank" rel="noopener" data-num="<?= e($num) ?>" href="https://wa.me/<?= e($num) ?>?text=<?= rawurlencode($text) ?>">Send on WhatsApp</a>
    <a class="btn plain" href="dashboard.php?tab=<?= e($v['status']) ?>">Skip, back to the list</a>
  </div>
</section>
<script>
const t=document.getElementById('text'),w=document.getElementById('wa');
w.addEventListener('click',()=>{w.href='https://wa.me/'+w.dataset.num+'?text='+encodeURIComponent(t.value)});
</script>

<?php elseif (isset($_GET['form'])): /* ---------------- add or edit ---------------- */
  $vid = (string)$_GET['form']; $v = $D['visits'][$vid] ?? null; $old = $_SESSION['form'] ?? null; unset($_SESSION['form']);
  $cid = $v['client'] ?? (string)($_GET['again'] ?? ''); $c = $D['clients'][$cid] ?? null; if (!$c) $cid = '';
  $rq = isset($_GET['req']) ? (requests($D)[$_GET['req']] ?? null) : null;
  $val = fn($k, $def = '') => (string)($old[$k] ?? $v[$k] ?? $c[$k] ?? $def);
  $name = $val('name', $rq['Name'] ?? ''); $phone = $val('phone', $rq['Phone'] ?? ''); $addr = $val('address', $rq['Area'] ?? '');
  $svc = $val('service', in_array($rq['Service'] ?? '', SERVICES, true) ? $rq['Service'] : ''); ?>
<form class="card" method="post">
  <h1><?= $v ? 'Edit visit' : ($c ? 'Plan another visit for ' . e($c['name']) : 'Add a client and visit') ?></h1>
  <?php if ($rq): ?><p class="soft">From a website request. Their message: “<?= e($rq['Message'] ?: '—') ?>”</p><?php endif ?>
  <?= hidden_fields('save', ['vid' => $v ? $vid : '', 'cid' => $cid, 'req' => $rq ? (string)$_GET['req'] : '', 'back' => (string)($_GET['back'] ?? '')]) ?>
  <fieldset><legend>1. Client</legend>
    <div class="grid">
      <label>Name *<input name="name" value="<?= e($name) ?>" required></label>
      <label>WhatsApp number *<input name="phone" type="tel" inputmode="tel" placeholder="98480 12345" value="<?= e($phone) ?>" required></label>
      <label>House or flat number<input name="house" placeholder="Flat 302, Sai Residency" value="<?= e($val('house')) ?>"></label>
      <label>Address or area *<input name="address" placeholder="Nizampet" value="<?= e($addr) ?>" required></label>
    </div>
  </fieldset>
  <fieldset><legend>2. Service visit</legend>
    <div class="grid">
      <label>Service *<select name="service" required><option value="">Choose</option><?= options(SERVICES, $svc) ?></select></label>
      <label>Type of visit *<select name="kind"><?= options(KINDS, $val('kind', 'New service')) ?></select></label>
      <label>Date (planned or done) *<input name="date" type="date" value="<?= e($val('date', $today)) ?>" required></label>
      <label>Status<select name="status"><?= options(STATUS, $val('status', 'planned'), true) ?></select></label>
      <label>Amount in rupees<input name="amount" inputmode="decimal" placeholder="1500" value="<?= e($val('amount')) ?>"></label>
      <label>Repeat<select name="repeat"><?= options(REPEAT, $val('repeat', '0'), true) ?></select><small>For contracts. When this visit is completed, the next one is planned for you.</small></label>
    </div>
    <label>Note<input name="note" placeholder="Kitchen and bathrooms. Call before coming." value="<?= e($val('note')) ?>"></label>
  </fieldset>
  <div class="row"><button class="btn main">Save</button><a class="btn plain" href="<?= isset($_GET['back']) ? '?msg=' . e($_GET['back']) : 'dashboard.php' ?>">Cancel</a></div>
</form>
<?php if ($v): ?>
<form class="card danger" method="post">
  <?= hidden_fields('delete', ['vid' => $vid]) ?>
  <label class="tick"><input type="checkbox" name="sure" value="yes"> Yes, delete this visit</label>
  <button class="btn plain">Delete</button>
</form>
<?php endif ?>

<?php elseif (isset($_GET['client'], $D['clients'][$_GET['client']])): /* ---------------- client history ---------------- */
  $c = $D['clients'][$_GET['client']];
  $vs = array_filter($D['visits'], fn($v) => $v['client'] === $c['id']);
  uasort($vs, fn($a, $b) => strcmp($b['date'], $a['date'])); ?>
<p><a href="dashboard.php">← All visits</a></p>
<section class="card">
  <h1><?= e($c['name']) ?></h1>
  <p class="soft"><?= e(trim($c['house'] . ', ' . $c['address'], ', ')) ?> · <?= e($c['phone']) ?> · Client since <?= e(nice_date($c['created'])) ?></p>
  <div class="row"><a class="btn main" href="?form=new&again=<?= e($c['id']) ?>">+ Plan another visit</a><a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/<?= e(wa_number($c['phone'])) ?>">WhatsApp</a></div>
</section>
<h2>History (<?= count($vs) ?> visit<?= count($vs) === 1 ? '' : 's' ?>)</h2>
<?php foreach ($vs as $v): ?>
<article class="card visit <?= e($v['status']) ?>">
  <div class="top"><b><?= e(nice_date($v['date'])) ?></b> <?= chip($v['status']) ?><?= tags($v) ?><?= when($v, $today) ?></div>
  <p><?= e($v['service']) ?><?= $v['amount'] !== '' ? ' · Rs. ' . e($v['amount']) : '' ?></p>
  <?php if ($v['note']): ?><p class="soft"><?= e($v['note']) ?></p><?php endif ?>
  <ol class="log"><?php foreach ($v['log'] as [$s, $at]): ?><li><?= e(STATUS[$s] ?? $s) ?> <span><?= e(date('j M Y, g:i a', strtotime($at))) ?></span></li><?php endforeach ?></ol>
  <div class="row"><?php if (isset(NEXT[$v['status']])): ?><form method="post"><?= hidden_fields('status', ['vid' => $v['id'], 'status' => NEXT[$v['status']][0]]) ?><button class="btn main"><?= e(NEXT[$v['status']][1]) ?></button></form><?php endif ?>
  <a class="btn plain" href="?msg=<?= e($v['id']) ?>">Message</a><a class="btn plain" href="?form=<?= e($v['id']) ?>">Edit</a></div>
</article>
<?php endforeach ?>

<?php else: /* ---------------- main list ---------------- */
  $tab = $_GET['tab'] ?? 'planned';
  if (!isset(STATUS[$tab]) && $tab !== 'all') $tab = 'planned';
  $q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
  $type = (string)($_GET['type'] ?? '');
  $types = ['new' => 'New', 'complaint' => 'Complaint', 'amc' => 'AMC', 'follow' => 'Follow-up', 'repeat' => '↻ Repeating'];
  if (!isset($types[$type])) $type = '';
  $is = fn($v) => $type === '' || ($type === 'repeat' ? $v['repeat'] > 0 : (KIND_TAG[$v['kind']][0] ?? '') === $type);
  $count = array_fill_keys(array_keys(STATUS), 0);
  foreach ($D['visits'] as $v) if ($is($v)) $count[$v['status']]++;
  $list = array_filter($D['visits'], function ($v) use ($tab, $q, $D, $is) {
      if (!$is($v)) return false;
      if ($q !== '') { $c = $D['clients'][$v['client']]; return str_contains(mb_strtolower(implode(' ', [$c['name'], $c['phone'], $c['house'], $c['address'], $v['service'], $v['kind']])), $q); }
      return $tab === 'all' || $v['status'] === $tab;
  });
  uasort($list, fn($a, $b) => $tab === 'planned' && $q === '' ? strcmp($a['date'], $b['date']) : strcmp($b['date'], $a['date']));
  $reqs = requests($D); ?>
<h1>Dashboard</h1>
<p class="soft steps"><b>How it works:</b> 1. Add a client and their visit. 2. Press the orange button as the work moves on: completed, payment requested, payment received. 3. After each step, send the ready WhatsApp message, or skip it.</p>
<p class="key"><b>Colours:</b> <?= chip('planned') ?> <?= chip('completed') ?> <?= chip('pay_requested') ?> <?= chip('paid') ?> <span class="flag today">Today</span> <span class="flag late">Overdue</span></p>

<?php if ($reqs): ?>
<section class="card reqs">
  <h2>New requests from the website (<?= count($reqs) ?>)</h2>
  <?php foreach ($reqs as $k => $r): ?>
  <div class="req"><div><b><?= e($r['Name']) ?></b> · <?= e($r['Phone']) ?> · <?= e($r['Area']) ?><br><span class="soft"><?= e($r['Service']) ?> · <?= e($r['Property']) ?> · <?= e($r['Time']) ?><?= $r['Message'] !== '' ? ' · “' . e(mb_strimwidth($r['Message'], 0, 90, '…')) . '”' : '' ?></span></div>
    <div class="row"><a class="btn main" href="?form=new&req=<?= e($k) ?>">Add as client</a><form method="post"><?= hidden_fields('hide', ['req' => $k]) ?><button class="btn plain">Hide</button></form></div></div>
  <?php endforeach ?>
</section>
<?php endif ?>

<div class="tools">
  <nav class="tabs">
    <?php foreach (STATUS as $s => $label): ?><a class="<?= $tab === $s && $q === '' ? 'on' : '' ?>" href="?tab=<?= e($s) ?>&type=<?= e($type) ?>"><?= e($label) ?> <span><?= $count[$s] ?></span></a><?php endforeach ?>
    <a class="<?= $tab === 'all' && $q === '' ? 'on' : '' ?>" href="?tab=all&type=<?= e($type) ?>">All <span><?= array_sum($count) ?></span></a>
  </nav>
  <nav class="types"><span class="soft">Show:</span>
    <a class="<?= $type === '' ? 'on' : '' ?>" href="?tab=<?= e($tab) ?>">Every type</a>
    <?php foreach ($types as $k => $label): ?><a class="tag <?= e($k) ?><?= $type === $k ? ' on' : '' ?>" href="?tab=<?= e($tab) ?>&type=<?= e($k) ?>"><?= e($label) ?></a><?php endforeach ?>
  </nav>
  <form class="search" method="get"><input name="q" type="search" placeholder="Search name, phone, area" value="<?= e($_GET['q'] ?? '') ?>"><button class="btn plain">Search</button></form>
</div>

<?php if (!$list): ?>
<section class="card empty">
  <?php if (!$D['visits']): ?>
  <p>No clients yet.</p>
  <div class="row"><a class="btn main" href="?form=new">+ Add your first client</a>
  <form method="post"><?= hidden_fields('sample') ?><button class="btn plain">Load 5 sample records</button></form></div>
  <?php else: ?><p><?= $q !== '' ? 'Nothing matches “' . e($_GET['q']) . '”.' : 'Nothing here right now.' ?></p><?php endif ?>
</section>
<?php endif ?>

<?php foreach ($list as $v): $c = $D['clients'][$v['client']]; ?>
<article class="card visit <?= e($v['status']) ?>">
  <div class="top"><b><?= e(nice_date($v['date'])) ?></b> <?= chip($v['status']) ?><?= tags($v) ?><?= when($v, $today) ?></div>
  <h3><a href="?client=<?= e($c['id']) ?>"><?= e($c['name']) ?></a></h3>
  <p><?= e(trim($c['house'] . ', ' . $c['address'], ', ')) ?> · <?= e($c['phone']) ?></p>
  <p class="soft"><?= e($v['service']) ?><?= $v['amount'] !== '' ? ' · Rs. ' . e($v['amount']) : '' ?></p>
  <div class="row">
    <?php if (isset(NEXT[$v['status']])): ?><form method="post"><?= hidden_fields('status', ['vid' => $v['id'], 'status' => NEXT[$v['status']][0]]) ?><button class="btn main"><?= e(NEXT[$v['status']][1]) ?></button></form><?php else: ?><span class="done">All done</span><?php endif ?>
    <a class="btn plain" href="?msg=<?= e($v['id']) ?>">Message</a>
    <a class="btn plain" href="?client=<?= e($c['id']) ?>">History</a>
    <a class="btn plain" href="?form=<?= e($v['id']) ?>">Edit</a>
  </div>
</article>
<?php endforeach ?>
<?php endif ?>
</main>
</body>
</html>
