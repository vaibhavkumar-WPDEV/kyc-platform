# 🔒 Security Guide

## Security Features Summary

| Feature | Status | Details |
|---------|--------|---------|
| CSRF Protection | ✅ All forms | Unique token per session |
| Password Hashing | ✅ bcrypt cost=12 | Industry standard |
| Rate Limiting | ✅ DB-based | Configurable limits |
| SQL Injection | ✅ Prepared statements | All queries parameterized |
| XSS Prevention | ✅ htmlspecialchars() | All output escaped |
| File Validation | ✅ MIME + extension | Content-based checking |
| Session Security | ✅ Regenerated on login | httpOnly cookies |
| Brute Force | ✅ IP lockout | 5 attempts → 30min block |
| Country Blocking | ✅ Sanctions/FATF | Application rejected |
| Security Headers | ✅ .htaccess | OWASP recommended set |

## Reporting Vulnerabilities

Please report security vulnerabilities via GitHub Issues (mark as Security).

Do NOT disclose vulnerabilities publicly before they are fixed.
