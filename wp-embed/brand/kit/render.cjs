// Πακέτο γραφικών social «Ελλάδα στο Πιάτο».
// Τρέξιμο: python3 logos.py && node render.cjs   → out/
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const K = __dirname, OUT = path.join(K, 'out');
const FONTS = path.resolve(K, '../../wordpress-plugin/ellada-map/public/fonts');
const L = n => 'file://' + path.join(OUT, 'logo', n + '.svg');
const PHOTO = 'file://' + path.join(K, 'sample', 'ntakos.jpg');
const C = { pet: '#174C4B', dark: '#123C3B', deep: '#0E3534', cream: '#F6F2E9', terra: '#D97745', gold: '#D29A48', sage: '#D7DFD8', ink: '#343B39', olive: '#A8AD78', card: '#FFF9E9' };

const BASE = `@font-face{font-family:F;src:url(file://${FONTS}/FiraSansExtraCondensed_800ExtraBold.ttf)}
@font-face{font-family:C;src:url(file://${FONTS}/Commissioner_600SemiBold.ttf)}
*{box-sizing:border-box}html,body{margin:0}body{position:relative;overflow:hidden;font-family:C,sans-serif}
.pet{background:${C.pet};background-image:radial-gradient(#1F5856 2px,transparent 2.4px);background-size:30px 30px}
.cream{background:${C.cream};background-image:radial-gradient(#E9E2D2 2px,transparent 2.4px);background-size:30px 30px}
.bar{position:absolute;left:0;right:0;height:16px;background:linear-gradient(90deg,${C.gold},${C.terra})}
.f{font-family:F,sans-serif;letter-spacing:.005em;line-height:.95;text-transform:uppercase}
.eyebrow{font:600 30px C,sans-serif;letter-spacing:.16em;text-transform:uppercase;color:${C.gold}}
.photo{position:absolute;background:url(${PHOTO}) center/cover}
.abs{position:absolute}.pill{background:rgba(18,60,59,.88);border-radius:999px;box-shadow:0 8px 24px rgba(0,0,0,.25)}.center{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}`;

// ---- εικονίδια (γραμμή, 48×48) για τα highlights ----
const I = {
  syntages: '<path d="M8 20h32v6a14 14 0 0 1-14 14h-4A14 14 0 0 1 8 26z"/><path d="M4 20h40M18 12c0-3 3-3 3-6M26 12c0-3 3-3 3-6"/>',
  topoi: '<path d="M24 44s14-13 14-24a14 14 0 0 0-28 0c0 11 14 24 14 24z"/><circle cx="24" cy="20" r="5"/>',
  glyka: '<path d="M10 22h28l-3 20H13z"/><path d="M10 22c0-7 6-12 14-12s14 5 14 12M24 10V5"/><path d="M17 30v6M24 30v6M31 30v6"/>',
  nistisima: '<path d="M40 8C20 8 8 18 8 32c0 4 2 8 2 8s4 2 8 2c14 0 22-14 22-34z"/><path d="M8 42L28 22"/>',
  giortes: '<path d="M24 5l5.6 12.4L43 19l-10 9 2.8 13.5L24 34.8 12.2 41.5 15 28 5 19l13.4-1.6z"/>',
  vinteo: '<rect x="5" y="10" width="38" height="28" rx="7"/><path d="M20 18v12l10-6z"/>',
  mystika: '<path d="M17 34c0-4-6-8-6-15a13 13 0 0 1 26 0c0 7-6 11-6 15z"/><path d="M18 40h12M20 45h8"/>',
};
const ico = (k, size, col) => `<svg width="${size}" height="${size}" viewBox="0 0 48 48" fill="none" stroke="${col}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">${I[k]}</svg>`;

// ---- πρότυπα ----
// x: true = «διάφανο πρότυπο»: χωρίς φωτογραφία/κείμενο-παράδειγμα (για Canva/CapCut)
const T = [];
const add = (dir, name, w, h, body, opts = {}) => T.push({ dir, name, w, h, body, ...opts });

