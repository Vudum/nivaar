<?php
// Login and dashboard for the business staff
//
// VISITS     Add a customer and their service visit, then move the visit through
//            Planned -> Completed -> Payment requested -> Payment received.
//            After each step a ready WhatsApp message opens for the customer.
//            A planned visit can have its date changed, or be cancelled.
// INVOICES   "Request payment" first opens the invoice. The customer gets a link
//            to it in the WhatsApp message (invoice.php shows it to them).
// CUSTOMERS  Every customer with their last and next service. Filter them,
//            tick some, and send each one the same WhatsApp message.
//
// Everything is saved in one file, dashboard.json, in the private nivaar-data
// folder next to public_html (the folder that also keeps the website's enquiries).
// Company name, phone and invoice details are in business.php.
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
require __DIR__ . '/business.php';

// The login is not in this file. The first time the dashboard opens it asks
// for a username and password and keeps them (the password scrambled) in
// login.json in the private nivaar-data folder, so they never reach GitHub.

const STATUS = ['planned' => 'Planned', 'completed' => 'Completed', 'pay_requested' => 'Payment requested', 'paid' => 'Payment received', 'cancelled' => 'Cancelled'];
const FLOW = ['planned', 'completed', 'pay_requested', 'paid'];
const NEXT = ['planned' => ['completed', 'Mark completed'], 'completed' => ['pay_requested', 'Request payment'], 'pay_requested' => ['paid', 'Mark paid']];
const SERVICES = ['Termite control', 'Cockroach control', 'Rats and mice', 'Bed bugs', 'Mosquito control', 'House flies', 'Wood borer', 'Honey bee removal', 'Bird netting', 'Ant control', 'General pest control', 'Other'];
const KINDS = ['New service', 'Complaint', 'Annual contract (AMC)', 'Follow-up'];
const KIND_TAG = ['New service' => ['new', 'New'], 'Complaint' => ['complaint', 'Complaint'], 'Annual contract (AMC)' => ['amc', 'AMC'], 'Follow-up' => ['follow', 'Follow-up']];
const REPEAT = [0 => 'Does not repeat', 1 => 'Every month', 3 => 'Every 3 months', 4 => 'Every 4 months', 6 => 'Every 6 months', 12 => 'Every year'];
function templates(): array {
    $co = biz('company'); $ph = biz('phone');
    return [
        'Service reminder' => "Hello {name}, this is $co. Your last {last_service} service was on {last_date}. Would you like us to book your next visit? Reply here or call $ph.",
        'Monsoon check-up' => "Hello {name}, the rainy season brings mosquitoes, termites and cockroaches. Book a check-up with $co: reply here or call $ph.",
        'Thank you' => "Hello {name}, thank you for choosing $co. If you have any pest problem, reply here or call $ph.",
    ];
}

$DIR = data_dir();
$FILE = $DIR . '/dashboard.json';
$LOGIN = $DIR . '/login.json';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
session_name('maxcure_dash');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

