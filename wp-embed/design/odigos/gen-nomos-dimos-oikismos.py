import json,math
S='/tmp/claude-0/-home-user-elladastopiato-v2/c7fa099f-5098-5b5a-bb7c-3faaa1efc11b/scratchpad/'
GEO='/home/user/elladastopiato_v2/wp-embed/wordpress-plugin/ellada-map/assets/geo/'
AM=json.load(open(S+'g4canvas/amth.json'))
main=open(S+'g4canvas/project/Main.dc.html').read()
helmet=main[main.index('<helmet>'):main.index('</helmet>')+9]
header=main[main.index('<header'):main.index('</header>')+9]
B='/_blob/'
# ---- municipality geometry (Έβρος)
feat=[f for f in json.load(open(GEO+'municipalities.json'))['features'] if f['properties']['prefecture_greek']=='ΕΒΡΟΥ']
K=330; C=math.cos(math.radians(41)); X0=25.40; Y0=41.78
def pj(lon,lat): return ((lon-X0)*C*K,(Y0-lat)*K)
MP={}
for f in feat:
    g=f['geometry'];polys=g['coordinates'] if g['type']=='MultiPolygon' else [g['coordinates']]
    d=''
    for p in polys:
        for r in p:
            pts=[pj(x,y) for x,y in r]
            d+='M'+' '.join(f'{x:.1f},{y:.1f}' for x,y in pts)+'Z'
    MP[f['properties']['name_greek']]=d
xs=[];ys=[]
for d in MP.values():
    for pair in d.replace('M',' ').replace('Z',' ').split():
        x,y=map(float,pair.split(','));xs.append(x);ys.append(y)
EVB=(min(xs)-8,min(ys)-8,max(xs)-min(xs)+16,max(ys)-min(ys)+16)
MUN=[('Αλεξανδρούπολης',1181,49,'Αλεξανδρούπολη',['Αλεξανδρούπολη','Φέρες']),
     ('Διδυμοτείχου',567,37,'Διδυμότειχο',['Διδυμότειχο','Λαγός']),
     ('Ορεστιάδας',1011,44,'Ορεστιάδα',['Ορεστιάδα','Νέα Βύσσα','Ρίζια']),
     ('Σαμοθράκης',182,18,'Αλώνια',['Αλώνια']),
     ('Σουφλίου',1331,33,'Σουφλί',['Σουφλί','Τυχερό'])]
LBL={'Αλεξανδρούπολης':(26.0,40.93),'Διδυμοτείχου':(26.40,41.38),'Ορεστιάδας':(26.48,41.57),'Σαμοθράκης':(25.58,40.47),'Σουφλίου':(26.15,41.17)}
def evros_svg(hl=None, labels=False, dots=None, bbox=None, dotlabels=()):
    vb=bbox or EVB
    o=f'<svg viewBox="{vb[0]:.1f} {vb[1]:.1f} {vb[2]:.1f} {vb[3]:.1f}" aria-hidden="true" style="display:block;width:100%;height:auto">'
    for n,d in MP.items():
        if hl is None: a='fill="#D97745" fill-opacity=".9" stroke="#F6F2E9" stroke-width="1.2"'
        elif hl==n: a='fill="#D97745" stroke="#F6F2E9" stroke-width="1.2"'
        else: a='fill="#D7DFD8" stroke="#FAF8F2" stroke-width="1.2"'
        o+=f'<path d="{d}" {a}/>'
    if labels:
        for n,(lo,la) in LBL.items():
            x,y=pj(lo,la);o+=f'<text x="{x:.0f}" y="{y:.0f}" text-anchor="middle" font-family="Commissioner, sans-serif" font-weight="800" font-size="11" fill="#123C3B" paint-order="stroke" stroke="rgba(246,242,233,.6)" stroke-width="2.5">{n}</text>'
    if dots:
        for i,(nm,lo,la,pop,t) in enumerate(dots):
            x,y=pj(lo,la); r=2.2 if pop<300 else 3 if pop<1000 else 4.5 if pop<3000 else 6
            big = (t=='me')
            if big: o+=f'<circle cx="{x:.1f}" cy="{y:.1f}" r="13" fill="#D29A48" fill-opacity=".25"/><circle cx="{x:.1f}" cy="{y:.1f}" r="6.5" fill="#123C3B" stroke="#F6F2E9" stroke-width="2"/>'
            else: o+=f'<circle cx="{x:.1f}" cy="{y:.1f}" r="{r}" fill="#123C3B" fill-opacity=".85" stroke="#F6F2E9" stroke-width=".8"/>'
            if nm in dotlabels or big:
                o+=f'<text x="{x+ (9 if big else 6):.1f}" y="{y+3.5:.1f}" font-family="Commissioner, sans-serif" font-weight="800" font-size="{12 if big else 9.5}" fill="#123C3B" paint-order="stroke" stroke="rgba(246,242,233,.8)" stroke-width="2.5">{nm}</text>'
    return o+'</svg>'
