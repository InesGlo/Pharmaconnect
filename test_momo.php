<?php
require_once 'config.php';
require_once 'lib/momo.php';
echo "<pre>";
$token = momoGetToken();
echo "Token: ".($token ? '✅ Connected! '.substr($token,0,30).'...' : '❌ Still failing')."\n";
echo "</pre>";