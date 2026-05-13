-- ================================================================
-- KYC Platform v2 — Complete Database Schema
-- ================================================================

CREATE DATABASE IF NOT EXISTS kyc_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kyc_platform;

-- ================================================================
-- USERS
-- ================================================================
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30),
    date_of_birth DATE,
    role ENUM('applicant','reviewer','admin','superadmin') DEFAULT 'applicant',
    plan_id INT UNSIGNED NULL,
    email_verified_at TIMESTAMP NULL,
    email_verify_token VARCHAR(100),
    password_reset_token VARCHAR(100),
    password_reset_expires TIMESTAMP NULL,
    two_factor_secret VARCHAR(100),
    two_factor_enabled TINYINT(1) DEFAULT 0,
    failed_login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    last_login_at TIMESTAMP NULL,
    last_login_ip VARCHAR(45),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
);

-- ================================================================
-- PLATFORM SETTINGS (key-value store for admin config)
-- ================================================================
CREATE TABLE IF NOT EXISTS settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) NOT NULL UNIQUE,
    `value` TEXT,
    `type` ENUM('text','number','boolean','json','select','color','textarea') DEFAULT 'text',
    category VARCHAR(50) DEFAULT 'general',
    label VARCHAR(200),
    description TEXT,
    options TEXT COMMENT 'JSON array for select types',
    updated_by INT UNSIGNED NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ================================================================
-- PAYMENT PLANS
-- ================================================================
CREATE TABLE IF NOT EXISTS payment_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    currency VARCHAR(3) DEFAULT 'USD',
    billing_cycle ENUM('one_time','monthly','yearly') DEFAULT 'one_time',
    is_free TINYINT(1) DEFAULT 0,
    features JSON,
    kyc_checks_limit INT DEFAULT -1 COMMENT '-1 = unlimited',
    stripe_price_id VARCHAR(100) NULL,
    allowed_countries JSON COMMENT 'NULL = all countries',
    verification_level ENUM('basic','standard','enhanced','enterprise') DEFAULT 'standard',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ================================================================
-- KYC APPLICATIONS
-- ================================================================
CREATE TABLE IF NOT EXISTS kyc_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NULL,
    status ENUM('draft','pending','under_review','approved','rejected','resubmit','expired') DEFAULT 'draft',
    verification_level ENUM('basic','standard','enhanced','enterprise') DEFAULT 'standard',

    -- Personal
    full_name VARCHAR(200),
    nationality VARCHAR(100),
    country_of_residence VARCHAR(100),
    country_code VARCHAR(3) COMMENT 'ISO 3166-1 alpha-3',
    address_line1 VARCHAR(255),
    address_line2 VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    date_of_birth DATE,

    -- Identity document
    doc_type ENUM('passport','national_id','driving_license','residence_permit'),
    doc_number VARCHAR(100),
    doc_expiry DATE,
    doc_issue_country VARCHAR(100),
    doc_verified TINYINT(1) DEFAULT 0,

    -- Compliance
    is_pep TINYINT(1) DEFAULT 0,
    is_sanctioned TINYINT(1) DEFAULT 0,
    pep_check_result JSON,
    sanctions_check_result JSON,
    address_check_result JSON,
    risk_level ENUM('low','medium','high','very_high') DEFAULT 'low',
    risk_score INT DEFAULT 0,
    aml_flag TINYINT(1) DEFAULT 0,

    -- Stripe Identity
    stripe_verification_session_id VARCHAR(200),
    stripe_verification_status VARCHAR(50),
    stripe_verification_report JSON,

    -- Onfido
    onfido_applicant_id VARCHAR(100),
    onfido_check_id VARCHAR(100),
    onfido_report_result JSON,

    -- Geographic compliance
    applicable_regulation VARCHAR(50) COMMENT 'FCA/AMLD5/FinCEN/FATF',
    compliance_country VARCHAR(3),

    -- Review
    reviewed_by INT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL,
    review_notes TEXT,
    rejection_reason TEXT,
    submitted_at TIMESTAMP NULL,
    approved_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,

    -- Metadata
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_user (user_id)
);

-- ================================================================
-- KYC DOCUMENTS
-- ================================================================
CREATE TABLE IF NOT EXISTS kyc_documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    application_id INT UNSIGNED NOT NULL,
    doc_type ENUM('id_front','id_back','selfie','proof_of_address','bank_statement','utility_bill','company_reg','other'),
    original_filename VARCHAR(255),
    stored_filename VARCHAR(255),
    file_path VARCHAR(500),
    file_size INT UNSIGNED,
    mime_type VARCHAR(100),
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    rejection_reason VARCHAR(500),
    virus_scan_status ENUM('pending','clean','infected','error') DEFAULT 'pending',
    ocr_data JSON COMMENT 'Extracted OCR data from document',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES kyc_applications(id) ON DELETE CASCADE
);

