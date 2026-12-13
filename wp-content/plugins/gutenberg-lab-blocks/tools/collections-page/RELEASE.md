# Collections page: production release

Prepared 13 Dec 2026. The page content is Jenny's 8-section version from
staging (page 3292), copied into local page 3127. Photos are WebP copies
of the files Natalie chose (9.3 MB of JPGs reduced to 4.3 MB).

Photo folder (9 WebP files, checksums in `photos.sha256`):

- Local: `~/.local/share/barbados-escapes/collections-release-20261213/photos/`
- Server: `~/collections-release-20261213/photos/` (user `be`, checksums match)

Live already has the 8 collection terms with the right slugs, and the
placeholder photos 2812 and 2807 used by the push. There is no Collections
page on live yet.

## Already checked (13 Dec)

- Local page 3127: 8 sections, anchors, `View villas` links, alt text,
  responsive images; desktop and phone screenshots look right.
- `ddev push-post --post=3127 --status=publish --dry-run` passed against
  live (action "create", 2 placeholder attachments).
- `setup-collections.php` dry run on live: renames the 8 collections to
  short names (slugs kept), sets their order, hides 5 others from the search.
- `add-collections-menu-item.php` dry run on live stops as expected: the
  page must exist first.

## Release steps

SSH alias `be-vps`; live root `/var/www/barbadosescapes.com/public`.
Tools path below is `T=wp-content/plugins/gutenberg-lab-blocks/tools`.

1. **Code.** Merge `feature/collections-page` into `main` (PR). The push to
   `main` deploys live through `deploy-backend.yml`. Wait for it to pass.

2. **Collections terms (live).**

   ```bash
   cd /var/www/barbadosescapes.com/public
   wp eval-file $T/villa-search/setup-collections.php          # dry run
   wp eval-file $T/villa-search/setup-collections.php apply
   ```

3. **Placeholders on the local page, then push it (local).**

   ```bash
   ddev wp eval-file $T/collections-page/set-collections-photos.php placeholders apply
   ddev push-post --post=3127 --status=publish --dry-run
   ddev push-post --post=3127 --status=publish --yes
   ```

4. **Real photos (live), then put them back locally.**

   ```bash
   # live
   wp eval-file $T/collections-page/set-collections-photos.php ~/collections-release-20261213/photos          # dry run
   wp eval-file $T/collections-page/set-collections-photos.php ~/collections-release-20261213/photos apply
   # local
   ddev wp eval-file $T/collections-page/set-collections-photos.php /var/www/html/wp-content/uploads/collections-release-tmp apply
   ```

5. **Menu (live).**

   ```bash
   wp eval-file $T/navigation/add-collections-menu-item.php          # dry run
   wp eval-file $T/navigation/add-collections-menu-item.php apply
   ```

6. **Cloudflare.** The menu is on every page, so purge everything (or at
   least `/`, `/collections/`, `/villas/`), then verify fresh responses.

7. **Verify logged out**, desktop and phone: `/collections/` (8 sections,
   photos, each `View villas` link opens a filtered `/villas/` with
   villas), the menu shows Collections, and the `/villas/` filter shows the
   8 short names. Then tell Natalie and Jenny it's live.

## Rollback

- Page: set it to draft (`wp post update <id> --post_status=draft`), or
  restore its previous revision; `_collections_photos_backup` holds the
  content before the photo swap.
- Menu: the script keeps the old menu in `_collections_menu_backup` meta on
  post "Primary Navigation".
- Terms: `setup-collections.php` only renames, orders and hides; it never
  deletes terms or changes which villas are tagged.
