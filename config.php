<?php
// ================================================================
// PharmaConnect Rwanda — Email Configuration
// Edit this file with your Gmail credentials to enable email OTP
// ================================================================

define('MAIL_ENABLED', true);          // Set to false to disable email OTP

define('MAIL_HOST',       'smtp.gmail.com');
define('MAIL_PORT',       587);
define('MAIL_USERNAME',   'iabingabe@gmail.com');   // ← Your Gmail address
define('MAIL_PASSWORD',   'tygo hvug jqqs uglu');    // ← Your Gmail App Password
define('MAIL_FROM_NAME',  'PharmaConnect Rwanda');
define('MAIL_FROM_EMAIL', 'iabingabe@gmail.com');   // ← Same Gmail address

// OTP Settings
define('OTP_EXPIRY_MINUTES', 10);   // Code expires after 10 minutes
define('OTP_LENGTH', 6);            // 6-digit code

// ================================================================
// SMS Configuration (Africa's Talking)
// Sign up free at https://africastalking.com — Rwanda supported
// Set AT_SANDBOX to false when going live
// ================================================================
define('SMS_ENABLED',   false);          // Set to true after signup
define('AT_USERNAME',   'sandbox');      // Your Africa's Talking username  
define('AT_API_KEY',    'your-api-key'); // Your API key from dashboard
define('AT_SANDBOX',    true);           // true = test mode, false = live
define('SMS_FROM',      'PharmaCon');    // Sender ID (max 11 chars)

// ================================================================
// Anthropic API Key for AI Chatbot
// Get your key from: https://console.anthropic.com
// ================================================================
define('ANTHROPIC_API_KEY', '');  // Paste your key here: sk-ant-...
// MTN MoMo Sandbox Credentials
define('MOMO_USER',             '525807c4-e05a-4f86-8249-2b56beb4824e');
define('MOMO_KEY',              '7a7c48207d034194beb9fcc3637addda');
define('MOMO_SUBSCRIPTION_KEY', '19aeb357a6f440f4a9a8bba27f113979');
define('MOMO_ENV',              'sandbox'); // change to 'mtnrwanda' when going live
define('MOMO_CURRENCY',         'EUR');     // sandbox uses EUR; live Rwanda uses RWF
define('MOMO_BASE_URL',         'https://sandbox.momodeveloper.mtn.com');