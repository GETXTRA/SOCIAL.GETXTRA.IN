# SocialXTRA – AI Social Media Automation & Marketing SaaS

**Create. Schedule. Automate. Grow.**
Developed by [GetXTRA](https://getxtra.in) · [socialxtra.getxtra.in](https://socialxtra.getxtra.in)

SocialXTRA is a private, single-owner tool for managing your own Instagram and Facebook accounts: scheduling and publishing, an AI content studio, inbox automation, workflows and analytics. There is no public sign-up, no billing, no email and no public website; every page is `noindex`. It is built on Laravel 12 and PHP 8.3, uses only the official Meta Graph API, and runs on shared hosting and cPanel.

## Build status

The product is being delivered in phases. Each phase is a working, tested release.

| Phase | Scope | Status |
|---|---|---|
| **1. Foundation** | Installer, login + 2FA, onboarding, dashboard, admin (settings, system health, updates, audit logs), Meta data-deletion callback, Privacy/Terms/Data Deletion pages, Hindi UI | ✅ Done |
| **2. Meta connection & publishing** | Facebook Login for Business, Pages + Instagram accounts, encrypted tokens, daily token check, media library, posts/carousels/videos/Reels/Stories, first comment, multi-account, scheduling, recurring posts, drafts, retries, history, drag-and-drop calendar | ✅ Done |
| 3. AI Content Studio | Multi-provider AI (OpenAI, Gemini, Claude), captions, hashtags, scripts, festival/product posts, brand voice | Planned |
| 4. Inbox & messaging automation | Webhooks, unified inbox, AI/keyword replies, comment-to-DM, FAQ, business hours, handover | Planned |
| 6. Analytics & reports | Insights, best time to post, PDF/CSV reports | Planned |
| 7. Integrations & workflows | REST API, webhooks, WordPress/WooCommerce plugin, RSS, visual workflow builder | Planned |
| 8. Extras | Media editor, database backups, Ads, competitor benchmarks | Planned |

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
5. Open your domain. The web installer checks requirements, writes `.env`, creates the tables and sets up your login.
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
- `.env`, `storage/`, `public/storage` and uploads are never overwritten. Each package lists its files in `.release-manifest`, and files removed in a new version (old pages, old CSS/JS) are deleted when the update finishes. The last 3 code backups are kept and can be downloaded or restored with one click. A restore does not revert database migrations, so back up your database before major updates.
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

## Connecting Facebook and Instagram

1. Follow [docs/META_APP_REVIEW.md](docs/META_APP_REVIEW.md) to create your Meta app, then paste the App ID, App Secret and (recommended) the Login for Business configuration ID into **App settings → Meta API**.
2. Open **Accounts → Connect with Facebook**, then select your Pages and their Instagram accounts.
3. Create posts under **New post**. Scheduled posts are published by the cron job. Meta downloads photos and videos from `https://YOUR-DOMAIN/m/...`, so the site must be reachable over HTTPS and `APP_URL` in `.env` must be your real `https://` address.

Limits that come from Meta: Instagram needs a Business or Creator account linked to a Page; at most 100 API posts per Instagram account per 24 hours; Reels 3 s–15 min; Stories need a Business account; posting to personal Facebook profiles isn't possible. Videos are not transcoded (shared hosting has no ffmpeg), so upload MP4 (H.264/AAC).

## Architecture notes

- **Single owner:** the installer creates the only account. A workspace is created for it automatically on first login. Content will be scoped to it through `App\Models\Concerns\BelongsToWorkspace`.
- **No email:** notifications appear in the app's bell menu. To reset a forgotten password, run `php artisan socialxtra:reset-password you@example.com` in cPanel → Terminal. Add `--disable-2fa` if you also lost your 2FA phone and recovery codes.
- **Settings:** admin-editable key/value settings in the `settings` table. Secrets (Meta app secret, GitHub token) are encrypted with `APP_KEY`.
- **2FA:** RFC 6238 TOTP (`App\Support\Totp`) with replay protection and single-use recovery codes. The secret and the codes are encrypted at rest.
- **Security:** CSRF on all forms, Blade auto-escaping, rate limits on login, 2FA and public forms, `noindex` on every page and `Disallow: /` in robots.txt, security headers, audit logging, and an installer that is locked after use.

## Meta platform compliance

`config/meta.php` maps every Meta-powered feature to the permissions it needs and shows which ones require **Meta App Review**. The same table appears in App settings → Meta API. See [docs/META_APP_REVIEW.md](docs/META_APP_REVIEW.md).

SocialXTRA does not provide fake followers, automated likes or follows, scraping, or unsolicited bulk messaging.

## License

Proprietary © GetXTRA.
