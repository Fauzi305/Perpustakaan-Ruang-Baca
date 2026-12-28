# Security audit

## Executed controls

PASSED in the final 60-case Apache suite: CSRF rejection; no role escalation through registration; member denial on admin pages and forged admin operations; session ID rotation; password-change verification; inactive-account session revocation; logout POST requirement; cross-user request cancellation and discussion ownership checks; invalid rating rejection; escaped stored script text; missing/expired/returned-loan PDF/API denial; admin PDF denial; valid and malformed byte ranges; MIME/signature upload checks; private directory/configuration requests denied under the configured public root; foreign-key history protection.

All retained value-bearing SQL uses CI bind parameters. Dynamic table choices are closed allowlists. Model/query builder access is used for authentication and reader entitlement. Loan operations retain row locks/transactions and the generated unique active-copy key. Constraint violations are logged without exposing SQL errors to the UI. No production credentials or database dumps are packaged.

CI sessions use a distinct cookie name, HttpOnly and SameSite=Lax; HTTPS secure cookies are a deployment setting. Token lifetime is session-backed. Stable per-session tokens support asynchronous reader saves; login/register rotates the token and login/password transitions regenerate the session ID. The retained file-backed rate limiter bounds IP/account login attempts and survives cookie resets; rate-limit storage is outside the public root. Exhaustive abuse/concurrency testing was not performed.

PDF access is server-side on every relevant request. Only hexadecimal basenames are accepted; realpath must stay in the private PDF directory. Uploads require the PDF MIME type, %PDF- magic and at most 15 MB. Documents are delivered inline with private/no-store headers and HTTP range support. Authorization does not prevent an entitled reader from saving bytes already delivered to their browser.

Framework response headers include nosniff, X-Frame-Options DENY and CSP. CSP permits same-origin scripts and PDF workers, blob worker fallback, and inline dynamic styles needed by the existing design; it excludes inline/eval scripts. Source/public separation is the primary storage boundary. Root .htaccess adds defense in depth; Apache must honor the documented configuration.

## Dependencies

Composer audit of the locked PHP dependencies returned zero advisories and zero abandoned packages during this run. This is the advisory result for that snapshot, not a guarantee against unknown defects. Composer validate --strict and check-platform-reqs passed with intl enabled.

Preserved PDF.js is 3.11.174. Mozilla advisory GHSA-wgrm-67xf-hhpq affects this version when eval is enabled; both active reader initialization paths already pass isEvalSupported:false, the vendor-documented workaround. The CSP also excludes unsafe-eval. This mitigation was retained; the library was not silently upgraded because major-version API changes could affect reader fidelity. Reassess the library before general internet deployment. The July 2026 advisory GHSA-hq66-cqwq-w95j lists affected versions starting at 5.6.83, outside this bundled version. Advisory references: https://github.com/mozilla/pdf.js/security/advisories/GHSA-wgrm-67xf-hhpq and https://github.com/mozilla/pdf.js/security/advisories/GHSA-hq66-cqwq-w95j .

## Verification limits

This was a source/security review plus functional adversarial fixtures, not a penetration test or parser fuzz campaign. TLS termination, hosting permissions, real account policies, external malware scanning, multi-worker races and every third-party asset advisory are not fully verified. No unresolved critical access-control defect was observed in the tested configuration. Public deployment still requires environment-specific verification in INSTALLATION.md.
