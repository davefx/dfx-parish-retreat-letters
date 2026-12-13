#!/usr/bin/env node
/**
 * Takes every screenshot of the manual, in English and Spanish, from the wp-env site that
 * seed.php prepares. See docs/manual/README.md for the whole procedure.
 *
 *   node docs/manual/env/capture.js            # every shot, both languages
 *   node docs/manual/env/capture.js attendant  # only shots whose name contains "attendant"
 *   LANG_ONLY=es node docs/manual/env/capture.js  # only the Spanish shots
 *
 * Each shot is one entry of SHOTS: where to go, as whom, what to do there and what to capture.
 * The file name is the entry's name, so the manual's Markdown refers to images/<lang>/<name>.png.
 */

const path = require('path');
const fs = require('fs');
const os = require('os');
const { execSync, execFileSync } = require('child_process');
const { chromium } = require(path.join(__dirname, '../../../node_modules/playwright'));

const BASE = process.env.WP_URL || 'http://localhost:8913/';
const ENV_DIR = __dirname;
const OUT = path.join(__dirname, '..', 'images');
const only = process.argv[2] || '';

function wp(cmd) {
  return execSync(`npx -y @wordpress/env run cli wp ${cmd}`, { cwd: ENV_DIR, stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim();
}

// Re-seeded per language, so the parish's own content (retreats, names, letters) matches.
let ids = {};
const seed = (lang) => {
  ids = JSON.parse(wp(`eval-file wp-content/plugins/dfx-parish-retreat-letters/docs/manual/env/seed.php ${lang}`).split('\n').filter((l) => l.startsWith('{')).pop());
};

/** Clip from the top of one element to the bottom of another, both inside the same page. */
async function clipBetween(page, from, to, { pad = 12, padTop = pad, within = '#wpbody-content' } = {}) {
  const a = await page.locator(from).first().boundingBox();
  const b = await page.locator(to).first().boundingBox();
  const box = await page.locator(within).first().boundingBox();
  const top = a.y - padTop;
  return { x: box.x, y: top, width: box.width, height: b.y + b.height + pad - top };
}

/** Row n (1-based) of the retreat settings table: the row order is the same in every language. */
const row = (n) => `#post-body-content .form-table > tbody > tr:nth-child(${n})`;
const retreatForm = (from, to) => (page) => clipBetween(page, row(from), row(to), { padTop: 0, within: '#post-body-content' });

// The attendants list scrolls inside its own pane: let it grow so the whole table shows.
const UNSCROLL = '.dfxprl-table-scroll { max-height: none !important; overflow: visible !important; }';

/** The attendants list from its title down to row n of the table. */
const listTop = (n) => (page) => clipBetween(page, '#wpbody-content > .wrap > h1', `.dfxprl-table-scroll table > tbody > tr:nth-child(${n})`, { pad: 1, padTop: 12 });

const attendants = () => `wp-admin/admin.php?page=dfxprl-retreats&action=attendants&retreat_id=${ids.lent}`;
const messages = (who) => () => `wp-admin/admin.php?page=dfxprl-messages&attendant_id=${ids[who]}`;
const editRetreat = () => `wp-admin/admin.php?page=dfxprl-retreats-add&edit=${ids.lent}`;

/** Open a dialog of the page and capture only it. */
const dialog = (button, modal) => ({
  prepare: async (page) => {
    await page.locator(fill(button)).first().click();
    await page.locator(`${modal} .dfxprl-modal-dialog`).waitFor();
    await page.waitForTimeout(800);
  },
  locator: `${modal} .dfxprl-modal-dialog`,
  noPad: true,
});

/**
 * Print a letter and turn the first sheet of the PDF the browser would send to the printer
 * into the screenshot: that is what comes out of the printer.
 */
const printedSheet = (letter) => ({
  url: messages('thomas'),
  sheet: async (page, file) => {
    const [popup] = await Promise.all([
      page.context().waitForEvent('page'),
      page.locator(`.dfxprl-print-message[data-message-id="${ids.letters[letter]}"]`).click(),
    ]);
    await popup.waitForFunction(() => {
      const frame = document.querySelector('#dfxprl-pdf-frame');
      return frame && frame.src && frame.src.startsWith('blob:');
    }, null, { timeout: 60_000 });
    const bytes = await popup.evaluate(async () => {
      const buf = await (await fetch(document.querySelector('#dfxprl-pdf-frame').src)).arrayBuffer();
      return Array.from(new Uint8Array(buf));
    });
    await popup.close();
    const pdf = path.join(os.tmpdir(), `dfxprl-manual-${process.pid}.pdf`);
    fs.writeFileSync(pdf, Buffer.from(bytes));
    // A thin grey border, so the white sheet stands out from the white page of the manual.
    execFileSync('pdftoppm', ['-png', '-r', '110', '-f', '1', '-l', '1', '-singlefile', pdf, file.replace(/\.png$/, '')]);
    execFileSync('mogrify', ['-bordercolor', '#c3c4c7', '-border', '2', file]);
    fs.unlinkSync(pdf);
  },
});

const SHOTS = [
  {
    name: 'retreats-list',
    url: 'wp-admin/admin.php?page=dfxprl-retreats',
    locator: '#wpbody-content > .wrap',
  },
  { name: 'retreat-basics', url: editRetreat, clip: retreatForm(1, 8) },
  {
    name: 'retreat-translations',
    url: editRetreat,
    prepare: async (page) => {
      // The language that has text: the other one of the manual.
      await page.locator(`${row(9)} details`).evaluateAll((all) => {
        const written = all.find((d) => [...d.querySelectorAll('textarea, input')].some((f) => f.value.trim()));
        (written || all[0]).open = true;
      });
    },
    clip: retreatForm(9, 9),
  },
  { name: 'retreat-template', url: editRetreat, clip: retreatForm(10, 12) },
  { name: 'retreat-return-email', url: editRetreat, clip: retreatForm(13, 14) },
  { name: 'retreat-appearance', url: editRetreat, clip: retreatForm(15, 17) },
  {
    name: 'custom-fields',
    url: editRetreat,
    clip: (page) => clipBetween(page, '#post-body-content form > h2', '#dfxprl-custom-fields + p', { within: '#post-body-content' }),
  },
  {
    name: 'access-management',
    url: editRetreat,
    locator: '#postbox-container-1 .postbox',
    noPad: true,
  },
  {
    name: 'attendants-list',
    url: attendants,
    viewport: { width: 1700, height: 1600 },
    prepare: async (page) => page.addStyleTag({ content: UNSCROLL }),
    clip: listTop(6),
  },
  {
    name: 'attendants-filters',
    url: attendants,
    prepare: async (page) => {
      await page.locator('#wpbody-content details:has(.dashicons-filter) > summary').click();
      await page.waitForTimeout(300);
    },
    locator: '#wpbody-content details:has(.dashicons-filter)',
  },
  {
    name: 'attendants-withdrawn',
    url: () => `${attendants()}&status=withdrawn`,
    viewport: { width: 1700, height: 1200 },
    prepare: async (page) => page.addStyleTag({ content: UNSCROLL }),
    locator: '#wpbody-content > .wrap',
  },
  {
    name: 'attendant-edit',
    url: () => `wp-admin/admin.php?page=dfxprl-retreats&action=edit_attendant&retreat_id=${ids.lent}&attendant_id=${ids.thomas}`,
    viewport: { width: 1000, height: 2000 },
    locator: '#wpbody-content > .wrap',
  },
  { name: 'invitation-message', url: attendants, ...dialog('.dfxprl-show-invitation-message[data-attendant-id="{thomas}"]', '#dfxprl-invitation-modal') },
  { name: 'contact-log', url: attendants, ...dialog('.dfxprl-open-log[data-attendant-id="{thomas}"]', '#dfxprl-log-modal') },
  {
    name: 'import-csv',
    url: () => `wp-admin/admin.php?page=dfxprl-retreats&action=import_attendants&retreat_id=${ids.lent}`,
    locator: '#wpbody-content > .wrap',
  },
  {
    name: 'letter-form',
    guest: true,
    url: () => `messages/${ids.token}`,
    viewport: { width: 1100, height: 1400 },
    fullPage: true,
  },
  {
    name: 'letter-form-files',
    guest: true,
    url: () => `messages/${ids.token}`,
    viewport: { width: 1100, height: 1400 },
    prepare: async (page) => {
      await page.locator('input[name="message_mode"][value="file"]').check();
      await page.waitForTimeout(300);
    },
    locator: 'form:has(input[name="message_mode"])',
  },
  {
    name: 'messages-list',
    url: messages('thomas'),
    locator: '#wpbody-content > .wrap',
  },
  { name: 'print-history', url: messages('thomas'), ...dialog('.dfxprl-view-print-log[data-message-id="{letters.sarah}"]', '#dfxprl-print-log-modal') },
  { name: 'printed-pdf-letter', ...printedSheet('peter') },
  { name: 'printed-picture-letter', ...printedSheet('kids') },
  {
    name: 'printed-text-letter',
    url: messages('thomas'),
    popup: '.dfxprl-print-message[data-message-id="{letters.mum}"]',
    viewport: { width: 900, height: 500 },
  },
  { name: 'return-letter', url: messages('francis'), ...dialog('.dfxprl-return-letter[data-message-id="{letters.alice}"]', '#dfxprl-return-letter-modal') },
  {
    name: 'global-settings',
    url: 'wp-admin/admin.php?page=dfxprl-global-settings',
    locator: '#wpbody-content > .wrap',
  },
  {
    name: 'privacy-compliance',
    url: 'wp-admin/admin.php?page=dfxprl-privacy',
    locator: '#wpbody-content > .wrap',
  },
  {
    // What a message manager sees: no Edit, Withdraw, Import or Export.
    name: 'attendants-message-manager',
    user: 'jose',
    url: attendants,
    viewport: { width: 1700, height: 1600 },
    prepare: async (page) => page.addStyleTag({ content: UNSCROLL }),
    clip: listTop(3),
  },
  {
    name: 'attendants-read-only',
    user: 'lucia',
    url: attendants,
    viewport: { width: 1700, height: 1600 },
    prepare: async (page) => page.addStyleTag({ content: UNSCROLL }),
    clip: listTop(3),
  },
];

/** Fill in "{thomas}" or "{letters.sarah}" in a selector with the ids of this seed. */
const fill = (s) => s.replace(/\{([a-z.]+)\}/g, (_, key) => key.split('.').reduce((o, k) => o[k], ids));

const LANGS = Object.fromEntries(Object.entries({
  en: { locale: 'en_US', browser: 'en-US' },
  es: { locale: 'es_ES', browser: 'es-ES' },
}).filter(([lang]) => !process.env.LANG_ONLY || process.env.LANG_ONLY === lang));

// Admin notices of WordPress itself are not part of what the manual explains, nor is the
// credit line under every page of the plugin, nor the sticky save bar that would cover fields.
const HIDE_NOISE = `
  #wpbody-content > .notice, #wpbody-content > .update-nag, #wpbody-content > .error,
  #wpbody-content > .updated, #screen-meta-links, .dfxprl-plugin-footer { display: none !important; }
  .dfxprl-sticky-submit { position: static !important; box-shadow: none !important; }
`;

async function login(context, user) {
  const page = await context.newPage();
  await page.goto(BASE + 'wp-login.php');
  await page.fill('#user_login', user);
  await page.fill('#user_pass', 'password');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/);
  return page;
}

(async () => {
  let browser = await chromium.launch({ channel: 'chromium' });

  // The demo team logs in with wp-env's password, like admin.
  for (const user of ['jose', 'lucia']) {
    wp(`user update ${user} --user_pass=password --skip-email`);
  }

  for (const [lang, t] of Object.entries(LANGS)) {
    // The browser's own words (the file field's "Choose Files") follow its interface language,
    // and only the full Chromium (not the headless shell) carries the other languages.
    await browser.close();
    browser = await chromium.launch({ channel: 'chromium', args: [`--lang=${t.browser}`] });
    wp(`option update WPLANG ${lang === 'en' ? '""' : t.locale}`);
    seed(lang);
    for (const user of ['admin', 'jose', 'lucia']) {
      wp(`user meta update ${user} locale ${t.locale}`);
    }
    fs.mkdirSync(path.join(OUT, lang), { recursive: true });

    const sessions = {};
    const session = async (user) => {
      if (!sessions[user]) {
        // Tall enough that no element needs stitching (stitched shots show a seam).
        const context = await browser.newContext({ viewport: { width: 1280, height: 2000 }, deviceScaleFactor: 2, locale: t.browser });
        // Print pages call print() and close themselves: neither may happen here.
        await context.addInitScript(() => { window.print = () => {}; window.close = () => {}; });
        sessions[user] = await login(context, user);
      }
      return sessions[user];
    };

    for (const shot of SHOTS.filter((s) => s.name.includes(only))) {
      let target;
      if (shot.guest) {
        const context = await browser.newContext({ viewport: shot.viewport, deviceScaleFactor: 2, locale: t.browser });
        target = await context.newPage();
      } else {
        target = await session(shot.user || 'admin');
        await target.setViewportSize(shot.viewport || { width: 1280, height: 2000 });
      }

      const url = typeof shot.url === 'function' ? shot.url() : shot.url;
      await target.goto(BASE + url, { waitUntil: shot.guest ? 'load' : 'networkidle' });
      if (shot.guest) await target.waitForTimeout(1500);
      await target.addStyleTag({ content: HIDE_NOISE });

      const file = path.join(OUT, lang, `${shot.name}.png`);

      if (shot.sheet) {
        await shot.sheet(target, file);
        console.log(`${lang}/${shot.name}.png`);
        continue;
      }

      if (shot.popup) {
        const [popup] = await Promise.all([target.context().waitForEvent('page'), target.locator(fill(shot.popup)).click()]);
        await popup.setViewportSize(shot.viewport);
        await popup.waitForLoadState('networkidle');
        await popup.screenshot({ path: file, fullPage: true });
        await popup.close();
        console.log(`${lang}/${shot.name}.png`);
        continue;
      }

      if (shot.prepare) await shot.prepare(target, t);

      // No focus rings: a field WordPress auto-focuses would stand out for no reason.
      await target.evaluate(() => document.activeElement && document.activeElement.blur && document.activeElement.blur());
      await target.mouse.move(0, 0);

      if (shot.locator) {
        const el = target.locator(fill(shot.locator)).first();
        if (!shot.noPad) await el.evaluate((e) => { e.style.padding = '12px'; });
        await el.screenshot({ path: file });
      } else if (shot.clip) {
        await target.screenshot({ path: file, clip: await shot.clip(target, t), fullPage: true });
      } else {
        await target.screenshot({ path: file, fullPage: !!shot.fullPage });
      }

      if (shot.guest) await target.context().close();
      console.log(`${lang}/${shot.name}.png`);
    }

    for (const page of Object.values(sessions)) await page.context().close();
  }

  // Leave the site as the next seed expects it.
  for (const user of ['admin', 'jose', 'lucia']) wp(`user meta update ${user} locale en_US`);
  wp('option update WPLANG ""');

  await browser.close();

  // davefx.com shows the manual about 672 px wide: up to 1600 px is sharp on retina and no
  // heavier than it needs to be. Then shrink losslessly.
  const images = path.join(OUT, '*', '*.png');
  execSync(`mogrify -resize '1600x>' ${images}`);
  execSync(`optipng -quiet -o2 ${images}`);
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
