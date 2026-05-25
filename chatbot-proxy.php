<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { echo '{}'; exit; }

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$messages = isset($data['messages']) ? $data['messages'] : [];
$system = isset($data['system']) ? $data['system'] : '';

// Get last user message for rule-based fallback
$lastMsg = '';
foreach (array_reverse($messages) as $m) {
    if (isset($m['role']) && $m['role'] === 'user') {
        $lastMsg = strtolower(trim(isset($m['content']) ? $m['content'] : ''));
        break;
    }
}

// Try Anthropic API if key is configured
$configFile = __DIR__ . '/config.php';
if (file_exists($configFile)) {
    require_once $configFile;
}
$apiKey = (defined('ANTHROPIC_API_KEY') && ANTHROPIC_API_KEY !== '') ? ANTHROPIC_API_KEY : '';

if (!empty($apiKey) && !empty($messages)) {
    $payload = json_encode([
        'model'      => 'claude-haiku-4-5-20251001',
        'max_tokens' => 500,
        'system'     => $system,
        'messages'   => $messages
    ]);
    $ctx = stream_context_create(['http' => [
        'method'        => 'POST',
        'header'        => "Content-Type: application/json\r\nx-api-key: {$apiKey}\r\nanthropic-version: 2023-06-01",
        'content'       => $payload,
        'timeout'       => 15,
        'ignore_errors' => true,
    ]]);
    $response = @file_get_contents('https://api.anthropic.com/v1/messages', false, $ctx);
    if ($response !== false) {
        $decoded = json_decode($response, true);
        if (isset($decoded['content'][0]['text'])) {
            echo $response;
            exit;
        }
    }
}

// Rule-based fallback (no API key needed)
function getReply(string $msg): string {
    if (preg_match('/^(hi|hello|hey|muraho|bonjour|salut|good morning|good evening|howdy)/u', $msg)) {
        return "👋 Muraho! Welcome to PharmaConnect Rwanda!\n\nI can help you with:\n💊 Finding medicines & pharmacies near you\n🛒 How to place an order\n💳 Payments (MTN MoMo, Airtel, Card)\n📋 Uploading prescriptions\n📦 Tracking your order\n\nWhat would you like to know?";
    }
    if (preg_match('/how are you|comment|ça va/u', $msg)) {
        return "I\'m great, thank you! 😊 Ready to help you find medicines and pharmacies across Rwanda. What do you need?";
    }
    if (preg_match('/pharmac|where|location|near|kigali|musanze/u', $msg)) {
        return "📍 We have 12 verified pharmacies across Rwanda:\n\n🏙️ Kigali (7): Nyarugenge, Kimironko, Remera, Kicukiro, Gisozi, Nyamirambo, Downtown\n🏔️ Musanze (5): Central, Rubavu Road, Kinigi, Cyuve, Nyange\n\nGo to the Pharmacies page to see them on a live GPS map sorted by your distance!";
    }
    if (preg_match('/medicine|drug|pills|tablet|paracetamol|amoxicillin|malaria|artemether|diabetes|metformin|asthma|salbutamol|ibuprofen/u', $msg)) {
        return "💊 We stock 20+ medicines including:\n• Paracetamol, Ibuprofen (pain/fever)\n• Artemether-Lumefantrine — malaria (Rx)\n• Amoxicillin, Ciprofloxacin — antibiotics (Rx)\n• Metformin — diabetes (Rx)\n• Salbutamol — asthma inhaler (Rx)\n• Omeprazole, ORS, Vitamins, Zinc\n\nSearch on the Medicines page to see which pharmacy near you has it in stock!";
    }
    if (preg_match('/how.*(order|buy)|order.*how|place.*order/u', $msg)) {
        return "🛒 How to order:\n1. Go to Pharmacies → find one near you on the map\n2. Browse their stock → add medicines to cart\n3. If Rx medicine → upload your prescription in the order form\n4. Enter delivery address & choose payment method\n5. Place order → pharmacist reviews & approves\n6. Pay via MTN MoMo, Airtel or Card\n7. Track delivery to your door 🚚";
    }
    if (preg_match('/pay|momo|mobile money|airtel|card|visa|mastercard/u', $msg)) {
        return "💳 Payment options:\n\n📱 MTN Mobile Money — USSD push to your MTN number\n📲 Airtel Money — same on Airtel number\n💳 Bank Card — Visa or Mastercard\n\n✅ You only pay AFTER the pharmacist approves your order!";
    }
    if (preg_match('/prescription|rx|upload|prescrib/u', $msg)) {
        return "📋 For Rx medicines (malaria, diabetes, antibiotics...) you need a prescription.\n\nWhen ordering, upload a clear photo of your prescription right in the order form. The pharmacist will review and approve it. No need to go anywhere separately — it\'s all in one step!";
    }
    if (preg_match('/track|status|where.*order|delivery/u', $msg)) {
        return "📦 Order status steps:\n⏳ Pending → ✅ Approved → 💳 Paid → 🚚 Dispatched → 📦 Delivered\n\nGo to My Orders to see live status and chat with your pharmacist.";
    }
    if (preg_match('/register|sign up|create account|login|sign in/u', $msg)) {
        return "👤 To create an account:\n1. Click Get Started on the homepage\n2. Enter name, email and password\n3. Check your email for a 6-digit verification code\n4. Enter the code and you\'re in!\n\nAlready have an account? Click Sign In.";
    }
    if (preg_match('/thank|merci|murakoze/u', $msg)) {
        return "You\'re welcome! 😊 Stay healthy and feel free to ask anything else. 💊";
    }
    return "I\'m PharmaConnect Rwanda\'s assistant! I can help with:\n\n💊 Medicines in stock\n🗺️ Nearby pharmacies\n🛒 How to order\n💳 Payment methods\n📋 Prescriptions\n📦 Order tracking\n\nTry asking: \'Where are your pharmacies?\' or \'How do I order?\'";
}

echo json_encode(['content' => [['type' => 'text', 'text' => getReply($lastMsg)]]]);
