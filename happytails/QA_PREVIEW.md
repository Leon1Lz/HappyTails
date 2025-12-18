Local Preview (XAMPP)

1. Start XAMPP (Apache + MySQL) on your Windows machine.
   - Open XAMPP Control Panel and click `Start` for `Apache` and `MySQL`.

2. Ensure the project is in the web root
   - The project is already at `c:\xampp\htdocs\happytails`.

3. Open the site in your browser
   - Landing page: http://localhost/happytails/index.html
   - PHP pages (example): http://localhost/happytails/php/login.php

Quick QA Checklist

- Visual
  - Navbar: white background, brand text in teal, no logo icon.
  - Buttons: primary actions use teal (`.btn-primary`), destructive actions are red (`.btn-danger`), small actions use `.btn-sm`.
  - Auth forms: `Sign In`, `Create Account`, `Send Reset Link` buttons are full-width on small screens.

- Functionality
  - Login / Register / Forgot pages submit successfully (check for server-side errors in browser and XAMPP logs).
  - Booking flows: make a test booking, confirm the `booking_confirmation.php` prints correctly.
  - Admin: admin daily dashboard shows action buttons (Approve / Complete / Cancel / Reschedule) and they submit to `booking_actions.php`.

- Accessibility & Responsiveness
  - Resize the browser to mobile widths and verify layout stacks correctly.
  - Focus states: tab through buttons/inputs and verify visible focus ring.

How to report issues

- For visual mismatches: include a screenshot and the page URL.
- For functional errors: include the browser console log and the Apache/PHP error log from XAMPP (`\xampp\apache\logs\error.log`).
