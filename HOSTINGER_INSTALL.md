# Smart POS v1.7.1 — Hostinger Database Setup

Smart POS v1.7.1 is designed for Hostinger shared hosting where the MySQL database is created in **hPanel first**. The installer does not try to create a database when **Hostinger / Shared Hosting** is selected.

## Fresh installation

1. In Hostinger hPanel open **Databases → MySQL Databases**.
2. Create a database and a MySQL user.
3. Assign that user to the database with all available privileges.
4. Copy the **full database name** and **full username**, including the Hostinger account prefix.
5. Note the MySQL **Host** shown by hPanel. On many Hostinger web-hosting plans this is `localhost`, but use the value displayed in your account.
6. Upload Smart POS, open `install.php`, and at the Database step select **HOSTINGER / SHARED HOSTING**.
7. Enter Host, Port (normally 3306), Database name, User and Password, then choose **TEST DATABASE & CONTINUE**.
8. Smart POS verifies the connection and table privileges before it installs the schema.

## If v1.7.0 already reached the last step but the app cannot connect

If `config/config.php` contains incorrect database credentials, rename it temporarily to `config/config.php.old` using Hostinger File Manager. Then open `install.php` from v1.7.1 and enter the correct Hostinger database details.

If Smart POS tables and an administrator already exist in that database, expand **Installation recovery options**, tick **Reconnect existing Smart POS database**, and continue. Smart POS will require the administrator email and password before it writes the new config file.

If an earlier installation created only incomplete Smart POS tables and no administrator, tick **Repair failed installation**. The recovery routine removes only recognised Smart POS tables. If unrelated tables exist, it stops instead of deleting them.

## Common errors

- **Access denied / 1045:** database username or password is wrong, or the user was not assigned to the database.
- **Access denied to database / 1044:** the MySQL user exists but lacks privileges on that database.
- **Unknown database / 1049:** use the complete Hostinger database name including its prefix.
- **Cannot connect / 2002:** verify MySQL Host and Port; do not enter your website/domain name as the database host unless hPanel explicitly says so.
- **CREATE denied / 1142:** use **Hostinger / Shared Hosting**, create the database in hPanel first, and give the database user table privileges.
- **Config/Storage not writable:** check folder permissions in File Manager; 755 or 775 is normally appropriate depending on the hosting configuration.

Do not share your database password in screenshots or support messages.
