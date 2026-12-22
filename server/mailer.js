/**
 * Production Email Notification Helper (SMTP / Resend ready).
 * Falls back cleanly to the in-app notification log when SMTP_HOST is not set.
 */
function isMailConfigured() {
  return Boolean(process.env.SMTP_HOST && process.env.SMTP_USER && process.env.SMTP_PASS);
}

async function sendEmailAlert({ to, subject, text }) {
  if (!isMailConfigured()) {
    return { sent: false, mode: 'in_app_log', to, subject };
  }
  try {
    const nodemailer = require('nodemailer');
    const transporter = nodemailer.createTransport({
      host: process.env.SMTP_HOST,
      port: Number(process.env.SMTP_PORT) || 587,
      secure: Number(process.env.SMTP_PORT) === 465,
      auth: {
        user: process.env.SMTP_USER,
        pass: process.env.SMTP_PASS
      }
    });
    const info = await transporter.sendMail({
      from: process.env.EMAIL_FROM || 'noreply@unboxingproofshield.com',
      to,
      subject,
      text
    });
    return { sent: true, mode: 'smtp', messageId: info.messageId };
  } catch (err) {
    console.warn('SMTP send failed, kept in-app log:', err.message);
    return { sent: false, mode: 'in_app_fallback', error: err.message };
  }
}

module.exports = { isMailConfigured, sendEmailAlert };
