# Smart POS v1.7.1

## Hostinger / shared-hosting database installation

- Rebuilt the database installation step for Hostinger, cPanel and Plesk.
- The default **Hostinger / Shared Hosting** mode connects to a database that already exists in the hosting panel and never requests `CREATE DATABASE` permission.
- Added configurable database host and port, support for full hosting-prefixed database/user names, an 8-second connection timeout, and UTF-8 initialization.
- Before schema installation, Smart POS verifies PDO MySQL, `SELECT 1`, MySQL version and temporary InnoDB table create/drop privileges.
- Added clear guidance for access denied, missing database, missing privileges, wrong host, unavailable MySQL and connection timeout errors.
- Added config/storage writeability tests before installation continues.
- Added safe recovery for an earlier failed installation: reconnect a completed Smart POS database after administrator verification, or remove only incomplete Smart POS-owned tables when no administrator exists.
- Configuration writing now uses a temporary file and a safer finalize step.

## Professional color themes

Added six selectable themes shared by the POS and public website:

1. Ritzy Rose — rose pink, navy and pearl white.
2. Sapphire Luxe — electric sapphire, indigo and ice white.
3. Emerald Noir — emerald, charcoal and clean ivory.
4. Royal Plum — violet, magenta and soft lilac.
5. Coral Night — coral, warm orange and midnight blue.
6. Aqua Electric — aqua cyan, ocean blue and bright white.

The administrator may select the theme during installation or later under **Settings → Color Theme**. The selection applies to desktop navigation, mobile POS, buttons, active states, forms and the public retail/hospitality website.

## Upgrade

Existing v1.7.0 installations should preserve `config/config.php`, replace application files and run `upgrade_v1_7_1.php` once while logged in as an administrator. No database schema change is required.
