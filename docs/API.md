# 🔌 API Integration Guide

## APIs Overview

| API | Required? | Free Tier | Purpose |
|-----|-----------|-----------|---------|
| **Stripe** | For paid plans | Sandbox (free) | Card payments |
| **Stripe Identity** | Optional | Sandbox (free) | Document OCR + liveness |
| **PayPal** | Optional | Sandbox (free) | Alternative payment |
| **Onfido** | Optional | Trial available | Deep document check |
| **ComplyAdvantage** | Optional | Trial available | PEP/sanctions screening |
| **Twilio** | Optional | Trial ($15 credit) | SMS 2FA |

---

## Stripe Setup

### 1. Create Account
1. Go to [stripe.com](https://stripe.com) → Sign up
2. Complete business verification
3. Dashboard → Developers → API Keys

### 2. Get Keys
```
Publishable key: pk_test_51...  (safe for frontend)
Secret key:      sk_test_51...  (keep secret, backend only)
```

### 3. Set Webhook
```
Dashboard → Webhooks → Add endpoint
Endpoint URL: https://yourdomain.com/payment/webhook
Events to send:
  ✅ payment_intent.succeeded
  ✅ payment_intent.payment_failed
  ✅ identity.verification_session.verified (if using Identity)

Copy → Signing secret: whsec_abc...
```

### 4. Configure in Admin
```
Admin → Settings → Payment
Stripe Publishable Key: pk_test_51...
Stripe Secret Key: sk_test_51...
Stripe Webhook Secret: whsec_abc...
Enable Stripe: ON
```

### 5. Go Live
Replace `pk_test_` and `sk_test_` with `pk_live_` and `sk_live_` keys.

---

## Stripe Identity Setup

**Cost:** ~$1.50 per completed verification  
**Sandbox:** Free (use test documents)

### 1. Enable in Stripe Dashboard
```
Stripe Dashboard → Identity → Enable
```

### 2. Configure in Admin
```
Admin → Settings → Payment
Enable Stripe Identity: ON
Stripe Identity API Key: [same as your Stripe secret key]
```

### 3. How It Works in Code
```php
// VerificationService.php
$session = \Stripe\Identity\VerificationSession::create([
    'type' => 'document',
    'options' => [
        'document' => [
            'allowed_types'          => ['passport', 'id_card', 'driving_license'],
            'require_live_capture'   => true,   // Can't upload static photo
            'require_matching_selfie'=> true,   // Must take selfie
        ],
    ],
]);

// Returns URL → Customer taken to Stripe-hosted page
// After completion, webhook fires:
// identity.verification_session.verified
// or
// identity.verification_session.requires_input
```

### 4. Test Documents
Stripe provides test document images:
- [Stripe test identity docs](https://stripe.com/docs/identity/verification-test)

---

## Onfido Setup

**Cost:** ~$2-5 per check (contact for pricing)  
**Trial:** Limited free checks available

### 1. Create Account
1. [onfido.com](https://onfido.com) → Request a demo / sign up
2. Dashboard → API tokens → Create token

### 2. Configure in Admin
```
Admin → Settings → API Integrations
Enable Onfido: ON
Onfido API Token: api_test_xxx...
Onfido Region: EU  (or US, CA depending on your location)
```

### 3. Webhook Setup
```
Onfido Dashboard → Webhooks → Add
URL: https://yourdomain.com/payment/webhook
Events: check.completed
```

### 4. How It Works
```
1. Application submitted (Enterprise plan)
2. VerificationService::createOnfidoApplicant()
   → POST /applicants → returns applicant_id
3. Customer uploads documents (linked to applicant)
4. VerificationService::createOnfidoCheck(applicantId)
   → POST /checks → triggers 'document' + 'facial_similarity_photo' reports
5. Onfido processes (5-15 mins)
6. Webhook fires → check.completed
   → result: 'clear' or 'consider'
7. Admin sees result in application view
```

### 5. Test Mode
Use `api_test_` prefix tokens for sandbox. Onfido provides test document images.

---

## ComplyAdvantage Setup

**Cost:** Subscription-based (contact for pricing)  
**Trial:** Contact their sales team

### 1. Create Account
1. [complyadvantage.com](https://complyadvantage.com) → Get Started
2. Dashboard → API → Generate API Key

### 2. Configure in Admin
```
Admin → Settings → API Integrations
Enable ComplyAdvantage: ON
ComplyAdvantage API Key: abc123...
```

### 3. What Gets Screened
- OFAC (US Office of Foreign Assets Control)
- UN Security Council lists
- EU Consolidated List
- UK HMT Sanctions
- FATF high-risk jurisdictions
- 100+ national sanctions lists
- Global PEP databases
- Adverse media (news articles)

### 4. How It Works in Code
```php
// ComplianceService.php → runPepSanctionsCheck()
$response = POST 'https://api.complyadvantage.com/searches'
Headers: Authorization: Token YOUR_API_KEY

Body: {
    "search_term": "James Wilson",
    "fuzziness": 0.6,         // Catches "Jim Wilson", "J. Wilson"
    "filters": {
        "types": ["sanction", "pep", "warning", "adverse-media"]
    }
}

// Response:
{
    "content": {
        "data": {
            "total_hits": 0,  // Clean
            // or
            "total_hits": 2,  // Flagged — manual review needed
            "hits": [...]
        }
    }
}
```

---

## PayPal Setup

### 1. Create Developer Account
1. [developer.paypal.com](https://developer.paypal.com) → Log in
2. My Apps & Credentials → Create App
3. App Name: `KYC Platform`
4. Select: **Merchant** account type

### 2. Get Credentials
```
Client ID:     AYxxx...
Client Secret: EFxxx...
```

### 3. Configure in Admin
```
Admin → Settings → Payment
Enable PayPal: ON
PayPal Client ID: AYxxx...
PayPal Client Secret: EFxxx...
PayPal Mode: sandbox  (change to 'live' when ready)
```

### 4. Sandbox Testing
```
Sandbox buyer account: sb-buyer@personal.example.com
Password: [auto-generated, see developer dashboard]
```

### 5. Go Live
Change PayPal Mode to `live` and ensure your app is approved for live payments in PayPal dashboard.

---

## Twilio SMS 2FA Setup

### 1. Create Account
1. [twilio.com](https://twilio.com) → Sign up
2. Get free trial credit ($15)
3. Get a phone number (free trial number available)

### 2. Get Credentials
```
Dashboard → Account Info:
Account SID: ACxxx...
Auth Token:  xxx...
From Number: +1XXXXXXXXXX
```

### 3. Configure in Admin
```
Admin → Settings → API Integrations
Enable Twilio SMS 2FA: ON
Twilio Account SID: ACxxx...
Twilio Auth Token: xxx...
Twilio From Number: +1XXXXXXXXXX
```

> **Note:** 2FA SMS is configured but the full 2FA login flow requires the `two_factor_secret` column — implementation is ready to wire up to the auth flow.

---

## API Priority — Which APIs Do You Actually Need?

### Minimum (Manual KYC)
```
✅ None required — works 100% manually
Stripe: Optional (for collecting payment)
```

### Recommended (Small business, <100 verifications/month)
```
✅ Stripe (payments)
✅ Stripe Identity (~$1.50/check)
❌ Onfido (expensive for small volume)
❌ ComplyAdvantage (overkill for low-risk)
```

### Regulated Business (FCA, FinCEN, AMLD5)
```
✅ Stripe (payments)
✅ Stripe Identity (document verification)
✅ ComplyAdvantage (sanctions/PEP — legally required)
✅ Onfido (for high-value or high-risk customers)
```

### Enterprise (High volume, high compliance)
```
✅ All APIs enabled
✅ Auto-approve low-risk after all checks pass
✅ Human review for medium+ risk
✅ Dedicated Onfido + ComplyAdvantage contracts
```
