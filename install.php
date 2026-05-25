<?php
$host='localhost'; $user='root'; $pass=''; $name='pharmaconnect_db';
$checks=[]; $allOk=true; $pdo=null; $dbExists=false;

$phpOk=version_compare(PHP_VERSION,'7.4','>=');
$checks[]=['label'=>'PHP '.PHP_VERSION.' (need 7.4+)','ok'=>$phpOk,'fix'=>'Update PHP to 7.4 or newer'];
$allOk=$allOk&&$phpOk;

$pdoOk=extension_loaded('pdo_mysql');
$checks[]=['label'=>'PDO MySQL Extension','ok'=>$pdoOk,'fix'=>'Open php.ini, find and uncomment: extension=pdo_mysql'];
$allOk=$allOk&&$pdoOk;

$connErr='';
try {
  $sockets=['/var/run/mysqld/mysqld.sock','/run/mysqld/mysqld.sock','/tmp/mysql.sock'];
  $dsn=null; foreach($sockets as $s){if(file_exists($s)){$dsn="mysql:unix_socket=$s;charset=utf8mb4";break;}}
  if(!$dsn) $dsn="mysql:host=$host;port=3306;charset=utf8mb4";
  $pdo=new PDO($dsn,$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $connOk=true;
} catch(Exception $e){$connOk=false;$connErr=$e->getMessage();}
$checks[]=['label'=>'MySQL connection','ok'=>$connOk,'fix'=>'Start MySQL in XAMPP Control Panel. Error: '.$connErr];
$allOk=$allOk&&$connOk;

if($pdo){
  try{
    $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?");
    $st->execute([$name]); $dbExists=(int)$st->fetchColumn()>0;
  }catch(Exception $e){try{$pdo->exec("USE `$name`");$dbExists=true;}catch(Exception $e2){}}
  if($dbExists) try{$pdo->exec("USE `$name`");}catch(Exception $e){}
}
$checks[]=['label'=>"Database '$name' exists",'ok'=>$dbExists,'fix'=>"In phpMyAdmin: New → type 'pharmaconnect_db' → Create → then Import database.sql"];

$tablesOk=false; $tableList=[]; $required=['users','pharmacies','medicines','inventory','orders','order_items','prescriptions','messages','notifications','medicine_categories','otp_codes'];
if($dbExists&&$pdo){
  try{$tableList=$pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);$tablesOk=count(array_diff($required,$tableList))===0;}catch(Exception $e){}
}
$miss=array_diff($required,$tableList);
$checks[]=['label'=>'All tables ('.count($tableList).'/'.count($required).')','ok'=>$tablesOk,'fix'=>'Import database.sql into phpMyAdmin for pharmaconnect_db'.($miss?' (missing: '.implode(', ',$miss).')':'')];
$allOk=$allOk&&$tablesOk;

$seedOk=false; $seedLabel='Seed data';
if($tablesOk&&$pdo){
  try{
    $m=(int)$pdo->query("SELECT COUNT(*) FROM medicines")->fetchColumn();
    $p2=(int)$pdo->query("SELECT COUNT(*) FROM pharmacies")->fetchColumn();
    $seedOk=$m>0&&$p2>0; $seedLabel="Seed data ($m medicines, $p2 pharmacies)";
  }catch(Exception $e){}
}
$checks[]=['label'=>$seedLabel,'ok'=>$seedOk,'fix'=>'Import database.sql — it includes all seed data'];

$adminEmail='admin@pharmaconnect.rw'; $adminPw='Admin@1234'; $pwFixed=false; $pwMsg='';
if($tablesOk&&$pdo){
  try{
    $hash=password_hash($adminPw,PASSWORD_BCRYPT,['cost'=>10]);
    $st=$pdo->prepare("SELECT id FROM users WHERE email=? AND role='admin'");
    $st->execute([$adminEmail]); $admin=$st->fetch(PDO::FETCH_ASSOC);
    if($admin){$pdo->prepare("UPDATE users SET password_hash=?,is_active=1 WHERE id=?")->execute([$hash,$admin['id']]);$pwFixed=true;$pwMsg='Password reset OK.';}
    else{$pdo->prepare("INSERT INTO users(full_name,email,phone,password_hash,role,is_active)VALUES('System Administrator',?,'+250788000000',?,'admin',1)")->execute([$adminEmail,$hash]);$pwFixed=true;$pwMsg='Admin created.';}
  }catch(Exception $e){$pwMsg='Error: '.$e->getMessage();}
}
$checks[]=['label'=>"Admin account ($adminEmail)".($pwMsg?" — $pwMsg":''),'ok'=>$pwFixed,'fix'=>'Fix database issues above first'];