// Προφίλ (ίδιο σε όλα· κάθε δίκτυο το κόβει σε κύκλο)
const profil = s => `<div class="abs" style="inset:0;background:${C.dark}"></div><img class="abs" style="inset:0;width:${s}px;height:${s}px" src="${L('sima-xroma')}">`;
for (const d of ['youtube', 'tiktok', 'instagram', 'facebook']) add(d, `${d}-profil-1080x1080`, 1080, 1080, profil(1080));
add('youtube', 'youtube-profil-800x800', 800, 800, profil(800));

// ===== YouTube =====
const ytBanner = guide => `<div class="abs pet" style="inset:0"></div>
 <div class="abs center" style="left:507px;top:508px;width:1546px;height:423px;gap:30px">
  <img src="${L('logotypo-orizontio-gia-skoura')}" style="height:220px">
  <div style="font:600 40px C;color:${C.cream}">Συνταγές από κάθε γωνιά της Ελλάδας · <span style="color:${C.gold}">νέο βίντεο κάθε εβδομάδα</span></div>
 </div><div class="bar" style="bottom:0;height:22px"></div>
 ${guide ? `<div class="abs" style="left:507px;top:508px;width:1546px;height:423px;outline:4px dashed #fff"></div>
 <div class="abs" style="left:0;right:0;top:470px;text-align:center;font:600 28px C;color:#fff">ΑΣΦΑΛΗΣ ΖΩΝΗ 1546×423 — φαίνεται σε όλες τις συσκευές</div>
 <div class="abs" style="left:0;top:0;width:2560px;height:1440px;outline:6px dashed #D97745;outline-offset:-6px"></div>
 <div class="abs" style="left:40px;top:30px;font:600 28px C;color:${C.terra}">Ολόκληρη εικόνα 2560×1440 — φαίνεται μόνο στην τηλεόραση</div>` : ''}`;
add('youtube', 'youtube-banner-2560x1440', 2560, 1440, ytBanner(false));
add('youtube', 'youtube-banner-ODIGOS-zonis', 2560, 1440, ytBanner(true), { jpg: true });
add('youtube', 'youtube-watermark-150x150', 150, 150, `<img src="${L('sima-xroma')}" style="width:150px;height:150px">`, { transparent: true });

const ytThumb = ex => `${ex ? '<div class="photo" style="left:380px;top:0;right:0;bottom:0"></div>' : ''}
 <div class="abs" style="inset:0;background:linear-gradient(90deg,${C.pet} 0,${C.pet} 360px,rgba(23,76,75,.88) 470px,rgba(23,76,75,0) 760px)"></div>
 <img class="abs" src="${L('logotypo-orizontio-gia-skoura')}" style="left:44px;top:40px;height:64px">
 <div class="abs" style="left:44px;top:200px;width:560px">
  <div class="eyebrow" style="font-size:24px;margin-bottom:16px">${ex ? 'ΣΥΝΤΑΓΗ ΑΠΟ ΤΗΝ ΚΡΗΤΗ' : 'ΣΥΝΤΑΓΗ ΑΠΟ ΤΗΝ …'}</div>
  <div class="f" style="font-size:150px;color:${C.cream}">${ex ? 'ΝΤΑΚΟΣ' : 'ΤΙΤΛΟΣ'}</div>
  <div class="f" style="font-size:72px;color:${C.terra};margin-top:12px">${ex ? 'ΣΕ 10 ΛΕΠΤΑ' : 'ΥΠΟΤΙΤΛΟΣ'}</div>
 </div><div class="bar" style="bottom:0;height:12px"></div>`;
add('youtube', 'youtube-thumbnail-PROTYPO-1280x720', 1280, 720, ytThumb(false), { transparent: true });
add('youtube', 'youtube-thumbnail-paradeigma-1280x720', 1280, 720, ytThumb(true), { jpg: true });
add('youtube', 'youtube-outro-1920x1080', 1920, 1080, `<div class="abs pet" style="inset:0"></div>
 <div class="abs center" style="left:0;right:0;top:110px;gap:26px"><img src="${L('logotypo-orizontio-gia-skoura')}" style="height:150px">
 <div style="font:600 38px C;color:${C.cream}">Ολόκληρη η συνταγή στο <span style="color:${C.gold}">elladastopiato.gr</span></div></div>
 <div class="bar" style="bottom:0"></div>`, { jpg: true });

