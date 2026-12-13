# VPS Backend Deployment

## Purpose

This note documents how custom code and content reach the Barbados Escapes
WordPress installs on the self-managed VPS. It covers the backend connection
and deployment flow only.

The site moved from InMotion shared hosting (cPanel) to the VPS in December
2026. The cPanel deploy file `.cpanel.yml` and the server-side `.htaccess`
requirement were retired with that move; Git history keeps the old setup.

## AI Chat Notes

- This file is the first place to check for Barbados Escapes backend deployment context.
- `AGENTS.md` points here for server, GitHub Actions deploy, and `/wp-json/` troubleshooting.
- Key direction:
  - The server pulls the public GitHub repo over HTTPS. No server -> GitHub key exists.
  - The `VPS_SSH_PRIVATE_KEY` secret is for GitHub Actions -> server SSH login as the deploy user.
- The web server is Nginx. WordPress permalinks are handled by `try_files` in
  the Nginx site config, so there is no `.htaccess` to maintain.
- If `/wp-json/` fails but `/?rest_route=/` works, suspect the Nginx config
  before WordPress or the deployment.

## Server Layout

- Server: Ubuntu 24.04, public IP `198.46.83.25`, Nginx, PHP 8.3 FPM, MariaDB.
- Cloudflare proxies the site (DNS records are orange-clouded).
- GitHub repo: `https://github.com/christos22/barbados-escapes.git` (public).

Production:

- URL: `https://barbadosescapes.com/`
- WordPress docroot: `/var/www/barbadosescapes.com/public`
- Server checkout: `/var/www/barbadosescapes.com/private/repo` (tracks `main`)
- Theme: `/var/www/barbadosescapes.com/public/wp-content/themes/gutenberg-lab-vvm`
- Plugin: `/var/www/barbadosescapes.com/public/wp-content/plugins/gutenberg-lab-blocks`
- Licensed Romely source: `/var/www/barbadosescapes.com/private/romely/2026-09-15`
- Table prefix: `vvm_`

Staging:

- URL: `https://staging.barbadosescapes.com/` (password protected, sent with
  `X-Robots-Tag: noindex`)
- WordPress path: `/var/www/barbadosescapes.com-staging/public/staging` (the
  Nginx docroot of the subdomain; the folder name predates the subdomain)
- Server checkout: `/var/www/barbadosescapes.com-staging/private/repo` (detached at the deployed commit)
- Table prefix: `vvm_`
- Nginx: `/etc/nginx/sites-available/staging.barbadosescapes.com`. The
  Cloudflare origin certificate covers `*.barbadosescapes.com`.
- The old address `https://barbadosescapes.com/staging/...` 301-redirects to
  the same path on the subdomain (moved 2026-12-13).
- Branches cut before that move still check the old URL in
  `deploy-staging.yml` and stop before copying anything. Rebase them on `main`
  before deploying them to staging.

## Users And Permissions

Each install runs PHP as its own user, which can read code but not change it.

- `be`: deploy and code owner. GitHub Actions and the DDEV commands log in as
  this user. It owns both server checkouts, the theme and blocks plugin, and
  the private Romely directory.
- `be-php`: production PHP user. Writes only uploads, caches and plugin storage.
- `bes-php`: staging PHP user. It cannot read the production site.

Code directories are `2750` and files `640`. The deploy workflows reapply this
after every copy, so do not loosen it on the server.

## Deploy Contract

- Purchased Romely is a private deployment asset, not a Git-tracked binary.
  See [licensed-romely.md](licensed-romely.md) for provisioning and verification.
- Only custom code is deployed from this repo:
  - `wp-content/themes/gutenberg-lab-vvm`
  - `wp-content/plugins/gutenberg-lab-blocks`
- WordPress core, uploads, and third-party plugins remain server-managed.
  Core and plugin updates run on the server (daily updater with a backup first).
- Production auto-deploy is triggered by pushes to `main` that touch:
  - `.github/workflows/deploy-backend.yml`
  - `docs/scripts/install-licensed-romely.sh`
  - `wp-content/themes/gutenberg-lab-vvm/**`
  - `wp-content/plugins/gutenberg-lab-blocks/**`

## GitHub Actions -> Server

Workflows:

- [`.github/workflows/deploy-backend.yml`](../.github/workflows/deploy-backend.yml): production, on push to `main`.
- [`.github/workflows/deploy-staging.yml`](../.github/workflows/deploy-staging.yml): staging, run manually for a chosen branch.

Required GitHub Actions secrets:

- `VPS_SSH_USERNAME=be`
- `VPS_SSH_PRIVATE_KEY=<deploy key private half>`

