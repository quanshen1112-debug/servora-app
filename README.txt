SERVORA - SETUP GUIDE (Windows)
===============================

1. WHAT YOU NEED
----------------
- XAMPP (for MySQL): https://www.apachefriends.org
- PHP 8.4 or newer: download the "x64 Thread Safe" zip from
  https://windows.php.net/download and unzip it to C:\php84
  (so that C:\php84\php.exe exists).
- An internet connection (the page styling is loaded online).
You do not need Composer or Node.js. The libraries are already included.

2. START THE WEBSITE
--------------------
a) Open the XAMPP Control Panel and start MySQL.
b) Double-click START-SERVORA.bat
c) The browser opens http://127.0.0.1:8000
Keep both black windows open while you use the website.
To stop it, close both windows.

On the first start the database "servora" is created and filled from
database\servora_database.sql. If a "servora" database already has tables,
it is left unchanged. To use another name, change DB_DATABASE in .env.

3. DEMO ACCOUNTS (password for all: password)
---------------------------------------------
  Admin     admin@servora.test
  Customer  aina@servora.test
  Provider  faizal@servora.test
These are for testing. Change or remove them before real use.

4. THE SETTINGS FILE (.env)
---------------------------
All keys go in the file called .env in this folder. Open it with Notepad.
After any change, save, close both windows and run START-SERVORA.bat again.
Never send your .env file to anyone and never upload it to a public place.

5. AI KEY
---------
The AI is used by "What is really wrong?" and by the chat safety check.
Without a key the website still runs and the rule-based safety check still works.

Claude (Anthropic): create a key at https://console.anthropic.com
  AI_PROVIDER=claude
  ANTHROPIC_API_KEY=your_key_here
  SERVORA_AI_MODEL=claude-haiku-5-5

DeepSeek (problem finder only): create a key at https://platform.deepseek.com
  AI_PROVIDER=deepseek
  DEEPSEEK_API_KEY=your_key_here
  DEEPSEEK_MODEL=deepseek-chat
The chat safety AI check uses only the Anthropic key.
AI services may charge for use.

6. EMAIL KEY
------------
Emails are used for sign-up codes, email changes and support reply notices.
Until you set this up, nothing is sent: open storage\logs\laravel.log and
search near the end for the 6-digit code.

Option A - Resend (https://resend.com)
  MAIL_MAILER=smtp
  MAIL_HOST=smtp.resend.com
  MAIL_PORT=587
  MAIL_USERNAME=resend            (exactly this word)
  MAIL_PASSWORD=your_resend_api_key
  MAIL_FROM_ADDRESS=no-reply@your-verified-domain
To email anyone, verify your own domain in Resend first. Without a domain,
use MAIL_FROM_ADDRESS=onboarding@resend.dev, which can only send to the
email address of your own Resend account.

Option B - Gmail
  Turn on 2-Step Verification, then create an App Password in your Google account.
  MAIL_MAILER=smtp
  MAIL_HOST=smtp.gmail.com
  MAIL_PORT=587
  MAIL_USERNAME=youraddress@gmail.com
  MAIL_PASSWORD=your_app_password_without_spaces
  MAIL_FROM_ADDRESS=youraddress@gmail.com

7. YOUR PAYMENT DETAILS
-----------------------
The top-up page contains placeholders. Before use, edit config\servora.php:
  'bank_transfer' -> 'number' and 'holder'
  'ewallet'       -> 'holder'
and replace public\images\tng-qr.jpg with your own QR code image.

8. PROBLEMS
-----------
- "PHP 8.4 or newer was not found": check C:\php84\php.exe exists. If PHP
  does not run at all, install the Microsoft Visual C++ Redistributable (x64).
- "Database problem": start MySQL in XAMPP; check DB_USERNAME / DB_PASSWORD.
- Port 8000 already in use: close other Servora windows.
- Email or AI does not work: read the end of storage\logs\laravel.log
  For SSL certificate errors, install XAMPP in C:\xampp.
