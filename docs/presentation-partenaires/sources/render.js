// Régénère le PDF : node render.js (Playwright requis)
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1920, height: 1080 } });
  await p.goto('file://' + __dirname + '/deck.html', { waitUntil: 'load' }); await p.evaluate(() => document.fonts.ready);
  await p.pdf({ path: __dirname + '/../Big-M-Offre-partenaires-2027.pdf', width: '1920px', height: '1080px', printBackground: true, preferCSSPageSize: true });
  await b.close();
})();
