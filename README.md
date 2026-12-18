# SocialXTRA – AI Social Media Automation & Marketing SaaS

**Create. Schedule. Automate. Grow.**
Developed by [GetXTRA](https://getxtra.in) · [socialxtra.getxtra.in](https://socialxtra.getxtra.in)

SocialXTRA is a multi-tenant SaaS for Instagram and Facebook: scheduling and publishing, an AI content studio, inbox automation, workflows, analytics and marketing tools. It is built on Laravel 12 and PHP 8.3, uses only the official Meta Graph API, and runs on shared hosting and cPanel.

## Build status

The product is being delivered in phases. Each phase is a working, tested release.

| Phase | Scope | Status |
|---|---|---|
| **1. Foundation** | Installer, auth + 2FA, multi-tenant workspaces, roles, team invitations, onboarding, dashboard, marketing site, legal pages, Super Admin (users, workspaces, plans, blog, settings, system health, audit logs), Meta data-deletion callback, Hindi UI | ✅ This release |
| 2. Meta connection & publishing | Meta OAuth, Pages/IG accounts, token encryption & refresh, publishing all formats, calendar, drafts, approvals, retries, media library | Planned |
| 3. AI Content Studio | Multi-provider AI (OpenAI, Gemini, Claude), captions, hashtags, scripts, festival/product posts, brand voice | Planned |
| 4. Inbox & messaging automation | Webhooks, unified inbox, AI/keyword replies, comment-to-DM, FAQ, business hours, handover | Planned |
| 5. Billing | Razorpay, Stripe, coupons, invoices, renewals, usage enforcement | Planned |
| 6. Analytics & reports | Insights, best time to post, PDF/CSV reports | Planned |
| 7. Integrations & workflows | REST API, webhooks, WordPress/WooCommerce plugin, RSS, visual workflow builder | Planned |
| 8. Extras | Media editor, white label, custom domains, updater, backups, Ads, competitor benchmarks | Planned |

## Requirements

- PHP 8.3+ with `bcmath ctype curl dom fileinfo gd json mbstring openssl pdo pdo_mysql tokenizer xml zip`
- MySQL 8+ or MariaDB 10.6+
- A cron job that runs every minute
- Redis is optional. The database queue and file cache work out of the box.

## Install on cPanel (no SSH needed)

1. Download `socialxtra-cpanel.zip` from the latest successful **CI** run (Actions → CI → Artifacts). It already contains `vendor/` and the built CSS/JS.
2. In cPanel **File Manager**, upload and extract it, for example to `/home/USER/socialxtra`.
3. Point your domain's document root at `/home/USER/socialxtra/public` (cPanel → Domains). If you can't change the document root, extract into `public_html`. The root `.htaccess` forwards requests to `/public` and blocks access to application files.
4. In **MySQL Databases**, create a database and a user, and give the user all privileges on it.
5. Open your domain. The web installer checks requirements, writes `.env`, creates the tables and sets up your super admin account.
6. In **Cron Jobs**, add this entry to run every minute (the System Health page shows your exact path):
   ```
   * * * * * /usr/local/bin/php /home/USER/socialxtra/artisan schedule:run >> /dev/null 2>&1
   ```
   This runs scheduled tasks and works through the database queue, so no supervisor is needed.

## Software updates (GitHub Releases)

Installed sites update themselves from GitHub Releases of `GETXTRA/SOCIAL.GETXTRA.IN`. Admins can change the repository, and add a token for private repos, in **Admin → Updates**.

**Publishing a release**
1. Bump `'version'` in `config/socialxtra.php` (for example `0.2.0`) and merge to `main`.
2. Tag the release: `git tag v0.2.0 && git push origin v0.2.0` (or create the release with that tag in the GitHub UI).
3. The **Release** workflow runs the tests, builds the package and publishes `socialxtra-cpanel.zip` with its `.sha256` file. It refuses to publish if the tag doesn't match the version in the config.

**Installing on a site**
- The cron job checks for new releases daily at 03:30 and notifies super admins. You can also click **Check now** in Admin → Updates.
- **Install update** puts the site into maintenance mode (super admins keep access), saves a code backup, downloads and verifies the zip, and replaces the files. It then runs the migrations in a fresh request so the new code is loaded.
- `.env`, `storage/`, `public/storage` and uploads are never overwritten. The last 3 code backups are kept and can be downloaded or restored with one click. A restore does not revert database migrations, so back up your database before major updates.
- **Install automatically** is off by default. When it's on, the daily check also installs new releases.
- From the command line: `php artisan socialxtra:update`, `--check` and `--finalize`.

## Local development

```bash
composer install
cp .env.example .env && php artisan key:generate
# set APP_INSTALLED=true and your DB credentials in .env, or use the web installer
php artisan migrate --seed
npm install && npm run dev
php artisan serve
php artisan test
```

## Architecture notes

- **Multi-tenancy:** a single database with workspace scoping. Models that use `App\Models\Concerns\BelongsToWorkspace` are automatically filtered to the current workspace (resolved by the `workspace` middleware before route-model binding) and assigned to it on create.
- **Roles:** `owner`, `admin`, `editor`, `viewer` per workspace, defined in `config/socialxtra.php` and exposed as Laravel Gates (`@can('team.manage')`). Super admins are a platform-level flag.
- **Settings:** admin-editable key/value settings in the `settings` table. Secrets (SMTP password, Meta app secret) are encrypted with `APP_KEY`.
- **2FA:** RFC 6238 TOTP (`App\Support\Totp`) with replay protection and single-use recovery codes. The secret and the codes are encrypted at rest.
- **Security:** CSRF on all forms, Blade auto-escaping, Markdown rendered with raw HTML stripped, rate limits on login, 2FA, registration and public forms, security headers, audit logging, and an installer that is locked after use.

## Meta platform compliance

`config/meta.php` maps every Meta-powered feature to the permissions it needs and shows which ones require **Meta App Review**. The same table appears on the Instagram and Facebook pages and in Admin → Settings → Meta API. See [docs/META_APP_REVIEW.md](docs/META_APP_REVIEW.md).

SocialXTRA does not provide fake followers, automated likes or follows, scraping, or unsolicited bulk messaging.

## License

Proprietary © GetXTRA.
