# Deployment guide (dgv_agri)

Deployment files only. No PHP application code was changed.

## Local
- Start: `docker compose up -d --build`, then open http://localhost:8082/
- Uses its own local database (`monal_agri`, imported from
  `data/updated_db.sql` on first start only). Mining and trading are separate.
- SendGrid is blocked. Census, SSO and other outside calls are **not**
  blocked: do not use real CID numbers.
- Local SSO needs port 80: see `docker-compose.yml`.

## Dokploy development
1. Compose service, branch `develop`, path `./docker-compose.dev.yml`.
   Keep Autodeploy off until the first deployment has been checked.
2. Use the shared database server's **internal** host, port 3306, with agri's
   own database and user. Never use root, `dheyma` or another app's user:
   ```sql
   CREATE DATABASE monal_agri CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   CREATE USER 'dgv_agri_app'@'%' IDENTIFIED BY '<new password>';
   GRANT ALL PRIVILEGES ON `monal\_agri`.* TO 'dgv_agri_app'@'%';
   ```
3. Import into an **empty** database only. The dump has `DROP TABLE`
   statements, so importing again deletes live data. Expect 328 tables and
   20 users (dump committed in dc618d5).
4. Set the environment values in Dokploy, with "Create Environment File" on.
   `DB_PASS` and `INITIAL_DEFAULT_PASSWORD` are required and must be
   **different**. Never reuse passwords between apps.
5. Do not change `APP_NAME`, `ERP_TAG` or `APL_CLIENT`: they make up the
   password salt, so a change stops existing passwords working.
6. Domain: service `app`, port 80, HTTPS. Check the page content, not only
   HTTP 200: PHP fatal errors can also return 200.
7. Back up the database and the three upload volumes.

Production uses `docker-compose.prod.yml`. It does **not** block email, and it
needs a default password of 12+ characters with upper and lower case letters,
a number and a symbol.

## Known risks (for the developers)
- The SendGrid login is hard-coded in `EmailPlugin.php` (same key as
  trading). Replace it and move it out of the code.
- `.env` and `data/updated_db.sql` are in git **temporarily** and stay in its
  history. Replace the exposed secrets before production. The SSO user API key
  is shared with trading; check the other apps before changing it.
- Any password login attempt resets an account to the default password if
  `logins = 0` and it has a salt (5 accounts in the imported data).
- Registration creates an active user with role 2 (**Finance**) after payment.
  Review this before making the site public.
- `getsalesmemo.phtml:42` (Accounts, party-adjustment) has a PHP syntax error.
- The dump has no triggers, procedures or functions. Ask the client whether
  the live database has any.
- `main`'s `.env` has a `/* */` comment that Docker Compose cannot read.
  On `develop` it starts with `#`. Keep that when merging from `main`.
