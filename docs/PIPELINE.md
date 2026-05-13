# 🔄 Pipeline Walkthrough — Real World Examples

> How KYC Platform works end-to-end, from the perspective of an installer, a customer, and a business compliance officer.

---

## Pipeline Overview

```
INSTALLER          CUSTOMER             BUSINESS/ADMIN
(Developer)        (End User)           (Compliance Team)
    │                   │                      │
    │ Deploy & Config    │                      │
    ▼                   │                      │
[Server Up]             │                      │
    │                   │                      │
    │            [Register Account]             │
    │                   │                      │
    │            [Choose + Pay Plan]            │
    │                   │                      │
    │            [4-Step KYC Form]             │
    │                   │                      │
    │            [Auto Checks Run] ─────────────┤
    │                   │           Risk Score  │
    │                   │           Sanctions   │
    │                   │           Doc OCR     │
    │                   │                      │
    │                   │              [Admin Reviews]
    │                   │                      │
    │            ◄──────┼──── [Decision Email] ─┤
    │                   │                      │
    │            [Access Granted]       [Audit Log]
```

---

## Scenario 1: The Installer (Developer / DevOps)

> **Who:** A developer at a fintech startup called "Asteria Finance"  
> **Task:** Deploy and configure KYC Platform for their UK crypto exchange

### Day 1: Deployment

```bash
# 1. Clone repo on VPS
ssh root@185.123.45.67
git clone https://github.com/yourrepo/kyc-platform.git /var/www/kyc
cd /var/www/kyc

# 2. Install dependencies
composer install --no-dev --optimize-autoloader

# 3. Database
mysql -u root -p -e "CREATE DATABASE asteria_kyc;"
mysql -u root -p asteria_kyc < database/schema.sql

# 4. Environment
cp .env.example .env
nano .env
```

```env
DB_HOST=localhost
DB_NAME=asteria_kyc
DB_USER=asteriauser
DB_PASS=Xk92!mPq7vNt
APP_DEBUG=false
UPLOAD_PATH=/var/secure/asteria-docs/
```

```bash
# 5. Web server
sudo nano /etc/nginx/sites-available/kyc.asteria.com
# [configure as per INSTALL.md]
sudo certbot --nginx -d kyc.asteria.com

# 6. Permissions
chown -R www-data:www-data /var/www/kyc
chmod 775 /var/secure/asteria-docs/
```

### Day 1: Admin Configuration

The developer logs into `https://kyc.asteria.com/admin` and configures:

**General Settings:**
```
Platform Name:  Asteria KYC
Site URL:       https://kyc.asteria.com
Support Email:  compliance@asteria.com
Currency:       GBP
```

**Payment Settings:**
```
Stripe Publishable Key: pk_live_51abc...
Stripe Secret Key:      sk_live_51abc...
Stripe Webhook Secret:  whsec_abc123...
Enable PayPal:          OFF (not needed)
```

**KYC Settings:**
```
Require Payment Before KYC: ON
Free Plan:                  OFF (all users must pay)
KYC Expiry:                 365 days
Auto-Approve Low Risk:      OFF (manual review required)
Require Selfie:             ON
Liveness Check:             ON
```

**API Settings:**
```
Stripe Identity:        ON (for Standard+ plans)
Onfido API Token:       api_live_xxx (Enterprise plans)
ComplyAdvantage Key:    abc123def (all plans)
```

**Plans Configured:**
```
┌──────────────┬──────────┬─────────────────────────────┐
│ Basic        │ £0/free  │ Manual review, 5 days        │
│ Standard     │ £25      │ Stripe Identity, 24hrs       │
│ Professional │ £75      │ + ComplyAdvantage screening  │
│ Enterprise   │ £195/mo  │ + Onfido + API access        │
└──────────────┴──────────┴─────────────────────────────┘
```

**Country Rules (UK-specific):**
```
GBR (UK):  Low risk, FCA/MLR2017, 5yr retention
USA:       Low risk, FinCEN
IRN (Iran): Blocked, Sanctioned
PRK (N.Korea): Blocked, FATF blacklist
RUS (Russia): High risk, EDD required
```

---

## Scenario 2: The Customer (End User)

> **Who:** James Wilson, 34, UK resident wanting to trade crypto on Asteria Finance  
> **Task:** Complete KYC to unlock trading

### Step 1: Registration

James visits `https://kyc.asteria.com/auth/register`

```
First Name:  James
Last Name:   Wilson
Email:       james.wilson@email.com
Phone:       +44 7700 900123
Password:    ••••••••••••

☐ I agree to Terms of Service and Privacy Policy ← checks this
```

