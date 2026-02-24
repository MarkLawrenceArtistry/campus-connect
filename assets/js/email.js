/**
 * Email verification helpers (code via Gmail/inbox).
 * - checkEmailExists: avoid redundant registration if email already used
 * - requestVerificationCode: send 6-digit code to email (backend uses PHP mail() or SMTP)
 * - verifyEmailCode: validate code before completing registration
 *
 * For production: configure PHP mail() or SMTP in php.ini / your server.
 * Optional: integrate EmailJS (https://www.emailjs.com/) from backend to send via Gmail SMTP.
 */

const API = 'api';

async function checkEmailExists(email) {
    const res = await fetch(`${API}/check_email.php?email=${encodeURIComponent(email)}`);
    const data = await res.json();
    return data.success ? { exists: data.exists } : { exists: false, error: data.message };
}

async function requestVerificationCode(email) {
    const res = await fetch(`${API}/send_verification_code.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email })
    });
    const data = await res.json();
    return { ok: data.success, message: data.message || (data.success ? 'Code sent' : 'Failed') };
}

async function verifyEmailCode(email, code) {
    const res = await fetch(`${API}/verify_email_code.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, code })
    });
    const data = await res.json();
    return data.success ? { valid: data.valid } : { valid: false, error: data.message };
}

// Export for use in register.js / other pages
if (typeof window !== 'undefined') {
    window.checkEmailExists = checkEmailExists;
    window.requestVerificationCode = requestVerificationCode;
    window.verifyEmailCode = verifyEmailCode;
}