def amth_svg(hl='ΕΒΡΟΥ'):
    o='<svg viewBox="121 -4 96 58" aria-hidden="true" style="display:block;width:100%;height:auto">'
    for k,d in AM.items():
        a='fill="#D97745" stroke="#F6F2E9" stroke-width=".5"' if k==hl else 'fill="#2C6866" stroke="#174C4B" stroke-width=".45"'
        o+=f'<path d="{d}" {a}/>'
    return o+'</svg>'
SOU=[["Σουφλί","t",4258,41.19417,26.30231],["Τυχερό","t",2031,41.02776,26.29649],["Προβατώνας","v",676,41.02481,26.25794],["Λυκόφως","v",630,41.12003,26.28928],["Κορνοφωλιά","v",556,41.15648,26.29708],["Δαδιά","v",546,41.12932,26.2249],["Μεγάλο Δέρειο","v",545,41.23387,26.02483],["Λαγυνά","v",478,41.08398,26.29873],["Φυλακτό","v",387,41.05348,26.27449],["Λευκίμμη","v",342,41.02339,26.19747],["Θυμαριά","v",313,40.99591,26.26742],["Γιαννούλη","v",276,41.21132,26.20328],["Μικρό Δέρειο","v",252,41.31611,26.10153],["Λύρα","v",246,41.07038,26.2704],["Μάνδρα","v",191,41.26956,26.33052],["Ταύρη","v",108,40.98079,26.25356],["Αγριάνη","v",0,41.28227,26.28835],["Αμόριο","v",0,41.29751,26.43949],["Γονικό","v",0,41.2912,25.96907],["Κόρυμβος","v",0,41.35246,26.19695],["Κυριακή","v",0,41.29429,26.18995],["Λάβαρα","v",0,41.26949,26.3857],["Μαυροκκλήσι","v",0,41.33796,26.27037],["Πρωτοκκλήσι","v",0,41.2918,26.25608],["Ρούσσα","v",0,41.30011,26.01795],["Σιδηρώ","v",0,41.24659,26.13143],["Κισσάριο","h",0,41.27151,26.39997],["Κοτρωνιά","h",0,41.16123,26.11394],["Μεσημέρι","h",0,41.26284,25.98443],["Μονή Δαδιάς","h",0,41.13149,26.2597],["Πετρόλοφος","h",0,41.21405,25.91907],["Σιδηροχώρι","h",0,41.23855,25.96792],["Τρεις Μύλοι","h",0,41.15955,26.22616]]
TY={'c':'Πόλη','t':'Κωμόπολη','v':'Χωριό','h':'Οικισμός'}
def km(a,b):
    R=6371;p1,p2=math.radians(a[0]),math.radians(b[0]);dl=math.radians(b[1]-a[1]);dp=p2-p1
    h=math.sin(dp/2)**2+math.cos(p1)*math.cos(p2)*math.sin(dl/2)**2;return 2*R*math.asin(math.sqrt(h))
def fmt(n): return f'{n:,}'.replace(',','.')
# bbox of Σουφλίου
sx=[];sy=[]
for pair in MP['Σουφλίου'].replace('M',' ').replace('Z',' ').split():
    x,y=map(float,pair.split(','));sx.append(x);sy.append(y)
SB=(min(sx)-10,min(sy)-10,max(sx)-min(sx)+20,max(sy)-min(sy)+20)
EY='margin:0;font-size:12px;font-weight:800;letter-spacing:.18em;text-transform:uppercase;color:#A8461A'
H2=lambda m,a,b,col='#D29A48': f'<h2 class="disp" style="margin:8px 0 24px;font-size:{38 if m else 54}px;line-height:.92;color:#174C4B">{a} <span style="color:{col}">{b}</span></h2>'
def head(m,title):
    h=['<!doctype html>\n<html lang="el">\n<head>\n<meta charset="utf-8">\n<title>'+title+'</title>\n<script src="./support.js"></script>\n</head>\n<body>\n<x-dc>\n',helmet,'\n<div style="width: 100%; font-family: Commissioner, sans-serif; color: #343B39; background: #F6F2E9">\n']
    if m: h.append('<header style="background:#174C4B;padding:14px 16px;display:flex;justify-content:space-between;align-items:center"><span class="disp" style="font-size:19px;line-height:.95;color:#F6F2E9">Ελλαδα<br><span style="color:#D97745">στο πιατο</span></span><span style="display:flex;gap:8px"><span style="width:40px;height:40px;border-radius:10px;border:1px solid #2C6866"></span><span style="width:40px;height:40px;border-radius:10px;border:1px solid #2C6866"></span><span style="width:40px;height:40px;border-radius:10px;border:1px solid #2C6866"></span></span></header>')
    else: h.append(header)
    return h
