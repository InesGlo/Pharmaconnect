<?php
// ================================================================
// PharmaConnect Rwanda — API
// ================================================================
error_reporting(0);
ini_set('display_errors', 0);
ob_start();
session_start();
require_once __DIR__.'/config.php';
require_once __DIR__.'/sms.php';
require_once __DIR__.'/lib/momo.php'; // ← ADDED: Real MTN MoMo payment
ob_clean();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// ── DB ────────────────────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dbname = 'pharmaconnect_db'; $user = 'root'; $pass = '';
    $sockets = ['/var/run/mysqld/mysqld.sock','/run/mysqld/mysqld.sock','/tmp/mysql.sock'];
    $dsn = null;
    foreach ($sockets as $s) { if (file_exists($s)) { $dsn = "mysql:unix_socket=$s;dbname=$dbname;charset=utf8mb4"; break; } }
    if (!$dsn) $dsn = "mysql:host=localhost;port=3306;dbname=$dbname;charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        err('Database connection failed. Check MySQL is running. ' . $e->getMessage());
    }
    return $pdo;
}

// ── Read php://input ONCE ─────────────────────────────────────────
function input(): array {
    static $data = null;
    if ($data === null) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data)) $data = [];
    }
    return $data;
}

// ── HELPERS ───────────────────────────────────────────────────────
function ok(array $d = [])  { echo json_encode(array_merge(['success'=>true], $d)); exit; }
function err(string $m)     { echo json_encode(['success'=>false,'message'=>$m]); exit; }
function p(string $k): string {
    $d = input();
    if (isset($d[$k])) return trim((string)$d[$k]);
    if (isset($_POST[$k])) return trim((string)$_POST[$k]);
    if (isset($_GET[$k]))  return trim((string)$_GET[$k]);
    return '';
}
function pInt(string $k): int  { return (int)p($k); }
function clean(string $s): string { return htmlspecialchars(strip_tags($s), ENT_QUOTES, 'UTF-8'); }
function uid(): int   { return (int)($_SESSION['user_id'] ?? 0); }
function loggedIn(): bool { return uid() > 0; }
function role(): string   { return $_SESSION['role'] ?? ''; }
function isAdmin(): bool  { return role() === 'admin'; }
function isPharmacist(): bool { return role() === 'pharmacist'; }
function requireRole(string $r) { if (role() !== $r) err('Access denied.'); }

function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $R = 6371;
    $dLat = deg2rad($lat2-$lat1); $dLng = deg2rad($lng2-$lng1);
    $a = sin($dLat/2)**2 + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)**2;
    return round($R*2*atan2(sqrt($a),sqrt(1-$a)), 2);
}

function notify(int $uid, string $title, string $msg, string $type='info') {
    try { db()->prepare("INSERT INTO notifications(user_id,title,message,type)VALUES(?,?,?,?)")->execute([$uid,$title,$msg,$type]); }
    catch(Exception $e){}
}

$action = p('action');

