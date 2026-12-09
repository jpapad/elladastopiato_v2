import json,re,sys
S='/tmp/claude-0/-home-user-elladastopiato-v2/c7fa099f-5098-5b5a-bb7c-3faaa1efc11b/scratchpad/'
D=json.load(open(S+'g4canvas/amth.json'))
main=open(S+'g4canvas/project/Main.dc.html').read()
helmet=main[main.index('<helmet>'):main.index('</helmet>')+9]
header=main[main.index('<header'):main.index('</header>')+9]
B='/_blob/'
P=[('ΕΒΡΟΥ','Έβρος',(199,27),['Αλεξανδρούπολη','Διδυμότειχο','Ορεστιάδα','Σαμοθράκη','Σουφλί']),
   ('ΡΟΔΟΠΗΣ','Ροδόπη',(180,24),['Αρριανά','Ίασμος','Κομοτηνή','Μαρώνεια-Σάπες']),
   ('ΞΑΝΘΗΣ','Ξάνθη',(162,20),['Άβδηρα','Μύκη','Ξάνθη','Τοπείρος']),
   ('ΚΑΒΑΛΑΣ','Καβάλα',(146,31),['Καβάλα','Νέστος','Παγγαίο']),
   ('ΔΡΑΜΑΣ','Δράμα',(141,14),['Δοξάτο','Δράμα','Κάτω Νευροκόπι','Παρανέστι','Προσοτσάνη']),
   ('ΘΑΣΟΥ','Θάσος',(156,42),['Θάσος'])]
VB='121 -4 96 58'
def svg(hl=None, labels=False, style=''):
    o=f'<svg viewBox="{VB}" aria-hidden="true" style="display:block;width:100%;height:auto;{style}">'
    for k,n,c,_ in P:
        on = (hl is None) or hl==k
        if hl is None:
            f='fill="#D97745" fill-opacity=".88" stroke="#F6F2E9" stroke-width=".45"'
        else:
            f='fill="#D97745" stroke="#F6F2E9" stroke-width=".5"' if on else 'fill="#D7DFD8" stroke="#FAF8F2" stroke-width=".45"'
        o+=f'<path d="{D[k]}" {f}/>'
    if labels:
        for k,n,c,_ in P:
            o+=f'<text x="{c[0]}" y="{c[1]}" text-anchor="middle" font-family="Commissioner, sans-serif" font-weight="800" font-size="3.1" fill="#123C3B">{n}</text>'
    return o+'</svg>'