def foot(): return '<footer style="background:#174C4B;color:#A9BDB8;text-align:center;padding:28px 16px;font-size:13px">Footer — μένει όπως είναι</footer>\n</div>\n</x-dc>\n</body>\n</html>'
def crumbs(items):
    return '<nav aria-label="Διαδρομή" style="font-size:13px;color:#D7DFD8">'+' <span aria-hidden="true">›</span> '.join([f'<span style="text-decoration:underline;text-underline-offset:3px">{i}</span>' for i in items[:-1]]+[f'<strong style="color:#F6F2E9">{items[-1]}</strong>'])+'</nav>'
def hero(m,crumb,eyebrow,title,lead,btns,right,inset=None,minh=560,ipos='top'):
    bt=''.join(f'<a href="#" style="padding:13px 20px;border-radius:999px;{s};font-weight:800;font-size:15px;text-decoration:none">{t}</a>' for t,s in btns)
    ins = f'<div style="position:absolute;{("top:12px;" if ipos=="top" else "bottom:12px;")+"right:12px;width:96px" if m else ("top:18px;" if ipos=="top" else "bottom:18px;")+"right:18px;width:130px"};padding:8px;border-radius:14px;background:#174C4B;box-shadow:0 8px 20px rgba(11,30,29,.35)">{inset}<p style="margin:4px 0 0;font-size:10px;font-weight:700;color:#A9BDB8;text-align:center">Α. Μακεδονία &amp; Θράκη</p></div>' if inset else ''
    return f'''<section style="position:relative;background:radial-gradient(120% 90% at 85% 10%,#235B59 0%,#174C4B 45%,#123C3B 100%);color:#F6F2E9;overflow:hidden">
<svg aria-hidden="true" style="position:absolute;inset:0;width:100%;height:100%;opacity:.07"><defs><pattern id="tp" width="22" height="22" patternUnits="userSpaceOnUse"><path d="M0 11h22M11 0v22" stroke="#F6F2E9" stroke-width=".6"/></pattern></defs><rect width="100%" height="100%" fill="url(#tp)"/></svg>
<div style="position:relative;max-width:1200px;margin:0 auto;padding:{"26px 16px 104px" if m else "44px 40px 140px"};display:flex;{"flex-direction:column;gap:22px" if m else f"gap:56px;align-items:center;min-height:{minh}px"}">
<div style="flex:1 1 540px;min-width:0;display:flex;flex-direction:column;gap:{16 if m else 20}px">
{crumbs(crumb)}
<p style="{EY};color:#D29A48">{eyebrow}</p>
<h1 class="disp" style="margin:0;font-size:{48 if m else 84}px;line-height:.9">{title}</h1>
<p style="margin:0;max-width:520px;font-size:{16 if m else 18}px;line-height:1.55;color:#E8EDE9">{lead}</p>
<div style="display:flex;flex-wrap:wrap;gap:10px">{bt}</div>
</div>
<div style="{"" if m else "flex:0 0 470px;"}position:relative;padding:{"14px" if m else "22px"};border-radius:24px;background:rgba(246,242,233,.94);box-shadow:0 24px 60px rgba(11,30,29,.4)">{right}{ins}</div>
</div></section>'''
GOLD='background:#D29A48;color:#123C3B'; LINE='border:1.5px solid rgba(246,242,233,.55);color:#F6F2E9'
def stats(m,items):
    cells=''.join(f'<div style="display:flex;flex-direction:column;gap:4px;min-width:0;{"" if m else "flex:1;"}{"" if i==0 or m else "border-left:1px solid #E7E2D5;padding-left:22px"}"><span style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#58615E">{a}</span><span class="disp" style="font-size:{22 if m else 28}px;line-height:1;color:#174C4B">{b}</span></div>' for i,(a,b) in enumerate(items))
    g='display:grid;grid-template-columns:1fr 1fr;gap:16px 14px' if m else 'display:flex;gap:22px'
    return f'<div style="max-width:1200px;margin:-74px auto 0;padding:{"0 16px" if m else "0 40px"};position:relative"><div style="{g};padding:{"20px" if m else "26px 30px"};border-radius:22px;background:#FAF8F2;box-shadow:0 18px 44px rgba(23,76,75,.16)">{cells}</div></div>'
