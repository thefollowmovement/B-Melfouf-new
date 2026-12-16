const { chromium, devices } = require('playwright');
const only = process.argv[2]; // optional: run a single mockup
const CSS = `
.pm-mark{display:inline-flex;align-items:center;gap:.45em;font-family:Fredoka,sans-serif;font-weight:700;letter-spacing:.04em;text-transform:uppercase;line-height:1}
.pm-mark i{width:1.35em;height:1.35em;border-radius:50%;background:conic-gradient(from 45deg,#7fe0c4,#ffffff,#7fe0c4,#ffffff,#7fe0c4);box-shadow:inset 0 0 0 .22em #0f4a46;display:inline-block}
.pm-mark.dark{color:#0f4a46}.pm-mark.dark i{box-shadow:inset 0 0 0 .22em #fff;background:conic-gradient(from 45deg,#0f4a46,#1f8a7a,#0f4a46,#1f8a7a,#0f4a46)}
.pm-tag{position:absolute;top:14px;left:14px;background:rgba(255,255,255,.92);color:#0f4a46;font:700 12px/1 Figtree,sans-serif;letter-spacing:.06em;text-transform:uppercase;padding:7px 10px;border-radius:999px;z-index:5}
.pm-banner{padding-top:30px!important;position:relative;width:100%;height:100%;border-radius:20px;overflow:hidden;background:radial-gradient(120% 140% at 85% 20%,#2aa68f 0%,#13605a 45%,#0b3a38 100%);color:#fff;display:flex;flex-direction:column;justify-content:center;padding:0 7%;box-sizing:border-box}
.pm-banner:after{content:"";position:absolute;right:-6%;top:-20%;width:55%;aspect-ratio:1;border-radius:50%;background:rgba(127,224,196,.18);box-shadow:0 0 0 40px rgba(127,224,196,.08),0 0 0 90px rgba(127,224,196,.05)}
.pm-banner .pm-mark{font-size:clamp(14px,2vw,26px);margin-bottom:.9em;position:relative;z-index:2}
.pm-banner h3{font:700 clamp(26px,4.6vw,66px)/1 Fredoka,sans-serif;margin:0 0 .25em;max-width:70%;position:relative;z-index:2;color:#fff}
.pm-banner p{font:500 clamp(13px,1.4vw,20px)/1.35 Figtree,sans-serif;margin:0 0 1.2em;max-width:60%;opacity:.9;position:relative;z-index:2;color:#fff}
.pm-banner b.pm-cta{align-self:flex-start;background:#7fe0c4;color:#0b3a38;font:700 clamp(12px,1.2vw,17px)/1 Fredoka,sans-serif;padding:.8em 1.4em;border-radius:999px;position:relative;z-index:2}
.pm-chip{position:absolute;bottom:14px;left:14px;z-index:4;background:#0f4a46;color:#fff;border-radius:999px;padding:6px 10px 6px 6px;font-size:11px;box-shadow:0 4px 14px rgba(0,0,0,.18)}
.pm-chip .pm-mark{color:#fff}
.pm-compact h3{font-size:44px!important;max-width:75%!important}.pm-compact p{font-size:17px!important;margin-bottom:16px!important}.pm-compact .pm-mark{font-size:17px!important;margin-bottom:12px!important}.pm-compact b.pm-cta{font-size:15px!important}
.pm-m h3{font-size:24px!important;max-width:85%!important}.pm-m p{font-size:12px!important;max-width:85%!important;margin-bottom:10px!important}.pm-m .pm-mark{font-size:12px!important;margin-bottom:8px!important}.pm-m b.pm-cta{font-size:12px!important}
.pm-ring{outline:4px solid #7fe0c4;outline-offset:4px;border-radius:22px}
`;
const banner = (title, sub, cta) => `<div class="pm-banner"><span class="pm-tag">Partenaire</span><span class="pm-mark"><i></i>Votre marque</span><h3>${title}</h3><p>${sub}</p><b class="pm-cta">${cta}</b></div>`;