// ===== TikTok / Reels =====
const vCover = ex => `${ex ? '<div class="photo" style="inset:0"></div>' : ''}
 <div class="abs" style="inset:0;background:linear-gradient(180deg,rgba(18,60,59,.55) 0,rgba(18,60,59,0) 300px,rgba(18,60,59,0) 820px,rgba(18,60,59,.92) 1180px,${C.dark} 1500px)"></div>
 <div class="abs pill" style="left:50%;transform:translateX(-50%);top:316px;padding:16px 34px 16px 18px"><img src="${L('logotypo-orizontio-gia-skoura')}" style="height:84px;display:block"></div>
 <div class="abs" style="left:70px;right:150px;top:1120px">
  <div class="eyebrow" style="margin-bottom:20px">${ex ? 'ΣΥΝΤΑΓΗ ΑΠΟ ΤΗΝ ΚΡΗΤΗ' : 'ΣΥΝΤΑΓΗ ΑΠΟ ΤΗΝ …'}</div>
  <div class="f" style="font-size:190px;color:${C.cream}">${ex ? 'ΝΤΑΚΟΣ' : 'ΤΙΤΛΟΣ'}</div>
  <div class="f" style="font-size:86px;color:${C.terra};margin-top:14px">${ex ? 'ΣΕ 10 ΛΕΠΤΑ' : 'ΥΠΟΤΙΤΛΟΣ'}</div>
 </div>`;
add('tiktok', 'tiktok-reels-exofyllo-PROTYPO-1080x1920', 1080, 1920, vCover(false), { transparent: true });
add('tiktok', 'tiktok-reels-exofyllo-paradeigma-1080x1920', 1080, 1920, vCover(true), { jpg: true });
add('tiktok', 'tiktok-reels-ypografi-video-1080x1920', 1080, 1920,
  `<div class="abs pill" style="left:60px;top:150px;padding:12px 26px 12px 12px;opacity:.92"><img src="${L('logotypo-orizontio-gia-skoura')}" style="height:58px;display:block"></div>`, { transparent: true });
add('tiktok', 'tiktok-reels-teliki-karta-1080x1920', 1080, 1920, `<div class="abs pet" style="inset:0"></div>
 <div class="abs center" style="inset:0 0 200px;gap:46px"><img src="${L('logotypo-katheto-gia-skoura')}" style="height:620px">
 <div style="font:600 46px/1.35 C;color:${C.cream};max-width:820px">Ολόκληρη η συνταγή<br>στο <span style="color:${C.gold}">elladastopiato.gr</span></div>
 <div style="font:600 34px C;color:#A9BDB8">↓ link στο bio</div></div><div class="bar" style="bottom:0"></div>`, { jpg: true });

// ===== Instagram =====
const igPost = ex => `${ex ? '<div class="photo" style="left:0;right:0;top:0;height:960px"></div>' : ''}
 <div class="abs" style="inset:0;background:linear-gradient(180deg,rgba(23,76,75,0) 0,rgba(23,76,75,0) 600px,${C.pet} 940px)"></div>
 <div class="abs pill" style="left:50px;top:50px;padding:14px 30px 14px 14px"><img src="${L('logotypo-orizontio-gia-skoura')}" style="height:70px;display:block"></div>
 <div class="abs" style="left:70px;right:70px;top:930px">
  <div class="eyebrow" style="font-size:28px;margin-bottom:16px">${ex ? 'ΣΥΝΤΑΓΗ ΑΠΟ ΤΗΝ ΚΡΗΤΗ' : 'ΣΥΝΤΑΓΗ ΑΠΟ ΤΗΝ …'}</div>
  <div class="f" style="font-size:150px;color:${C.cream}">${ex ? 'ΝΤΑΚΟΣ' : 'ΤΙΤΛΟΣ'}</div>
  <div style="font:600 32px C;color:#A9BDB8;margin-top:22px">${ex ? '10 λεπτά · 4 μερίδες · Εύκολη' : 'χρόνος · μερίδες · δυσκολία'}</div>
 </div><div class="bar" style="bottom:0"></div>`;