def prog(m,title,steps,pct,link=None):
    st=''
    for done,a,b in steps:
        dot='<span style="width:26px;height:26px;flex:0 0 26px;border-radius:50%;background:#D29A48;color:#123C3B;display:grid;place-items:center;font-weight:800;font-size:13px">✓</span>' if done else '<span style="width:26px;height:26px;flex:0 0 26px;border-radius:50%;border:2px dashed #D29A48;display:grid;place-items:center"><span style="width:7px;height:7px;border-radius:50%;background:#D29A48"></span></span>'
        st+=f'<li style="display:flex;gap:11px;{"" if m else "flex:1"}">{dot}<span style="display:flex;flex-direction:column;gap:2px"><strong style="font-size:14px;color:#F6F2E9">{a}</strong><span style="font-size:13px;color:#B9CBC6">{b}</span></span></li>'
    lk=f'<a href="#" style="color:#D29A48;font-weight:800;font-size:14px;text-decoration:none;white-space:nowrap">{link}</a>' if link else ''
    return f'''<section style="max-width:1200px;margin:0 auto;padding:{"36px 16px 0" if m else "56px 40px 0"}"><div style="background:#174C4B;border-radius:22px;padding:{"22px 18px" if m else "28px 32px"};display:flex;flex-direction:column;gap:20px">
<div style="display:flex;{"flex-direction:column;gap:10px" if m else "justify-content:space-between;align-items:flex-end;gap:24px"}"><div><p style="{EY};color:#D29A48">Σε εξέλιξη</p><h2 class="disp" style="margin:6px 0 0;font-size:{26 if m else 32}px;line-height:.95;color:#F6F2E9">{title}</h2></div>{lk}</div>
<ol style="list-style:none;margin:0;padding:0;display:flex;{"flex-direction:column;gap:14px" if m else "gap:26px"}">{st}</ol>
<div style="height:6px;border-radius:6px;background:#235B59"><div style="width:{pct}%;height:6px;border-radius:6px;background:#D29A48"></div></div></div></section>'''
def recipes(m,title_a,title_b,note):
    rec=[(B+'ccd43a83a3acd5dbdaacb0d831866ba3','Α. Μακεδονία & Θράκη','Καρβαβίτσα Θράκης','6 ώρες 30′ · Απαιτητική'),(B+'ddef766d43c3a1952f186496b3039d1b','Α. Μακεδονία & Θράκη','Μπάμπω Θράκης','3 ώρες 10′ · Απαιτητική')]
    rc=''.join(f'<a href="#" style="display:flex;{"flex-direction:column" if m else "flex-direction:row"};background:#FAF8F2;border-radius:20px;overflow:hidden;text-decoration:none;box-shadow:0 10px 26px rgba(23,76,75,.10)"><img src="{i}" alt="" style="display:block;{"width:100%;height:170px" if m else "width:46%;height:200px"};object-fit:cover"><span style="padding:18px;display:flex;flex-direction:column;gap:6px;justify-content:center"><span style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#A8461A">{p}</span><span style="font-size:19px;font-weight:800;color:#174C4B;line-height:1.2">{t}</span><span style="font-size:13px;color:#58615E">⏱ {s}</span></span></a>' for i,p,t,s in rec)
    rc+=f'<a href="#" style="display:flex;flex-direction:column;justify-content:center;gap:8px;padding:22px;border:1.5px dashed #B5AA92;border-radius:20px;text-decoration:none"><span style="font-size:26px" aria-hidden="true">🍲</span><span style="font-size:18px;font-weight:800;color:#174C4B">{note}</span><span style="font-size:14px;color:#58615E">Της γιαγιάς, του χωριού, του πανηγυριού. Στείλτε τη μας →</span></a>'
    return f'''<section style="background:#E7E2D5;margin-top:{56 if m else 88}px"><div style="max-width:1200px;margin:0 auto;padding:{"40px 16px 44px" if m else "72px 40px 80px"}">
<p style="{EY}">Ταξίδι με το πιρούνι</p>{H2(m,title_a,title_b,'#C2602F')}
<p style="margin:-12px 0 22px;font-size:14px;color:#58615E">Δεν υπάρχει ακόμα συνταγή μόνο από εδώ· αυτές είναι από την ίδια περιφέρεια.</p>
<div style="display:grid;grid-template-columns:{"1fr" if m else "1fr 1fr 1fr"};gap:16px">{rc}</div></div></section>'''
def nbcards(m,items):
    out=''
    for kind,a,b,c in items:
        if kind=='img': out+=f'<a href="#" style="position:relative;display:block;height:{160 if m else 200}px;border-radius:20px;overflow:hidden;color:#F6F2E9;text-decoration:none"><img src="{a}" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"><span style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(18,60,59,0) 30%,rgba(18,60,59,.92) 85%)"></span><span style="position:absolute;left:18px;right:18px;bottom:16px;display:flex;flex-direction:column;gap:4px"><span style="font-size:13px;color:#D7DFD8">{c}</span><span class="disp" style="font-size:26px;line-height:1">{b} →</span></span></a>'
        elif kind=='map': out+=f'<a href="#" style="display:flex;gap:14px;align-items:center;height:{120 if m else 200}px;padding:16px 18px;border-radius:20px;background:#FAF8F2;border:1px solid #E7E2D5;text-decoration:none;box-shadow:0 8px 22px rgba(23,76,75,.06)"><span style="flex:0 0 {70 if m else 110}px;border-radius:12px;background:#EEF1EC;padding:6px">{a}</span><span style="display:flex;flex-direction:column;gap:4px"><span style="font-size:13px;color:#58615E">{c}</span><span class="disp" style="font-size:{22 if m else 26}px;line-height:1;color:#174C4B">{b} →</span></span></a>'
        else: out+=f'<a href="#" style="display:flex;flex-direction:column;justify-content:flex-end;gap:6px;height:{110 if m else 200}px;padding:20px;border-radius:20px;background:#174C4B;color:#F6F2E9;text-decoration:none"><span style="font-size:13px;color:#A9BDB8">{c}</span><span class="disp" style="font-size:26px;line-height:1">{b} →</span></a>'
    return out