async function prep(p) {
  await p.addStyleTag({ content: CSS });
  await p.evaluate(() => document.querySelectorAll('[data-reveal]').forEach(e => { e.style.opacity = 1; e.style.transform = 'none'; e.classList.add('is-visible', 'is-revealed'); }));
}
async function go(p, u) {
  await p.goto('https://bigm-burger.fr' + u, { waitUntil: 'load', timeout: 45000 });
  await p.evaluate(() => document.fonts.ready);
  await p.waitForTimeout(2500);
  const b = p.locator('#bigm-cookies button', { hasText: 'Tout refuser' });
  if (await b.count() && await b.first().isVisible()) { await b.first().click(); await p.waitForTimeout(600); }
  await prep(p);
}
async function hero(p, file, title, sub) {
  await go(p, '/');
  await p.evaluate(() => { const b = document.querySelector('.hs [aria-label*="ause" i], .hs [class*=pause]'); if (b) b.click(); });
  await p.waitForTimeout(1200);
  await p.evaluate((html) => {
    const vw = innerWidth / 2;
    const slides = [...document.querySelectorAll('.hs__slide')];
    const c = slides.sort((a, b) => Math.abs(a.getBoundingClientRect().left + a.offsetWidth / 2 - vw) - Math.abs(b.getBoundingClientRect().left + b.offsetWidth / 2 - vw))[0];
    c.innerHTML = html; c.firstElementChild.classList.add('pm-ring'); if (innerWidth < 600) c.firstElementChild.classList.add('pm-m');
    document.querySelector('.hs__track').style.transition = 'none';
  }, banner(title, sub, "Découvrir l'offre"));
  await p.waitForTimeout(500);
  await p.screenshot({ path: file });
}
const jobs = {
  async hero_d(b) { const p = await b.d.newPage(); await hero(p, 'mock/hero_d.png', 'Votre campagne<br>en 1re position', "Le premier écran de bigm-burger.fr, sur ordinateur et sur mobile, aux dates de votre choix."); },
  async hero_m(b) { const p = await b.m.newPage(); await hero(p, 'mock/hero_m.png', 'Votre campagne ici', 'Premier écran du site, sur mobile.'); },
  async popup(b) {
    for (const [k, ctx] of [['d', b.d], ['m', b.m]]) {
      const p = await ctx.newPage(); await go(p, '/');
      await p.evaluate(() => {
        const o = document.createElement('div');
        o.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(43,20,6,.62);backdrop-filter:blur(3px);display:flex;align-items:center;justify-content:center;padding:20px';
        o.innerHTML = `<div style="position:relative;width:min(440px,88vw);aspect-ratio:4/5;border-radius:24px;overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.45)">
          <div class="pm-banner" style="justify-content:flex-end;padding:0 9% 12%;border-radius:24px"><span class="pm-tag">Partenaire</span>
          <span class="pm-mark" style="font-size:20px"><i></i>Votre marque</span><h3 style="font-size:48px;max-width:100%">Votez pour la box de l'année&nbsp;!</h3><p style="font-size:17px;max-width:100%">Une affiche plein écran, une fois par jour et par visiteur.</p><b class="pm-cta" style="font-size:17px">Je participe</b></div>
          <span style="position:absolute;top:12px;right:12px;width:38px;height:38px;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;font:700 20px Figtree;color:#2b1406;z-index:6">✕</span></div>`;
        document.body.appendChild(o);
      });
      await p.waitForTimeout(400); await p.screenshot({ path: `mock/popup_${k}.png` });
    }
  },
  async carte(b) {
    const p = await b.d.newPage(); await go(p, '/carte/');
    await p.evaluate((html) => {
      const h1 = document.querySelector('h1'); const box = document.createElement('div');
      box.style.cssText = 'max-width:1240px;margin:0 auto 26px;height:290px;padding:0 var(--pad,32px);box-sizing:content-box';
      box.innerHTML = html; box.firstElementChild.classList.add('pm-ring','pm-compact');
      let anchor = h1; while (anchor.parentElement && anchor.parentElement.offsetWidth < innerWidth * 0.95) anchor = anchor.parentElement;
      anchor.parentElement.insertBefore(box, anchor);
    }, banner('Votre offre, là où on choisit son repas', 'Bannière en haut de « La carte » : un public qui a faim.', 'Commander avec votre marque'));
    await p.waitForTimeout(400); await p.screenshot({ path: 'mock/carte_d.png' });
  },
  async desserts(b) {
    const p = await b.d.newPage(); await go(p, '/carte/desserts/');
    await p.evaluate((html) => {
      const h1 = document.querySelector('h1'); const box = document.createElement('div');
      box.style.cssText = 'max-width:1240px;margin:0 auto 26px;height:270px;padding:0 var(--pad,32px);box-sizing:content-box';
      box.innerHTML = html; box.firstElementChild.classList.add('pm-ring','pm-compact');
      let anchor = h1; while (anchor.parentElement && anchor.parentElement.offsetWidth < innerWidth * 0.95) anchor = anchor.parentElement;
      anchor.parentElement.insertBefore(box, anchor);
    }, banner('Votre dessert star', 'Bannière de la catégorie Desserts : ciblage par thème.', 'Je goûte'));
    await p.waitForTimeout(300); await p.screenshot({ path: 'mock/desserts_banner_d.png' });
    // pastilles sur vignettes
    await p.evaluate(() => {
      document.querySelector('.pm-banner').parentElement.remove();
      const cards = [...document.querySelectorAll('a, article, li')].filter(e => /^(Tarte au Daim|Tarte choco-coco)$/.test((e.querySelector('h2,h3,h4,strong,span,p') || {}).textContent?.trim() || '') && e.offsetHeight > 150 && e.offsetHeight < 600);
      cards.slice(0, 2).forEach(c => { c.style.position = 'relative'; c.classList.add('pm-ring'); const s = document.createElement('span'); s.className = 'pm-chip'; s.innerHTML = '<span class="pm-mark"><i></i>Votre marque</span>'; c.appendChild(s); });
      const t = cards[0]; if (t) window.scrollTo(0, t.getBoundingClientRect().top + scrollY - 300);
    });
    await p.waitForTimeout(600); await p.screenshot({ path: 'mock/desserts_pastille_d.png' });
  },
  async produit(b) {
    for (const [k, ctx] of [['d', b.d], ['m', b.m]]) {
      const p = await ctx.newPage(); await go(p, '/produit/tarte-au-daim/');
      await p.evaluate((k) => {
        const h1 = document.querySelector('h1'); const d = document.createElement('div');
        d.className = 'pm-ring';
        d.style.cssText = 'display:inline-flex;align-items:center;gap:12px;margin:14px auto 4px;padding:10px 16px 10px 14px;background:#fff;border:1px solid rgba(43,20,6,.1);border-radius:999px;font:500 15px Figtree,sans-serif;color:#6b4a3a';
        d.innerHTML = 'En partenariat avec <span class="pm-mark dark" style="font-size:16px"><i></i>Votre marque</span>';
        const w = document.createElement('div'); w.style.cssText = 'text-align:center'; w.appendChild(d);
        h1.insertAdjacentElement('afterend', w);
        window.scrollTo(0, h1.getBoundingClientRect().top + scrollY - (k === 'd' ? 330 : 260));
      }, k);
      await p.waitForTimeout(500); await p.screenshot({ path: `mock/produit_${k}.png` });
    }
  },
  async commander(b) {
    for (const [k, ctx] of [['d', b.d], ['m', b.m]]) {
      const p = await ctx.newPage(); await go(p, '/restaurants/toulouse/');
      await p.locator(k === 'd' ? 'header a, header button' : 'a:visible, button:visible', { hasText: 'Commander' }).first().click();
      await p.waitForTimeout(1200);
      const it = p.locator('dialog.bigm-cmd .bigm-cmd__item', { hasText: 'Toulouse' });
      if (await it.count()) { await it.first().click(); await p.waitForTimeout(1200); }
      await p.evaluate(() => {
        const ul = document.querySelector('dialog.bigm-cmd .bigm-cmd__options');
        const first = ul.querySelector('li'); const li = first.cloneNode(true);
        const a = li.querySelector('a'); a.removeAttribute('href'); a.classList.add('pm-ring');
        a.style.cssText = 'position:relative;padding-top:18px;padding-bottom:18px;background:#f0fbf8;border-color:#13605a';
        li.querySelector('.bigm-cmd__logo').outerHTML = '<span class="pm-mark dark" style="font-size:30px"><i style="margin:0"></i></span>';
        li.querySelector('.bigm-cmd__opt').innerHTML = '<strong style="font-size:19px">Votre plateforme</strong><small>Livraison · frais offerts</small>';
        const tag = document.createElement('span'); tag.textContent = 'Partenaire';
        tag.style.cssText = 'position:absolute;top:-10px;right:14px;background:#13605a;color:#fff;font:700 11px/1 Figtree;letter-spacing:.06em;text-transform:uppercase;padding:6px 9px;border-radius:999px';
        a.appendChild(tag); ul.insertBefore(li, first);
      });
      await p.waitForTimeout(400); await p.screenshot({ path: `mock/commander_${k}.png` });
    }
  },
  async footer(b) {
    const p = await b.d.newPage(); await go(p, '/carte/');
    await p.evaluate(() => {
      const f = document.querySelector('footer.footer'); const bottom = f.querySelector('.footer__bottom');
      const d = document.createElement('div'); d.className = 'container';
      const logo = n => `<span style="flex:1;min-width:0;height:74px;border-radius:16px;background:rgba(246,228,214,.08);border:1px solid rgba(246,228,214,.14);display:flex;align-items:center;justify-content:center"><span class="pm-mark" style="color:#f6e4d6;font-size:15px"><i></i>${n}</span></span>`;
      d.innerHTML = `<div class="pm-ring" style="padding:22px 0 26px;border-top:1px solid rgba(246,228,214,.14)"><p style="font:600 18px Fredoka,sans-serif;color:#fff;margin:0 0 14px">Nos partenaires</p><div style="display:flex;gap:16px">${logo('Votre marque')}${logo('Partenaire 2')}${logo('Partenaire 3')}${logo('Partenaire 4')}</div></div>`;
      f.insertBefore(d, bottom); f.scrollIntoView({ block: 'end' });
    });
    await p.waitForTimeout(500);
    await p.locator('footer.footer').screenshot({ path: 'mock/footer_d.png' });
  },
  async header(b) {
    const p = await b.d.newPage(); await go(p, '/');
    await p.evaluate(() => {
      const btn = [...document.querySelectorAll('header a, header button')].find(e => /Commander/.test(e.textContent));
      const s = document.createElement('div'); s.className = 'pm-ring';
      s.style.cssText = 'position:absolute;right:0;top:calc(100% + 8px);white-space:nowrap;background:#fff;border-radius:999px;padding:7px 12px;font:500 13px Figtree,sans-serif;color:#6b4a3a;box-shadow:0 6px 18px rgba(43,20,6,.12);display:flex;gap:8px;align-items:center';
      s.innerHTML = 'Livraison avec <span class="pm-mark dark" style="font-size:13px"><i></i>Votre marque</span>';
      btn.style.position = 'relative'; btn.style.overflow = 'visible'; btn.appendChild(s);
    });
    await p.waitForTimeout(300); await p.screenshot({ path: 'mock/header_d.png', clip: { x: 0, y: 0, width: 1440, height: 200 } });
  },
  async promos(b) {
    const p = await b.d.newPage(); await go(p, '/promos/');
    await p.evaluate(() => {
      const el = [...document.querySelectorAll('p,div')].filter(e => /Pas de promo/.test(e.textContent) && e.children.length < 3).pop();
      const card = document.createElement('div'); card.className = 'pm-ring';
      card.style.cssText = 'position:relative;display:flex;gap:28px;align-items:center;background:#fff;border-radius:20px;padding:22px;text-align:left;box-shadow:0 10px 30px rgba(43,20,6,.08)';
      card.innerHTML = `<div style="position:relative;width:240px;height:150px;flex:none"><div class="pm-banner" style="padding:0 18px"><span class="pm-tag" style="top:10px;left:10px">Partenaire</span><span class="pm-mark" style="font-size:16px;margin-top:22px"><i></i>Votre marque</span></div></div>
        <div style="flex:1"><p style="margin:0 0 6px;font:700 12px Figtree;letter-spacing:.08em;text-transform:uppercase;color:#c8400a">Cette semaine · Toulouse</p>
        <p style="margin:0 0 8px;font:600 28px/1.1 Fredoka,sans-serif;color:#2b1406">Menu + boisson Votre marque offerte</p>
        <p style="margin:0;font:400 15px Figtree;color:#6b4a3a">Sur la page Promos, la fiche du restaurant, le bouton flottant et les alertes aux abonnés.</p></div>
        <span style="background:#c8400a;color:#fff;font:600 15px Fredoka;padding:12px 20px;border-radius:999px">J'en profite</span>`;
      el.replaceWith(card);
    });
    await p.waitForTimeout(300); await p.screenshot({ path: 'mock/promos_d.png' });
  },
};
(async () => {
  const br = await chromium.launch();
  const b = { d: await br.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 }), m: await br.newContext({ ...devices['iPhone 13'] }) };
  for (const [k, f] of Object.entries(jobs)) {
    if (only && only !== k) continue;
    const t = Date.now();
    try { await Promise.race([f(b), new Promise((_, r) => setTimeout(() => r(new Error('timeout')), 70000))]); console.log('ok', k, (Date.now() - t) / 1000); }
    catch (e) { console.log('ERR', k, e.message.slice(0, 160)); }
  }
  await br.close();
})();
