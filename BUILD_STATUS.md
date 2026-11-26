# Smart POS v1.8.3 Build Status

## Existing installation
1. Back up the site and database.
2. Keep the existing `config/config.php`.
3. Replace application files with v1.8.3.
4. Sign in as Administrator.
5. Open `upgrade_v1_8_3.php` and run it once.
6. On a phone, reload the site. The service-worker cache name is new, so corrected mobile CSS will be fetched.

## Fresh installation
Run `install.php`; the installer records app version 1.8.3.

No database schema changes are introduced in v1.8.3.