# =============== ΝΟΜΟΣ ===============
def nomos(m):
    h=head(m,'Νομός v5')
    right=f'<p style="{EY};font-size:11px;margin-bottom:6px">Οι 5 δήμοι · πατήστε έναν</p><div style="max-width:{300 if m else 330}px;margin:0 auto">{evros_svg(None,True)}</div>'
    h.append(hero(m,['Εξερευνήστε','Α. Μακεδονία &amp; Θράκη','Έβρος'],'Νομός · Α. Μακεδονία &amp; Θράκη · 5 δήμοι','Έβρος','Ο πιο ανατολικός νομός της χώρας, από τα σύνορα στον ποταμό ως τη Σαμοθράκη. <em style="color:#A9BDB8">(εισαγωγή προς έγκριση)</em>',[('Οι 5 δήμοι ↓',GOLD),('Πόλεις &amp; χωριά ↓',LINE)],right,amth_svg(),620,'bottom'))
    h.append(stats(m,[('Έκταση','4.240 τ.χλμ.'),('Δήμοι','5'),('Οικισμοί','181'),('Πόλεις &amp; κωμοπόλεις','7'),('Μεγαλύτερη πόλη','Αλεξανδρούπολη')]))
    h.append(prog(m,'Ο οδηγός του Έβρου γράφεται',[(True,'Δήμοι &amp; οικισμοί','5 δήμοι, 181 τόποι στον χάρτη'),(False,'Συνταγές από τον Έβρο','Στείλτε μας την πρώτη'),(False,'Ο οδηγός · γράφεται','Τι να δείτε, τι να φάτε, πότε να πάτε')],34,'Όλη η περιφέρεια →'))
    cards=''
    for n,k2,st,lg,tops in MUN:
        chips=''.join(f'<span style="padding:{"3px 8px" if m else "5px 10px"};border-radius:999px;background:#F6F2E9;border:1px solid #E7E2D5;font-size:{11 if m else 12}px;font-weight:700;color:#343B39">{t}</span>' for t in tops)
        cards+=f'''<a href="#" style="display:flex;{"flex-direction:column" if m else "flex-direction:column"};gap:12px;padding:{"12px" if m else "18px"};border-radius:20px;background:#FAF8F2;border:1px solid #E7E2D5;text-decoration:none;box-shadow:0 8px 22px rgba(23,76,75,.06)">
<div style="border-radius:14px;background:#EEF1EC;padding:8px;display:flex;justify-content:center"><div style="width:{"70%" if m else "58%"}">{evros_svg(n)}</div></div>
<span style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#A8461A">Δήμος</span>
<span class="disp" style="margin-top:-8px;font-size:{20 if m else 24}px;line-height:1;color:#174C4B;overflow-wrap:anywhere">{n}</span>
<span style="font-size:13px;color:#58615E">{fmt(k2)} τ.χλμ. · {st} οικισμοί</span>
<span style="display:flex;flex-wrap:wrap;gap:6px">{chips}</span></a>'''
    cols='repeat(2,minmax(0,1fr))' if m else 'repeat(5,minmax(0,1fr))'
    h.append(f'<section style="max-width:1200px;margin:0 auto;padding:{"48px 16px 0" if m else "80px 40px 0"}"><p style="{EY}">Τόπος τόπος</p>{H2(m,"Οι 5","δήμοι")}<div style="display:grid;grid-template-columns:{cols};gap:{12 if m else 16}px">{cards}</div></section>')
    top=[("Αλεξανδρούπολη","Πόλη",53000,"Αλεξανδρούπολης"),("Ορεστιάδα","Κωμόπολη",15246,"Ορεστιάδας"),("Διδυμότειχο","Κωμόπολη",8799,"Διδυμοτείχου"),("Φέρες","Κωμόπολη",5206,"Αλεξανδρούπολης"),("Σουφλί","Κωμόπολη",4258,"Σουφλίου"),("Νέα Βύσσα","Κωμόπολη",2844,"Ορεστιάδας"),("Τυχερό","Κωμόπολη",2031,"Σουφλίου"),("Ρίζια","Χωριό",1684,"Ορεστιάδας")]
    rows=''
    for i,(n,t,p,dm) in enumerate(top):
        w=max(3,round(100*p/53000))
        rows+=f'<a href="#" style="display:grid;grid-template-columns:{"24px 1fr auto" if m else "28px 220px 1fr 110px"};gap:{8 if m else 16}px;align-items:center;padding:{"12px 4px" if m else "14px 8px"};border-bottom:1px solid #E7E2D5;text-decoration:none;color:#343B39"><span style="font-weight:800;color:#A8461A">{i+1}</span><span style="display:flex;flex-direction:column"><strong style="font-size:16px;color:#174C4B">{n}</strong><span style="font-size:12px;color:#58615E">{t} · Δ. {dm}</span></span>'
        if not m: rows+=f'<span style="height:10px;border-radius:6px;background:#EEF1EC"><span style="display:block;width:{w}%;height:10px;border-radius:6px;background:#D97745"></span></span>'
        rows+=f'<span style="text-align:right;font-size:14px;font-weight:700;color:#174C4B">≈ {fmt(p)}</span></a>'
    h.append(f'''<section style="max-width:1200px;margin:0 auto;padding:{"48px 16px 0" if m else "80px 40px 0"}"><div style="display:flex;{"flex-direction:column" if m else "justify-content:space-between;align-items:flex-end"};gap:10px"><div><p style="{EY}">Πόλεις &amp; χωριά</p>{H2(m,"Οι μεγαλύτεροι","τόποι")}</div><span style="font-size:13px;color:#58615E;margin-bottom:26px">κάτοικοι (απογραφή) · 181 τόποι συνολικά</span></div>
<div style="background:#FAF8F2;border-radius:20px;padding:{"4px 14px" if m else "8px 24px"};border:1px solid #E7E2D5">{rows}<a href="#" style="display:block;padding:16px 8px;font-weight:800;font-size:14px;color:#174C4B">Δείτε και τους 181 τόπους →</a></div></section>''')
    h.append(recipes(m,'Τι να φάτε','εδώ','Έχετε μια συνταγή από τον Έβρο;'))
    nb=nbcards(m,[('img',B+'4b6201006dd02a4bc2bf5a3808864871','Α. Μακεδονία &amp; Θράκη','Η περιφέρεια'),('map',amth_svg('ΡΟΔΟΠΗΣ'),'Ροδόπη','Νομός · δυτικά'),('all','','Οι 13 περιφέρειες','Όλος ο οδηγός')])
    h.append(f'<section style="max-width:1200px;margin:0 auto;padding:{"48px 16px 56px" if m else "80px 40px 96px"}"><p style="{EY}">Συνεχίστε το ταξίδι</p>{H2(m,"Δίπλα","σας")}<div style="display:grid;grid-template-columns:{"1fr" if m else "1fr 1fr 1fr"};gap:16px">{nb}</div></section>')
    h.append(foot());return ''.join(h)