**What happens in code:**
```php
// AuthController.php → register()
$userId = $userModel->create([
    'first_name'          => 'James',
    'last_name'           => 'Wilson',
    'email'               => 'james.wilson@email.com',
    'password'            => password_hash(..., BCRYPT, cost:12),
    'email_verify_token'  => bin2hex(random_bytes(32)),  // 'a7f2c9...'
]);

// Email sent: "Verify your email" with link
// /auth/verify-email?token=a7f2c9...
```

James clicks the link. Email verified. ✅

---

### Step 2: Choose Plan & Pay

James sees the plans page:

```
┌─────────────────────────────────────────────────────┐
│ BASIC    FREE     Manual review, 5 business days    │
│                                                     │
│ STANDARD £25 ★   Stripe Identity, 24hr turnaround  │  ← James picks this
│                   Automated ID check                │
│                   Selfie liveness                   │
│                                                     │
│ PRO      £75      Standard + PEP/Sanctions screen   │
│ ENTERPRISE £195/mo Full suite + API                 │
└─────────────────────────────────────────────────────┘
```

James clicks **Standard — £25**.

Checkout page: James enters his Visa card.

```
Card:  4242 4242 4242 4242 (test) → Real: his actual Visa
Exp:   12/26
CVV:   123
```

**Behind the scenes:**
```php
// PaymentController.php → createIntent()
$intent = PaymentIntent::create([
    'amount'   => 2500,          // £25.00 in pence
    'currency' => 'gbp',
    'metadata' => ['user_id' => 42, 'plan_id' => 2],
]);
// Returns client_secret to browser
// Browser: stripe.confirmCardPayment(clientSecret)
```

Stripe processes. Webhook fires:

```json
// POST /payment/webhook from Stripe
{
  "type": "payment_intent.succeeded",
  "data": {
    "object": {
      "id": "pi_3abc...",
      "amount": 2500,
      "status": "succeeded"
    }
  }
}
```

```php
// PaymentController.php → webhook()
// Payment record updated: status = 'completed'
// James can now access /kyc/start
```

---

### Step 3: KYC Application — 4 Steps

**STEP 1: Personal Information**
```
Full Legal Name:  James Alexander Wilson
Nationality:      British
Date of Birth:    1990-08-15
Address Line 1:   42 Parliament Street
City:             London
State:            England
Postal Code:      SW1A 0AA
Country:          United Kingdom
```

**STEP 2: Identity Document**
```
Document Type:    Passport
Document Number:  538920471
Expiry Date:      2031-03-22
Issuing Country:  United Kingdom

☐ I am a Politically Exposed Person  ← James leaves this unchecked
```

**What happens:**
```php
// KycController.php → saveStep(2)
$kycModel->updateStep($appId, [
    'doc_type'          => 'passport',
    'doc_number'        => '538920471',
    'doc_expiry'        => '2031-03-22',
    'doc_issue_country' => 'United Kingdom',
    'is_pep'            => 0,
]);
```

**STEP 3: Upload Documents**

James uploads:
```
ID Front:         passport_scan.jpg      (photo of passport ID page)
Selfie:           james_selfie.jpg       (photo of James holding passport)
Proof of Address: utility_bill.pdf       (gas bill from last month)
```

**What happens:**
```php
// FileUploadService.php → upload()
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($file['tmp_name']);
// Validates: image/jpeg ✅

$storedName = bin2hex(random_bytes(16)) . '.jpg';
// = 'f3a8b2c9d1e4f6a7b8c9d0e1f2a3b4c5.jpg'
// James's original filename is never stored

move_uploaded_file($file['tmp_name'], '/var/secure/asteria-docs/id_front/f3a8b2...');
```

**STEP 4: Review & Certify**

James sees a summary of everything he entered and clicks:
```
☑ I certify all information is true, accurate and complete.

[Submit Application →]
```

---

### Step 4: Automated Checks Run