EY='margin:0;font-size:12px;font-weight:800;letter-spacing:.18em;text-transform:uppercase;color:#A8461A'
def build(m):
    W = 390 if m else 1440
    pad = '0 16px' if m else '0 40px'
    h=['<!doctype html>\n<html lang="el">\n<head>\n<meta charset="utf-8">\n<title>Περιφέρεια v5</title>\n<script src="./support.js"></script>\n</head>\n<body>\n<x-dc>\n',helmet,
       '\n<div style="width: 100%; font-family: Commissioner, sans-serif; color: #343B39; background: #F6F2E9">\n']
    if m:
        h.append('<header style="background:#174C4B;padding:14px 16px;display:flex;justify-content:space-between;align-items:center"><span class="disp" style="font-size:19px;line-height:.95;color:#F6F2E9">Ελλαδα<br><span style="color:#D97745">στο πιατο</span></span><span style="display:flex;gap:8px"><span style="width:40px;height:40px;border-radius:10px;border:1px solid #2C6866"></span><span style="width:40px;height:40px;border-radius:10px;border:1px solid #2C6866"></span><span style="width:40px;height:40px;border-radius:10px;border:1px solid #2C6866"></span></span></header>')
    else:
        h.append(header)
    # HERO
    hh = 600 if m else 640
    h.append(f'''
<section style="position:relative;min-height:{hh}px;color:#F6F2E9;overflow:hidden;background:#123C3B">
<img src="{B}4b6201006dd02a4bc2bf5a3808864871" alt="Το φαράγγι του Νέστου από ψηλά" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover">
<div style="position:absolute;inset:0;background:{'linear-gradient(180deg,rgba(18,60,59,.35) 0%,rgba(18,60,59,.55) 40%,rgba(18,60,59,.96) 78%)' if m else 'linear-gradient(90deg,rgba(18,60,59,.94) 0%,rgba(18,60,59,.78) 42%,rgba(18,60,59,.15) 75%),linear-gradient(180deg,rgba(18,60,59,0) 60%,rgba(18,60,59,.7) 100%)'}"></div>
<div style="position:relative;max-width:1200px;margin:0 auto;padding:{'26px 16px 110px' if m else '40px 40px 150px'};display:flex;{'flex-direction:column;gap:22px' if m else 'gap:48px;align-items:center'}">
<div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:{16 if m else 20}px">
<nav aria-label="Διαδρομή" style="font-size:13px;color:#D7DFD8">Εξερευνήστε <span aria-hidden="true">›</span> <strong style="color:#F6F2E9">Α. Μακεδονία &amp; Θράκη</strong></nav>
<p style="{EY};color:#D29A48">Περιφέρεια · 6 νομοί · 22 δήμοι</p>
<h1 class="disp" style="margin:0;font-size:{46 if m else 88}px;line-height:.9">Ανατολική Μακεδονία <span style="color:#D29A48">&amp; Θράκη</span></h1>
<p style="margin:0;max-width:520px;font-size:{16 if m else 18}px;line-height:1.55;color:#E8EDE9">Από το φαράγγι του Νέστου ως το δέλτα του Έβρου, με τη Θάσο και τη Σαμοθράκη ανοιχτά στο Θρακικό πέλαγος.</p>
<div style="display:flex;flex-wrap:wrap;gap:10px">
<a href="#nomoi" style="padding:13px 20px;border-radius:999px;background:#D29A48;color:#123C3B;font-weight:800;font-size:15px;text-decoration:none">Οι 6 νομοί ↓</a>
<a href="#fagito" style="padding:13px 20px;border-radius:999px;border:1.5px solid rgba(246,242,233,.5);color:#F6F2E9;font-weight:800;font-size:15px;text-decoration:none">3 συνταγές ↓</a>
</div>
</div>''')
    if not m:
        h.append(f'''<div style="flex:0 0 440px;padding:20px 22px 14px;border-radius:24px;background:rgba(246,242,233,.92);box-shadow:0 24px 60px rgba(11,30,29,.4)">
<p style="{EY};font-size:11px;margin-bottom:6px">Πατήστε έναν νομό</p>
{svg(None,True)}
</div>''')
    h.append(f'''</div>
<p style="position:absolute;left:{16 if m else 40}px;bottom:{86 if m else 116}px;margin:0;font-size:11px;color:rgba(246,242,233,.7)">Φωτ.: Zsolyomi / Wikimedia Commons, CC BY-SA 4.0</p>
</section>''')
    # STATS overlapping
    stats=[('Έκταση','14.160 τ.χλμ.'),('Νομοί','6'),('Δήμοι','22'),('Οικισμοί','833'),('Μεγαλύτερη πόλη','Καβάλα')]
    cells=''.join(f'<div style="display:flex;flex-direction:column;gap:4px;{"" if m else "flex:1;"}{"" if i==0 or m else "border-left:1px solid #E7E2D5;padding-left:24px"}"><span style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#58615E">{a}</span><span class="disp" style="font-size:{24 if m else 30}px;line-height:1;color:#174C4B">{b}</span></div>' for i,(a,b) in enumerate(stats))
    grid='display:grid;grid-template-columns:1fr 1fr;gap:16px 14px' if m else 'display:flex;gap:24px'
    h.append(f'<div style="max-width:1200px;margin:{"-78px auto 0" if m else "-84px auto 0"};padding:{pad};position:relative"><div style="{grid};padding:{"20px" if m else "26px 32px"};border-radius:22px;background:#FAF8F2;box-shadow:0 18px 44px rgba(23,76,75,.16)">{cells}</div></div>')
    # PROGRESS
    steps=[('done','Νομοί &amp; δήμοι','6 νομοί, 22 δήμοι με δική τους σελίδα'),('done','Πρώτες συνταγές','Καρβαβίτσα, Μπάμπω, Πλεξούδες'),('now','Ο οδηγός','Τι να δείτε, τι να φάτε, πότε να πάτε')]
    st=''
    for s,a,b in steps:
        dot = '<span style="width:28px;height:28px;flex:0 0 28px;border-radius:50%;background:#D29A48;color:#123C3B;display:grid;place-items:center;font-weight:800;font-size:14px">✓</span>' if s=='done' else '<span style="width:28px;height:28px;flex:0 0 28px;border-radius:50%;border:2px dashed #D29A48;display:grid;place-items:center"><span style="width:8px;height:8px;border-radius:50%;background:#D29A48"></span></span>'
        st+=f'<li style="display:flex;gap:12px;align-items:flex-start;{"" if m else "flex:1"}">{dot}<span style="display:flex;flex-direction:column;gap:2px"><strong style="font-size:15px;color:#F6F2E9">{a}{" · γράφεται" if s=="now" else ""}</strong><span style="font-size:13px;color:#A9BDB8">{b}</span></span></li>'
    h.append(f'''
<section style="max-width:1200px;margin:0 auto;padding:{"40px 16px 0" if m else "64px 40px 0"}">
<div style="background:#174C4B;border-radius:24px;padding:{"24px 20px" if m else "32px 36px"};display:flex;flex-direction:column;gap:22px">
<div style="display:flex;{"flex-direction:column;gap:14px" if m else "justify-content:space-between;align-items:flex-end;gap:24px"}">
<div style="display:flex;flex-direction:column;gap:8px"><p style="{EY};color:#D29A48">Σε εξέλιξη</p><h2 class="disp" style="margin:0;font-size:{30 if m else 38}px;line-height:.95;color:#F6F2E9">Ο οδηγός της περιοχής γράφεται</h2></div>
<a href="#" style="color:#D29A48;font-weight:800;font-size:14px;text-decoration:none;white-space:nowrap">Δείτε έναν έτοιμο οδηγό: Κρήτη →</a>
</div>
<ol style="list-style:none;margin:0;padding:0;display:flex;{"flex-direction:column;gap:16px" if m else "gap:28px"}">{st}</ol>
<div style="height:6px;border-radius:6px;background:#235B59"><div style="width:66%;height:6px;border-radius:6px;background:#D29A48"></div></div>
</div>
</section>''')
    # NOMOI
    cards=''
    for k,n,c,mun in P:
        chips=''.join(f'<span style="padding:{'3px 7px' if m else '5px 10px'};border-radius:999px;background:#F6F2E9;border:1px solid #E7E2D5;font-size:{11 if m else 12}px;font-weight:700;color:#343B39">{x}</span>' for x in mun)
        cards+=f'''<a href="#" style="display:flex;flex-direction:column;gap:12px;padding:{'12px 12px 14px' if m else '18px 18px 20px'};border-radius:20px;background:#FAF8F2;border:1px solid #E7E2D5;text-decoration:none;box-shadow:0 8px 22px rgba(23,76,75,.06)">
<div style="border-radius:14px;background:#EEF1EC;padding:10px 12px">{svg(k)}</div>
<div style="display:flex;{'flex-direction:column;gap:2px' if m else 'justify-content:space-between;align-items:baseline;gap:8px'}"><h3 class="disp" style="margin:0;font-size:{26 if m else 30}px;line-height:1;color:#174C4B">{n}</h3><span style="font-size:13px;font-weight:700;color:#A8461A;white-space:nowrap">{len(mun)} {"δήμος" if len(mun)==1 else "δήμοι"}</span></div>
<div style="display:flex;flex-wrap:wrap;gap:6px">{chips}</div>
</a>'''
    cols='repeat(2,minmax(0,1fr))' if m else 'repeat(3,minmax(0,1fr))'
    h.append(f'''
<section id="nomoi" style="max-width:1200px;margin:0 auto;padding:{"48px 16px 0" if m else "88px 40px 0"}">
<div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px"><p style="{EY}">Τόπος τόπος</p><h2 class="disp" style="margin:0;font-size:{40 if m else 56}px;line-height:.92;color:#174C4B">Οι 6 <span style="color:#D29A48">νομοί</span></h2></div>
<div style="display:grid;grid-template-columns:{cols};gap:{14 if m else 18}px">{cards}</div>
</section>''')
    # FOOD
    rec=[(B+'ccd43a83a3acd5dbdaacb0d831866ba3','Θράκη','Καρβαβίτσα Θράκης','6 ώρες 30′','Απαιτητική','Χριστούγεννα'),
         (B+'ddef766d43c3a1952f186496b3039d1b','Θράκη','Μπάμπω Θράκης','3 ώρες 10′','Απαιτητική','Χριστούγεννα'),
         (None,'Δράμα','Πλεξούδες με κόκκινη σάλτσα, αντζούγιες και ελιές','30 λεπτά','Εύκολη','')]
    rc=''
    for img,pl,t,tm,df,tag in rec:
        top = f'<img src="{img}" alt="" style="display:block;width:100%;height:{180 if m else 210}px;object-fit:cover">' if img else f'<div style="height:{180 if m else 210}px;background:#174C4B;display:grid;place-items:center"><div style="width:110px">{svg("ΔΡΑΜΑΣ")}</div></div>'
        tg = f'<span style="position:absolute;top:12px;left:12px;padding:5px 10px;border-radius:999px;background:#F6F2E9;color:#A8461A;font-size:12px;font-weight:800">✦ {tag}</span>' if tag else ''
        rc+=f'''<a href="#" style="position:relative;display:flex;flex-direction:column;background:#FAF8F2;border-radius:20px;overflow:hidden;text-decoration:none;box-shadow:0 10px 26px rgba(23,76,75,.10)">{top}{tg}
<div style="padding:16px 18px 18px;display:flex;flex-direction:column;gap:6px"><span style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#A8461A">{pl}</span><span style="font-size:18px;font-weight:800;color:#174C4B;line-height:1.25">{t}</span><span style="font-size:13px;color:#58615E">⏱ {tm} · {df}</span></div></a>'''
    rc+=f'''<a href="#" style="display:flex;flex-direction:column;justify-content:center;gap:10px;padding:24px;border:1.5px dashed #C9BFA9;border-radius:20px;text-decoration:none;min-height:{140 if m else 0}px"><span style="font-size:28px" aria-hidden="true">🍲</span><span style="font-size:18px;font-weight:800;color:#174C4B">Έχετε μια συνταγή από εδώ;</span><span style="font-size:14px;color:#58615E">Της γιαγιάς, του χωριού, του πανηγυριού. Στείλτε τη μας →</span></a>'''
    cols='1fr' if m else 'repeat(4,minmax(0,1fr))'
    h.append(f'''
<section id="fagito" style="background:#E7E2D5;margin-top:{56 if m else 96}px">
<div style="max-width:1200px;margin:0 auto;padding:{"44px 16px 48px" if m else "80px 40px 88px"};display:flex;flex-direction:column;gap:26px">
<div style="display:flex;{"flex-direction:column;gap:12px" if m else "justify-content:space-between;align-items:flex-end"}"><div style="display:flex;flex-direction:column;gap:10px"><p style="{EY}">Ταξίδι με το πιρούνι</p><h2 class="disp" style="margin:0;font-size:{40 if m else 56}px;line-height:.92;color:#174C4B">Τι να φάτε <span style="color:#D97745">εδώ</span></h2></div><a href="#" style="font-size:15px;font-weight:800">Όλες οι συνταγές της περιοχής →</a></div>
<div style="display:grid;grid-template-columns:{cols};gap:18px">{rc}</div>
</div>
</section>''')
    # NEXT
    nb=[('Κεντρική Μακεδονία','ff9516422d43ad7b3dc43a27aa83c47c','Δυτικά · 1 συνταγή'),('Βόρειο Αιγαίο','c53f989a69e2605284ed963890ab7a2e','Νότια, απέναντι · 2 συνταγές')]
    nc=''.join(f'<a href="#" style="position:relative;display:block;height:{180 if m else 220}px;border-radius:20px;overflow:hidden;color:#F6F2E9;text-decoration:none"><img src="{B}{i}" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"><div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(18,60,59,0) 30%,rgba(18,60,59,.92) 85%)"></div><div style="position:absolute;left:18px;bottom:16px;right:18px;display:flex;flex-direction:column;gap:4px"><span style="font-size:12px;color:#D7DFD8">{s}</span><span class="disp" style="font-size:28px;line-height:1">{n} →</span></div></a>' for n,i,s in nb)
    nc+=f'<a href="#" style="display:flex;flex-direction:column;justify-content:flex-end;gap:6px;height:{120 if m else 220}px;padding:20px;border-radius:20px;background:#174C4B;color:#F6F2E9;text-decoration:none"><span style="font-size:13px;color:#A9BDB8">Όλος ο οδηγός</span><span class="disp" style="font-size:28px;line-height:1">Οι 13 περιφέρειες →</span></a>'
    cols='1fr' if m else '1fr 1fr 1fr'
    h.append(f'''
<section style="max-width:1200px;margin:0 auto;padding:{"48px 16px 56px" if m else "88px 40px 96px"}">
<div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px"><p style="{EY}">Συνεχίστε το ταξίδι</p><h2 class="disp" style="margin:0;font-size:{40 if m else 52}px;line-height:.92;color:#174C4B">Δίπλα <span style="color:#D29A48">σας</span></h2></div>
<div style="display:grid;grid-template-columns:{cols};gap:18px">{nc}</div>
</section>
<footer style="background:#174C4B;color:#A9BDB8;text-align:center;padding:28px 16px;font-size:13px">Footer — μένει όπως είναι</footer>
</div>
</x-dc>
</body>
</html>''')
    return ''.join(h)
open(S+'g4canvas/project/Region.dc.html','w').write(build(False))
open(S+'g4canvas/project/RegionMobile.dc.html','w').write(build(True))
c=json.load(open(S+'g4canvas/project/canvas.json'))
c['boards']['Region.dc.html']={"x":0,"y":3400,"w":1440,"h":3260,"title":"Περιφέρεια (σε εξέλιξη) · υπολογιστής","expand":"fill"}
c['boards']['RegionMobile.dc.html']={"x":1520,"y":3400,"w":390,"h":4440,"title":"Περιφέρεια (σε εξέλιξη) · κινητό","expand":"fill"}
c['order']=["Main.dc.html","Mobile.dc.html","Region.dc.html","RegionMobile.dc.html"]
c['notes']['t2']={"x":0,"y":3100,"text":"Σελίδα περιφέρειας χωρίς οδηγό — πρόταση (Α. Μακεδονία & Θράκη)","kind":"title1","maxW":1910}
c['title']="Εξερευνήστε v4 + Περιφέρεια"
json.dump(c,open(S+'g4canvas/project/canvas.json','w'),ensure_ascii=False)