-- ================================================================
-- PAYMENTS
-- ================================================================
CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    application_id INT UNSIGNED NULL,
    plan_id INT UNSIGNED NULL,
    gateway ENUM('stripe','paypal','free','manual') DEFAULT 'stripe',
    gateway_payment_id VARCHAR(255),
    gateway_subscription_id VARCHAR(255),
    gateway_charge_id VARCHAR(255),
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('pending','processing','completed','failed','refunded','cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50),
    card_last4 VARCHAR(4),
    card_brand VARCHAR(20),
    paypal_email VARCHAR(255),
    metadata JSON,
    failure_reason VARCHAR(500),
    refunded_at TIMESTAMP NULL,
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_gateway_id (gateway_payment_id)
);

-- ================================================================
-- RATE LIMITING
-- ================================================================
CREATE TABLE IF NOT EXISTS rate_limits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(100) NOT NULL COMMENT 'IP or user_id',
    action VARCHAR(50) NOT NULL,
    attempts INT DEFAULT 1,
    first_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    blocked_until TIMESTAMP NULL,
    UNIQUE KEY unique_limit (identifier, action),
    INDEX idx_action (action)
);

-- ================================================================
-- SESSIONS (DB-based)
-- ================================================================
CREATE TABLE IF NOT EXISTS user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    data TEXT,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id)
);

-- ================================================================
-- AUDIT LOG
-- ================================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT UNSIGNED,
    old_value JSON,
    new_value JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_action (action),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_user (user_id),
    INDEX idx_created (created_at)
);

-- ================================================================
-- NOTIFICATIONS
-- ================================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(100),
    title VARCHAR(255),
    message TEXT,
    data JSON,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ================================================================
-- API KEYS (for programmatic access)
-- ================================================================
CREATE TABLE IF NOT EXISTS api_keys (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(100),
    api_key VARCHAR(64) NOT NULL UNIQUE,
    permissions JSON,
    last_used_at TIMESTAMP NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ================================================================
-- COUNTRY COMPLIANCE RULES
-- ================================================================
CREATE TABLE IF NOT EXISTS country_compliance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    country_code VARCHAR(3) NOT NULL UNIQUE COMMENT 'ISO 3166-1 alpha-3',
    country_name VARCHAR(100) NOT NULL,
    regulation VARCHAR(50) COMMENT 'FCA/AMLD5/FinCEN/etc',
    risk_level ENUM('low','medium','high','very_high','blocked') DEFAULT 'medium',
    kyc_required TINYINT(1) DEFAULT 1,
    enhanced_due_diligence TINYINT(1) DEFAULT 0,
    data_retention_years INT DEFAULT 5,
    is_sanctioned TINYINT(1) DEFAULT 0,
    is_high_risk TINYINT(1) DEFAULT 0,
    fatf_blacklist TINYINT(1) DEFAULT 0,
    notes TEXT,
    is_active TINYINT(1) DEFAULT 1
);

-- ================================================================
-- SEEDS
-- ================================================================

-- Default admin
INSERT INTO users (uuid, email, password, first_name, last_name, role, email_verified_at, is_active)
VALUES (UUID(), 'admin@kycplatform.com',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uHV/WqklC',
    'Super', 'Admin', 'superadmin', NOW(), 1);

-- Payment Plans
INSERT INTO payment_plans (name, slug, description, amount, currency, is_free, features, verification_level, is_active, sort_order) VALUES
('Free', 'free', 'Basic manual KYC review', 0.00, 'USD', 1,
 '["Manual document review","Email notifications","Basic identity check","5 business day turnaround"]',
 'basic', 1, 1),
('Standard', 'standard', 'Automated KYC with document verification', 29.00, 'USD', 0,
 '["Stripe Identity verification","Automated ID check","Selfie liveness check","1-2 day turnaround","PDF certificate"]',
 'standard', 1, 2),
('Professional', 'professional', 'Enhanced KYC with PEP & sanctions screening', 79.00, 'USD', 0,
 '["All Standard features","PEP screening","Sanctions check (OFAC/UN/EU)","AML risk scoring","Priority support","API access"]',
 'enhanced', 1, 3),
('Enterprise', 'enterprise', 'Full compliance suite', 199.00, 'USD', 0,
 '["All Professional features","Onfido deep verification","Ongoing monitoring","Custom compliance rules","Dedicated reviewer","SLA guarantee","White-label option"]',
 'enterprise', 1, 4);