```php
// KycController.php → submit()

// 1. Risk Scoring
$compliance = new ComplianceService();
$risk = $compliance->calculateRiskScore([
    'country_code'   => 'GBR',    // UK → low risk → +0pts
    'is_pep'         => 0,         // Not PEP → +0pts
    'doc_expiry'     => '2031-03-22', // Not expired → +0pts
    'date_of_birth'  => '1990-08-15', // Age 34 → +0pts
]);
// Score: 0 → Level: LOW

// 2. Sanctions Check (ComplyAdvantage)
$sanctions = $compliance->runPepSanctionsCheck([
    'full_name' => 'James Alexander Wilson'
]);
// Response: { hits: 0 }  → Clean ✅

// 3. Update application
$kycModel->updateStep($appId, [
    'status'         => 'pending',
    'risk_level'     => 'low',
    'risk_score'     => 0,
    'aml_flag'       => 0,
    'submitted_at'   => NOW(),
    'country_code'   => 'GBR',
    'applicable_regulation' => 'FCA/MLR2017',
]);

// 4. Stripe Identity session created (Standard plan)
$verification = new VerificationService();
$session = $verification->createStripeIdentitySession(
    userId: 42,
    returnUrl: 'https://kyc.asteria.com/kyc/status'
);
// James redirected to Stripe's hosted verification page
// He re-photographs his passport and takes a selfie
// Stripe returns: verified = true ✅
```

---

### Step 5: James Waits

James's dashboard shows:
```
┌────────────────────────────────────────────┐
│ KYC Status: ⏳ PENDING                     │
│                                            │
│ Your application is under review.          │
│ Our team will respond within 24 hours.     │
│                                            │
│ Application Reference: d4f2e1c9-...        │
│ Submitted: 15 Jan 2025 at 14:22            │
│ Documents: 3 uploaded                      │
└────────────────────────────────────────────┘
```

---

## Scenario 3: The Business / Compliance Team

> **Who:** Sarah Chen, Compliance Officer at Asteria Finance  
> **Task:** Review KYC applications, maintain AML compliance

### Sarah's Daily Workflow

Sarah logs into `https://kyc.asteria.com/admin`

**Dashboard shows:**
```
┌─────────────┬─────────────┬─────────────┬─────────────┐
│ 📋 Total    │ ⏳ Pending  │ ✅ Approved │ ⚠️ AML      │
│    1,247    │     8       │    1,189    │     3       │
├─────────────┼─────────────┼─────────────┼─────────────┤
│ 💰 Revenue  │ 📅 30-day   │ 👥 Users    │ 🔴 High Risk│
│  £29,400    │  £2,100     │    1,251    │     5       │
└─────────────┴─────────────┴─────────────┴─────────────┘
```