add('instagram', 'instagram-post-PROTYPO-1080x1350', 1080, 1350, igPost(false), { transparent: true });
add('instagram', 'instagram-post-paradeigma-1080x1350', 1080, 1350, igPost(true), { jpg: true });

const slide = (n, txt, ex) => `<div class="abs cream" style="inset:0"></div>
 <img class="abs" src="${L('logotypo-orizontio-gia-anoixta')}" style="left:70px;top:64px;height:60px">
 <div class="abs" style="right:70px;top:78px;font:600 28px C;color:#58615E">${ex ? n + ' / 6' : 'N / M'}</div>
 <div class="abs" style="left:70px;right:70px;top:250px;bottom:150px;background:${C.card};border:2px solid #EBD9AE;border-radius:44px;padding:80px 70px">
  <div style="width:150px;height:150px;border-radius:50%;background:#fff;border:3px solid ${C.sage};display:grid;place-items:center;font:800 84px F;color:${C.pet}">${ex ? n : 'N'}</div>
  <div class="eyebrow" style="color:#A8461A;margin:56px 0 22px">ΒΗΜΑ ${ex ? n : 'N'}</div>
  <div style="font:600 58px/1.32 C;color:${C.ink}">${txt}</div>
 </div><div class="bar" style="bottom:0"></div>`;
add('instagram', 'instagram-carousel-vima-paradeigma-1080x1350', 1080, 1350, slide(3, 'Περιχύστε τα με το μισό ελαιόλαδο, ώστε να το ρουφήξουν.', true), { jpg: true });
add('instagram', 'instagram-carousel-vima-PROTYPO-1080x1350', 1080, 1350, slide(0, '', false), { jpg: true });
add('instagram', 'instagram-carousel-mystiko-paradeigma-1080x1350', 1080, 1350, `<div class="abs" style="inset:0;background:${C.olive}"></div>
 <img class="abs" src="${L('logotypo-orizontio-gia-anoixta')}" style="left:70px;top:64px;height:60px">
 <div class="abs" style="left:70px;right:70px;top:250px;bottom:150px;background:#E7E8D5;border-radius:44px;padding:80px 70px">
  <div style="width:130px;height:130px;border-radius:30px;background:${C.gold};display:grid;place-items:center">${ico('mystika', 80, C.dark)}</div>
  <div class="eyebrow" style="color:#A8461A;margin:56px 0 22px">ΜΥΣΤΙΚΟ ΕΠΙΤΥΧΙΑΣ</div>
  <div style="font:600 60px/1.3 C;color:${C.ink}">Μη μουσκέψετε πολύ το παξιμάδι: τη δουλειά την κάνουν το λάδι και τα ζουμιά της ντομάτας.</div>
 </div><div class="bar" style="bottom:0"></div>`, { jpg: true });
add('instagram', 'instagram-carousel-teleftaia-1080x1350', 1080, 1350, `<div class="abs pet" style="inset:0"></div>
 <div class="abs center" style="inset:0 60px 80px;gap:50px"><img src="${L('logotypo-katheto-gia-skoura')}" style="height:470px">
 <div class="f" style="font-size:96px;color:${C.cream}">ΑΠΟΘΗΚΕΥΣΤΕ ΤΗ<br><span style="color:${C.terra}">ΣΥΝΤΑΓΗ</span></div>
 <div style="font:600 38px/1.4 C;color:#A9BDB8">Ολόκληρη στο <span style="color:${C.gold}">elladastopiato.gr</span> · link στο bio</div></div>
 <div class="bar" style="bottom:0"></div>`, { jpg: true });