-- Default Settings
INSERT INTO settings (`key`, `value`, `type`, category, label, description) VALUES
-- General
('site_name', 'KYC Platform', 'text', 'general', 'Platform Name', 'Displayed in emails and browser title'),
('site_url', 'http://localhost', 'text', 'general', 'Site URL', 'Full URL with no trailing slash'),
('support_email', 'support@kycplatform.com', 'text', 'general', 'Support Email', 'Shown to users for contact'),
('maintenance_mode', '0', 'boolean', 'general', 'Maintenance Mode', 'Disable public access'),
('registration_open', '1', 'boolean', 'general', 'Open Registration', 'Allow new user registrations'),
('default_currency', 'USD', 'text', 'general', 'Default Currency', 'e.g. USD, GBP, EUR'),

-- KYC
('kyc_auto_approve', '0', 'boolean', 'kyc', 'Auto-Approve Low Risk', 'Automatically approve applications with low risk score'),
('kyc_expiry_days', '365', 'number', 'kyc', 'KYC Expiry (Days)', 'Days before approved KYC expires'),
('kyc_max_file_size_mb', '5', 'number', 'kyc', 'Max Upload Size (MB)', 'Maximum file size per document'),
('kyc_allowed_types', 'jpg,jpeg,png,pdf', 'text', 'kyc', 'Allowed File Types', 'Comma-separated'),
('kyc_require_payment', '0', 'boolean', 'kyc', 'Require Payment Before KYC', 'Block free users from submitting'),
('kyc_selfie_required', '1', 'boolean', 'kyc', 'Require Selfie', 'Require selfie with ID document'),
('kyc_liveness_check', '0', 'boolean', 'kyc', 'Enable Liveness Check', 'Require liveness detection via Stripe Identity'),
('free_plan_allowed', '1', 'boolean', 'kyc', 'Allow Free Plan', 'Let users choose the free tier'),

-- Stripe
('stripe_enabled', '1', 'boolean', 'payment', 'Enable Stripe', 'Accept Stripe card payments'),
('stripe_publishable_key', '', 'text', 'payment', 'Stripe Publishable Key', 'pk_live_... or pk_test_...'),
('stripe_secret_key', '', 'text', 'payment', 'Stripe Secret Key', 'sk_live_... or sk_test_...'),
('stripe_webhook_secret', '', 'text', 'payment', 'Stripe Webhook Secret', 'whsec_...'),
('stripe_identity_enabled', '0', 'boolean', 'payment', 'Enable Stripe Identity', 'Use Stripe Identity for document verification (~$1.50/check)'),
('stripe_identity_secret_key', '', 'text', 'payment', 'Stripe Identity API Key', 'Usually same as Stripe secret key'),

-- PayPal
('paypal_enabled', '0', 'boolean', 'payment', 'Enable PayPal', 'Accept PayPal payments'),
('paypal_client_id', '', 'text', 'payment', 'PayPal Client ID', ''),
('paypal_client_secret', '', 'text', 'payment', 'PayPal Client Secret', ''),
('paypal_mode', 'sandbox', 'select', 'payment', 'PayPal Mode', 'sandbox or live'),

-- APIs
('onfido_enabled', '0', 'boolean', 'api', 'Enable Onfido', 'Use Onfido for deep document verification'),
('onfido_api_token', '', 'text', 'api', 'Onfido API Token', 'From Onfido dashboard'),
('onfido_region', 'EU', 'select', 'api', 'Onfido Region', 'EU, US, CA'),
('complyadvantage_enabled', '0', 'boolean', 'api', 'Enable ComplyAdvantage', 'PEP & sanctions screening'),
('complyadvantage_api_key', '', 'text', 'api', 'ComplyAdvantage API Key', ''),
('twilio_enabled', '0', 'boolean', 'api', 'Enable Twilio SMS 2FA', 'SMS two-factor authentication'),
('twilio_account_sid', '', 'text', 'api', 'Twilio Account SID', ''),
('twilio_auth_token', '', 'text', 'api', 'Twilio Auth Token', ''),
('twilio_from_number', '', 'text', 'api', 'Twilio From Number', '+1...'),

-- Email
('mail_driver', 'smtp', 'select', 'email', 'Mail Driver', 'smtp or sendmail'),
('mail_host', 'smtp.gmail.com', 'text', 'email', 'SMTP Host', ''),
('mail_port', '587', 'number', 'email', 'SMTP Port', ''),
('mail_username', '', 'text', 'email', 'SMTP Username', ''),
('mail_password', '', 'text', 'email', 'SMTP Password', ''),
('mail_from_name', 'KYC Platform', 'text', 'email', 'From Name', ''),
('mail_from_address', 'noreply@kycplatform.com', 'text', 'email', 'From Email', ''),