**Review Queue (James is application #1089):**
```
#1089  James Wilson    GBR   Standard   LOW 0    Pending   [Review →]
#1088  Maria Santos    BRA   Standard   MED 10   Pending   [Review →]
#1087  ████████████   RUS   Enhanced   HIGH 25  Pending   [Review →]
```

### Reviewing James's Application

Sarah clicks **Review** on #1089.

**What she sees:**
```
Application #1089 — James Alexander Wilson

APPLICANT INFORMATION
──────────────────────────────────────────────
Full Name:       James Alexander Wilson
Email:           james.wilson@email.com
Nationality:     British
Country:         United Kingdom
Date of Birth:   15 Aug 1990 (age 34)
Address:         42 Parliament Street, London, SW1A 0AA

IDENTITY DOCUMENT
──────────────────────────────────────────────
Type:     Passport
Number:   538920471
Expiry:   22 Mar 2031 ✅ (valid)
Country:  United Kingdom

COMPLIANCE & RISK
──────────────────────────────────────────────
Risk Level:   LOW (score: 0)
PEP:          No
Sanctions:    Clear ✅ (ComplyAdvantage: 0 hits)
AML Flag:     Clear ✅
Regulation:   FCA / MLR 2017
Retention:    5 years

STRIPE IDENTITY
──────────────────────────────────────────────
Status:   verified ✅
Name:     James Alexander Wilson (matches ✅)
DOB:      15 Aug 1990 (matches ✅)
Liveness: passed ✅

DOCUMENTS (3 uploaded)
──────────────────────────────────────────────
✅ ID Front      — passport_front.jpg (1.2MB) [View]
✅ Selfie         — selfie.jpg (0.8MB) [View]
✅ Proof Address  — utility_bill.pdf (0.5MB) [View]
```

Everything looks good. Sarah clicks:

```
[Notes (optional)]: Verified against Stripe Identity. All documents clear.

[✅ APPROVE APPLICATION]
```

**What happens:**
```php
// DashboardController.php → review()
$kycModel->updateStatus($id, 'approved', [
    'reviewed_by'  => 7,   // Sarah's user ID
    'reviewed_at'  => NOW(),
    'approved_at'  => NOW(),
    'expires_at'   => '2026-01-15',  // +365 days
    'review_notes' => 'Verified against Stripe Identity...',
]);

// Audit logged:
INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address)
VALUES (7, 'application_approve', 'application', 1089, '10.0.0.5');

// Email sent to James:
$mailer->sendApprovalNotification($app);
```

### James Gets the Email

```
Subject: ✅ KYC Approved — Asteria KYC

Dear James,

Congratulations! Your KYC verification has been approved.

You now have full access to the Asteria Finance platform.

Application Reference: d4f2e1c9-...
Approved: 15 Jan 2025

[View Your Account →]

—
Asteria KYC
compliance@asteria.com
```

---

### Handling a High-Risk Application

Meanwhile, application #1087 is flagged. Sarah opens it:

```
⚠️ AML FLAGGED    RISK: HIGH (score: 35)

Applicant: [Name Redacted]
Country:   Russia (RUS)
           Risk: HIGH ⚠️ | Regulation: FATF
           Enhanced Due Diligence: REQUIRED

COMPLIANCE
──────────────────────────────────────────────
Risk Score:    35
  + Country high-risk: +25
  + PEP declared:      +10

ComplyAdvantage: 2 hits found
  Match 1: Possible PEP (political figure, similar name)
  Match 2: Adverse media (fraud allegation, 2019)

STRIPE IDENTITY: verified ✅
(document looks genuine, but sanctions concerns)
```

Sarah has three options:

**Option A — Request More Information:**
```
[📤 Request Resubmit]
Notes: "Due to your country of residence, we require
        additional documentation: bank statement from
        last 3 months and source of funds declaration."
```

**Option B — Reject:**
```
[❌ Reject]
Reason: "Unable to complete verification due to
         compliance screening results. Application
         declined per AML/CTF policy."
```

**Option C — Escalate:**
Sarah notes the case for the senior compliance officer and marks it **Under Review** while escalating internally.

---

### Monthly Compliance Report

At the end of the month, Sarah runs the audit log export:

```
Admin → Audit Log → [📥 Export CSV]
```

Downloaded `audit-log-2025-01.csv`:
```csv
Date,User,Action,Entity Type,Entity ID,IP
2025-01-15 14:22:11,james.wilson@email.com,kyc_submit,application,1089,82.45.12.98
2025-01-15 16:45:03,sarah.chen@asteria.com,application_approve,application,1089,10.0.0.5
2025-01-16 09:12:44,sarah.chen@asteria.com,application_reject,application,1087,10.0.0.5
...
```

This is submitted to the FCA (UK) compliance department if requested.

---

## Data Flow Diagram

```
USER DATA FLOW
══════════════════════════════════════════════════════════════

                     ┌─────────────┐
                     │    User     │
                     └──────┬──────┘
                            │ HTTPS POST
                            ▼
                     ┌─────────────┐
                     │   Nginx /   │
                     │   Apache    │
                     └──────┬──────┘
                            │
                            ▼
                     ┌─────────────┐
                     │  PHP Router │  public/index.php
                     └──────┬──────┘
                            │ Dispatches to
              ┌─────────────┼─────────────┐
              ▼             ▼             ▼
      ┌──────────────┐ ┌─────────┐ ┌──────────┐
      │  Auth        │ │  KYC    │ │ Payment  │
      │  Controller  │ │ Ctrl    │ │ Ctrl     │
      └──────┬───────┘ └────┬────┘ └────┬─────┘
             │              │           │
             ▼              ▼           ▼
      ┌──────────────────────────────────────┐
      │              Services                │
      │  SettingsService  ComplianceService  │
      │  VerificationService  EmailService   │
      │  PayPalService   FileUploadService   │
      └────────────────┬─────────────────────┘
                       │
                       ▼
      ┌──────────────────────────────────────┐
      │                MySQL                 │
      │  users  kyc_applications  payments   │
      │  settings  country_compliance        │
      │  audit_logs  rate_limits             │
      └────────────────┬─────────────────────┘
                       │
          ┌────────────┼────────────┐
          ▼            ▼            ▼
   ┌────────────┐ ┌─────────┐ ┌──────────┐
   │  Stripe    │ │  Onfido │ │ComplyAdv │
   │  API       │ │  API    │ │  API     │
   └────────────┘ └─────────┘ └──────────┘
```

---

## Timing Reference

| Event | Typical Time |
|-------|-------------|
| Registration → Email verified | Instant (user clicks link) |
| Payment processing (Stripe) | 2-3 seconds |
| File upload (5MB) | 3-5 seconds |
| ComplyAdvantage screening | 1-3 seconds |
| Stripe Identity verification | 2-5 minutes (user does it) |
| Onfido deep check | 5-15 minutes (async) |
| Admin manual review (low risk) | 5-30 minutes |
| Admin manual review (high risk) | 1-4 hours |
| Email delivery | Instant–2 minutes |