# =============== ΔΗΜΟΣ ===============
def dimos(m):
    h=head(m,'Δήμος v5')
    dots=[(n,lo,la,p,'') for n,t,p,la,lo in SOU]
    right=f'<p style="{EY};font-size:11px;margin-bottom:6px">33 τόποι · ο κύκλος δείχνει το μέγεθος</p><div style="max-width:{300 if m else 340}px;margin:0 auto">{evros_svg("Σουφλίου",False,dots,SB,("Σουφλί","Τυχερό","Μεγάλο Δέρειο","Δαδιά"))}</div>'
    h.append(hero(m,['Εξερευνήστε','Α. Μακεδονία &amp; Θράκη','Έβρος','Δήμος Σουφλίου'],'Δήμος · Νομός Έβρου','Δήμος <span style="color:#D29A48">Σουφλίου</span>','Από το Σουφλί και το Τυχερό ως τα χωριά του δάσους της Δαδιάς. <em style="color:#A9BDB8">(εισαγωγή προς έγκριση)</em>',[('Οι 33 τόποι ↓',GOLD),('Στον χάρτη',LINE)],right,None,600))
    h.append(stats(m,[('Έκταση','1.331 τ.χλμ.'),('Οικισμοί','33'),('Κωμοπόλεις','2'),('Χωριά','24'),('Μεγαλύτερος τόπος','Σουφλί')]))
    h.append(prog(m,'Ο οδηγός του δήμου γράφεται',[(True,'Οι τόποι του δήμου','33 οικισμοί στον χάρτη'),(False,'Τι να δείτε','Ξέρετε την περιοχή; Γράψτε μας'),(False,'Τι να φάτε','Τοπικά πιάτα και προϊόντα')],34))
    def grp(t,label):
        items=[r for r in SOU if r[1]==t]
        li=''.join(f'<a href="#" style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:11px 14px;border-radius:12px;background:#FAF8F2;border:1px solid #E7E2D5;text-decoration:none"><strong style="font-size:15px;color:#174C4B">{r[0]}</strong><span style="font-size:12px;color:#58615E;white-space:nowrap">{("≈ "+fmt(r[2])) if r[2] else "—"}</span></a>' for r in items)
        return f'<div style="display:flex;flex-direction:column;gap:10px"><p style="margin:0;font-size:13px;font-weight:800;color:#174C4B">{label} <span style="color:#A8461A">{len(items)}</span></p><div style="display:grid;grid-template-columns:{"1fr 1fr" if m else "repeat(4,minmax(0,1fr))"};gap:8px">{li}</div></div>'
    chips=''.join(f'<span style="padding:9px 14px;border-radius:999px;{"background:#174C4B;color:#F6F2E9" if i==0 else "background:#FAF8F2;border:1px solid #E7E2D5;color:#174C4B"};font-size:13px;font-weight:800">{t}</span>' for i,t in enumerate(['Όλοι 33','Κωμοπόλεις 2','Χωριά 24','Οικισμοί 7']))
    h.append(f'''<section style="max-width:1200px;margin:0 auto;padding:{"48px 16px 0" if m else "80px 40px 0"}"><p style="{EY}">Πόλεις &amp; χωριά</p>{H2(m,"Οι 33","τόποι")}
<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:22px">{chips}<span style="flex:1 1 220px;display:flex;align-items:center;gap:8px;padding:9px 14px;border-radius:999px;background:#FAF8F2;border:1px solid #E7E2D5;font-size:13px;color:#58615E">🔍 Βρείτε έναν τόπο…</span></div>
<div style="display:flex;flex-direction:column;gap:22px">{grp('t','Κωμοπόλεις')}{grp('v','Χωριά')}{grp('h','Μικροί οικισμοί')}</div>
<p style="margin:16px 0 0;font-size:12px;color:#58615E">Κάτοικοι κατά προσέγγιση (απογραφή). «—» όπου δεν υπάρχει στοιχείο.</p></section>''')
    h.append(recipes(m,'Τι να φάτε','στην περιοχή','Έχετε μια συνταγή από το Σουφλί;'))
    nbm=[('map',evros_svg(n),'Δήμος '+n,'Γειτονικός δήμος') for n in ['Διδυμοτείχου','Αλεξανδρούπολης']]
    nb=nbcards(m,nbm+[('all','','Νομός Έβρου','Πίσω στον νομό · 5 δήμοι')])
    h.append(f'<section style="max-width:1200px;margin:0 auto;padding:{"48px 16px 56px" if m else "80px 40px 96px"}"><p style="{EY}">Συνεχίστε το ταξίδι</p>{H2(m,"Δίπλα","σας")}<div style="display:grid;grid-template-columns:{"1fr" if m else "1fr 1fr 1fr"};gap:16px">{nb}</div></section>')
    h.append(foot());return ''.join(h)