/* ================= small helpers ================= */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function go(string $q = ''): never { header('Location: login.php' . ($q ? '?' . $q : '')); exit; }
function flash(string $t): void { $_SESSION['flash'] = $t; }
function field(string $k, int $max = 120): string {
    $v = $_POST[$k] ?? '';
    return is_string($v) ? trim(mb_substr(preg_replace('/[^\P{C}\n]/u', ' ', str_replace("\r", '', $v)) ?? '', 0, $max)) : '';
}
function nice_date(string $d): string { return $d ? date('j M Y', strtotime($d)) : ''; }
function nice_time(string $d): string { return date('j M, g:i a', strtotime($d)); }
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
function wa_link(string $phone, string $text): string { return 'https://wa.me/' . wa_number($phone) . '?text=' . rawurlencode($text); }
function where(array $c): string { return trim($c['house'] . ', ' . $c['address'], ', '); }
function wants_json(): bool { return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'); }

/* ================= saving and reading ================= */
function blank(): array { return ['next' => 1, 'inv_seq' => [], 'clients' => [], 'visits' => [], 'hidden' => []]; }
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
// Changes a visit's status and notes when. A repeating visit that is completed
// gets its next visit planned automatically.
function set_status(array &$d, string $id, string $s): void {
    $v = &$d['visits'][$id];
    if ($v['status'] === $s) return;
    $v['status'] = $s;
    $v['log'][] = [$s, date('Y-m-d H:i')];
    if ($s === 'completed' && $v['repeat'] > 0 && empty($v['next_id'])) {
        $n = (string)$d['next']++;
        $d['visits'][$n] = ['id' => $n, 'client' => $v['client'], 'service' => $v['service'], 'kind' => $v['kind'],
            'date' => add_months($v['date'], (int)$v['repeat']), 'status' => 'planned', 'amount' => $v['amount'],
            'repeat' => $v['repeat'], 'note' => '', 'log' => [['planned', date('Y-m-d H:i')]], 'sent' => []];
        $v['next_id'] = $n;
        flash('Next visit planned automatically for ' . nice_date($d['visits'][$n]['date']) . '.');
    }
}
// Last service, next visit and totals for one customer
function stats(array $D, string $cid): array {
    $last = null; $next = null; $count = 0; $paid = 0.0; $charged = 0.0; $contract = false;
    foreach ($D['visits'] as $v) {
        if ($v['client'] !== $cid || $v['status'] === 'cancelled') continue;
        $count++;
        if ($v['status'] === 'planned') {
            if (!$next || $v['date'] < $next['date']) $next = $v;
            if ($v['repeat'] > 0 || $v['kind'] === 'Annual contract (AMC)') $contract = true;
        } elseif (!$last || $v['date'] > $last['date']) $last = $v;
        if ($v['status'] !== 'planned') $charged += (float)$v['amount'];
        if ($v['status'] === 'paid') $paid += (float)$v['amount'];
    }
    return ['last' => $last, 'next' => $next, 'count' => $count, 'paid' => $paid, 'charged' => $charged, 'contract' => $contract];
}

/* ================= the WhatsApp message for each status ================= */
function message(array $d, array $v): string {
    $c = $d['clients'][$v['client']];
    $rs = $v['amount'] !== '' ? ' of ' . money($v['amount']) : '';
    $date = nice_date($v['date']);
    $co = biz('company'); $ph = biz('phone');
    $bill = !empty($v['invoice']) ? "\n\nYour invoice {$v['invoice']['no']}: " . invoice_link($v) : '';
    switch ($v['status']) {
        case 'planned':
            return "Hello {$c['name']}, this is $co. Your {$v['service']} visit is planned for $date at " . where($c) . '. Our technician will call you before coming. To change the date, call ' . $ph . '.';
        case 'completed':
            $next = !empty($v['next_id']) && ($d['visits'][$v['next_id']]['status'] ?? '') === 'planned' ? ' Your next visit is planned for ' . nice_date($d['visits'][$v['next_id']]['date']) . '.' : '';
            return "Hello {$c['name']}, your {$v['service']} service was completed on $date. Please follow the safety advice our technician gave you.$next Thank you for choosing $co.";
        case 'pay_requested':
            $due = !empty($v['invoice']['due']) ? ' Please pay by ' . nice_date($v['invoice']['due']) . '.' : '';
            return "Hello {$c['name']}, the payment$rs for your {$v['service']} service on $date is now due.$due " . biz('pay_note') . " For any question, call $ph. Thank you, $co.$bill";
        case 'paid':
            return "Hello {$c['name']}, we have received your payment$rs for the {$v['service']} service on $date. Thank you for choosing $co.$bill";
        default:
            return "Hello {$c['name']}, as you asked, your {$v['service']} visit on $date is cancelled." . (!empty($v['stopped']) ? ' Your repeat visits are stopped too.' : '') . " To book again, reply here or call $ph. Thank you, $co.";
    }
}
// A group message with {name}, {last_service} and {last_date} filled in for one customer
function fill(string $text, array $c, array $st): string {
    return strtr($text, ['{name}' => $c['name'], '{last_service}' => $st['last']['service'] ?? 'pest control',
        '{last_date}' => $st['last'] ? nice_date($st['last']['date']) : 'some time ago']);
}

/* ================= invoices ================= */
// The link the customer opens. It has a long random key, so nobody can guess another customer's invoice.
function invoice_link(array $v): string {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/invoice.php?k=' . $v['invoice']['key'];
}
function money($n): string { return 'Rs. ' . number_format((float)$n, (float)$n == floor((float)$n) ? 0 : 2); }

/* ================= website requests (from the contact form) ================= */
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

/* ================= sample records, so the demo is not empty ================= */
function sample(array &$d): void {
    $t = fn(int $days) => date('Y-m-d', strtotime("$days days"));
    $rows = [
        ['Ravi Kumar (sample)', '90000 00001', 'Flat 302, Sai Residency', 'Nizampet', 'Cockroach control', 'New service', $t(1), 'planned', '1500', 0],
        ['Lakshmi Hostel (sample)', '90000 00002', 'Plot 14', 'Pragathi Nagar', 'Bed bugs', 'Complaint', $t(0), 'planned', '4000', 0],
        ['Green Leaf Restaurant (sample)', '90000 00003', 'Shop 5, Main Road', 'Kukatpally', 'General pest control', 'Annual contract (AMC)', $t(-2), 'completed', '6000', 3],
        ['Anitha Reddy (sample)', '90000 00004', 'H.No 7-45', 'Bachupally', 'Termite control', 'New service', $t(-6), 'pay_requested', '12000', 12],
        ['Suresh Traders (sample)', '90000 00005', 'Godown 2', 'Miyapur', 'Rats and mice', 'Follow-up', $t(-12), 'paid', '2500', 0],
        ['Meena Apartments (sample)', '90000 00006', 'Block B', 'Nizampet', 'Mosquito control', 'New service', $t(-240), 'paid', '3000', 0],
    ];
    foreach ($rows as [$name, $phone, $house, $addr, $svc, $kind, $date, $st, $amt, $rep]) {
        $c = (string)$d['next']++;
        $d['clients'][$c] = ['id' => $c, 'name' => $name, 'phone' => $phone, 'house' => $house, 'address' => $addr, 'created' => date('Y-m-d H:i'), 'msgs' => []];
        $v = (string)$d['next']++;
        $d['visits'][$v] = ['id' => $v, 'client' => $c, 'service' => $svc, 'kind' => $kind, 'date' => $date, 'status' => 'planned',
            'amount' => $amt, 'repeat' => $rep, 'note' => '', 'log' => [['planned', date('Y-m-d H:i')]], 'sent' => []];
        foreach (FLOW as $s) { if ($s === 'planned') { if ($st === 'planned') break; continue; } set_status($d, $v, $s); if ($s === $st) break; }
    }
    unset($_SESSION['flash']);
}

/* ================= login file ================= */
function get_login(): ?array {
    global $LOGIN;
    $l = is_file($LOGIN) ? json_decode((string)file_get_contents($LOGIN), true) : null;
    return is_array($l) && !empty($l['user']) && !empty($l['hash']) ? $l : null;
}
function save_login(string $user, string $pass): bool {
    global $DIR, $LOGIN;
    if (!is_dir($DIR) && !@mkdir($DIR, 0700, true)) return false;
    $tmp = $LOGIN . '.tmp';
    if (@file_put_contents($tmp, json_encode(['user' => $user, 'hash' => password_hash($pass, PASSWORD_DEFAULT)])) === false) return false;
    @chmod($tmp, 0600);
    return @rename($tmp, $LOGIN);
}
// First-time setup needs a code that is saved in the private folder. Only someone
// with the hosting (cPanel) login can open that folder and read it.
function setup_code(): string {
    global $DIR;
    $f = $DIR . '/setup-code.txt';
    if (is_file($f)) return trim((string)file_get_contents($f));
    if (!is_dir($DIR) && !@mkdir($DIR, 0700, true)) return '';
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';               // no 0/O or 1/I, easy to copy
    $code = '';
    for ($i = 0; $i < 8; $i++) $code .= $abc[random_int(0, 31)] . ($i === 3 ? '-' : '');
    if (@file_put_contents($f, $code . "\n") === false) return '';
    @chmod($f, 0600);
    return $code;
}
function new_pass_problem(string $a, string $b): string {
    if (strlen($a) < 8) return 'The password needs at least 8 characters.';
    if ($a !== $b) return 'The two passwords are not the same.';
    return '';
}

/* ================= actions (buttons that change something) ================= */
$ACCOUNT = get_login();
$in = !empty($_SESSION['in']) && $ACCOUNT;
if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16));
$TOKEN = $_SESSION['t'];
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals($TOKEN, (string)($_POST['t'] ?? ''))) { if (wants_json()) { http_response_code(403); exit; } flash('The page was open too long. Please try again.'); go(); }
    $do = (string)($_POST['do'] ?? '');

    if ($do === 'setup') {                       // first time only: choose the login
        if ($ACCOUNT) go();
        $tries = array_filter($_SESSION['tries'] ?? [], fn($x) => $x > time() - 900);
        $u = field('user', 40); $a = (string)($_POST['pass'] ?? ''); $b = (string)($_POST['pass2'] ?? '');
        $code = setup_code(); $typed = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', field('code', 20)));
        if (count($tries) >= 5) $error = 'Too many tries. Wait 15 minutes and try again.';
        elseif ($code === '' || !hash_equals(str_replace('-', '', $code), $typed)) { sleep(1); $tries[] = time(); $error = 'The setup code is not right. Copy it from setup-code.txt (see the steps above).'; }
        elseif ($u === '') $error = 'Choose a username.';
        else $error = new_pass_problem($a, $b);
        $_SESSION['tries'] = $tries;
        if (!$error) {
            if (!save_login($u, $a)) $error = 'Could not save the login. The data folder is missing.';
            else { @unlink($DIR . '/setup-code.txt'); unset($_SESSION['tries']); session_regenerate_id(true); $_SESSION['in'] = true; flash('Your login is saved. Use it next time.'); go(); }
        }
    }
    elseif ($do === 'login') {
        $tries = array_filter($_SESSION['tries'] ?? [], fn($x) => $x > time() - 900);
        if (count($tries) >= 5) $error = 'Too many tries. Wait 15 minutes and try again.';
        elseif ($ACCOUNT && hash_equals(strtolower($ACCOUNT['user']), strtolower(field('user', 40))) && password_verify((string)($_POST['pass'] ?? ''), $ACCOUNT['hash'])) {
            session_regenerate_id(true);
            $_SESSION['in'] = true; unset($_SESSION['tries']);
            go();
        } else { sleep(1); $tries[] = time(); $error = 'Wrong username or password.'; }
        $_SESSION['tries'] = $tries;
    }
    elseif (!$in) { if (wants_json()) { http_response_code(403); exit; } go(); }
    elseif ($do === 'logout') { session_destroy(); go(); }

    // Business details (GST number, bank account, ...) and the next invoice number
    elseif ($do === 'business') {
        $vals = [];
        foreach (BIZ_FIELDS as $k => $x) $vals[$k] = field($k, $k === 'terms' || $k === 'address' ? 300 : 120);
        if ($vals['company'] === '') { flash('Please fill in the company name.'); go('view=business'); }
        $vals['gstin'] = strtoupper($vals['gstin']); $vals['ifsc'] = strtoupper($vals['ifsc']);
        if (!save_biz($vals)) { flash('Could not save. Please try again.'); go('view=business'); }
        // Stamp and signature image: PNG or JPG, up to 2 MB
        if (($_POST['stamp_remove'] ?? '') === 'yes' && ($old = stamp_file()) !== '') @unlink($old);
        $up = $_FILES['stamp'] ?? null;
        if (is_array($up) && ($up['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $info = $up['error'] === UPLOAD_ERR_OK && $up['size'] <= 2_000_000 ? @getimagesize($up['tmp_name']) : false;
            $ext = $info ? ([IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'][$info[2]] ?? '') : '';
            if ($ext === '') { flash('Settings saved, but the stamp was not: please choose a PNG or JPG picture under 2 MB.'); go('view=business'); }
            if (($old = stamp_file()) !== '') @unlink($old);
            @move_uploaded_file($up['tmp_name'], $DIR . "/stamp.$ext"); @chmod($DIR . "/stamp.$ext", 0600);
        }
        $next = (int)field('next_no', 6);
        if ($next > 0) change(function (&$d) use ($next) { $d['inv_seq'][fy(date('Y-m-d'))] = $next; });
        flash('Settings saved.'); go('view=business');
    }

    // Change the password (needs the current one)
    elseif ($do === 'password') {
        $a = (string)($_POST['pass'] ?? ''); $b = (string)($_POST['pass2'] ?? '');
        if (!password_verify((string)($_POST['old'] ?? ''), $ACCOUNT['hash'])) { sleep(1); $error = 'The current password is wrong.'; }
        else $error = new_pass_problem($a, $b);
        if (!$error) {
            if (save_login($ACCOUNT['user'], $a)) { flash('Password changed.'); go(); }
            $error = 'Could not save. Please try again.';
        }
    }

    // Add a new customer and visit, or save changes to one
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

        [$id, $tell] = change(function (&$d) use ($f) {
            $vid = field('vid', 12);
            $cid = isset($d['visits'][$vid]) ? $d['visits'][$vid]['client'] : field('cid', 12);
            if (!isset($d['clients'][$cid])) {                // same phone number = same customer
                $cid = '';
                foreach ($d['clients'] as $c) if (wa_number($c['phone']) === wa_number($f['phone'])) $cid = $c['id'];
            }
            if ($cid === '') { $cid = (string)$d['next']++; $d['clients'][$cid] = ['id' => $cid, 'created' => date('Y-m-d H:i'), 'msgs' => []]; }
            $d['clients'][$cid] = ['name' => $f['name'], 'phone' => $f['phone'], 'house' => $f['house'], 'address' => $f['address']] + $d['clients'][$cid];
            $isNew = !isset($d['visits'][$vid]);
            if ($isNew) { $vid = (string)$d['next']++; $d['visits'][$vid] = ['id' => $vid, 'client' => $cid, 'status' => 'planned', 'log' => [['planned', date('Y-m-d H:i')]], 'sent' => []]; }
            $dateMoved = !$isNew && $d['visits'][$vid]['date'] !== $f['date'];
            foreach (['service', 'kind', 'date', 'amount', 'repeat', 'note'] as $k) $d['visits'][$vid][$k] = $f[$k];
            $req = field('req', 12);
            if ($req !== '' && !in_array($req, $d['hidden'], true)) $d['hidden'][] = $req;
            $before = $d['visits'][$vid]['status'];
            set_status($d, $vid, $f['status']);
            return [$vid, $isNew || $before !== $f['status'] || ($dateMoved && $f['status'] === 'planned')];
        });
        $back = field('back', 12);
        if ($back !== '' && isset(load()['visits'][$back])) { flash('Date changed. The message below now uses the new date.'); go('msg=' . $back); }
        if ($tell) go('msg=' . $id . '&changed=1');                          // offer the WhatsApp message straight away
        flash('Saved.'); go('client=' . load()['visits'][$id]['client']);
    }

    // The orange button: Planned -> Completed -> Payment requested -> Payment received
    elseif ($do === 'status') {
        $vid = field('vid', 12); $s = field('status', 20);
        if (in_array($s, FLOW, true)) change(function (&$d) use ($vid, $s) { if (isset($d['visits'][$vid])) set_status($d, $vid, $s); });
        go(($s === 'pay_requested' ? 'invoice=' : 'msg=') . urlencode($vid) . '&changed=1');   // payment: check the invoice first
    }
    // Save the invoice, then go on to the WhatsApp message with its link
    elseif ($do === 'invoice') {
        $vid = field('vid', 12); $date = field('date', 10); $due = field('due', 10);
        $items = [];
        $col = fn($k, $i) => is_string($x = ((array)($_POST[$k] ?? []))[$i] ?? '') ? trim($x) : '';
        $num = fn($x) => preg_replace('/[^0-9.]/', '', $x);
        foreach (array_keys(array_slice((array)($_POST['desc'] ?? []), 0, 200, true)) as $i) {
            $desc = mb_substr($col('desc', $i), 0, 160); $price = $num($col('price', $i)); $qty = $num($col('qty', $i));
            if ($desc === '' && $price === '') continue;
            $items[] = ['d' => $desc ?: 'Service', 's' => mb_substr($col('sac', $i), 0, 12), 'q' => $qty === '' || (float)$qty <= 0 ? '1' : $qty, 'p' => $price === '' ? '0' : $price];
        }
        $problem = !$items ? 'Add at least one line with an amount.' : (!DateTime::createFromFormat('!Y-m-d', $date) ? 'Please choose the invoice date.'
            : (!DateTime::createFromFormat('!Y-m-d', $due) ? 'Please choose the due date.' : ($due < $date ? 'The due date cannot be before the invoice date.' : '')));
        if ($problem) { flash($problem); go('invoice=' . urlencode($vid) . (isset($_GET['changed']) ? '&changed=1' : '')); }
        $gst = (int)field('gst', 3); if (!in_array($gst, GST_RATES, true)) $gst = 0;
        $cgst = strtoupper(field('cgstin', 20)); $pos = field('pos', 40);
        change(function (&$d) use ($vid, $date, $due, $items, $gst, $cgst, $pos) {
            if (!isset($d['visits'][$vid])) return;
            $v = &$d['visits'][$vid];
            if (empty($v['invoice'])) {                                          // new invoice: next number in this financial year, e.g. 26-27/71
                $fy = fy($date); $n = (int)($d['inv_seq'][$fy] ?? 1);
                $d['inv_seq'][$fy] = $n + 1;
                $v['invoice'] = ['no' => "$fy/$n", 'key' => bin2hex(random_bytes(12))];
            }
            $inv = $v['invoice'];
            $v['invoice'] = ['date' => $date, 'due' => $due, 'items' => $items, 'gst' => $gst, 'pos' => $pos, 'note' => field('note', 300)] + $inv;
            $d['clients'][$v['client']]['gstin'] = $cgst;                     // remembered for this customer's next invoice
            $v['amount'] = (string)invoice_totals($v['invoice'])['total'];      // the amount includes GST
            $v['log'][] = ['invoice', date('Y-m-d H:i'), $inv['no']];
            unset($v['sent'][$v['status']]);                // the customer has not seen this invoice yet
        });
        go('msg=' . urlencode($vid) . (isset($_GET['changed']) ? '&changed=1' : ''));
    }
    // Change the date of a planned visit
    elseif ($do === 'date') {
        $vid = field('vid', 12); $date = field('date', 10);
        if (!DateTime::createFromFormat('!Y-m-d', $date)) { flash('Please choose a date.'); go('date=' . urlencode($vid)); }
        change(function (&$d) use ($vid, $date) {
            if (!isset($d['visits'][$vid])) return;
            $d['visits'][$vid]['log'][] = ['moved', date('Y-m-d H:i'), $d['visits'][$vid]['date'] . ' > ' . $date];
            $d['visits'][$vid]['date'] = $date;
            unset($d['visits'][$vid]['sent']['planned']);    // the customer has not been told the new date yet
        });
        flash('Date changed to ' . nice_date($date) . '. Send the customer the new date below.');
        go('msg=' . urlencode($vid));
    }
    // Cancel a planned visit. The customer and their history stay.
    elseif ($do === 'cancel') {
        $vid = field('vid', 12); $stop = ($_POST['stop'] ?? '') === 'yes';
        change(function (&$d) use ($vid, $stop) {
            if (!isset($d['visits'][$vid])) return;
            set_status($d, $vid, 'cancelled');
            $d['visits'][$vid]['why'] = field('why', 200);
            if ($stop) { $d['visits'][$vid]['repeat'] = 0; $d['visits'][$vid]['stopped'] = true; }
        });
        go('msg=' . urlencode($vid) . '&changed=1');
    }
    // "Send on WhatsApp" was pressed for a visit: note it, so the card shows it was sent
    elseif ($do === 'sent') {
        $vid = field('vid', 12);
        $name = change(function (&$d) use ($vid) {
            if (!isset($d['visits'][$vid])) return '';
            $v = &$d['visits'][$vid];
            $v['sent'][$v['status']] = date('Y-m-d H:i');
            $v['log'][] = ['sent', date('Y-m-d H:i'), $v['status']];
            return $d['clients'][$v['client']]['name'];
        });
        flash("WhatsApp opened with the message for $name. Press send there if you have not.");
        if (wants_json()) { header('Content-Type: application/json'); echo '{"ok":true}'; exit; }
        go();
    }
    // Group message: the ticked customers and the text go into a list to send one by one
    elseif ($do === 'group') {
        $ids = array_values(array_filter((array)($_POST['ids'] ?? []), 'is_string'));
        $text = field('text', 1000);
        if (!$ids || $text === '') { flash($ids ? 'Please write the message.' : 'Tick at least one customer.'); go('view=customers&' . http_build_query(['f' => $_POST['f'] ?? []])); }
        $_SESSION['group'] = ['ids' => array_slice($ids, 0, 200), 'text' => $text, 'done' => []];
        go('view=send');
    }
    elseif ($do === 'gsent') {                                 // one group message sent
        $cid = field('cid', 12);
        if (isset($_SESSION['group'])) {
            $_SESSION['group']['done'][$cid] = true;
            $text = $_SESSION['group']['text'];
            change(function (&$d) use ($cid, $text) { if (isset($d['clients'][$cid])) $d['clients'][$cid]['msgs'][] = [date('Y-m-d H:i'), mb_strimwidth($text, 0, 80, '…')]; });
        }
        header('Content-Type: application/json'); echo '{"ok":true}'; exit;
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
foreach ($D['visits'] as &$__v) $__v += ['sent' => [], 'log' => [], 'next_id' => '', 'note' => '', 'amount' => '', 'repeat' => 0]; unset($__v);
foreach ($D['clients'] as &$__c) $__c += ['msgs' => [], 'house' => '']; unset($__c);
$today = date('Y-m-d');

/* ================= download all customers as a spreadsheet (CSV) ================= */
if ($in && ($_GET['view'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="maxcure-customers-' . $today . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");                                // so Excel shows Telugu and Hindi names correctly
    fputcsv($o, ['Name', 'Phone', 'House', 'Address', 'Visits', 'Last service', 'Last service date', 'Next visit', 'Total charged (Rs.)', 'Total paid (Rs.)'], ',', '"', '');
    foreach ($D['clients'] as $c) {
        $st = stats($D, $c['id']);
        $row = [$c['name'], $c['phone'], $c['house'], $c['address'], $st['count'], $st['last']['service'] ?? '', $st['last']['date'] ?? '', $st['next']['date'] ?? '', $st['charged'], $st['paid']];
        fputcsv($o, array_map(fn($x) => preg_match('/^[=+\-@\t]/', (string)$x) ? "'" . $x : $x, $row), ',', '"', '');
    }
    exit;
}

$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$view = (string)($_GET['view'] ?? '');
if ($in && $view === 'send' && empty($_SESSION['group'])) go('view=customers');

/* ================= pieces used on several screens ================= */
function chip(string $s): string { return '<span class="chip ' . e($s) . '">' . e(STATUS[$s]) . '</span>'; }
function tags(array $v): string {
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
// Planned -> Completed -> Payment requested -> Payment received, with the current step marked
function steps(array $v): string {
    if ($v['status'] === 'cancelled') return '<p class="cancelled">Cancelled' . (!empty($v['why']) ? ': ' . e($v['why']) : '') . (!empty($v['stopped']) ? ' · repeat visits stopped' : '') . '</p>';
    $now = array_search($v['status'], FLOW, true);
    $h = '<ol class="track" aria-label="Progress">';
    foreach (FLOW as $i => $s) $h .= '<li class="' . ($i < $now ? 'done' : ($i === $now ? 'now ' . $s : '')) . '"' . ($i === $now ? ' aria-current="step"' : '') . '>' . e(STATUS[$s]) . '</li>';
    return $h . '</ol>';
}
function told(array $v): string {
    if ($v['status'] === 'cancelled' && empty($v['sent']['cancelled'])) return '';
    $at = $v['sent'][$v['status']] ?? '';
    return $at ? '<p class="told yes">✓ WhatsApp sent ' . e(nice_time($at)) . '</p>' : '<p class="told">WhatsApp not sent yet for this step</p>';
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
function visit_card(array $D, array $v, string $today, bool $showName = true): string {
    $c = $D['clients'][$v['client']];
    ob_start(); ?>
<article class="card visit <?= e($v['status']) ?>">
  <div class="top"><b><?= e(nice_date($v['date'])) ?></b><?= when($v, $today) ?> <?= tags($v) ?></div>
  <?php if ($showName): ?><h3><a href="?client=<?= e($c['id']) ?>"><?= e($c['name']) ?></a></h3>
  <p><?= e(where($c)) ?> · <?= e($c['phone']) ?></p><?php endif ?>
  <p class="soft"><?= e($v['service']) ?><?= $v['amount'] !== '' ? ' · ' . e(money($v['amount'])) : '' ?><?= !empty($v['invoice']) ? ' · <a href="?invoice=' . e($v['id']) . '">Invoice ' . e($v['invoice']['no']) . '</a>' : '' ?><?= $v['note'] !== '' ? ' · ' . e($v['note']) : '' ?></p>
  <?= steps($v) ?>
  <?= told($v) ?>
  <div class="row">
    <?php if (isset(NEXT[$v['status']])): ?><form method="post"><?= hidden_fields('status', ['vid' => $v['id'], 'status' => NEXT[$v['status']][0]]) ?><button class="btn main"><?= e(NEXT[$v['status']][1]) ?> →</button></form>
    <?php elseif ($v['status'] === 'paid'): ?><span class="done">✓ All done</span><?php endif ?>
    <a class="btn plain" href="?msg=<?= e($v['id']) ?>">WhatsApp</a>
    <a class="btn plain" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $c['phone'])) ?>">Call</a>
    <?php if ($v['status'] === 'planned'): ?><a class="btn plain" href="?date=<?= e($v['id']) ?>">Change date</a><?php endif ?>
    <details class="more"><summary class="btn plain">More</summary><div>
      <?php if ($showName): ?><a href="?client=<?= e($c['id']) ?>">Customer history</a><?php endif ?>
      <?php if (in_array($v['status'], ['completed', 'pay_requested', 'paid'], true)): ?><a href="?invoice=<?= e($v['id']) ?>"><?= empty($v['invoice']) ? 'Make invoice' : 'Invoice' ?></a><?php endif ?>
      <a href="?form=<?= e($v['id']) ?>">Edit details</a>
      <?php if ($v['status'] === 'planned'): ?><a href="?cancel=<?= e($v['id']) ?>">Cancel this visit</a><?php endif ?>
    </div></details>
  </div>
</article>
<?php return (string)ob_get_clean();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Dashboard · <?= e(biz('company')) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='340 -10 860 430'%3E%3Cpath fill='%23f75d1f' d='M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z'/%3E%3C/svg%3E">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400..700&display=swap">
<link rel="stylesheet" href="dash.css?v=<?= e(substr(md5_file(__DIR__ . '/dash.css') ?: '', 0, 8)) ?>">
</head>
<body>
<header class="bar">
  <a class="brand" href="login.php"><svg viewBox="340 -10 860 430" aria-hidden="true"><path fill="#f75d1f" d="M361 390 768 9l407 381h-80L768 95 441 390zM682 234h178v162H682z"/></svg><span>Maxcure<br><b>Dashboard</b></span></a>
  <?php if ($in): ?><div class="who"><a class="site" href="?view=business">Settings</a><form method="post"><?= hidden_fields('logout') ?><button class="btn ghost">Log out</button></form></div>
  <?php else: ?><a class="site" href="index.html">Back to website</a><?php endif ?>
</header>
<?php if ($in): $onCust = in_array($view, ['customers', 'send'], true) || isset($_GET['client']); ?>
<nav class="sub">
  <a class="<?= $onCust ? '' : 'on' ?>" href="login.php">Visits</a>
  <a class="<?= $onCust ? 'on' : '' ?>" href="?view=customers">Customers</a>
  <a class="add" href="?form=new">+ Add customer</a>
</nav>
<?php endif ?>
<main>
<?php if ($flash): ?><p class="note"><?= e($flash) ?></p><?php endif ?>

<?php if (!$ACCOUNT): /* ======================= FIRST TIME: CHOOSE THE LOGIN ======================= */
  $hasCode = setup_code() !== ''; ?>
<form class="card login" method="post">
  <h1>Set up the dashboard</h1>
  <p class="soft">This is the first time the dashboard has been opened. To prove it is your website, you need the setup code from your hosting:</p>
  <ol class="soft small how">
    <li>Log in to cPanel and open <b>File Manager</b>.</li>
    <li>Open the folder <b>nivaar-data</b> (next to public_html, not inside it).</li>
    <li>Open <b>setup-code.txt</b> and copy the code.</li>
  </ol>
  <?php if (!$hasCode): ?><p class="err">Could not make the setup code: the hosting did not let this page create the nivaar-data folder.</p><?php endif ?>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?>
  <?= hidden_fields('setup') ?>
  <label>Setup code<input name="code" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ABCD-EFGH" required autofocus></label>
  <p class="soft small">Then choose the username and password your staff will use. Write them down somewhere safe.</p>
  <label>Username<input name="user" autocomplete="username" required value="<?= e(field('user', 40)) ?>"></label>
  <label>Password (at least 8 characters)<input name="pass" type="password" autocomplete="new-password" minlength="8" required></label>
  <label>Type the password again<input name="pass2" type="password" autocomplete="new-password" minlength="8" required></label>
  <button class="btn main wide">Save and open the dashboard</button>
</form>

<?php elseif (!$in): /* ======================= LOGIN ======================= */ ?>
<form class="card login" method="post">
  <h1>Dashboard login</h1>
  <p class="soft">For <?= e(biz('company')) ?> staff.</p>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?>
  <?= hidden_fields('login') ?>
  <label>Username<input name="user" autocomplete="username" required autofocus></label>
  <label>Password<input name="pass" type="password" autocomplete="current-password" required></label>
  <button class="btn main wide">Log in</button>
</form>

<?php elseif ($view === 'business'): /* ======================= BUSINESS DETAILS ======================= */
  $fyNow = fy($today); $nextNo = (int)($D['inv_seq'][$fyNow] ?? 1); ?>
<form class="card" method="post" action="?view=business" enctype="multipart/form-data">
  <h1>Settings</h1>
  <p class="soft">Your business details go on every invoice. They are saved privately on your hosting, not on the website or in GitHub. <a href="?view=password">Change your password</a></p>
  <?= hidden_fields('business') ?>
  <fieldset><legend>Company</legend><div class="grid">
    <?php foreach (['company', 'phone', 'email', 'state', 'gstin', 'sac'] as $k): [$lab, , $help] = BIZ_FIELDS[$k]; ?>
    <label><?= e($lab) ?><input name="<?= $k ?>" value="<?= e(biz($k)) ?>"<?= $k === 'company' ? ' required' : '' ?>><?php if ($help): ?><small><?= e($help) ?></small><?php endif ?></label>
    <?php endforeach ?>
  </div>
  <label><?= e(BIZ_FIELDS['address'][0]) ?><input name="address" value="<?= e(biz('address')) ?>"></label></fieldset>
  <fieldset><legend>Pay to (printed on the invoice)</legend><div class="grid">
    <?php foreach (['bank', 'account', 'ifsc', 'holder', 'upi'] as $k): [$lab, , $help] = BIZ_FIELDS[$k]; ?>
    <label><?= e($lab) ?><input name="<?= $k ?>" value="<?= e(biz($k)) ?>"><?php if ($help): ?><small><?= e($help) ?></small><?php endif ?></label>
    <?php endforeach ?>
  </div></fieldset>
  <fieldset><legend>Stamp and signature</legend>
    <?php if (($st = stamp_data_uri()) !== ''): ?><p><img class="stamp-prev" src="<?= e($st) ?>" alt="Your stamp"></p>
    <label class="tick"><input type="checkbox" name="stamp_remove" value="yes"> Remove this stamp</label><?php endif ?>
    <label><?= $st ? 'Replace with another picture' : 'Upload a picture of your stamp and signature' ?><input type="file" name="stamp" accept="image/png,image/jpeg"><small>PNG or JPG. It is printed above "Authorized Signatory" on every invoice.</small></label>
  </fieldset>
  <fieldset><legend>Invoices and messages</legend>
    <label class="short">Next invoice number (<?= e($fyNow) ?>)<input name="next_no" inputmode="numeric" value="<?= $nextNo ?>"><small>The next invoice will be <b><?= e($fyNow) ?>/<?= $nextNo ?></b>. Numbers start again at 1 each April.</small></label>
    <label><?= e(BIZ_FIELDS['terms'][0]) ?><input name="terms" value="<?= e(biz('terms')) ?>"><small><?= e(BIZ_FIELDS['terms'][2]) ?></small></label>
    <label><?= e(BIZ_FIELDS['pay_note'][0]) ?><input name="pay_note" value="<?= e(biz('pay_note')) ?>"></label>
  </fieldset>
  <div class="row"><button class="btn main">Save settings</button><a class="btn plain" href="login.php">Back</a></div>
</form>

<?php elseif ($view === 'password'): /* ======================= CHANGE PASSWORD ======================= */ ?>
<form class="card login" method="post" action="?view=password">
  <h1>Change password</h1>
  <p class="soft">Username: <b><?= e($ACCOUNT['user']) ?></b></p>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif ?>
  <?= hidden_fields('password') ?>
  <label>Current password<input name="old" type="password" autocomplete="current-password" required autofocus></label>
  <label>New password (at least 8 characters)<input name="pass" type="password" autocomplete="new-password" minlength="8" required></label>
  <label>Type the new password again<input name="pass2" type="password" autocomplete="new-password" minlength="8" required></label>
  <button class="btn main wide">Save new password</button>
  <p><a href="login.php">Back to the dashboard</a></p>
</form>

<?php elseif (isset($_GET['msg'], $D['visits'][$_GET['msg']])): /* ======================= WHATSAPP MESSAGE ======================= */
  $v = $D['visits'][$_GET['msg']]; $c = $D['clients'][$v['client']]; $text = message($D, $v); $at = $v['sent'][$v['status']] ?? ''; ?>
<section class="card send">
  <div class="status-now <?= e($v['status']) ?>">
    <span class="soft"><?= e($c['name']) ?> · <?= e($v['service']) ?> · <?= e(nice_date($v['date'])) ?></span>
    <h1><?= isset($_GET['changed']) ? 'Status changed to ' : 'Status: ' ?><?= e(STATUS[$v['status']]) ?></h1>
  </div>
  <?php if ($v['status'] === 'completed' && !empty($v['next_id']) && ($D['visits'][$v['next_id']]['status'] ?? '') === 'planned'): ?>
  <div class="next"><span>↻ Next visit planned for <b><?= e(nice_date($D['visits'][$v['next_id']]['date'])) ?></b></span><a class="btn plain" href="?form=<?= e($v['next_id']) ?>&back=<?= e($v['id']) ?>">Change date</a></div>
  <?php elseif ($v['status'] === 'completed'): ?>
  <div class="next"><span>No next visit planned for this customer.</span><a class="btn plain" href="?form=new&again=<?= e($c['id']) ?>">Plan next visit</a></div>
  <?php endif ?>
  <?php if (!empty($v['invoice']) && in_array($v['status'], ['pay_requested', 'paid'], true)): ?>
  <div class="next"><span>Invoice <b><?= e($v['invoice']['no']) ?></b> · <?= e(money($v['amount'])) ?> · the link is in the message</span><span class="row"><a class="btn plain" target="_blank" rel="noopener" href="<?= e(invoice_link($v)) ?>">View</a><a class="btn plain" href="?invoice=<?= e($v['id']) ?>">Edit invoice</a></span></div>
  <?php elseif ($v['status'] === 'pay_requested'): ?>
  <div class="next"><span>No invoice yet for this visit.</span><a class="btn plain" href="?invoice=<?= e($v['id']) ?>">Make invoice</a></div>
  <?php endif ?>
  <h2 class="ask">Send <?= e($c['name']) ?> a WhatsApp message?</h2>
  <p class="soft">Change the message if you like. It goes to <?= e($c['phone']) ?>.<?= $at ? ' <b>Already sent ' . e(nice_time($at)) . '.</b>' : '' ?></p>
  <textarea id="text" rows="9"><?= e($text) ?></textarea>
  <div class="row">
    <a id="wa" class="btn wa" target="_blank" rel="noopener" data-num="<?= e(wa_number($c['phone'])) ?>" href="<?= e(wa_link($c['phone'], $text)) ?>"><?= $at ? 'Send again' : 'Send on WhatsApp' ?></a>
    <a class="btn plain" href="login.php">Not now, back to the list</a>
  </div>
  <p class="soft small">After you press Send on WhatsApp, WhatsApp opens with the message ready, and this page goes back to the list.</p>
</section>
<form id="sent" method="post" hidden><?= hidden_fields('sent', ['vid' => $v['id']]) ?></form>
<script>
const t=document.getElementById('text'),w=document.getElementById('wa');
w.addEventListener('click',()=>{
  w.href='https://wa.me/'+w.dataset.num+'?text='+encodeURIComponent(t.value);   // opens WhatsApp in a new tab or the app
  fetch('login.php',{method:'POST',body:new FormData(document.getElementById('sent')),headers:{Accept:'application/json'},keepalive:true})
    .finally(()=>setTimeout(()=>location.href='login.php',400));
});
</script>

<?php elseif (isset($_GET['invoice'], $D['visits'][$_GET['invoice']])): /* ======================= INVOICE ======================= */
  $v = $D['visits'][$_GET['invoice']]; $c = $D['clients'][$v['client']]; $inv = $v['invoice'] ?? null;
  $blank = ['d' => '', 's' => biz('sac'), 'q' => '', 'p' => '', 'a' => 0];
  $lines = $inv ? [...inv_lines($inv), $blank] : [$blank, $blank];      // a new invoice starts with empty lines
  $gst = (int)($inv['gst'] ?? (biz('gstin') !== '' ? 18 : 0));
  $num = fn($x) => $x === '' ? '' : rtrim(rtrim(number_format((float)$x, 2, '.', ''), '0'), '.'); ?>
<?php if (isset($_GET['changed'])): ?>
<div class="status-now <?= e($v['status']) ?>"><span class="soft"><?= e($c['name']) ?> · <?= e($v['service']) ?> · <?= e(nice_date($v['date'])) ?></span><h1>Status changed to <?= e(STATUS[$v['status']]) ?></h1></div>
<?php endif ?>
<form class="card" method="post" action="?invoice=<?= e($v['id']) ?><?= isset($_GET['changed']) ? '&changed=1' : '' ?>">
  <h2 class="ask"><?= $inv ? 'Invoice ' . e($inv['no']) : 'Check the invoice' ?></h2>
  <p class="soft">Change anything you need, then save. Next, you can send it to <?= e($c['name']) ?> on WhatsApp.</p>
  <?= hidden_fields('invoice', ['vid' => $v['id']]) ?>
  <div class="bill-to"><span class="soft">Bill to</span><b><?= e($c['name']) ?></b><span><?= e(where($c)) ?> · <?= e($c['phone']) ?></span></div>
  <div class="grid">
    <label>Customer's GSTIN<input name="cgstin" value="<?= e($c['gstin'] ?? '') ?>" placeholder="Only for businesses"><small>Optional. Kept for this customer's next invoices.</small></label>
    <label>Place of supply<input name="pos" value="<?= e($inv['pos'] ?? biz('state')) ?>"></label>
    <label>Invoice date<input type="date" name="date" id="idate" value="<?= e($inv['date'] ?? $today) ?>" required></label>
    <label>Due date (pay by)<input type="date" name="due" id="idue" value="<?= e($inv['due'] ?? date('Y-m-d', strtotime(($inv['date'] ?? $today) . ' +7 days'))) ?>" required><small>7 days after the invoice date. Change it if you like.</small></label>
  </div>
  <datalist id="svc-list"><?php foreach (SERVICES as $sv): ?><option value="<?= e($sv) ?>"><?php endforeach ?></datalist>
  <div class="items" id="rows">
    <div class="item head" aria-hidden="true"><span>Item</span><span>HSN/SAC</span><span>Qty</span><span>Price/unit (Rs.)</span><span>Amount</span></div>
    <?php foreach ($lines as $l): ?>
    <div class="item">
      <label class="f d"><span>Item</span><input name="desc[]" list="svc-list" value="<?= e($l['d']) ?>" placeholder="Pick a service or type"></label>
      <label class="f"><span>HSN/SAC</span><input name="sac[]" value="<?= e($l['s']) ?>"></label>
      <label class="f"><span>Qty</span><input name="qty[]" inputmode="decimal" value="<?= e($num($l['q'])) ?>" placeholder="1"></label>
      <label class="f"><span>Price/unit</span><input name="price[]" inputmode="decimal" value="<?= e($num($l['p'])) ?>" placeholder="0"></label>
      <output class="amt">Rs. 0</output>
    </div>
    <?php endforeach ?>
  </div>
  <p><button type="button" class="btn plain" id="addrow">+ Add another line</button></p>
  <table class="lines totals">
    <colgroup><col><col class="amt"></colgroup>
    <tfoot>
      <tr class="subt"><td>Subtotal</td><td id="subtotal"></td></tr>
      <tr class="subt"><td><label class="gst">Tax <select name="gst" id="gst"><?php foreach (GST_RATES as $r): ?><option value="<?= $r ?>"<?= $r === $gst ? ' selected' : '' ?>><?= $r ? 'CGST ' . ($r / 2) . '% + SGST ' . ($r / 2) . '%' : 'No GST' ?></option><?php endforeach ?></select></label></td><td></td></tr>
      <tr class="subt split"><td>CGST @ <span class="half"></span></td><td id="cgst"></td></tr>
      <tr class="subt split"><td>SGST @ <span class="half"></span></td><td id="sgst"></td></tr>
      <tr><th>Total</th><th id="total"></th></tr>
    </tfoot>
  </table>
  <?php $miss = array_filter(['<b>Pay To</b> bank details' => biz('account') === '' && biz('upi') === '', 'a <b>stamp</b>' => stamp_file() === '']); if ($miss): ?>
  <p class="soft small">The invoice has no <?= implode(' and no ', array_keys($miss)) ?> yet. Add <?= count($miss) > 1 ? 'them' : 'it' ?> under <a href="?view=business">Settings</a>.</p><?php endif ?>
  <?php if (biz('gstin') === ''): ?><p class="soft small">To charge GST, first add your GST number under <a href="?view=business">Settings</a>, so it shows on the invoice.</p><?php endif ?>
  <label>Note on the invoice (optional)<input name="note" value="<?= e($inv['note'] ?? '') ?>" placeholder="For example: Rodent control for the month of November"></label>
  <div class="row"><button class="btn main"><?= $inv ? 'Save invoice' : 'Save invoice and continue' ?> →</button><?php if ($inv): ?><a class="btn plain" target="_blank" rel="noopener" href="<?= e(invoice_link($v)) ?>">View as customer sees it</a><?php endif ?><a class="btn plain" href="?msg=<?= e($v['id']) ?>">Skip</a></div>
</form>
<script>
const rs=n=>'Rs. '+n.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2}),gst=document.getElementById('gst'),rows=document.getElementById('rows');
const sum=()=>{let t=0;rows.querySelectorAll('.item:not(.head)').forEach(r=>{const q=r.querySelector('[name="qty[]"]').value,p=parseFloat(r.querySelector('[name="price[]"]').value)||0,a=Math.round((q===''?1:parseFloat(q)||0)*p*100)/100;t+=a;r.querySelector('.amt').textContent=rs(a)});
  const r=+gst.value,x=Math.round(t*r)/100;document.getElementById('subtotal').textContent=rs(t);
  document.querySelectorAll('.half').forEach(h=>h.textContent=(r/2)+'%');document.getElementById('sgst').textContent=document.getElementById('cgst').textContent=rs(x/2);
  document.querySelectorAll('tr.split').forEach(tr=>tr.hidden=!r);document.getElementById('total').textContent=rs(t+x)};
rows.addEventListener('input',sum);gst.addEventListener('change',sum);sum();
document.getElementById('addrow').addEventListener('click',()=>{const r=rows.querySelector('.item:last-child').cloneNode(true);r.querySelectorAll('input').forEach(i=>{if(i.name!=='sac[]')i.value=''});rows.append(r);sum();r.querySelector('input').focus()});
const idate=document.getElementById('idate'),idue=document.getElementById('idue');let dueTouched=<?= $inv ? 'true' : 'false' ?>;
idue.addEventListener('input',()=>dueTouched=true);
idate.addEventListener('change',()=>{if(dueTouched||!idate.value)return;const d=new Date(idate.value+'T12:00');d.setDate(d.getDate()+7);idue.value=d.toISOString().slice(0,10)});
</script>

<?php elseif (isset($_GET['date'], $D['visits'][$_GET['date']])): /* ======================= CHANGE DATE ======================= */
  $v = $D['visits'][$_GET['date']]; $c = $D['clients'][$v['client']]; ?>
<form class="card narrow" method="post">
  <h1>Change the date</h1>
  <p class="soft"><?= e($c['name']) ?> · <?= e($v['service']) ?> · now planned for <b><?= e(nice_date($v['date'])) ?></b></p>
  <?= hidden_fields('date', ['vid' => $v['id']]) ?>
  <label>New date<input type="date" name="date" value="<?= e($v['date']) ?>" required></label>
  <div class="row"><button class="btn main">Save new date</button><a class="btn plain" href="login.php">Cancel</a></div>
  <p class="soft small">Next, you can send the customer the new date on WhatsApp.</p>
</form>

<?php elseif (isset($_GET['cancel'], $D['visits'][$_GET['cancel']])): /* ======================= CANCEL ======================= */
  $v = $D['visits'][$_GET['cancel']]; $c = $D['clients'][$v['client']]; ?>
<form class="card narrow" method="post">
  <h1>Cancel this visit?</h1>
  <p class="soft"><?= e($c['name']) ?> · <?= e($v['service']) ?> · <?= e(nice_date($v['date'])) ?></p>
  <?= hidden_fields('cancel', ['vid' => $v['id']]) ?>
  <label>Reason (optional)<input name="why" placeholder="Customer is travelling"></label>
  <?php if ($v['repeat']): ?><label class="tick"><input type="checkbox" name="stop" value="yes" checked> Also stop the repeat visits (<?= e(REPEAT[$v['repeat']]) ?>)</label><?php endif ?>
  <p class="soft small">The customer and their history stay in the dashboard. You can plan a new visit for them any time.</p>
  <div class="row"><button class="btn main">Yes, cancel the visit</button><a class="btn plain" href="login.php">No, keep it</a></div>
</form>

<?php elseif (isset($_GET['form'])): /* ======================= ADD OR EDIT ======================= */
  $vid = (string)$_GET['form']; $v = $D['visits'][$vid] ?? null; $old = $_SESSION['form'] ?? null; unset($_SESSION['form']);
  $cid = $v['client'] ?? (string)($_GET['again'] ?? ''); $c = $D['clients'][$cid] ?? null; if (!$c) $cid = '';
  $rq = isset($_GET['req']) ? (requests($D)[$_GET['req']] ?? null) : null;
  $val = fn($k, $def = '') => (string)($old[$k] ?? $v[$k] ?? $c[$k] ?? $def);
  $name = $val('name', $rq['Name'] ?? ''); $phone = $val('phone', $rq['Phone'] ?? ''); $addr = $val('address', $rq['Area'] ?? '');
  $svc = $val('service', in_array($rq['Service'] ?? '', SERVICES, true) ? $rq['Service'] : ''); ?>
<form class="card" method="post">
  <h1><?= $v ? 'Edit visit' : ($c ? 'Plan another visit for ' . e($c['name']) : 'Add a customer and visit') ?></h1>
  <?php if ($rq): ?><p class="soft">From a website request. Their message: “<?= e($rq['Message'] ?: '—') ?>”</p><?php endif ?>
  <?= hidden_fields('save', ['vid' => $v ? $vid : '', 'cid' => $cid, 'req' => $rq ? (string)$_GET['req'] : '', 'back' => (string)($_GET['back'] ?? '')]) ?>
  <fieldset><legend>1. Customer</legend>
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
  <div class="row"><button class="btn main">Save</button><a class="btn plain" href="<?= isset($_GET['back']) ? '?msg=' . e($_GET['back']) : 'login.php' ?>">Cancel</a></div>
</form>
<?php if ($v): ?>
<form class="card danger" method="post">
  <?= hidden_fields('delete', ['vid' => $vid]) ?>
  <span><label class="tick"><input type="checkbox" name="sure" value="yes"> Yes, delete this visit for good</label><small class="soft">Use this only for mistakes. To stop a visit, cancel it instead.</small></span>
  <button class="btn plain">Delete</button>
</form>
<?php endif ?>

<?php elseif (isset($_GET['client'], $D['clients'][$_GET['client']])): /* ======================= CUSTOMER HISTORY ======================= */
  $c = $D['clients'][$_GET['client']]; $st = stats($D, $c['id']);
  $vs = array_filter($D['visits'], fn($v) => $v['client'] === $c['id']);
  uasort($vs, fn($a, $b) => strcmp($b['date'], $a['date'])); ?>
<p><a href="?view=customers">← All customers</a></p>
<section class="card">
  <h1><?= e($c['name']) ?></h1>
  <p class="soft"><?= e(where($c)) ?> · <?= e($c['phone']) ?> · Customer since <?= e(nice_date($c['created'])) ?></p>
  <ul class="facts">
    <li><span>Last service</span><b><?= $st['last'] ? e(nice_date($st['last']['date'])) : '—' ?></b></li>
    <li><span>Next visit</span><b><?= $st['next'] ? e(nice_date($st['next']['date'])) : 'None planned' ?></b></li>
    <li><span>Visits</span><b><?= $st['count'] ?></b></li>
    <li><span>Total charged</span><b><?= e(money($st['charged'])) ?></b></li>
    <li><span>Paid</span><b><?= e(money($st['paid'])) ?></b></li>
    <li class="<?= $st['charged'] - $st['paid'] > 0 ? 'owe' : '' ?>"><span>Still to pay</span><b><?= e(money($st['charged'] - $st['paid'])) ?></b></li>
  </ul>
  <div class="row"><a class="btn main" href="?form=new&again=<?= e($c['id']) ?>">+ Plan a visit</a><a class="btn plain" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $c['phone'])) ?>">Call</a><a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/<?= e(wa_number($c['phone'])) ?>">WhatsApp</a></div>
</section>
<?php $billed = array_filter($vs, fn($v) => $v['status'] !== 'planned' && $v['status'] !== 'cancelled'); if ($billed): ?>
<h2>Charges</h2>
<div class="card table-card"><table class="cust bills">
  <thead><tr><th>Date</th><th>Service</th><th>Invoice</th><th>Amount</th><th>Status</th></tr></thead>
  <tbody><?php foreach ($billed as $v): ?>
  <tr><td><?= e(nice_date($v['date'])) ?></td><td data-l="Service"><?= e($v['service']) ?></td><td data-l="Invoice"><?= !empty($v['invoice']) ? '<a href="' . e(invoice_link($v)) . '" target="_blank" rel="noopener">' . e($v['invoice']['no']) . '</a>' : '<span class="soft">None</span>' ?></td><td data-l="Amount"><b><?= e(money($v['amount'])) ?></b></td><td data-l="Status"><?= chip($v['status']) ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<h2>Visits (<?= count($vs) ?>)</h2>
<?php foreach ($vs as $v): ?>
<?= visit_card($D, $v, $today, false) ?>
<details class="log-box"><summary>What happened, step by step</summary><ol class="log"><?php foreach ($v['log'] as $l): $s = $l[0]; ?>
  <li><?= $s === 'invoice' ? 'Invoice ' . e($l[2]) . ' saved' : ($s === 'sent' ? 'WhatsApp sent (' . e(STATUS[$l[2]] ?? '') . ')' : ($s === 'moved' ? 'Date changed ' . e(implode(' to ', array_map('nice_date', explode(' > ', $l[2])))) : e(STATUS[$s] ?? $s))) ?> <span><?= e(nice_time($l[1])) ?></span></li>
<?php endforeach ?></ol></details>
<?php endforeach ?>
<?php if ($c['msgs']): ?>
<h2>Group messages sent</h2>
<ol class="card log"><?php foreach (array_reverse($c['msgs']) as [$at, $txt]): ?><li><?= e($txt) ?> <span><?= e(nice_time($at)) ?></span></li><?php endforeach ?></ol>
<?php endif ?>

<?php elseif ($view === 'customers'): /* ======================= CUSTOMERS ======================= */
  $f = array_map('strval', (array)($_GET['f'] ?? [])) + ['q' => '', 'last' => '', 'service' => '', 'next' => '', 'plan' => ''];
  $rows = [];
  foreach ($D['clients'] as $c) {
      $st = stats($D, $c['id']);
      $ld = $st['last']['date'] ?? '';
      if ($f['q'] !== '' && !str_contains(mb_strtolower($c['name'] . ' ' . $c['phone'] . ' ' . where($c)), mb_strtolower($f['q']))) continue;
      if ($f['last'] === 'never' && $ld !== '') continue;
      if (ctype_digit($f['last']) && ($ld === '' || $ld > date('Y-m-d', strtotime('-' . $f['last'] . ' months')))) continue;
      if ($f['service'] !== '' && !array_filter($D['visits'], fn($v) => $v['client'] === $c['id'] && $v['service'] === $f['service'])) continue;
      if ($f['next'] === 'yes' && !$st['next']) continue;
      if ($f['next'] === 'no' && $st['next']) continue;
      if ($f['plan'] === 'contract' && !$st['contract']) continue;
      if ($f['plan'] === 'oneoff' && $st['contract']) continue;
      $rows[] = [$c, $st];
  }
  usort($rows, fn($a, $b) => strcmp($a[1]['last']['date'] ?? '', $b[1]['last']['date'] ?? ''));   // longest since last service first
  $sel = fn($k, $v) => $f[$k] === $v ? ' selected' : ''; ?>
<h1>Customers</h1>
<p class="soft steps">Find customers, tick them, and send them all the same WhatsApp message. Example: everyone whose last service was more than 6 months ago.</p>
<form class="card filters" method="get">
  <input type="hidden" name="view" value="customers">
  <div class="grid four">
    <label>Last service<select name="f[last]"><option value="">Any time</option><option value="3"<?= $sel('last', '3') ?>>More than 3 months ago</option><option value="6"<?= $sel('last', '6') ?>>More than 6 months ago</option><option value="12"<?= $sel('last', '12') ?>>More than 1 year ago</option><option value="never"<?= $sel('last', 'never') ?>>Not served yet</option></select></label>
    <label>Service<select name="f[service]"><option value="">Any service</option><?= options(SERVICES, $f['service']) ?></select></label>
    <label>Next visit<select name="f[next]"><option value="">Any</option><option value="yes"<?= $sel('next', 'yes') ?>>Has a visit planned</option><option value="no"<?= $sel('next', 'no') ?>>Nothing planned</option></select></label>
    <label>Contract<select name="f[plan]"><option value="">Any</option><option value="contract"<?= $sel('plan', 'contract') ?>>AMC or repeating</option><option value="oneoff"<?= $sel('plan', 'oneoff') ?>>One-time only</option></select></label>
  </div>
  <label>Name, phone or area<input name="f[q]" type="search" value="<?= e($f['q']) ?>" placeholder="Nizampet"></label>
  <div class="row"><button class="btn main">Show customers</button><a class="btn plain" href="?view=customers">Clear filters</a><a class="btn plain" href="?view=csv">Download as spreadsheet</a></div>
</form>

<form method="post" id="group">
  <?= hidden_fields('group') ?>
  <?php foreach ($f as $k => $v): ?><input type="hidden" name="f[<?= e($k) ?>]" value="<?= e($v) ?>"><?php endforeach ?>
  <div class="card table-card">
    <p class="count"><b><?= count($rows) ?></b> customer<?= count($rows) === 1 ? '' : 's' ?> found<?php if ($rows): ?> · <label class="tick inline"><input type="checkbox" id="all"> Tick all</label><?php endif ?></p>
    <?php if ($rows): ?>
    <table class="cust">
      <thead><tr><th></th><th>Customer</th><th>Last service</th><th>Next visit</th><th>Visits</th><th>Charged</th></tr></thead>
      <tbody>
      <?php foreach ($rows as [$c, $st]): ?>
      <tr>
        <td><input type="checkbox" name="ids[]" value="<?= e($c['id']) ?>" aria-label="Tick <?= e($c['name']) ?>"></td>
        <td><a href="?client=<?= e($c['id']) ?>"><b><?= e($c['name']) ?></b></a><br><span class="soft"><?= e($c['address']) ?> · <?= e($c['phone']) ?></span><?= $st['contract'] ? ' <span class="tag repeat">↻ Contract</span>' : '' ?></td>
        <td data-l="Last service"><?= $st['last'] ? e(nice_date($st['last']['date'])) . '<br><span class="soft">' . e($st['last']['service']) . '</span>' : '<span class="soft">Not yet</span>' ?></td>
        <td data-l="Next visit"><?= $st['next'] ? e(nice_date($st['next']['date'])) : '<span class="soft">None</span>' ?></td>
        <td data-l="Visits"><?= $st['count'] ?></td>
        <td data-l="Charged"><?= e(money($st['charged'])) ?><?= $st['charged'] > $st['paid'] ? '<br><span class="owe">' . e(money($st['charged'] - $st['paid'])) . ' to pay</span>' : '' ?></td>
      </tr>
      <?php endforeach ?>
      </tbody>
    </table>
    <?php endif ?>
  </div>
  <?php if ($rows): ?>
  <section class="card">
    <h2>Message for the ticked customers</h2>
    <label>Start from<select id="tpl"><option value="">Choose a ready message</option><?php foreach (templates() as $k => $t): ?><option value="<?= e($t) ?>"><?= e($k) ?></option><?php endforeach ?></select></label>
    <label>Message<textarea name="text" id="gtext" rows="5" placeholder="Hello {name}, ..."></textarea>
    <small>{name} becomes each customer's name. {last_service} and {last_date} become their last service and its date.</small></label>
    <div class="row"><button class="btn main">Next: send one by one →</button></div>
  </section>
  <?php endif ?>
</form>
<script>
const all=document.getElementById('all');if(all)all.addEventListener('change',()=>document.querySelectorAll('input[name="ids[]"]').forEach(b=>b.checked=all.checked));
const tpl=document.getElementById('tpl');if(tpl)tpl.addEventListener('change',()=>{if(tpl.value)document.getElementById('gtext').value=tpl.value});
</script>

<?php elseif ($view === 'send' && !empty($_SESSION['group'])): /* ======================= SEND GROUP MESSAGE ======================= */
  $g = $_SESSION['group']; $list = array_filter(array_map(fn($id) => $D['clients'][$id] ?? null, $g['ids'])); $left = count(array_filter($list, fn($c) => empty($g['done'][$c['id']]))); ?>
<h1>Send to <?= count($list) ?> customer<?= count($list) === 1 ? '' : 's' ?></h1>
<p class="soft steps">WhatsApp sends to one person at a time. Press <b>Send</b>, send it in WhatsApp, come back here, and press the next one. <b id="left"><?= $left ?></b> left.</p>
<?php foreach ($list as $c): $txt = fill($g['text'], $c, stats($D, $c['id'])); $done = !empty($g['done'][$c['id']]); ?>
<article class="card gsend<?= $done ? ' sent' : '' ?>">
  <div><b><?= e($c['name']) ?></b> <span class="soft">· <?= e($c['phone']) ?></span><p class="soft small"><?= e($txt) ?></p></div>
  <a class="btn wa" target="_blank" rel="noopener" data-cid="<?= e($c['id']) ?>" href="<?= e(wa_link($c['phone'], $txt)) ?>"><?= $done ? '✓ Sent' : 'Send' ?></a>
</article>
<?php endforeach ?>
<div class="row"><a class="btn plain" href="?view=customers">Finish, back to customers</a></div>
<script>
document.querySelectorAll('.gsend .wa').forEach(a=>a.addEventListener('click',()=>{
  const f=new FormData();f.append('t',<?= json_encode($TOKEN) ?>);f.append('do','gsent');f.append('cid',a.dataset.cid);
  fetch('login.php',{method:'POST',body:f,headers:{Accept:'application/json'},keepalive:true});
  const card=a.closest('.gsend');if(!card.classList.contains('sent')){card.classList.add('sent');a.textContent='✓ Sent';const l=document.getElementById('left');l.textContent=Math.max(0,+l.textContent-1)}
}));
</script>

<?php else: /* ======================= VISITS (home) ======================= */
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
  // Today at a glance
  $todayN = $late = $payN = 0; $payRs = 0.0;
  foreach ($D['visits'] as $v) {
      if ($v['status'] === 'planned' && $v['date'] === $today) $todayN++;
      if ($v['status'] === 'planned' && $v['date'] < $today) $late++;
      if ($v['status'] === 'pay_requested') { $payN++; $payRs += (float)$v['amount']; }
  }
  $reqs = requests($D); ?>
<?php if ($D['visits']): ?>
<section class="glance">
  <a href="?tab=planned"><b><?= $todayN ?></b><span>visit<?= $todayN === 1 ? '' : 's' ?> today</span></a>
  <a class="<?= $late ? 'bad' : '' ?>" href="?tab=planned"><b><?= $late ?></b><span>overdue</span></a>
  <a href="?tab=pay_requested"><b>Rs. <?= e(number_format($payRs)) ?></b><span>waiting for payment (<?= $payN ?>)</span></a>
</section>
<?php endif ?>

<?php if ($reqs): ?>
<section class="card reqs">
  <h2>New requests from the website (<?= count($reqs) ?>)</h2>
  <?php foreach ($reqs as $k => $r): ?>
  <div class="req"><div><b><?= e($r['Name']) ?></b> · <?= e($r['Phone']) ?> · <?= e($r['Area']) ?><br><span class="soft"><?= e($r['Service']) ?> · <?= e($r['Property']) ?> · <?= e($r['Time']) ?><?= $r['Message'] !== '' ? ' · “' . e(mb_strimwidth($r['Message'], 0, 90, '…')) . '”' : '' ?></span></div>
    <div class="row"><a class="btn main" href="?form=new&req=<?= e($k) ?>">Add as customer</a><form method="post"><?= hidden_fields('hide', ['req' => $k]) ?><button class="btn plain">Hide</button></form></div></div>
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
  <p>No customers yet.</p>
  <div class="row"><a class="btn main" href="?form=new">+ Add your first customer</a>
  <form method="post"><?= hidden_fields('sample') ?><button class="btn plain">Load 6 sample records</button></form></div>
  <?php else: ?><p><?= $q !== '' ? 'Nothing matches “' . e($_GET['q']) . '”.' : 'Nothing here right now.' ?></p><?php endif ?>
</section>
<?php endif ?>

<?php foreach ($list as $v) echo visit_card($D, $v, $today); ?>
<?php endif ?>
</main>
</body>
</html>
