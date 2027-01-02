# Landing pages: release runbook

Master landing page template (quote of 22 Nov 2026) and its first page,
Retreats, from Natalie's brief of 13 Dec 2026 (Google Doc "Retreats landing
page final" and the PDF mock-up).

## What ships in code

- **Villa Tags** (`villa_tag`): private tags in Villas > Tags. They only feed
  landing page grids, never the Collections page or the /villas/ filter.
- **Card Grid > Villas by tag**: every published villa with a tag (Villa Tags,
  Collections or Locations), price high to low by default, same card as search.
  Adds a 4-column option; more villas than columns = sideways scrolling row.
- **FAQ (Good to know)** block, with FAQPage schema built from the same text.
- **Landing Enquiry Form** block: picks a Contact Form 7 form by slug.
- **SEO panel** in the page sidebar: SEO title and meta description.
- **"Landing page" pattern**: offered when a new page is created.

Every section can be hidden with the existing "Hide this block" toggle.

## Before live

- [x] Final design (Natalie, 19 Dec, "Retreats_landing_page_final" doc and
      "FINAL Retreats_landing_page_design.pdf"):
      - Retreat form: Number of nights (3 to 15+, Not sure yet), Number of
        guests, Number of bedrooms (4 to 8+), Budget per person per night (USD,
        before tax): Under $200 to $1,200+, plus Not sure yet.
      - Testimonial: quote on the left, Monkey Hill photo on the right out to
        the page edge, linked to the villa page; name ends "at Monkey Hill".
      To change the dropdowns later, edit the form in Contact > Contact Forms.
- [x] Who receives enquiries: natalie@barbadosescapes.com for the retreat form
      (Christos, 17 Dec) and the guest, trade and owner forms (31 Dec).
- [x] Photos: Natalie's 9 photos (Drive folder, 17 Dec) are in
      `retreats-photos/` and the page script imports them with her titles and
      alt text. She may replace the taxi (Transfers) photo: swap it in the
      editor, or replace the file and re-run with `content`.
- [x] Villas (17 Dec): Seascape added, "Kaiso" on its own removed.

## Release steps

Live WordPress root: `/var/www/barbadosescapes.com/public` (user `be`).
`T=wp-content/plugins/gutenberg-lab-blocks/tools`. Each script is a dry run
unless you add `apply`.

0. **Backup (live).** `wp db export ~/backups/live-before-retreats-$(date +%F-%H%M).sql`
   and check the file is not empty.
1. **Code.** Merge the PR to `main`; `deploy-backend.yml` deploys the theme
   and plugin to live. Wait for the run to pass.
2. **Forms and page**, in this order:

   ```bash
   wp eval-file $T/landing-pages/setup-forms.php            # dry run
   wp eval-file $T/landing-pages/setup-forms.php apply
   wp eval-file $T/landing-pages/setup-retreats-page.php    # check each "matched" line
   wp eval-file $T/landing-pages/setup-retreats-page.php apply
   ```

   On live this creates the Retreats tag, tags the six villas, sets their
   short names and landing prices, imports the photos and creates the page as
   a **draft**. Review it logged in, then publish:
   `wp post update <page id> --post_status=publish`.
   On an environment where the page or forms already exist (staging), add
   `update retreat-enquiry` to the forms run and `content` to the page run
   (a revision keeps the old page).
3. **Footer menus** (all pages, Natalie 30 Dec), once the page is published:

   ```bash
   wp eval-file $T/navigation/set-footer-menu.php villas "All Villas=/villas/" "Collections=collections" "Locations=locations" apply
   wp eval-file $T/navigation/set-footer-menu.php explore "About Us=about-us" "Experiences=experiences" "Retreats=barbados-retreat-villas" "Contact=contact" apply
   ```

   Run without `apply` first to see the current links and the new ones.
4. **Caches.** `wp cache flush`, then purge everything in Cloudflare (the
   footer is on every page).
5. **Verify logged out**, desktop and phone: slider shows the six villas
   (Kaiso and Kai, Tara House, Monkey Hill, Seastar House, Ocean Heights,
   Seascape) with Seastar from $1,900 and Seascape from $1,290; FAQ opens; a
   test enquiry reaches natalie@; footer shows the new Our Villas and Explore
   links and the smaller logo on phones; page source has the SEO title,
   description, `index` robots and an `FAQPage` node; the page is listed in
   `/wp-sitemap-posts-page-1.xml`. Then submit the URL in Google Search
   Console (URL inspection > Request indexing).

## Rollback

- Page: set it to draft. Its revisions keep earlier content.
- Footer menus: each old menu is in `_footer_menu_backup` meta on its menu post
  (`wp post meta get <menu id> _footer_menu_backup`).
- Forms, tags and villa meta: the scripts never delete anything. The only tag
  they remove is Retreats from a villa titled exactly "Kaiso".
- Code: revert the merge commit on `main` (deploys automatically).
- Everything: `wp db import` the backup from step 0.

## Making the next landing page

Pages > Add New > choose **Landing page**, or duplicate the Retreats page
(Appearance > Editor > Pages > ... > Duplicate). Then set the villa tag in the
"Villas by tag" grid, pick the form, fill the SEO panel, and hide any section
the page doesn't need.

## Guest Registration page (January 2027)

The page (`/guest-registration/`) is edited by hand; there is no setup script.
After the code is live:

1. In the white box, add the **Jotform Form** block and paste the form's link or
   embed code. Only the form number is saved, so it survives any editor's save.
2. Page sidebar > SEO: switch on **Hide from search engines** (noindex, and out
   of the sitemap). Do this before removing the page password.
3. Hero block: set the height to **Medium** (about half a laptop screen).
4. Set the page's visibility to Public, then check the form on a phone.