The deploy key is used only by GitHub Actions. Its public half is in
`/home/be/.ssh/authorized_keys` with `no-pty` and no forwarding. The workflows
pin the server's SSH host key
(`SHA256:jAatMS+oskizzuGZIfFxwd18DHrZVJwoXyBx9o787Po`) instead of trusting
`ssh-keyscan`. If the server is ever rebuilt with a new host key, update
`SSH_HOST_KEY` in both workflows.

The workflows still retry SSH with backoff. That protected against resets on
the old host and costs nothing on the VPS.

## Local Refresh

The standard local refresh workflow is a DDEV host command:

```bash
ddev sync-remote
```

This command is intended for local development only. It refreshes the local
DDEV database and uploads from the production WordPress install.

### Local SSH Prerequisite

Use a local SSH alias named `be-vps` so manual SSH and the DDEV commands share
one source of truth. It connects over Tailscale as the deploy user with the
OnlyKey hardware key:

```sshconfig
Host be-vps
    HostName 100.106.214.6
    HostKeyAlias 198.46.83.25
    User be
    IdentityFile ~/.ssh/id_onlykey
    IdentitiesOnly yes
    ControlMaster auto
    ControlPath ~/.ssh/cm-%r@%h:%p
    ControlPersist 4h
```

The commands run SSH in batch mode, so they cannot ask for a key touch. Open
the connection first, touch the OnlyKey once, then run the command:

```bash
ssh -o ControlPersist=4h -fN be-vps
```

If `ssh -o BatchMode=yes be-vps "echo ok"` fails, the command is not ready to run.

### Local Sync Config

Copy the example file:

```bash
cp .ddev/.env.sync-remote.example .ddev/.env.sync-remote
```

Then fill in the production database password. The real
`.ddev/.env.sync-remote` file is intentionally ignored by Git.

For production, keep these values aligned:

```dotenv
REMOTE_SSH_HOST=be-vps
REMOTE_WP_PATH=/var/www/barbadosescapes.com/public
REMOTE_DB_NAME='be'
REMOTE_DB_USER='be'
REMOTE_SITE_URL=https://barbadosescapes.com
REMOTE_EXPECTED_TABLE_PREFIX=vvm_
```

Quote DB values in `.ddev/.env.sync-remote`. The file is sourced by Bash, and
passwords commonly contain characters such as `)`, `$`, or `!`.

The sync and push commands compare `REMOTE_DB_NAME`, `REMOTE_DB_USER`, and
`REMOTE_DB_HOST` against the production `wp-config.php`. This prevents a bad
state where `REMOTE_WP_PATH` points to production but the dump/import
credentials point somewhere else.

When a production database is imported, the command auto-detects its
WordPress table prefix and writes a local-only override file:

- `wp-config-ddev-local.php`

That file is intentionally ignored by Git. It exists so local DDEV can boot
imported databases that do not use the default `wp_` prefix. The tracked DDEV
default is also `vvm_`, matching production.

### Command Modes

- `ddev sync-remote`
  Refresh DB and uploads
- `ddev sync-remote --db-only`
  Refresh only the database
- `ddev sync-remote --db-only --preserve-post=92 --preserve-post=245`
  Refresh the database, then restore the local post rows, post meta, and taxonomy relationships for Monkey Hill Villa `92` and page `245`.
  This protects local Gutenberg content, titles, excerpts, slugs, custom fields, featured-image meta, and assigned terms for those IDs.
- `ddev sync-remote --uploads-only`
  Refresh only uploads
- `ddev sync-remote --mirror-uploads`
  Mirror uploads exactly using `rsync --delete`
- `ddev sync-remote --skip-snapshot`
  Skip the pre-import DDEV DB snapshot
- `ddev sync-remote --dry-run`
  Validate SSH and remote paths without importing data

### Local To Production DB Push

Use this only when local DDEV is intentionally the source of truth for production content.

- `ddev push-remote --db-only --dry-run`
  Validate SSH, production WordPress, DB credentials, and table-prefix guardrails without changing production
- `ddev push-remote --db-only --yes`
  Push the local DDEV database to production

Safety behavior:

- creates a production DB backup before import, in `/var/www/barbadosescapes.com/barbados-db-backups`
- refuses to push if local and production table prefixes differ
- refuses to push if the configured DB credentials do not match production `wp-config.php`
- preserves remote All-in-One WP Migration Google Drive settings by default
- rewrites local URLs to `https://barbadosescapes.com`

### Local To Production Single Post Push

Use this for a reviewed villa or page when production should receive only that
post, not the full local database.

```bash
ddev push-post --post=2172 --status=publish --dry-run
ddev push-post --post=2172 --status=publish --yes
```

The default target status is `draft`. `--status=local` preserves a local draft
or published status, while an explicit `--status=publish` is clearer for a live
release.

