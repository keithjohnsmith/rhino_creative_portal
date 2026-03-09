<?php
/**
 * Email Configuration
 * SMTP settings for sending emails from the portal
 * 
 * SECURITY NOTE: This file contains sensitive credentials.
 * DO NOT commit this file to version control.
 * Add to .gitignore if using Git.
 */

// SMTP Configuration
define('SMTP_HOST', 'mail.rhinoartificialintelligence.com');
define('SMTP_PORT', 465); // Use 587 for TLS or 465 for SSL
define('SMTP_USERNAME', 'noreply@rhinoartificialintelligence.com');
define('SMTP_PASSWORD', 'NoReplyRhino2026!');
define('SMTP_ENCRYPTION', 'ssl'); // 'tls' or 'ssl'

// Email From Address
define('EMAIL_FROM_ADDRESS', 'noreply@rhinoartificialintelligence.com');
define('EMAIL_FROM_NAME', 'Rhino Creative Portal');

// Support Email (where support requests go)
define('SUPPORT_EMAIL', 'ai@rhino-creative.com');