$uploadDir=__DIR__.'/uploads/prescriptions/';
if(!is_dir($uploadDir))@mkdir($uploadDir,0755,true);
$uploadOk=is_dir($uploadDir)&&is_writable($uploadDir);
$checks[]=['label'=>'uploads/prescriptions/ folder writable','ok'=>$uploadOk,'fix'=>'Make sure the uploads folder has write permissions'];
$allOk=$allOk&&$uploadOk;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>PharmaConnect Rwanda — Setup</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'DM Sans',system-ui,sans-serif;background:#f0f4fc;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.card{background:#fff;border-radius:18px;padding:40px;max-width:620px;width:100%;box-shadow:0 10px 40px rgba(0,0,0,.1)}
.logo{display:flex;align-items:center;gap:12px;margin-bottom:28px}
.logo-icon{width:46px;height:46px;background:#1847c4;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px}
.logo h1{font-size:20px;font-weight:800;color:#1847c4}
.logo p{font-size:12px;color:#6b7280}
.checks{display:flex;flex-direction:column;gap:10px;margin-bottom:24px}
.check{display:flex;align-items:flex-start;gap:12px;padding:13px 16px;border-radius:11px;border:1.5px solid}
.check.ok{background:#f0fdf4;border-color:#86efac}
.check.fail{background:#fef2f2;border-color:#fca5a5}
.check-lbl{font-weight:700;font-size:14px;color:#111827}
.check-fix{font-size:12px;color:#b91c1c;margin-top:4px;line-height:1.6}
.result{text-align:center;padding:18px;border-radius:12px;margin-bottom:22px;font-weight:800;font-size:16px}
.result.ok{background:#f0fdf4;color:#15803d;border:2px solid #86efac}
.result.fail{background:#fef2f2;color:#b91c1c;border:2px solid #fca5a5}
.creds{background:linear-gradient(135deg,#1338a0,#1847c4);color:#fff;border-radius:14px;padding:22px 26px;margin-bottom:20px}
.creds h3{font-size:11px;font-weight:800;opacity:.6;letter-spacing:1px;text-transform:uppercase;margin-bottom:14px}
.cr{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.15);font-size:13px}
.cr:last-child{border:none}
.cl{opacity:.75}
.cv{font-weight:800;font-family:monospace}
.actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:20px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;border:none;text-decoration:none;font-family:inherit}
.btn-blue{background:#1847c4;color:#fff}
.btn-green{background:#16a34a;color:#fff}
.btn-gray{background:#f3f4f6;color:#374151}
.warn{background:#fef3c7;border:1px solid #fcd34d;border-radius:10px;padding:13px 16px;font-size:12px;color:#92400e;line-height:1.55}
.help{background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:14px 16px;font-size:13px;color:#1e3a8a;line-height:1.8;margin-bottom:18px}
.help strong{color:#1338a0}
code{background:#e5e7eb;padding:2px 6px;border-radius:4px;font-size:12px;font-family:monospace}
</style>
</head>
<body>
<div class="card">
  <div class="logo">
    <div class="logo-icon">💊</div>
    <div><h1>PharmaConnect Rwanda</h1><p>Installation Setup</p></div>
  </div>

  <?php if(!$connOk):?>
  <div class="help">
    <strong>MySQL is not running.</strong><br>
    Open XAMPP Control Panel → Click <strong>Start</strong> next to MySQL → Wait for green light → <a href="install.php" style="color:#1847c4">Refresh this page</a>
  </div>
  <?php elseif(!$dbExists):?>
  <div class="help">
    <strong>Database not found.</strong> Follow these steps:<br>
    1. Open <a href="http://localhost/phpmyadmin" target="_blank" style="color:#1847c4">phpMyAdmin</a><br>
    2. Click <strong>New</strong> in the left sidebar<br>
    3. Type <code>pharmaconnect_db</code> → click <strong>Create</strong><br>
    4. Click <strong>pharmaconnect_db</strong> in the left sidebar → click <strong>Import</strong><br>
    5. Click <strong>Choose File</strong> → select <code>database.sql</code> from this project folder<br>
    6. Scroll down → click <strong>Go</strong><br>
    7. <a href="install.php" style="color:#1847c4">Refresh this page</a>
  </div>
  <?php elseif(!$tablesOk):?>
  <div class="help">
    <strong>Tables not imported yet.</strong><br>
    Go to <a href="http://localhost/phpmyadmin" target="_blank" style="color:#1847c4">phpMyAdmin</a> → click <strong>pharmaconnect_db</strong> → <strong>Import</strong> → choose <code>database.sql</code> → <strong>Go</strong> → <a href="install.php" style="color:#1847c4">Refresh</a>
  </div>
  <?php endif;?>

  <div class="checks">
    <?php foreach($checks as $c):?>
    <div class="check <?=$c['ok']?'ok':'fail'?>">
      <div style="font-size:18px;flex-shrink:0"><?=$c['ok']?'✅':'❌'?></div>
      <div>
        <div class="check-lbl"><?=htmlspecialchars($c['label'])?></div>
        <?php if(!$c['ok']):?><div class="check-fix"><?=htmlspecialchars($c['fix'])?></div><?php endif?>
      </div>
    </div>
    <?php endforeach?>
  </div>

  <?php if($allOk):?>
  <div class="result ok">🎉 All checks passed! PharmaConnect Rwanda is ready.</div>
  <div class="creds">
    <h3>Login Credentials</h3>
    <div class="cr"><span class="cl">Admin Email</span><span class="cv"><?=$adminEmail?></span></div>
    <div class="cr"><span class="cl">Admin Password</span><span class="cv"><?=$adminPw?></span></div>
    <div class="cr"><span class="cl">Pharmacist</span><span class="cv">marie@pharmaconnect.rw / Admin@1234</span></div>
    <div class="cr"><span class="cl">Kigali Pharmacist</span><span class="cv">grace@pharmaconnect.rw / Admin@1234</span></div>
    <div class="cr"><span class="cl">Patients</span><span class="cv">Register at /pages/register.html</span></div>
  </div>
  <div class="actions">
    <a href="index.html" class="btn btn-blue">🏠 Open Site</a>
    <a href="pages/login.html" class="btn btn-green">🔐 Login Now</a>
    <a href="pages/pharmacies.html" class="btn btn-gray">🗺️ View Map</a>
  </div>
  <div class="warn">⚠️ <strong>Security:</strong> Delete or rename <code>install.php</code> when done — it resets the admin password on every visit.</div>
  <?php else:?>
  <div class="result fail">❌ Some checks failed. Fix the issues above, then refresh.</div>
  <div class="actions">
    <a href="install.php" class="btn btn-blue">🔄 Refresh / Retry</a>
    <a href="http://localhost/phpmyadmin" target="_blank" class="btn btn-gray">Open phpMyAdmin</a>
  </div>
  <?php endif?>
</div>
<div style="max-width:600px;margin:20px auto;background:#fef9ee;border:1px solid #fcd34d;border-radius:10px;padding:16px 20px;font-family:sans-serif"><h3 style="color:#92400e;margin:0 0 8px">⚠️ If pharmacist inventory shows errors</h3><p style="font-size:13px;color:#92400e;margin:0 0 8px">Run <code>fix_database.sql</code> in phpMyAdmin to fix pharmacist assignments and inventory data.</p><ol style="font-size:13px;color:#92400e;margin:0;padding-left:18px"><li>Open phpMyAdmin → pharmaconnect_db → SQL tab</li><li>Copy contents of <code>fix_database.sql</code> and click Go</li></ol></div>
</body>
</html>
