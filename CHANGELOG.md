# Changelog

## [2.0.0] - 2025-01-15

### Added
- 🌍 44-country compliance database with FCA/AMLD5/FinCEN/FATF rules
- ⚙️ DB-driven settings panel (7 tabs) — no code editing needed
- 💰 Free plan + paid plans fully configurable from admin
- 🔌 Stripe Identity API integration (document OCR + liveness)
- 🔌 Onfido API integration (deep document verification)
- 🔌 ComplyAdvantage API (PEP & sanctions screening)
- 🔌 PayPal complete OAuth2 flow
- 📊 Admin dashboard with Chart.js revenue and status charts
- 🛡️ DB-based rate limiting with configurable lockout
- 🔴 AML flagging with dedicated queue in admin
- 📜 Audit log with CSV export for regulators
- 🌍 Country compliance management UI with risk editing
- 💰 Plans & Pricing management with modal UI
- ⚠️ Document expiry validation in risk scoring
- 📋 Application status: draft/pending/under_review/approved/rejected/resubmit

### Changed
- Admin dashboard redesigned with dark theme
- Settings moved from .env to database

## [1.0.0] - 2024-12-01

### Added
- Initial release
- Basic KYC 4-step flow
- Stripe payment integration
- Email verification
- Admin review panel