const story = ex => `${ex ? '<div class="photo" style="left:0;right:0;top:0;height:1200px"></div>' : ''}
 <div class="abs" style="inset:0;background:linear-gradient(180deg,rgba(18,60,59,.5) 0,rgba(23,76,75,0) 280px,rgba(23,76,75,0) 820px,${C.pet} 1180px)"></div>
 <div class="abs pill" style="left:50%;transform:translateX(-50%);top:236px;padding:16px 32px 16px 16px"><img src="${L('logotypo-orizontio-gia-skoura')}" style="height:80px;display:block"></div>
 <div class="abs" style="left:80px;right:80px;top:1160px;text-align:center">
  <div class="eyebrow" style="margin-bottom:18px">${ex ? 'ΝΕΑ ΣΥΝΤΑΓΗ · ΚΡΗΤΗ' : 'ΝΕΑ ΣΥΝΤΑΓΗ · …'}</div>
  <div class="f" style="font-size:170px;color:${C.cream}">${ex ? 'ΝΤΑΚΟΣ' : 'ΤΙΤΛΟΣ'}</div>
 </div>
 <div class="abs" style="left:50%;transform:translateX(-50%);top:1470px;width:520px;height:120px;border:4px dashed rgba(246,242,233,.45);border-radius:30px;display:grid;place-items:center;font:600 30px C;color:rgba(246,242,233,.7)">${ex ? '' : 'εδώ το αυτοκόλλητο «Link»'}</div>
 ${ex ? `<div class="abs" style="left:50%;transform:translateX(-50%);top:1470px;width:520px;height:120px;border-radius:30px;background:${C.gold};display:grid;place-items:center;font:600 40px C;color:${C.dark}">Δείτε τη συνταγή →</div>` : ''}`;
add('instagram', 'instagram-story-PROTYPO-1080x1920', 1080, 1920, story(false), { transparent: true });
add('instagram', 'instagram-story-paradeigma-1080x1920', 1080, 1920, story(true), { jpg: true });

const HL = { syntages: 'Συνταγές', topoi: 'Τόποι', glyka: 'Γλυκά', nistisima: 'Νηστίσιμα', giortes: 'Γιορτές', vinteo: 'Βίντεο', mystika: 'Μυστικά' };
for (const [k, label] of Object.entries(HL)) {
  add('instagram/highlights', `highlight-${k}`, 1080, 1920, `<div class="abs pet" style="inset:0"></div>
   <div class="abs" style="left:290px;top:710px;width:500px;height:500px;border-radius:50%;background:${C.dark};box-shadow:inset 0 0 0 10px rgba(210,154,72,.35);display:grid;place-items:center">${ico(k, 270, C.cream)}</div>`, { jpg: true, label });
}

// ===== Facebook =====
add('facebook', 'facebook-exofyllo-1640x624', 1640, 624, `<div class="abs pet" style="inset:0"></div>
 <div class="abs center" style="left:0;right:0;top:0;bottom:16px;gap:34px"><img src="${L('logotypo-orizontio-gia-skoura')}" style="height:170px">
 <div style="font:600 30px/1.35 C;color:${C.cream};max-width:900px">Ανακαλύπτουμε την Ελλάδα μέσα από τις <span style="color:${C.gold}">γεύσεις</span>, τις <span style="color:${C.gold}">παραδόσεις</span> και τους <span style="color:${C.gold}">ανθρώπους</span> της</div>
 <div style="font:600 22px C;color:#A9BDB8;letter-spacing:.06em">elladastopiato.gr</div></div><div class="bar" style="bottom:0"></div>`, { jpg: true });
add('facebook', 'facebook-ekdilosi-1920x1005', 1920, 1005, `<div class="photo" style="left:900px;top:0;right:0;bottom:0"></div>
 <div class="abs" style="inset:0;background:linear-gradient(90deg,${C.pet} 0,${C.pet} 860px,rgba(23,76,75,0) 1200px)"></div>
 <img class="abs" src="${L('logotypo-orizontio-gia-skoura')}" style="left:90px;top:80px;height:100px">
 <div class="abs" style="left:90px;top:330px;width:820px"><div class="eyebrow">ΣΑΒΒΑΤΟ 14 ΔΕΚΕΜΒΡΙΟΥ · ΖΩΝΤΑΝΑ</div>
 <div class="f" style="font-size:130px;color:${C.cream};margin-top:24px">ΜΑΓΕΙΡΕΥΟΥΜΕ<br><span style="color:${C.terra}">ΚΡΗΤΙΚΑ</span></div></div>
 <div class="bar" style="bottom:0"></div>`, { jpg: true });
