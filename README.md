# KYC Platform v2 — Enterprise Edition

Production-ready KYC + payment platform with:
- 🌍 Country-specific compliance (44 countries, FCA/AMLD5/FinCEN/FATF)
- 🔌 Stripe + PayPal payment gateways
- 🤖 Stripe Identity + Onfido document verification APIs
- 🛡️ PEP/sanctions screening via ComplyAdvantage
- 🔒 Rate limiting, brute-force protection, CSRF
- 📊 Full admin dashboard with charts, audit log export
- ⚙️ DB-driven settings (no config file edits needed)
- 💰 Flexible plans: free tier + paid tiers

---

## Quick Start

```bash
# 1. Install
git clone https://yourrepo/kyc-v2 && cd kyc-v2
composer install

# 2. Database
mysql -u root -p < database/schema.sql

# 3. Config
cp .env.example .env
nano .env   # Set DB credentials

# 4. Web server → point to /public
```

### Minimum .env
```
DB_HOST=localhost
DB_NAME=kyc_platform
DB_USER=root
DB_PASS=

APP_DEBUG=false
```

Everything else (Stripe keys, API tokens, email) is configured from the **Admin Panel → Settings**.

---

## Default Login
```
Email:    admin@kycplatform.com
Password: Admin@1234
```
Change immediately after setup.

---

## Admin Panel Features

### ⚙️ Settings (7 tabs)
| Tab | What you configure |
|-----|-------------------|
| General | Site name, URL, currency, maintenance mode |
| KYC Rules | Auto-approve, expiry, file limits, free plan toggle |
| Payment | Stripe keys, PayPal, enable/disable gateways |
| API Integrations | Onfido, ComplyAdvantage, Twilio 2FA |
| Email / SMTP | Mail server, from address |
| Security | Login lockout, session lifetime, HTTPS |
| Notifications | Admin alerts, email triggers |

### 💰 Plans & Pricing
- Create/edit/deactivate plans via modal UI
- Free plan toggle (bypasses payment)
- Stripe Price ID for subscription billing
- Verification level per plan (basic/standard/enhanced/enterprise)

### 🌍 Country Compliance
- 44 countries pre-loaded with regulation data
- Editable risk level, EDD flag, sanctions, FATF blacklist
- Data retention years per country (UK=5, CH=10, etc.)
- Blocked countries prevented from submitting KYC

### 📋 Applications
- Filter by status, risk level, country, search
- AML-flagged applications surfaced at top
- Full compliance view per application
- Stripe Identity and Onfido results visible
- Approve / reject / resubmit / mark under review
- Email sent to applicant on every status change

### 📜 Audit Log
- Every action logged (review, settings change, login, etc.)
- Export to CSV for regulators

---

## API Integrations

### Stripe (Payments)
1. Get keys from dashboard.stripe.com
2. Admin → Settings → Payment → paste keys
3. Set webhook: `https://yourdomain.com/payment/webhook`
   Events: `payment_intent.succeeded`, `payment_intent.payment_failed`

### Stripe Identity (~$1.50/check)
1. Same Stripe account
2. Admin → Settings → Payment → Enable Stripe Identity → On
3. Automatically used for Standard+ plans

### Onfido (document deep-check)
1. Sign up at onfido.com
2. Admin → Settings → API → Onfido API Token
3. Used for Enterprise plan verification level

### ComplyAdvantage (PEP/sanctions)
1. Sign up at complyadvantage.com
2. Admin → Settings → API → paste API key
3. Run on every application submission

### PayPal
1. Create app at developer.paypal.com
2. Admin → Settings → Payment → PayPal section
3. Switch mode to Live when ready

### Twilio (2FA SMS)
1. Get credentials from twilio.com
2. Admin → Settings → API → Twilio section

---

## File Structure
```
kyc-v2/
├── public/          # Web root
│   ├── index.php    # Router
│   └── .htaccess
├── src/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── KycController.php
│   │   ├── PaymentController.php
│   │   └── Admin/
│   │       ├── DashboardController.php
│   │       └── SettingsController.php
│   ├── Models/      Database, User, KycApplication, Payment
│   ├── Middleware/  Auth
│   ├── Security/    RateLimiter
│   └── Services/
│       ├── SettingsService.php    DB-driven config
│       ├── ComplianceService.php  Country rules, risk scoring
│       ├── VerificationService.php Stripe Identity + Onfido
│       ├── PayPalService.php
│       ├── EmailService.php
│       └── FileUploadService.php
├── templates/
│   ├── admin/
│   │   ├── layouts/  (sidebar + topbar)
│   │   ├── settings/ (index, plans, compliance)
│   │   ├── dashboard.php
│   │   ├── applications.php
│   │   ├── view-application.php
│   │   ├── users.php
│   │   ├── payments.php
│   │   └── audit-log.php
│   ├── auth/
│   └── kyc/
├── database/
│   └── schema.sql   (44 countries, all tables, seeds)
└── composer.json
```

---

## Country Compliance Coverage

| Region | Countries | Regulation |
|--------|-----------|-----------|
| UK | GBR | FCA / MLR 2017 |
| EU | DEU, FRA, NLD, ITA, ESP + 10 more | AMLD5/AMLA |
| North America | USA, CAN, MEX | FinCEN/BSA, FINTRAC |
| Asia-Pacific | JPN, SGP, AUS, HKG, MYS, THA, IND | Various |
| Middle East | ARE, SAU, EGY | CBUAE, SAMA |
| Africa | NGA, ZAF | EFCC, FICA |
| Sanctioned | PRK, IRN, SYR, CUB | UNSC/OFAC — **Blocked** |

---

## Security Features
- CSRF on all forms
- Bcrypt password hashing (cost 12)
- Rate limiting (DB-based, configurable max attempts + lockout)
- MIME-type file validation
- Randomized stored filenames
- SQL injection: prepared statements throughout
- Session regeneration on login
- Uploads stored outside web root (configure `UPLOAD_PATH`)
- Security headers in .htaccess
- IP blocking on brute force
- Document expiry validation
- Sanctions/FATF country blocking
