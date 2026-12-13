# The user manual

`en.md` and `es.md` are the plugin's user manual, published on davefx.com. `images/en/` and
`images/es/` hold its screenshots, which are generated, never taken by hand.

None of this ships with the plugin: `.distignore` leaves `/docs` out of the zip built by
`bin/build-dist.sh` and out of the WordPress.org deploy. The plugin carries its own, shorter
manuals, one per profile and language, in `manual/`; they are shown inside WordPress with the
**Manual** button.

## Keeping it current

The manual describes the plugin as it is. A change that a parish team can see (a new field, a
renamed label, a new setting, a behaviour that changes) updates, in the same commit:

1. the affected section of **both** `en.md` and `es.md` (and `plugin_version` in their front matter
   when a release goes out), and of the manuals in `manual/` that cover it;
2. the screenshots, regenerated with `capture.js` below, plus a new entry in its `SHOTS` list if
   the change deserves its own picture;
3. `env/seed.php`, if the screenshot needs data the demo parish doesn't have yet.

`tests/unit/WebsiteManualTest.php` checks the layout rules below (pictures that exist in both
languages with alt text, one H1, headed tables, no em dashes, «» in Spanish).

After the release, the manual is republished on davefx.com (see the end of this file).

## Regenerating the screenshots

Requirements: Docker, Node, the Playwright Chromium of the browser tests
(`npm install && npx playwright install chromium`), `pdftoppm` (poppler-utils), ImageMagick and
optipng.

```sh
# 1. Start the demo site (http://localhost:8913, admin / password). First time only:
#    activate the plugin, install Spanish and turn on pretty permalinks (the letter form
#    lives at /messages/<code>).
cd docs/manual/env
npx @wordpress/env start
npx @wordpress/env run cli wp plugin activate dfx-parish-retreat-letters
npx @wordpress/env run cli wp language core install es_ES
npx @wordpress/env run cli wp rewrite structure '/%postname%/' --hard
cd -

# 2. Take every screenshot in both languages (it seeds the site itself, per language), then
#    resize them to at most 1600 px wide and shrink them losslessly.
node docs/manual/env/capture.js
#    or only some:  node docs/manual/env/capture.js printed-
#    or one language:  LANG_ONLY=es node docs/manual/env/capture.js

# 3. When done, stop it.
(cd docs/manual/env && npx @wordpress/env stop)
```

How it works:

- `env/.wp-env.json` mounts this repository as the plugin and defines a fixed
  `DFXPRL_ENCRYPTION_KEY`, so the "move your key to wp-config.php" notice doesn't show up in
  the pictures. That key is only for this throwaway site.
- `env/seed.php` builds the demo parish (St. Mary's Parish / Parroquia de Santa María): the team
  (a plugin administrator, a retreat manager, a message manager, a read-only user and a global
  retreat manager), three retreats, custom fields, twelve attendants (two of them withdrawn),
  text and file letters, prints, and the contact log. It takes the language as its argument
  (`en` or `es`) so the parish's own content matches the manual's language. It is idempotent:
  it deletes the retreats it made last time, with the plugin's own delete, and makes them again.
  Every name, phone and email is made up (`@example.org`).
- `env/files/<lang>/` holds the letter (PDF) and the child's drawing (PNG) that the printed
  letters of the manual show. `env/make-files.js` makes them; they are committed, so run it only
  to change them.
- `env/capture.js` sets the site and users' language, seeds, logs in (as admin, or as the
  message manager or the read-only user for the shots that show their view) and walks through
  `SHOTS`. Each entry is a page, an optional preparation (open a dialog, choose File Upload) and
  what to capture. The printed letters are the first sheet of the PDF the browser would send to
  the printer, turned into a PNG. The file name is the entry's name: `images/<lang>/<name>.png`.

## Publishing on davefx.com

The `davefx.com` ccfarm session publishes it, with a script in the davefx-site repository that
reads `en.md`, `es.md` and `images/` from a release tag of this repository, turns the Markdown into
blocks and updates two child pages of the plugin's page (EN and ES, linked as translations in
Polylang). Its requirements, which this folder follows:

- headings from H2 down (the page title is the H1, so the script drops the Markdown's H1);
- the site shows its own fixed table of contents on the left, so the script drops the
  «Contents» / «Índice» section; keep it in the `.md` anyway, for reading on GitHub;
- each screenshot is laid out next to the paragraph just before it, so always put a screenshot
  right after the paragraph that explains it;
- every table has a header row with clear column names: on mobile, davefx.com shows each row
  as a card labelled with them;
- no text after a nested list inside a list item (a Gutenberg list block can't hold it): put it in
  the item's own sentence or outside the list;
- PNG screenshots up to 1600 px wide, cropped to what matters, with no real personal data, in the
  manual's language, each with descriptive alt text in that language (the site is audited for
  WCAG 2.2 AA);
- no em dashes; «» in Spanish.

Images are cached by Photon and Cloudflare by file name, so the script renames a screenshot that
changed when it uploads it. Tell that session the new tag after each release.