# =============== ΟΙΚΙΣΜΟΣ ===============
def oikismos(m):
    h=head(m,'Οικισμός v5')
    me=(41.19417,26.30231)
    dots=[(n,lo,la,p,'me' if n=='Σουφλί' else '') for n,t,p,la,lo in SOU]
    right=f'<p style="{EY};font-size:11px;margin-bottom:6px">Πού βρίσκεται</p><div style="max-width:{300 if m else 330}px;margin:0 auto">{evros_svg("Σουφλίου",False,dots,SB,())}</div><p style="margin:8px 0 0;font-size:12px;color:#58615E;text-align:center">41,194° Β · 26,302° Α</p>'
    h.append(hero(m,['Εξερευνήστε','Έβρος','Δήμος Σουφλίου','Σουφλί'],'Κωμόπολη · Δήμος Σουφλίου · Νομός Έβρου','Σουφλί','Η μεγαλύτερη κωμόπολη του δήμου, με περίπου 4.258 κατοίκους. <em style="color:#A9BDB8">(ο οδηγός γράφεται)</em>',[('Οδηγίες στο Google Maps ↗',GOLD),('Τι είναι κοντά ↓',LINE)],right,amth_svg(),560))
    h.append(stats(m,[('Είδος','Κωμόπολη'),('Κάτοικοι','≈ 4.258'),('Δήμος','Σουφλίου'),('Νομός','Έβρου'),('Στα λατινικά','Soufli')]))
    # CTA card instead of progress
    h.append(f'''<section style="max-width:1200px;margin:0 auto;padding:{"36px 16px 0" if m else "56px 40px 0"}"><div style="display:flex;{"flex-direction:column;gap:16px" if m else "gap:32px;align-items:center"};padding:{"22px 18px" if m else "30px 34px"};border-radius:22px;background:#174C4B;color:#F6F2E9">
<div style="flex:1;display:flex;flex-direction:column;gap:8px"><p style="{EY};color:#D29A48">Ο οδηγός για το Σουφλί</p><h2 class="disp" style="margin:0;font-size:{28 if m else 36}px;line-height:.95">Ξέρετε το Σουφλί καλύτερα από εμάς;</h2><p style="margin:0;font-size:15px;line-height:1.55;color:#B9CBC6">Τι αξίζει να δει κανείς, πού να φάει, ποιο πανηγύρι να μη χάσει, τι φτιάχνουν στα σπίτια. Γράψτε μας και θα μπει στη σελίδα.</p></div>
<div style="display:flex;flex-direction:column;gap:10px;{"" if m else "flex:0 0 300px"}"><a href="#" style="padding:14px 20px;border-radius:999px;background:#D29A48;color:#123C3B;font-weight:800;font-size:15px;text-decoration:none;text-align:center">Προτείνετε κάτι από εδώ →</a><a href="#" style="padding:14px 20px;border-radius:999px;border:1.5px solid rgba(246,242,233,.5);color:#F6F2E9;font-weight:800;font-size:15px;text-decoration:none;text-align:center">Στείλτε μια συνταγή του τόπου</a></div></div></section>''')
    near=sorted([(km(me,(la,lo)),n,t,p) for n,t,p,la,lo in SOU if n!='Σουφλί'])[:6]
    nc=''.join(f'<a href="#" style="display:flex;flex-direction:column;gap:6px;padding:16px;border-radius:18px;background:#FAF8F2;border:1px solid #E7E2D5;text-decoration:none"><span style="font-family:\'Fira Sans Extra Condensed\',sans-serif;font-weight:800;font-size:30px;line-height:1;color:#D97745">{d:.0f}<span style="font-size:16px"> χλμ.</span></span><strong style="font-size:16px;color:#174C4B">{n}</strong><span style="font-size:12px;color:#58615E">{TY[t]}{(" · ≈ "+fmt(p)) if p else ""}</span></a>' for d,n,t,p in near)
    h.append(f'''<section style="max-width:1200px;margin:0 auto;padding:{"48px 16px 0" if m else "80px 40px 0"}" id="konta"><p style="{EY}">Σε απόσταση αναπνοής</p>{H2(m,"Κοντά στο","Σουφλί")}
<div style="display:grid;grid-template-columns:{"1fr 1fr" if m else "repeat(6,minmax(0,1fr))"};gap:12px">{nc}</div>
<p style="margin:14px 0 0;font-size:12px;color:#58615E">Απόσταση σε ευθεία γραμμή.</p></section>''')
    h.append(recipes(m,'Τι να φάτε','στην περιοχή','Έχετε μια συνταγή από το Σουφλί;'))
    nb=nbcards(m,[('map',evros_svg('Σουφλίου'),'Δήμος Σουφλίου','Όλοι οι 33 τόποι του δήμου'),('map',amth_svg('ΕΒΡΟΥ'),'Νομός Έβρου','5 δήμοι · 181 τόποι'),('img',B+'4b6201006dd02a4bc2bf5a3808864871','Α. Μακεδονία &amp; Θράκη','Η περιφέρεια')])
    h.append(f'<section style="max-width:1200px;margin:0 auto;padding:{"48px 16px 56px" if m else "80px 40px 96px"}"><p style="{EY}">Συνεχίστε το ταξίδι</p>{H2(m,"Γύρω","από εδώ")}<div style="display:grid;grid-template-columns:{"1fr" if m else "1fr 1fr 1fr"};gap:16px">{nb}</div></section>')
    h.append(foot());return ''.join(h)

P=S+'g4canvas/project/'
for name,fn in [('Nomos',nomos),('Dimos',dimos),('Oikismos',oikismos)]:
    open(P+name+'.dc.html','w').write(fn(False)); open(P+name+'Mobile.dc.html','w').write(fn(True))