// ── PUBLIC ────────────────────────────────────────────────────────
switch($action) {

case 'ping': ok(['message'=>'PharmaConnect Rwanda API v2.0']);

case 'session':
    if (!loggedIn()) ok(['logged_in'=>false]);
    $st = db()->prepare("SELECT id,full_name,email,phone,role,address,latitude,longitude FROM users WHERE id=? AND is_active=1");
    $st->execute([uid()]); $user = $st->fetch();
    if (!$user) { session_destroy(); ok(['logged_in'=>false]); }
    ok(['logged_in'=>true,'user'=>$user]);

case 'register': {
    $name  = clean(p('full_name'));
    $email = strtolower(p('email'));
    $phone = clean(p('phone'));
    $pw    = p('password');
    $role2 = in_array(p('role'),['patient','pharmacist']) ? p('role') : 'patient';
    if (!$name || !$email || !$pw) err('Name, email and password are required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) err('Invalid email address.');
    if (strlen($pw) < 6) err('Password must be at least 6 characters.');
    $ex = db()->prepare("SELECT id FROM users WHERE email=?"); $ex->execute([$email]);
    if ($ex->fetch()) err('Email already registered. Please log in.');
    $hash = password_hash($pw, PASSWORD_BCRYPT, ['cost'=>10]);
    db()->prepare("INSERT INTO users(full_name,email,phone,password_hash,role,is_active)VALUES(?,?,?,?,?,1)")
        ->execute([$name,$email,$phone,$hash,$role2]);
    $uid2 = (int)db()->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $uid2;
    $_SESSION['role']    = $role2;
    ok(['message'=>'Account created!','user'=>['id'=>$uid2,'full_name'=>$name,'email'=>$email,'phone'=>$phone,'role'=>$role2]]);
}

case 'login': {
    $email = strtolower(p('email'));
    $pw    = p('password');
    if (!$email || !$pw) err('Email and password are required.');
    $st = db()->prepare("SELECT * FROM users WHERE email=?"); $st->execute([$email]);
    $user = $st->fetch();
    if (!$user || !password_verify($pw, $user['password_hash'])) err('Invalid email or password.');
    if (!$user['is_active']) err('Your account has been suspended. Contact admin.');
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role']    = $user['role'];
    ok(['message'=>'Welcome, '.$user['full_name'].'!',
        'user'=>['id'=>$user['id'],'full_name'=>$user['full_name'],'email'=>$user['email'],'phone'=>$user['phone'],'role'=>$user['role']]]);
}

case 'logout':
    session_destroy(); ok(['message'=>'Logged out.']);

case 'get_pharmacies': {
    $lat = (float)p('lat'); $lng = (float)p('lng'); $city = p('city');
    $sql = "SELECT * FROM pharmacies WHERE is_active=1"; $params = [];
    if ($city) { $sql .= " AND city=?"; $params[] = $city; }
    $sql .= " ORDER BY name";
    $st = db()->prepare($sql); $st->execute($params);
    $data = $st->fetchAll();
    if ($lat && $lng) {
        foreach ($data as &$ph) $ph['distance'] = haversine($lat,$lng,(float)$ph['latitude'],(float)$ph['longitude']);
        usort($data, fn($a,$b) => $a['distance'] <=> $b['distance']);
    }
    ok(['data'=>$data]);
}

case 'get_pharmacy_medicines': {
    $pid = pInt('pharmacy_id'); if (!$pid) err('pharmacy_id required.');
    $st = db()->prepare("SELECT m.*,c.name AS category_name,i.id AS inventory_id,i.quantity,i.price,i.expiry_date FROM inventory i JOIN medicines m ON i.medicine_id=m.id LEFT JOIN medicine_categories c ON m.category_id=c.id WHERE i.pharmacy_id=? AND i.quantity>0 ORDER BY m.name");
    $st->execute([$pid]); ok(['data'=>$st->fetchAll()]);
}

case 'get_medicines': {
    $q = '%'.p('q').'%'; $cat = pInt('category'); $rx = p('rx');
    $sql = "SELECT m.*,c.name AS category_name,MIN(i.price) AS min_price,MAX(i.price) AS max_price,SUM(i.quantity) AS total_stock,COUNT(DISTINCT i.pharmacy_id) AS pharmacy_count FROM medicines m LEFT JOIN medicine_categories c ON m.category_id=c.id LEFT JOIN inventory i ON m.id=i.medicine_id AND i.quantity>0 WHERE (m.name LIKE ? OR m.generic_name LIKE ? OR m.description LIKE ?)";
    $params = [$q,$q,$q];
    if ($cat) { $sql .= " AND m.category_id=?"; $params[] = $cat; }
    if ($rx !== '') { $sql .= " AND m.requires_prescription=?"; $params[] = (int)$rx; }
    $sql .= " GROUP BY m.id ORDER BY m.name";
    $st = db()->prepare($sql); $st->execute($params);
    ok(['data'=>$st->fetchAll()]);
}

case 'get_categories':
    ok(['data'=>db()->query("SELECT * FROM medicine_categories ORDER BY name")->fetchAll()]);

case 'get_medicine_pharmacies': {
    $mid = pInt('medicine_id');
    if (!$mid) err('medicine_id required.');
    $st = db()->prepare("SELECT p.*,i.price,i.quantity,i.expiry_date,u.full_name AS pharmacist_name
        FROM inventory i
        JOIN pharmacies p ON i.pharmacy_id=p.id
        LEFT JOIN users u ON p.pharmacist_id=u.id
        WHERE i.medicine_id=? AND i.quantity>0 AND p.is_active=1
        ORDER BY p.city,i.price ASC");
    $st->execute([$mid]);
    ok(['data'=>$st->fetchAll()]);
}

// ── OTP / EMAIL VERIFICATION ──────────────────────────────────────
case 'send_otp': {
    $email = strtolower(p('email'));
    $name  = clean(p('full_name')) ?: 'User';
    $purpose = in_array(p('purpose'), ['register','login','reset']) ? p('purpose') : 'register';
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) err('Valid email required.');
    if ($purpose === 'register') {
        $ex = db()->prepare("SELECT id FROM users WHERE email=?"); $ex->execute([$email]);
        if ($ex->fetch()) err('This email is already registered. Please log in instead.');
    }
    if ($purpose === 'login') {
        $ex = db()->prepare("SELECT id FROM users WHERE email=? AND is_active=1"); $ex->execute([$email]);
        if (!$ex->fetch()) err('No active account found with that email.');
    }
    $recent = db()->prepare("SELECT COUNT(*) FROM otp_codes WHERE email=? AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $recent->execute([$email]);
    if ((int)$recent->fetchColumn() >= 3) err('Too many requests. Please wait 5 minutes before trying again.');
    $code = str_pad((string)random_int(0, 999999), OTP_LENGTH, '0', STR_PAD_LEFT);
    $exp  = date('Y-m-d H:i:s', time() + OTP_EXPIRY_MINUTES * 60);
    db()->prepare("UPDATE otp_codes SET used=1 WHERE email=? AND purpose=? AND used=0")->execute([$email, $purpose]);
    db()->prepare("INSERT INTO otp_codes(email,code,purpose,expires_at) VALUES(?,?,?,?)")->execute([$email,$code,$purpose,$exp]);
    require_once __DIR__.'/mailer.php';
    $sent = sendOTPEmail($email, $name, $code, $purpose);
    if ($sent && MAIL_USERNAME !== 'your.email@gmail.com') {
        ok(['message'=>'Verification code sent to '.$email.'. Check your inbox.', 'email'=>$email]);
    } else {
        ok(['message'=>'Code generated. Gmail not configured — use the code shown below.', 'email'=>$email, 'dev_code'=>$code]);
    }
}

case 'verify_otp': {
    $email   = strtolower(p('email'));
    $code    = trim(p('code'));
    $purpose = in_array(p('purpose'), ['register','login','reset']) ? p('purpose') : 'register';
    if (!$email || !$code) err('Email and code are required.');
    $st = db()->prepare("SELECT * FROM otp_codes WHERE email=? AND code=? AND purpose=? AND used=0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
    $st->execute([$email, $code, $purpose]);
    $row = $st->fetch();
    if (!$row) err('Invalid or expired code. Please request a new one.');
    db()->prepare("UPDATE otp_codes SET used=1 WHERE id=?")->execute([$row['id']]);
    ok(['message'=>'Code verified.', 'email'=>$email, 'verified'=>true]);
}

case 'register_verified': {
    $email   = strtolower(p('email'));
    $name    = clean(p('full_name'));
    $phone   = clean(p('phone'));
    $pw      = p('password');
    $role2   = in_array(p('role'), ['patient','pharmacist']) ? p('role') : 'patient';
    if (!$name || !$email || !$pw) err('Name, email and password are required.');
    if (strlen($pw) < 6) err('Password must be at least 6 characters.');
    $st = db()->prepare("SELECT id FROM otp_codes WHERE email=? AND purpose='register' AND used=1 AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE) ORDER BY id DESC LIMIT 1");
    $st->execute([$email]);
    if (!$st->fetch()) err('Email not verified. Please complete the verification step.');
    $ex = db()->prepare("SELECT id FROM users WHERE email=?"); $ex->execute([$email]);
    if ($ex->fetch()) err('Email already registered.');
    $hash = password_hash($pw, PASSWORD_BCRYPT, ['cost'=>10]);
    db()->prepare("INSERT INTO users(full_name,email,phone,password_hash,role,is_active) VALUES(?,?,?,?,?,1)")
        ->execute([$name,$email,$phone,$hash,$role2]);
    $uid2 = (int)db()->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $uid2;
    $_SESSION['role']    = $role2;
    ok(['message'=>'Account created! Welcome to PharmaConnect Rwanda.',
        'user'=>['id'=>$uid2,'full_name'=>$name,'email'=>$email,'phone'=>$phone,'role'=>$role2]]);
}

default:
    if (!loggedIn()) err('You must be logged in to access this.');
}

// ── PROTECTED ─────────────────────────────────────────────────────
switch($action) {

case 'get_orders': {
    $where = "o.patient_id=?"; $params = [uid()];
    $s = p('status'); if ($s) { $where .= " AND o.status=?"; $params[] = $s; }
    $st = db()->prepare("SELECT o.*,ph.name AS pharmacy_name,ph.city AS pharmacy_city,(SELECT COUNT(*) FROM order_items WHERE order_id=o.id) AS item_count FROM orders o JOIN pharmacies ph ON o.pharmacy_id=ph.id WHERE $where ORDER BY o.created_at DESC");
    $st->execute($params); ok(['data'=>$st->fetchAll()]);
}

case 'get_order_detail': {
    $oid = pInt('order_id');
    if (isPharmacist() || isAdmin()) {
        $st = db()->prepare("SELECT o.*,ph.name AS pharmacy_name,ph.address AS pharmacy_address,ph.phone AS pharmacy_phone FROM orders o JOIN pharmacies ph ON o.pharmacy_id=ph.id WHERE o.id=?");
        $st->execute([$oid]); $order = $st->fetch(); if (!$order) err('Order not found.');
    } else {
        $st = db()->prepare("SELECT o.*,ph.name AS pharmacy_name,ph.address AS pharmacy_address,ph.phone AS pharmacy_phone FROM orders o JOIN pharmacies ph ON o.pharmacy_id=ph.id WHERE o.id=? AND o.patient_id=?");
        $st->execute([$oid,uid()]); $order = $st->fetch(); if (!$order) err('Order not found.');
    }
    $items = db()->prepare("SELECT oi.*,m.name AS medicine_name,m.dosage_form,m.strength,m.requires_prescription FROM order_items oi JOIN medicines m ON oi.medicine_id=m.id WHERE oi.order_id=?");
    $items->execute([$oid]);
    $rx = null;
    if (!empty($order['prescription_id'])) {
        $rxQ = db()->prepare("SELECT * FROM prescriptions WHERE id=?");
        $rxQ->execute([$order['prescription_id']]);
        $rx = $rxQ->fetch();
    }
    ok(['data'=>$order,'items'=>$items->fetchAll(),'prescription'=>$rx]);
}

case 'place_order': {
    $phid  = pInt('pharmacy_id');
    $items = json_decode(p('items'), true);
    $addr  = clean(p('delivery_address'));
    $rxid  = pInt('prescription_id') ?: null;
    if (!$phid || empty($items)) err('pharmacy_id and items are required.');
    db()->beginTransaction();
    try {
        $total = 0; $rows = [];
        foreach ($items as $item) {
            $mid = (int)$item['medicine_id']; $qty = (int)$item['quantity'];
            if ($qty < 1) continue;
            $inv = db()->prepare("SELECT i.quantity,i.price,m.requires_prescription,m.name FROM inventory i JOIN medicines m ON i.medicine_id=m.id WHERE i.medicine_id=? AND i.pharmacy_id=?");
            $inv->execute([$mid,$phid]); $stock = $inv->fetch();
            if (!$stock || $stock['quantity'] < $qty) { db()->rollBack(); err('Insufficient stock for one or more items.'); }
            if ($stock['requires_prescription'] && !$rxid) {
                db()->rollBack();
                err('"'.$stock['name'].'" requires a prescription. Please upload a prescription when ordering.');
            }
            if ($stock['requires_prescription'] && $rxid) {
                $rxCheck = db()->prepare("SELECT id FROM prescriptions WHERE id=? AND patient_id=? AND status IN ('approved','pending')");
                $rxCheck->execute([$rxid, uid()]);
                if (!$rxCheck->fetch()) { db()->rollBack(); err('Invalid prescription. Please upload a valid prescription.'); }
            }
            $sub = round($stock['price']*$qty,2); $total += $sub;
            $rows[] = [$mid,$qty,$stock['price'],$sub];
        }
        db()->prepare("INSERT INTO orders(patient_id,pharmacy_id,prescription_id,delivery_address,total_amount)VALUES(?,?,?,?,?)")
            ->execute([uid(),$phid,$rxid,$addr,$total]);
        $oid = (int)db()->lastInsertId();
        $ins = db()->prepare("INSERT INTO order_items(order_id,medicine_id,quantity,unit_price,subtotal)VALUES(?,?,?,?,?)");
        foreach ($rows as $r) $ins->execute(array_merge([$oid],$r));
        $ph = db()->prepare("SELECT pharmacist_id FROM pharmacies WHERE id=?"); $ph->execute([$phid]); $phRow = $ph->fetch();
        if ($phRow && $phRow['pharmacist_id']) notify($phRow['pharmacist_id'],"New Order #$oid","A patient placed a new order.",'info');
        db()->commit();
        ok(['order_id'=>$oid,'total'=>$total,'message'=>'Order placed successfully!']);
    } catch(Exception $e) { db()->rollBack(); err('Order failed: '.$e->getMessage()); }
}

// ── PAYMENT — REPLACED with real MTN MoMo integration ─────────────

case 'payment_intent': {
    // Step 1: Patient initiates payment — sends MoMo prompt to their phone
    $order_id = pInt('order_id');
    $method   = p('payment_method'); // MOMO or CREDIT_CARD
    $phone    = clean(p('phone_number'));

    if (!$order_id || !$method) err('Missing order or payment method.');

    // Load order and verify it belongs to this user
    $stmt = db()->prepare("SELECT * FROM orders WHERE id=? AND patient_id=?");
    $stmt->execute([$order_id, uid()]);
    $order = $stmt->fetch();

    if (!$order) err('Order not found.');
    if ($order['payment_status'] === 'paid') err('This order is already paid.');

    // Generate unique reference for this payment
    $ref = 'PC-' . $order_id . '-' . uniqid();

    if ($method === 'MOMO') {
        if (!$phone) err('Phone number is required for MoMo.');

        // Send prompt to patient phone via MTN MoMo API
        $result = momoRequestToPay((float)$order['total_amount'], $phone, $ref);

        if (!$result['success']) err($result['message']);

        // Save PENDING payment to database
        $stmt = db()->prepare("
            INSERT INTO payments
              (order_id, amount, currency, payment_method, payment_status, phone_number, provider_ref)
            VALUES (?, ?, 'RWF', 'MOMO', 'PENDING', ?, ?)
        ");
        $stmt->execute([$order_id, $order['total_amount'], $phone, $ref]);

        ok([
            'message' => 'Payment prompt sent to your phone. Please enter your PIN.',
            'ref'     => $ref
        ]);

    } else {
        err('Payment method not supported yet. Use MOMO.');
    }
}

case 'payment_confirm': {
    // Step 2: Frontend polls this every 3 seconds to check if patient approved PIN
    $ref = clean(p('provider_ref'));
    if (!$ref) err('Missing payment reference.');

    // Load payment from database
    $stmt = db()->prepare("SELECT * FROM payments WHERE provider_ref=?");
    $stmt->execute([$ref]);
    $payment = $stmt->fetch();

    if (!$payment) err('Payment not found.');

    // Already completed — safe to call multiple times (idempotent)
    if ($payment['payment_status'] === 'COMPLETED') {
        ok(['message' => 'Payment already confirmed!']);
    }

    // Ask MTN for current status
    $status = momoCheckStatus($ref);

    if ($status === 'SUCCESSFUL') {
        db()->beginTransaction();
        try {
            // Mark payment COMPLETED
            db()->prepare("
                UPDATE payments
                SET payment_status='COMPLETED', paid_at=NOW()
                WHERE provider_ref=?
            ")->execute([$ref]);

            // Mark order as paid and reduce stock
            db()->prepare("
                UPDATE orders
                SET payment_status='paid', status='approved'
                WHERE id=?
            ")->execute([$payment['order_id']]);

            // Reduce stock now that payment is confirmed
            $its = db()->prepare("SELECT * FROM order_items WHERE order_id=?");
            $its->execute([$payment['order_id']]);
            $order = db()->prepare("SELECT pharmacy_id FROM orders WHERE id=?");
            $order->execute([$payment['order_id']]);
            $orderRow = $order->fetch();
            foreach ($its->fetchAll() as $it) {
                db()->prepare("UPDATE inventory SET quantity=GREATEST(0,quantity-?) WHERE medicine_id=? AND pharmacy_id=?")
                    ->execute([$it['quantity'], $it['medicine_id'], $orderRow['pharmacy_id']]);
            }

            // Send SMS confirmation
            try {
                $pi = db()->prepare("SELECT u.phone,u.full_name FROM users u JOIN orders o ON o.patient_id=u.id WHERE o.id=?");
                $pi->execute([$payment['order_id']]); $piRow = $pi->fetch();
                $phi = db()->prepare("SELECT name FROM pharmacies ph JOIN orders o ON o.pharmacy_id=ph.id WHERE o.id=?");
                $phi->execute([$payment['order_id']]); $phiRow = $phi->fetch();
                if ($piRow && $piRow['phone']) {
                    $smsMsg = "PharmaConnect: Payment of RWF ".number_format($payment['amount'],0)." confirmed for order #".$payment['order_id'].". Ref: $ref. Pharmacy: ".($phiRow['name']??'N/A');
                    sendSMS($piRow['phone'], $smsMsg);
                }
            } catch(Exception $e) {}

            db()->commit();
            ok(['message' => 'Payment confirmed! Your order is now being processed.']);

        } catch(Exception $e) {
            db()->rollBack();
            err('Payment confirmation failed: ' . $e->getMessage());
        }

    } elseif ($status === 'PENDING') {
        // Patient has not entered PIN yet — tell frontend to keep polling
        echo json_encode([
            'success' => false,
            'message' => 'Waiting for PIN approval...',
            'retry'   => true
        ]);
        exit;

    } else {
        // MTN returned FAILED or unknown
        db()->prepare("
            UPDATE payments
            SET payment_status='FAILED', failure_reason='MTN declined the transaction'
            WHERE provider_ref=?
        ")->execute([$ref]);

        echo json_encode([
            'success' => false,
            'message' => 'Payment was declined by MTN. Please try again.',
            'retry'   => false
        ]);
        exit;
    }
}

case 'payment_status': {
    // Check current payment status for an order
    $order_id = pInt('order_id');
    if (!$order_id) err('order_id required.');
    $stmt = db()->prepare("
        SELECT payment_status, paid_at, payment_method, provider_ref
        FROM payments
        WHERE order_id=?
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$order_id]);
    ok(['data' => $stmt->fetch()]);
}

// ── END PAYMENT ───────────────────────────────────────────────────

case 'cancel_order': {
    $oid = pInt('order_id');
    $st = db()->prepare("SELECT * FROM orders WHERE id=? AND patient_id=?");
    $st->execute([$oid,uid()]); $order = $st->fetch();
    if (!$order) err('Order not found.');
    if (!in_array($order['status'],['pending','approved'])) err('Cannot cancel this order.');
    db()->prepare("UPDATE orders SET status='cancelled',updated_at=NOW() WHERE id=?")->execute([$oid]);
    db()->prepare("DELETE FROM messages WHERE order_id=?")->execute([$oid]);
    // Only restore stock if order was already paid
    if ($order['payment_status'] === 'paid') {
        $its = db()->prepare("SELECT * FROM order_items WHERE order_id=?"); $its->execute([$oid]);
        foreach ($its->fetchAll() as $it) {
            db()->prepare("UPDATE inventory SET quantity=quantity+? WHERE medicine_id=? AND pharmacy_id=?")->execute([$it['quantity'],$it['medicine_id'],$order['pharmacy_id']]);
        }
    }
    ok(['message'=>'Order cancelled.']);
}

case 'get_prescriptions': {
    $st = db()->prepare("SELECT * FROM prescriptions WHERE patient_id=? ORDER BY created_at DESC");
    $st->execute([uid()]); ok(['data'=>$st->fetchAll()]);
}

case 'upload_prescription': {
    if (empty($_FILES['prescription'])) err('No file uploaded.');
    $file = $_FILES['prescription'];
    $allowed = ['image/jpeg','image/png','image/gif','application/pdf'];
    if (!in_array($file['type'],$allowed)) err('Only JPG, PNG, GIF, PDF allowed.');
    if ($file['size'] > 5*1024*1024) err('Max file size is 5MB.');
    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = 'rx_'.uid().'_'.time().'.'.$ext;
    $dir  = __DIR__.'/uploads/prescriptions/';
    if (!is_dir($dir)) mkdir($dir,0755,true);
    if (!move_uploaded_file($file['tmp_name'],$dir.$name)) err('Upload failed.');
    $path = 'uploads/prescriptions/'.$name;
    db()->prepare("INSERT INTO prescriptions(patient_id,file_path,original_filename,notes)VALUES(?,?,?,?)")
        ->execute([uid(),$path,$file['name'],clean(p('notes'))]);
    $rxId=db()->lastInsertId(); ok(['message'=>'Prescription uploaded!','file_path'=>$path,'prescription_id'=>$rxId]);
}

case 'delete_prescription': {
    $rid = pInt('prescription_id');
    $st = db()->prepare("SELECT * FROM prescriptions WHERE id=? AND patient_id=?");
    $st->execute([$rid,uid()]); $rx = $st->fetch();
    if (!$rx) err('Not found.');
    if ($rx['status']==='approved') err('Cannot delete an approved prescription.');
    @unlink(__DIR__.'/'.$rx['file_path']);
    db()->prepare("DELETE FROM prescriptions WHERE id=?")->execute([$rid]);
    ok(['message'=>'Deleted.']);
}

case 'get_conversations': {
    $myId = uid(); $role = role();
    if($role === 'patient'){
        $st = db()->prepare("SELECT o.id,o.status,o.total_amount,ph.name AS pharmacy_name,
            m.message AS last_msg, m.created_at AS last_msg_time, m.sender_id AS last_sender,
            (SELECT COUNT(*) FROM messages WHERE order_id=o.id AND receiver_id=? AND is_read=0) AS unread
            FROM orders o
            JOIN pharmacies ph ON o.pharmacy_id=ph.id
            LEFT JOIN messages m ON m.id=(SELECT id FROM messages WHERE order_id=o.id ORDER BY created_at DESC LIMIT 1)
            WHERE o.patient_id=? AND o.status != 'cancelled'
            ORDER BY COALESCE(m.created_at,o.created_at) DESC");
        $st->execute([$myId,$myId]);
    } else {
        $ph = db()->prepare("SELECT id FROM pharmacies WHERE pharmacist_id=?");
        $ph->execute([$myId]); $phRow=$ph->fetch();
        if(!$phRow){ok(['data'=>[]]);break;}
        $st = db()->prepare("SELECT o.id,o.status,o.total_amount,u.full_name AS patient_name,
            m.message AS last_msg, m.created_at AS last_msg_time, m.sender_id AS last_sender,
            (SELECT COUNT(*) FROM messages WHERE order_id=o.id AND receiver_id=? AND is_read=0) AS unread
            FROM orders o
            JOIN users u ON o.patient_id=u.id
            LEFT JOIN messages m ON m.id=(SELECT id FROM messages WHERE order_id=o.id ORDER BY created_at DESC LIMIT 1)
            WHERE o.pharmacy_id=? AND o.status != 'cancelled'
            ORDER BY COALESCE(m.created_at,o.created_at) DESC");
        $st->execute([$myId,(int)$phRow['id']]);
    }
    ok(['data'=>$st->fetchAll()]);
}

case 'get_unread_count': {
    $st = db()->prepare("SELECT COUNT(DISTINCT order_id) FROM messages WHERE receiver_id=? AND is_read=0");
    $st->execute([uid()]);
    ok(['count'=>(int)$st->fetchColumn()]);
}

case 'get_messages': {
    $oid = pInt('order_id'); if (!$oid) err('order_id required.');
    $st = db()->prepare("SELECT m.*,u.full_name AS sender_name FROM messages m JOIN users u ON m.sender_id=u.id WHERE m.order_id=? ORDER BY m.created_at ASC");
    $st->execute([$oid]); ok(['data'=>$st->fetchAll()]);
}

case 'mark_messages_read': {
    $oid = pInt('order_id'); if (!$oid) err('order_id required.');
    db()->prepare("UPDATE messages SET is_read=1 WHERE order_id=? AND receiver_id=?")->execute([$oid, uid()]);
    ok(['message'=>'Marked as read.']);
}

case 'send_message': {
    $oid = pInt('order_id'); $msg = clean(p('message'));
    if (!$oid || !$msg) err('order_id and message required.');
    $order = db()->prepare("SELECT o.*,ph.pharmacist_id,ph.id AS ph_id FROM orders o JOIN pharmacies ph ON o.pharmacy_id=ph.id WHERE o.id=?");
    $order->execute([$oid]); $o = $order->fetch();
    if (!$o) err('Order not found.');
    $myId = uid();
    $isPatient = $myId === (int)$o['patient_id'];
    $isPharm = false;
    if ($o['pharmacist_id'] && $myId === (int)$o['pharmacist_id']) $isPharm = true;
    if (!$isPharm) {
        $phCheck = db()->prepare("SELECT pharmacist_id FROM pharmacies WHERE id=?");
        $phCheck->execute([$o['pharmacy_id']]); $phRow = $phCheck->fetch();
        if ($phRow && $phRow['pharmacist_id'] && $myId === (int)$phRow['pharmacist_id']) $isPharm = true;
    }
    if (!$isPatient && !$isPharm) {
        if (role() === 'pharmacist') { $isPharm = true; }
        else { err('You cannot send messages for this order.'); }
    }
    if ($isPatient) {
        $receiver = 0;
        if ($o['pharmacist_id']) { $receiver = (int)$o['pharmacist_id']; }
        else {
            $phq = db()->prepare("SELECT pharmacist_id FROM pharmacies WHERE id=? AND pharmacist_id IS NOT NULL");
            $phq->execute([$o['pharmacy_id']]); $pr = $phq->fetch();
            if ($pr) $receiver = (int)$pr['pharmacist_id'];
        }
        if (!$receiver) err('No pharmacist assigned to this pharmacy yet.');
    } else {
        $receiver = (int)$o['patient_id'];
    }
    db()->prepare("INSERT INTO messages(order_id,sender_id,receiver_id,message)VALUES(?,?,?,?)")->execute([$oid,$myId,$receiver,$msg]);
    db()->prepare("UPDATE messages SET is_read=1 WHERE order_id=? AND receiver_id=?")->execute([$oid,$myId]);
    ok(['message'=>'Sent.']);
}

case 'change_password': {
    $current = p('current_password'); $new_pw = p('new_password');
    if (!$current || !$new_pw) err('Both current and new password required.');
    if (strlen($new_pw) < 8) err('New password must be at least 8 characters.');
    $user = db()->prepare("SELECT password_hash FROM users WHERE id=?");
    $user->execute([uid()]); $u = $user->fetch();
    if (!$u || !password_verify($current, $u['password_hash'])) err('Current password is incorrect.');
    db()->prepare("UPDATE users SET password_hash=?,updated_at=NOW() WHERE id=?")->execute([password_hash($new_pw,PASSWORD_DEFAULT),uid()]);
    ok(['message'=>'Password changed successfully.']);
}

case 'update_profile': {
    $name = clean(p('full_name')); $phone = clean(p('phone')); $addr = clean(p('address'));
    $lat = p('latitude')!==''?(float)p('latitude'):null;
    $lng = p('longitude')!==''?(float)p('longitude'):null;
    if (!$name) err('Name is required.');
    db()->prepare("UPDATE users SET full_name=?,phone=?,address=?,latitude=?,longitude=?,updated_at=NOW() WHERE id=?")->execute([$name,$phone,$addr,$lat,$lng,uid()]);
    ok(['message'=>'Profile updated!']);
}

case 'get_notifications': {
    $st = db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
    $st->execute([uid()]); ok(['data'=>$st->fetchAll()]);
}

case 'mark_notification_read':
    db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([uid()]);
    ok(['message'=>'Marked read.']);

// ── PHARMACIST ────────────────────────────────────────────────────
case 'get_dashboard_stats': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    $ph = db()->prepare("SELECT id FROM pharmacies WHERE pharmacist_id=? AND is_active=1");
    $ph->execute([uid()]); $phRow = $ph->fetch(); $phid = $phRow?(int)$phRow['id']:0;
    $q = function($sql,$params=[]) { $st=db()->prepare($sql); $st->execute($params); return $st->fetchColumn(); };
    $rev = (float)$q("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE pharmacy_id=? AND payment_status='paid' AND DATE(created_at)=CURDATE()",[$phid]);
    ok(['data'=>[
        'pharmacy_id'           =>$phid,
        'pending_orders'        =>(int)$q("SELECT COUNT(*) FROM orders WHERE pharmacy_id=? AND status='pending'",[$phid]),
        'approved_orders'       =>(int)$q("SELECT COUNT(*) FROM orders WHERE pharmacy_id=? AND status='approved'",[$phid]),
        'paid_orders'           =>(int)$q("SELECT COUNT(*) FROM orders WHERE pharmacy_id=? AND status='paid'",[$phid]),
        'dispatched_orders'     =>(int)$q("SELECT COUNT(*) FROM orders WHERE pharmacy_id=? AND status='dispatched'",[$phid]),
        'delivered_orders'      =>(int)$q("SELECT COUNT(*) FROM orders WHERE pharmacy_id=? AND status='delivered'",[$phid]),
        'pending_prescriptions' =>(int)$q(
            "SELECT COUNT(DISTINCT p.id) FROM prescriptions p
             JOIN orders o ON o.prescription_id=p.id
             WHERE o.pharmacy_id=? AND p.status='pending'
             AND o.status IN ('pending','approved')",[$phid]),
        'low_stock'             =>(int)$q("SELECT COUNT(*) FROM inventory WHERE pharmacy_id=? AND quantity<10",[$phid]),
        'revenue_today'         =>$rev,
        'new_cancelled'         =>(int)$q("SELECT COUNT(*) FROM orders WHERE pharmacy_id=? AND status='cancelled' AND updated_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)",[$phid]),
    ]]);
}

case 'get_ph_orders': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    $ph = db()->prepare("SELECT id FROM pharmacies WHERE pharmacist_id=?"); $ph->execute([uid()]); $phRow=$ph->fetch();
    if (!$phRow) err('No pharmacy assigned to your account.');
    $where = "o.pharmacy_id=?"; $params = [(int)$phRow['id']];
    $s = p('status'); if ($s) { $where.=" AND o.status=?"; $params[]=$s; }
    $st = db()->prepare("SELECT o.*,u.full_name AS patient_name,u.phone AS patient_phone,(SELECT COUNT(*) FROM order_items WHERE order_id=o.id) AS item_count FROM orders o JOIN users u ON o.patient_id=u.id WHERE $where ORDER BY o.created_at DESC");
    $st->execute($params); ok(['data'=>$st->fetchAll()]);
}

case 'mark_orders_seen': {
    if (!isPharmacist()) err('Access denied.');
    $ph = db()->prepare("SELECT id FROM pharmacies WHERE pharmacist_id=?");
    $ph->execute([uid()]); $phRow = $ph->fetch();
    if (!$phRow) err('No pharmacy assigned.');
    db()->prepare("UPDATE pharmacies SET updated_at=NOW() WHERE id=?")->execute([$phRow['id']]);
    ok(['message'=>'Seen.']);
}

case 'update_order_status': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    $oid = pInt('order_id'); $status = p('status');
    if (!in_array($status,['approved','rejected','dispatched','delivered'])) err('Invalid status.');
    $reason = clean(p('reason'));
    $extra = ($status==='rejected') ? ",rejection_reason=?" : '';
    $params = ($status==='rejected') ? [$status,$reason,$oid] : [$status,$oid];
    db()->prepare("UPDATE orders SET status=?$extra,updated_at=NOW() WHERE id=?")->execute($params);
    $o = db()->prepare("SELECT patient_id FROM orders WHERE id=?"); $o->execute([$oid]); $or=$o->fetch();
    if ($or) notify($or['patient_id'],"Order #$oid $status","Your order has been $status.",$status==='rejected'?'error':'success');
    ok(['message'=>"Order $status."]);
}

case 'get_ph_prescriptions': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    $phRow = db()->prepare("SELECT id FROM pharmacies WHERE pharmacist_id=?");
    $phRow->execute([uid()]); $ph = $phRow->fetch();
    if (!$ph) ok(['data'=>[]]);
    $phId = (int)$ph['id'];
    $st = db()->prepare(
        "SELECT DISTINCT p.*,u.full_name AS patient_name,u.phone AS patient_phone
         FROM prescriptions p
         JOIN users u ON p.patient_id=u.id
         WHERE p.patient_id IN (
             SELECT DISTINCT patient_id FROM orders WHERE pharmacy_id=?
         )
         OR p.notes LIKE ?
         ORDER BY p.status ASC, p.created_at DESC"
    );
    $st->execute([$phId, '%[pharmacy:'.$phId.']%']); ok(['data'=>$st->fetchAll()]);
}

case 'review_prescription': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    $rid = pInt('prescription_id'); $status = p('status'); $notes = clean(p('notes'));
    if (!in_array($status,['approved','rejected'])) err('Invalid status.');
    db()->prepare("UPDATE prescriptions SET status=?,pharmacist_id=?,pharmacist_notes=?,reviewed_at=NOW() WHERE id=?")->execute([$status,uid(),$notes,$rid]);
    ok(['message'=>"Prescription $status."]);
}

case 'get_inventory': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    $ph = db()->prepare("SELECT id FROM pharmacies WHERE pharmacist_id=?"); $ph->execute([uid()]); $phRow=$ph->fetch();
    if (!$phRow) err('No pharmacy assigned.');
    $st = db()->prepare("SELECT i.*,m.name AS medicine_name,m.generic_name,m.dosage_form,m.strength,m.requires_prescription FROM inventory i JOIN medicines m ON i.medicine_id=m.id WHERE i.pharmacy_id=? ORDER BY m.name");
    $st->execute([(int)$phRow['id']]); ok(['data'=>$st->fetchAll()]);
}

case 'add_medicine': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    $ph = db()->prepare("SELECT id FROM pharmacies WHERE pharmacist_id=?"); $ph->execute([uid()]); $phRow=$ph->fetch();
    if (!$phRow) err('No pharmacy assigned.');
    $phid=(int)$phRow['id']; $mid=pInt('medicine_id'); $qty=pInt('quantity'); $price=(float)p('price'); $exp=p('expiry_date')?:null;
    if (!$mid||$qty<0||$price<=0) err('medicine_id, quantity and price required.');
    $ex = db()->prepare("SELECT id FROM inventory WHERE medicine_id=? AND pharmacy_id=?"); $ex->execute([$mid,$phid]); $inv=$ex->fetch();
    if ($inv) db()->prepare("UPDATE inventory SET quantity=quantity+?,price=?,expiry_date=?,updated_at=NOW() WHERE medicine_id=? AND pharmacy_id=?")->execute([$qty,$price,$exp,$mid,$phid]);
    else db()->prepare("INSERT INTO inventory(medicine_id,pharmacy_id,quantity,price,expiry_date)VALUES(?,?,?,?,?)")->execute([$mid,$phid,$qty,$price,$exp]);
    ok(['message'=>'Stock saved!']);
}

case 'update_stock': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    $iid=pInt('inventory_id'); $qty=pInt('quantity'); $price=(float)p('price');
    db()->prepare("UPDATE inventory SET quantity=?,price=?,updated_at=NOW() WHERE id=?")->execute([$qty,$price,$iid]);
    ok(['message'=>'Updated.']);
}

case 'delete_medicine_inv': {
    if (!isPharmacist()&&!isAdmin()) err('Access denied.');
    db()->prepare("DELETE FROM inventory WHERE id=?")->execute([pInt('inventory_id')]);
    ok(['message'=>'Removed.']);
}

// ── ADMIN ─────────────────────────────────────────────────────────
case 'admin_stats': {
    requireRole('admin');
    $q = fn($sql) => db()->query($sql)->fetchColumn();
    ok(['data'=>[
        'total_users'        =>(int)$q("SELECT COUNT(*) FROM users"),
        'total_patients'     =>(int)$q("SELECT COUNT(*) FROM users WHERE role='patient'"),
        'total_pharmacists'  =>(int)$q("SELECT COUNT(*) FROM users WHERE role='pharmacist'"),
        'total_pharmacies'   =>(int)$q("SELECT COUNT(*) FROM pharmacies WHERE is_active=1"),
        'kigali_pharmacies'  =>(int)$q("SELECT COUNT(*) FROM pharmacies WHERE city='Kigali' AND is_active=1"),
        'musanze_pharmacies' =>(int)$q("SELECT COUNT(*) FROM pharmacies WHERE city='Musanze' AND is_active=1"),
        'total_medicines'    =>(int)$q("SELECT COUNT(*) FROM medicines"),
        'total_orders'       =>(int)$q("SELECT COUNT(*) FROM orders"),
        'pending_orders'     =>(int)$q("SELECT COUNT(*) FROM orders WHERE status='pending'"),
        'total_revenue'      =>(float)$q("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid'"),
    ]]);
}

case 'admin_users': {
    requireRole('admin');
    $role2 = p('role'); $search = '%'.p('search').'%';
    $sql = "SELECT id,full_name,email,phone,role,is_active,created_at FROM users WHERE (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)"; $params=[$search,$search,$search];
    if ($role2) { $sql.=" AND role=?"; $params[]=$role2; }
    $sql .= " ORDER BY created_at DESC";
    $st = db()->prepare($sql); $st->execute($params); ok(['data'=>$st->fetchAll()]);
}

case 'admin_toggle_user': {
    requireRole('admin');
    db()->prepare("UPDATE users SET is_active=1-is_active WHERE id=? AND role!='admin'")->execute([pInt('user_id')]);
    ok(['message'=>'User status updated.']);
}

case 'admin_delete_user': {
    requireRole('admin');
    db()->prepare("DELETE FROM users WHERE id=? AND role!='admin'")->execute([pInt('user_id')]);
    ok(['message'=>'User deleted.']);
}

case 'admin_pharmacies': {
    requireRole('admin');
    ok(['data'=>db()->query("SELECT p.*,u.full_name AS pharmacist_name FROM pharmacies p LEFT JOIN users u ON p.pharmacist_id=u.id ORDER BY p.city,p.name")->fetchAll()]);
}

case 'admin_save_pharmacy': {
    requireRole('admin'); $id = pInt('id');
    $data = [clean(p('name')),clean(p('address')),clean(p('city'))?:'Musanze',clean(p('phone')),clean(p('email')),clean(p('license_number')),(float)p('latitude'),(float)p('longitude'),clean(p('opening_hours')),clean(p('description'))];
    if ($id) { $data[]=$id; db()->prepare("UPDATE pharmacies SET name=?,address=?,city=?,phone=?,email=?,license_number=?,latitude=?,longitude=?,opening_hours=?,description=? WHERE id=?")->execute($data); ok(['message'=>'Updated.']); }
    else { db()->prepare("INSERT INTO pharmacies(name,address,city,phone,email,license_number,latitude,longitude,opening_hours,description)VALUES(?,?,?,?,?,?,?,?,?,?)")->execute($data); ok(['id'=>(int)db()->lastInsertId(),'message'=>'Pharmacy created.']); }
}

case 'admin_toggle_pharmacy': {
    requireRole('admin');
    db()->prepare("UPDATE pharmacies SET is_active=1-is_active WHERE id=?")->execute([pInt('pharmacy_id')]);
    ok(['message'=>'Status updated.']);
}

case 'admin_assign_pharmacist': {
    requireRole('admin');
    $uid2 = pInt('pharmacist_id')?:null;
    db()->prepare("UPDATE pharmacies SET pharmacist_id=? WHERE id=?")->execute([$uid2,pInt('pharmacy_id')]);
    ok(['message'=>$uid2?'Assigned.':'Unassigned.']);
}

case 'admin_all_orders': {
    requireRole('admin');
    $where="1=1"; $params=[];
    $s=p('status'); if($s){$where.=" AND o.status=?";$params[]=$s;}
    $st=db()->prepare("SELECT o.*,u.full_name AS patient_name,ph.name AS pharmacy_name,ph.city AS pharmacy_city,(SELECT COUNT(*) FROM order_items WHERE order_id=o.id) AS item_count FROM orders o JOIN users u ON o.patient_id=u.id JOIN pharmacies ph ON o.pharmacy_id=ph.id WHERE $where ORDER BY o.created_at DESC LIMIT 200");
    $st->execute($params); ok(['data'=>$st->fetchAll()]);
}

case 'admin_add_medicine': {
    requireRole('admin'); $name=clean(p('name')); if(!$name)err('Name required.');
    db()->prepare("INSERT INTO medicines(name,generic_name,category_id,dosage_form,strength,manufacturer,requires_prescription,description)VALUES(?,?,?,?,?,?,?,?)")
        ->execute([$name,clean(p('generic_name')),pInt('category_id')?:null,clean(p('dosage_form')),clean(p('strength')),clean(p('manufacturer'))?:'Generic',(int)p('requires_prescription'),clean(p('description'))]);
    ok(['message'=>'Medicine added.']);
}

case 'admin_delete_medicine': {
    requireRole('admin');
    db()->prepare("DELETE FROM medicines WHERE id=?")->execute([pInt('medicine_id')]);
    ok(['message'=>'Deleted.']);
}

default: err("Unknown action: $action");
}