add('facebook', 'facebook-post-paradeigma-1200x630', 1200, 630, `<div class="photo" style="left:560px;top:0;right:0;bottom:0"></div>
 <div class="abs" style="inset:0;background:linear-gradient(90deg,${C.pet} 0,${C.pet} 520px,rgba(23,76,75,0) 760px)"></div>
 <img class="abs" src="${L('logotypo-orizontio-gia-skoura')}" style="left:56px;top:50px;height:62px">
 <div class="abs" style="left:56px;top:215px;width:520px"><div class="eyebrow" style="font-size:22px">ΣΥΝΤΑΓΗ ΑΠΟ ΤΗΝ ΚΡΗΤΗ</div>
 <div class="f" style="font-size:118px;color:${C.cream};margin-top:16px">ΝΤΑΚΟΣ</div>
 <div style="font:600 24px C;color:#A9BDB8;margin-top:18px">elladastopiato.gr</div></div><div class="bar" style="bottom:0;height:12px"></div>`, { jpg: true });

// ===== Οδηγός ταυτότητας =====
const sw = (hex, name, use, dark) => `<div style="flex:1;border-radius:22px;overflow:hidden;border:1px solid #E0D9C8;background:#fff"><div style="height:150px;background:${hex}"></div>
 <div style="padding:16px 18px"><div style="font:800 30px F;color:${C.ink}">${hex}</div><div style="font:600 19px C;color:${C.ink}">${name}</div><div style="font:600 16px/1.35 C;color:#58615E;margin-top:4px">${use}</div></div></div>`;
