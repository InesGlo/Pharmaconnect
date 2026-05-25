================================================================
  PharmaConnect Rwanda — Project Structure Guide
================================================================

BACKEND FILES (Server-side — PHP & SQL)
-----------------------------------------
api.php           → Main API — handles ALL requests from browser
config.php        → Your settings (Gmail, SMS, AI chatbot keys)
mailer.php        → Sends OTP emails via Gmail SMTP
sms.php           → Sends SMS via Africa's Talking
chatbot-proxy.php → AI chatbot — forwards requests to Claude AI
install.php       → Setup checker — run once to verify everything
test.php          → Test file (can be deleted in production)

database.sql      → Fresh database setup — run ONCE in phpMyAdmin
fix_database.sql  → Fixes pharmacist assignments and inventory
fix_inventory.sql → Adds inventory data for pharmacies
fresh_install.sql → Clean install — resets everything
reset_orders.sql  → Resets order data (keeps users/medicines)
reset_order_ids.sql → Resets order ID counter back to 1

lib/              → PHPMailer library (do not touch)
uploads/          → Uploaded prescription images (auto-created)

----------------------------------------------------------------

FRONTEND FILES (Browser-side — HTML, CSS, JavaScript)
-----------------------------------------
index.html        → Homepage (landing page)
chatbot.html      → AI chatbot widget (loaded on all pages)

css/
  style.css       → All styles for the entire project
  fa/             → Font Awesome icons (local copy)

js/
  shared.js       → Shared JavaScript (header, auth, API calls)
  leaflet/        → Map library (local copy)

pages/
  login.html      → Sign in page
  register.html   → Create account + OTP verification
  pharmacies.html → GPS pharmacy map + cart + ordering
  medicines.html  → Browse medicines + search

  patient/
    dashboard.html    → Patient home
    orders.html       → View and pay for orders
    messages.html     → Chat with pharmacist
    prescriptions.html→ Upload and view prescriptions
    profile.html      → Edit profile and password

  pharmacist/
    dashboard.html    → Pharmacist home + stats
    orders.html       → Review, approve, dispatch orders
    prescriptions.html→ Verify patient prescriptions
    inventory.html    → Manage stock and prices
    messages.html     → Reply to patient messages
    profile.html      → Edit profile and password

  admin/
    dashboard.html    → System overview
    users.html        → Manage all users
    pharmacies.html   → Manage pharmacies + assign pharmacists
    medicines.html    → Medicine catalogue
    orders.html       → All orders system-wide
    pharmacists.html  → View all pharmacists

.htaccess         → Apache config (do not touch)

================================================================
  TECH STACK SUMMARY
================================================================

  BACKEND  → PHP 8 + MySQL + Apache (XAMPP)
  FRONTEND → HTML5 + CSS3 + JavaScript (no frameworks)
  LIBRARIES→ PHPMailer, Leaflet.js, Font Awesome
  SERVICES → Gmail SMTP, Africa's Talking SMS, Anthropic AI

================================================================
