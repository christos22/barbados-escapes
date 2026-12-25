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
- [x] Who receives retreat enquiries: natalie@barbadosescapes.com (Christos,
      17 Dec). The retreat form is set up with it; the guest, trade and owner
      forms still mail the site admin email.
- [x] Photos: Natalie's 9 photos (Drive folder, 17 Dec) are in
      `retreats-photos/` and the page script imports them with her titles and
      alt text. She may replace the taxi (Transfers) photo: swap it in the
      editor, or replace the file and re-run with `content`.
- [x] Villas (17 Dec): Seascape added, "Kaiso" on its own removed.

## Release steps

`T=wp-content/plugins/gutenberg-lab-blocks/tools`. Each script is a dry run
unless you add `apply`.

1. **Code.** Merge the PR to `main`; `deploy-backend.yml` deploys it.
2. **Staging, then live**, in this order:

   ```bash
   wp eval-file $T/landing-pages/setup-forms.php            # dry run
   wp eval-file $T/landing-pages/setup-forms.php apply
   wp eval-file $T/landing-pages/setup-retreats-page.php    # check each "matched" line
   wp eval-file $T/landing-pages/setup-retreats-page.php apply
   ```

   The page is created as a **draft**, with the photos in place. Review it,
   then publish. On an environment where the page or forms already exist
   (staging), add `update` to the forms run and `content` to the page run to
   rebuild them from the final design (a revision keeps the old page).
3. **Footer links**, once the page is published. Retreats, plus Collections,
   which Christos promised Natalie for the footer Explore menu (16 Dec):

   ```bash
   wp eval-file $T/navigation/add-footer-link.php Retreats barbados-retreat-villas          # dry run
   wp eval-file $T/navigation/add-footer-link.php Retreats barbados-retreat-villas apply
   wp eval-file $T/navigation/add-footer-link.php Collections collections apply
   ```

4. **Cloudflare.** The footer is on every page: purge everything.
5. **Verify logged out**, desktop and phone: slider shows the six villas (Kaiso and
   Kai, Seastar House, Monkey Hill, Ocean Heights, Tara House, Seascape), price
   high to low, and no "Kaiso" on its own; FAQ opens; a test enquiry arrives; footer shows Retreats and Collections;
   Retreats is not on /collections/ or in the /villas/ filter; page source has
   the SEO title, description and an `FAQPage` node.

## Rollback

- Page: set it to draft. Its revisions keep earlier content.
- Footer menu: the old menu is in `_footer_menu_backup` meta on the menu post.
- Tags and forms: the scripts never delete anything. The only tag they remove
  is Retreats from a villa titled exactly "Kaiso".

## Making the next landing page

Pages > Add New > choose **Landing page**, or duplicate the Retreats page
(Appearance > Editor > Pages > ... > Duplicate). Then set the villa tag in the
"Villas by tag" grid, pick the form, fill the SEO panel, and hide any section
the page doesn't need.