add('odigos', 'odigos-taytotitas', 1600, 2000, `<div class="abs" style="inset:0;background:${C.cream}"></div>
 <div class="abs" style="left:80px;right:80px;top:70px">
 <div style="display:flex;justify-content:space-between;align-items:center"><img src="${L('logotypo-orizontio-gia-anoixta')}" style="height:110px"><div class="eyebrow" style="color:#A8461A;font-size:24px">ΟΔΗΓΟΣ ΤΑΥΤΟΤΗΤΑΣ</div></div>
 <div style="height:10px;margin:44px 0;background:linear-gradient(90deg,${C.gold},${C.terra});border-radius:6px"></div>
 <div class="eyebrow" style="color:#A8461A;font-size:22px">ΛΟΓΟΤΥΠΟ</div>
 <div style="display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:22px;margin:20px 0 46px">
  <div style="background:${C.pet};border-radius:26px;height:260px;display:grid;place-items:center"><img src="${L('logotypo-orizontio-gia-skoura')}" style="height:120px"></div>
  <div style="background:#fff;border-radius:26px;height:260px;display:grid;place-items:center;border:1px solid #E0D9C8"><img src="${L('logotypo-katheto-gia-anoixta')}" style="height:210px"></div>
  <div style="background:${C.terra};border-radius:26px;height:260px;display:grid;place-items:center"><img src="${L('logotypo-katheto-leuko')}" style="height:210px"></div>
 </div>
 <div style="font:600 21px/1.5 C;color:${C.ink};margin:-20px 0 46px">Σε σκούρο φόντο: «gia-skoura» · σε ανοιχτό: «gia-anoixta» · πάνω σε φωτογραφία ή χρώμα: «leuko». Αφήστε γύρω του κενό όσο το μισό σήμα. Μην το τεντώνετε, μην αλλάζετε χρώματα, μην του βάζετε σκιά (εκτός από ελαφριά πάνω σε φωτογραφία). Ελάχιστο μέγεθος: σήμα 24 px, οριζόντιο 120 px πλάτος.</div>
 <div class="eyebrow" style="color:#A8461A;font-size:22px">ΧΡΩΜΑΤΑ</div>
 <div style="display:flex;gap:18px;margin:20px 0 18px">${sw(C.pet, 'Πετρόλ', 'Κύριο χρώμα, φόντα, τίτλοι σε ανοιχτό')}${sw(C.terra, 'Κεραμιδί', '«ΣΤΟ ΠΙΑΤΟ», Κρήτη, κουμπιά')}${sw(C.gold, 'Χρυσό', 'Ετικέτες, τονισμοί σε πετρόλ')}${sw(C.cream, 'Κρεμ', 'Φόντο, κείμενο σε πετρόλ')}</div>
 <div style="display:flex;gap:18px;margin:0 0 46px">${sw(C.dark, 'Σκούρο πετρόλ', 'Σήμα, σκιές, hover')}${sw(C.olive, 'Λαδί', 'Παραλλαγές, σημειώσεις')}${sw(C.sage, 'Φασκόμηλο', 'Λεπτές γραμμές, πλαίσια')}${sw(C.ink, 'Ανθρακί', 'Κείμενο σε ανοιχτό')}</div>
 <div class="eyebrow" style="color:#A8461A;font-size:22px">ΓΡΑΜΜΑΤΟΣΕΙΡΕΣ</div>
 <div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-top:20px">
  <div style="background:#fff;border-radius:26px;padding:34px;border:1px solid #E0D9C8"><div class="f" style="font-size:96px;color:${C.pet}">ΝΤΑΚΟΣ</div><div style="font:600 19px/1.5 C;color:#58615E;margin-top:16px">Τίτλοι: <b>Fira Sans Extra Condensed ExtraBold (800)</b>, κεφαλαία, χωρίς τόνους. Δωρεάν (Google Fonts).</div></div>
  <div style="background:#fff;border-radius:26px;padding:34px;border:1px solid #E0D9C8"><div style="font:600 40px/1.25 C;color:${C.ink}">Ο ντάκος είναι ο μεζές των κρητικών καφενείων.</div><div style="font:600 19px/1.5 C;color:#58615E;margin-top:16px">Κείμενο: <b>Commissioner SemiBold (600)</b>. Ετικέτες σε κεφαλαία με αραιό διάστιχο, σε χρυσό ή κεραμιδί.</div></div>
 </div></div>
 <div class="bar" style="bottom:0"></div>`, { jpg: true });

(async () => {
  const b = await chromium.launch({ args: ['--disable-gpu'], ...(process.env.PW_CHROME ? { executablePath: process.env.PW_CHROME } : {}) });
  // 1) λογότυπα σε PNG (φυσικό μέγεθος SVG)
  const ld = path.join(OUT, 'logo');
  for (const f of fs.readdirSync(ld).filter(f => f.endsWith('.svg'))) {
    const svg = fs.readFileSync(path.join(ld, f), 'utf8'); const m = svg.match(/width="(\d+)" height="(\d+)"/);
    const p = await b.newPage({ viewport: { width: +m[1], height: +m[2] } }); await p.goto('file://' + path.join(ld, f));
    await p.screenshot({ path: path.join(ld, f.replace('.svg', '.png')), omitBackground: true }); await p.close();
  }
  // 2) γραφικά
  for (const t of T) {
    const dir = path.join(OUT, t.dir); fs.mkdirSync(dir, { recursive: true });
    const html = `<!doctype html><html><head><meta charset="utf-8"><style>${BASE}body{width:${t.w}px;height:${t.h}px}</style></head><body>${t.body}</body></html>`;
    const p = await b.newPage({ viewport: { width: t.w, height: t.h } });
    const tmp = path.join(OUT, '_tmp.html'); fs.writeFileSync(tmp, html); await p.goto('file://' + tmp, { waitUntil: 'load' }); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(150);
    const file = path.join(dir, t.name + (t.jpg ? '.jpg' : '.png'));
    await p.screenshot(t.jpg ? { path: file, type: 'jpeg', quality: 92 } : { path: file, omitBackground: !!t.transparent }); await p.close();
    console.log('ok', path.relative(OUT, file));
  }
  fs.rmSync(path.join(OUT, '_tmp.html'), { force: true });
  await b.close();
})();