Safety behavior:

- validates the production URL and shared database prefix
- rewrites local site URLs inside content and meta
- checks that referenced attachments, upload files, and linked posts match production
- creates or updates only the matching post type and slug
- backs up an existing remote post in `/var/www/barbadosescapes.com/barbados-post-backups` before changing it
- builds the remote record as a draft before applying the requested status
- copies post meta and taxonomy relationships without replacing the database
- refreshes villa availability from its copied iCal feed
- refuses missing media instead of publishing a broken page

### Rollback

By default, database refresh creates a DDEV snapshot first. Roll back with:

```bash
ddev snapshot restore --latest
```

Production files and databases are also backed up nightly off-server with
restic. Restores are done by the server administrator.

## Verification Checklist

Use these checks after setup changes or deployment troubleshooting. Run them
as the deploy user (`ssh be-vps`).

1. Confirm the server repo remote and commit:

   ```bash
   git -C /var/www/barbadosescapes.com/private/repo remote -v
   git -C /var/www/barbadosescapes.com/private/repo rev-parse HEAD
   ```

2. Confirm the deployed files match the server repo:

   ```bash
   cd /var/www/barbadosescapes.com
   cmp -s private/repo/wp-content/themes/gutenberg-lab-vvm/style.css public/wp-content/themes/gutenberg-lab-vvm/style.css && echo "theme copy ok"
   cmp -s private/repo/wp-content/themes/gutenberg-lab-vvm/functions.php public/wp-content/themes/gutenberg-lab-vvm/functions.php && echo "theme bootstrap ok"
   cmp -s private/repo/wp-content/plugins/gutenberg-lab-blocks/gutenberg-lab-blocks.php public/wp-content/plugins/gutenberg-lab-blocks/gutenberg-lab-blocks.php && echo "plugin copy ok"
   ```

3. If you need to debug live routing separately from deployment, test REST manually:

   ```bash
   curl -I -A "Mozilla/5.0" https://barbadosescapes.com/wp-json/
   curl -I -A "Mozilla/5.0" "https://barbadosescapes.com/?rest_route=/"
   ```

## Frontend assets and cache purges

The blocks plugin's `includes/frontend-assets.php` makes Autoptimize serve
WordPress's versioned CSS/JS URLs directly. Built block bundles and WordPress
assets are already minified; theme files keep their content-based versions.
Autoptimize's other settings remain available. This policy is code-managed,
so enabling CSS/JS optimization in its settings cannot reintroduce temporary
asset URLs.

Existing Autoptimize files must remain available for old cached responses
and open browser tabs. The plugin blocks Autoptimize's destructive cache clear.
New pages no longer generate these CSS/JS copies, so the retained legacy set
does not keep growing (728 KB at the 2026-10-11 rollout). Do not manually
delete or rename this directory during a deployment or maintenance job.

The VPS has no server-side page cache. Nginx serves theme and plugin assets
with long-lived cache headers, which is safe because their URLs are versioned.
HTML caching happens only at Cloudflare; purge specific URLs there (or through
the Cloudflare plugin), then request the ordinary public URLs and inspect the
referenced assets. A purge is not proof: verify a fresh response.

After an asset-policy change, check `/`, `/villas/`, a filtered results page,
a villa, and `/contact/`: current HTML should not reference
`/cache/autoptimize/` CSS/JS, all local assets should return 200, and mobile
search, navigation, galleries and enquiry controls should initialize.

Run `wp eval-file docs/scripts/check-frontend-asset-cache.php` from a checkout
with the WordPress `--path` set explicitly. It requires this fix and Autoptimize
to be active, retains a sentinel through a real cache-clear call, and verifies
that Autoptimize leaves representative WordPress asset tags intact. Use staging
for the cache-clear regression before releasing to production.

Rollback: revert the code commit and purge the affected HTML URLs. The stored
Autoptimize settings are unchanged. Keep the retained files during rollback.

## Normal Workflow

Use the short branch-pick workflow in
[`docs/git-release-workflow.md`](git-release-workflow.md):

1. Create a feature branch from the current `main` branch.
2. Push the feature branch to GitHub.
3. In GitHub Actions, run `Deploy Selected Branch to Staging` and choose that
   feature branch in the standard branch picker.
4. Review the exact feature commit on staging.
5. Merge the approved feature into `main`.
6. GitHub Actions runs `Deploy Backend to Production` for matching custom theme
   or plugin changes on `main`.
7. The production workflow pulls `main`, copies the custom theme and plugin,
   resets permissions, and verifies the deployed files over SSH.

The legacy `staging` branch is not part of this routine flow and must not be
merged or rebased. If GitHub Actions is unavailable, the same deploy can be run
by hand as `be` on the server from the production checkout.