-- Security
('login_max_attempts', '5', 'number', 'security', 'Max Login Attempts', 'Before account lockout'),
('login_lockout_minutes', '30', 'number', 'security', 'Lockout Duration (min)', 'Minutes to lock account after failed attempts'),
('require_email_verification', '1', 'boolean', 'security', 'Require Email Verification', 'Block login until email is verified'),
('session_lifetime_minutes', '120', 'number', 'security', 'Session Lifetime (min)', ''),
('force_https', '0', 'boolean', 'security', 'Force HTTPS', 'Redirect all HTTP to HTTPS'),
('virus_scan_enabled', '0', 'boolean', 'security', 'Enable Virus Scanning', 'Scan uploaded files (requires ClamAV)'),

-- Notifications
('notify_admin_new_application', '1', 'boolean', 'notifications', 'Notify Admin: New Application', ''),
('notify_admin_email', 'admin@kycplatform.com', 'text', 'notifications', 'Admin Notification Email', ''),
('notify_user_status_change', '1', 'boolean', 'notifications', 'Notify User: Status Change', '');

-- Country Compliance Data (Major Countries)
INSERT INTO country_compliance (country_code, country_name, regulation, risk_level, kyc_required, enhanced_due_diligence, data_retention_years, is_sanctioned, is_high_risk, fatf_blacklist) VALUES
-- Low Risk
('GBR','United Kingdom','FCA/MLR2017','low',1,0,5,0,0,0),
('USA','United States','FinCEN/BSA/CIP','low',1,0,5,0,0,0),
('DEU','Germany','AMLD5/AMLA','low',1,0,5,0,0,0),
('FRA','France','AMLD5','low',1,0,5,0,0,0),
('NLD','Netherlands','AMLD5','low',1,0,5,0,0,0),
('CHE','Switzerland','AMLA','low',1,0,10,0,0,0),
('AUS','Australia','AML/CTF','low',1,0,7,0,0,0),
('CAN','Canada','FINTRAC/PCMLTFA','low',1,0,5,0,0,0),
('JPN','Japan','FIEA/APTPP','low',1,0,7,0,0,0),
('SGP','Singapore','MAS/AMLTF','low',1,0,5,0,0,0),
('NZL','New Zealand','AML/CFT','low',1,0,5,0,0,0),
('SWE','Sweden','AMLD5','low',1,0,5,0,0,0),
('NOR','Norway','AMLA','low',1,0,5,0,0,0),
('DNK','Denmark','AMLD5','low',1,0,5,0,0,0),
('FIN','Finland','AMLD5','low',1,0,5,0,0,0),
('IRL','Ireland','AMLD5','low',1,0,5,0,0,0),
('BEL','Belgium','AMLD5','low',1,0,5,0,0,0),
('AUT','Austria','AMLD5','low',1,0,5,0,0,0),
('ITA','Italy','AMLD5','low',1,0,5,0,0,0),
('ESP','Spain','AMLD5','low',1,0,5,0,0,0),
('PRT','Portugal','AMLD5','low',1,0,5,0,0,0),
-- Medium Risk
('IND','India','PMLA/RBI','medium',1,0,5,0,0,0),
('BRA','Brazil','COAF/BACEN','medium',1,0,5,0,0,0),
('MEX','Mexico','LFPIORPI','medium',1,1,5,0,0,0),
('ZAF','South Africa','FICA','medium',1,0,5,0,0,0),
('ARE','United Arab Emirates','CBUAE/FSRA','medium',1,1,8,0,0,0),
('HKG','Hong Kong','AMLO','medium',1,0,6,0,0,0),
('MYS','Malaysia','AMLA','medium',1,0,7,0,0,0),
('THA','Thailand','AMLA','medium',1,0,5,0,0,0),
('PHL','Philippines','AMLA','medium',1,0,5,0,0,0),
('IDN','Indonesia','AML-Law','medium',1,0,5,0,0,0),
('TUR','Turkey','FATF','medium',1,1,8,0,0,0),
('SAU','Saudi Arabia','SAMA','medium',1,1,10,0,0,0),
('EGY','Egypt','AMLU','medium',1,0,5,0,0,0),
('NGA','Nigeria','EFCC/MLPA','medium',1,1,5,0,0,0),
('CHN','China','AMLL','medium',1,1,5,0,0,0),
('RUS','Russia','FATF','high',1,1,5,0,1,0),
-- High Risk
('PAK','Pakistan','NACTA','high',1,1,5,0,1,0),
('BGD','Bangladesh','BFIU','high',1,1,5,0,1,0),
-- Very High Risk / Monitored
('MMR','Myanmar','FATF','very_high',1,1,5,0,1,1),
('PRK','North Korea','UNSC','very_high',1,1,5,1,1,1),
('IRN','Iran','UNSC','very_high',1,1,5,1,1,1),
('SYR','Syria','UNSC','very_high',1,1,5,1,1,1),
('CUB','Cuba','OFAC','very_high',1,1,5,1,1,0),
('VEN','Venezuela','OFAC','very_high',1,1,5,0,1,0);
