#!/usr/bin/env node
/**
 * Makes the files that seed.php attaches to the demo letters, in English and Spanish: a typed
 * letter as a PDF and a child's drawing as a PNG. They are what the printed letters in the
 * manual show, so they must be in the manual's language. The results are committed in
 * files/<lang>/; run this again only to change them:
 *
 *   node docs/manual/env/make-files.js
 */

const path = require('path');
const fs = require('fs');
const { chromium } = require(path.join(__dirname, '../../../node_modules/playwright'));

const TEXT = {
  en: {
    letter: [
      'Dear Tom,',
      'When you told me you were going on this retreat, I was so glad. You have been a good friend to me for fifteen years, through the good times and the hard ones.',
      'I remember the night you drove two hours to help me when my car broke down, and you never once mentioned it again. That is who you are.',
      'This weekend, let yourself be looked after for a change. Listen, rest and enjoy it.',
      'I am praying for you.',
      'Your friend,',
      'Peter',
    ],
    drawing: 'We love you, Dad!',
  },
  es: {
    letter: [
      'Querido Javier:',
      'Cuando me contaste que ibas a hacer este retiro me alegré muchísimo. Llevas quince años siendo un buen amigo, en los buenos momentos y en los difíciles.',
      'Me acuerdo de la noche en que condujiste dos horas para ayudarme cuando se me estropeó el coche, y nunca más volviste a mencionarlo. Así eres tú.',
      'Este fin de semana déjate cuidar por una vez. Escucha, descansa y disfrútalo.',
      'Rezo por ti.',
      'Tu amigo,',
      'Pablo',
    ],
    drawing: '¡Te queremos, papá!',
  },
};

// A child's drawing: a house, the sun, a tree and the family, in thick crayon colours.
const drawing = (caption) => `<!DOCTYPE html><html><body style="margin:0">
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="850" viewBox="0 0 1200 850" style="display:block">
  <rect width="1200" height="850" fill="#fffdf5"/>
  <g fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="10">
    <circle cx="1040" cy="150" r="70" fill="#ffd23f" stroke="#f4a100"/>
    <path d="M1040 50 V20 M1040 250 V280 M940 150 H910 M1140 150 H1170 M970 80 L950 60 M1110 80 L1130 60 M970 220 L950 240 M1110 220 L1130 240" stroke="#f4a100"/>
    <path d="M0 700 Q300 660 600 700 T1200 690 V850 H0 Z" fill="#9bd06a" stroke="#5c9d2e"/>
    <rect x="140" y="380" width="300" height="300" fill="#ff8c69" stroke="#c4472b"/>
    <path d="M110 390 L290 230 L470 390 Z" fill="#c4472b" stroke="#8a2c18"/>
    <rect x="250" y="540" width="80" height="140" fill="#8b5a2b" stroke="#5e3a17"/>
    <rect x="175" y="430" width="70" height="70" fill="#bfe6ff" stroke="#3b7fb8"/>
    <rect x="335" y="430" width="70" height="70" fill="#bfe6ff" stroke="#3b7fb8"/>
    <path d="M1050 690 V500" stroke="#7a4b1e" stroke-width="26"/>
    <circle cx="1050" cy="450" r="90" fill="#5fb35f" stroke="#2f7a2f"/>
    <g stroke="#333">
      <circle cx="600" cy="420" r="38" fill="#ffe0c2"/>
      <path d="M600 458 V590 M600 490 L540 540 M600 490 L660 540 M600 590 L560 680 M600 590 L640 680"/>
      <circle cx="760" cy="440" r="34" fill="#ffe0c2"/>
      <path d="M760 474 L720 610 H800 Z" fill="#ff7eb6"/>
      <path d="M740 520 L690 560 M780 520 L830 560 M740 610 L735 680 M780 610 L785 680"/>
      <circle cx="880" cy="530" r="26" fill="#ffe0c2"/>
      <path d="M880 556 V630 M880 580 L845 605 M880 580 L915 605 M880 630 L860 680 M880 630 L900 680"/>
    </g>
  </g>
  <text x="600" y="135" text-anchor="middle" font-family="Comic Sans MS, Comic Neue, cursive" font-size="72" fill="#e63946">${caption}</text>
  <path d="M570 330 c-20 -30 -60 -10 -40 20 l40 35 l40 -35 c20 -30 -20 -50 -40 -20z" fill="#e63946"/>
</svg></body></html>`;

const letter = (paragraphs) => `<!DOCTYPE html><html><head><meta charset="utf-8"><style>
  @page { size: A4; margin: 30mm 28mm; }
  body { font-family: Georgia, 'DejaVu Serif', serif; font-size: 13pt; line-height: 1.6; color: #222; }
  p { margin: 0 0 1em; }
</style></head><body>${paragraphs.map((p) => `<p>${p}</p>`).join('')}</body></html>`;

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1200, height: 850 } });
  for (const [lang, t] of Object.entries(TEXT)) {
    const dir = path.join(__dirname, 'files', lang);
    fs.mkdirSync(dir, { recursive: true });
    await page.setContent(letter(t.letter));
    await page.pdf({ path: path.join(dir, 'letter.pdf'), preferCSSPageSize: true });
    await page.setContent(drawing(t.drawing));
    await page.screenshot({ path: path.join(dir, 'drawing.png') });
    console.log(`files/${lang}/letter.pdf, files/${lang}/drawing.png`);
  }
  await browser.close();
})();
