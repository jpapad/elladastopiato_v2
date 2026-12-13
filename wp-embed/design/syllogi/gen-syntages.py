# Σχέδιο σελίδας «Συνταγές» (/syntages/) — 3 artboards για τον καμβά WzZJPH8cCrAbZuDWtdzxdu
import json, re, sys, os
OUT = sys.argv[1]
B = '/_blob/'
IMG = dict(agrio='97604317005eff2fd67fc76cc7aac93a', batsara='48569ad1dc7ccc04249f53f684bc1fa1', giaprakia='ee7d4e1abf57b27201540ff016ef87ee',
  karvavitsa='d1f9cf108b63cf7d0e24069267aac3ff', kouloura='d6c3702a7a18a49f161e301fdbb34e1e', lalaggia='8c1b2d34f3c93af2b7a9506c39de03ba',
  mpampo='e6b587d571e6f399ca60b8e225509158', msoura='231e90014e134ed70373df063ac2fd88', pichti='4dd6ce11742bb24a76c125e3c8ffc5e4',
  platsenta='4cb18c21411c210995a4665d6830473c', poutrida='b3b1204fab92646b51f11462dea8a5bb', sarmades='08670d9437a471a89f4cfa4b6a181823',
  spargana='f2ef044de90d4cb51c772c5b85a3941c', ntakos='8e28534ee097b01c17137bfffb719406')
AMTH, KM, DM, BA, IP, IO, PE, KR, DE = 'Ανατολική Μακεδονία και Θράκη','Κεντρική Μακεδονία','Δυτική Μακεδονία','Βόρειο Αιγαίο','Ήπειρος','Ιόνια Νησιά','Πελοπόννησος','Κρήτη','Δυτική Ελλάδα'
SHORT = {AMTH:'Α. Μακεδονία & Θράκη', KM:'Κ. Μακεδονία', DM:'Δ. Μακεδονία', BA:'Β. Αιγαίο', IP:'Ήπειρος', IO:'Ιόνια', PE:'Πελοπόννησος', KR:'Κρήτη', DE:'Δ. Ελλάδα'}
# key, τίτλος, κατηγορία, περιφέρεια, χρόνος, δυσκολία, αναμονή, διατροφή
R = [
 ('karvavitsa','Καρβαβίτσα Θράκης','Κυρίως',AMTH,'6 ώρες 30 λ.',3,'','Χωρίς γλουτένη'),
 ('msoura','Μσούρα του Μελισσοχωρίου','Κυρίως',KM,'7 ώρες',3,'+ 2½ ώρες στράγγισμα',''),
 ('giaprakia','Γιαπράκια Κοζάνης','Κυρίως',DM,'1 ώρα 55 λ.',2,'',''),
 ('pichti','Πηχτή Σάμου','Ορεκτικά',BA,'3 ώρες 20 λ.',2,'+ 6 ώρες πήξιμο','Χωρίς γλουτένη'),
 ('agrio','Αγριογούρουνο σαλμί','Κυρίως',IP,'2 ώρες 45 λ.',2,'+ 24 ώρες μαρινάρισμα',''),
 ('mpampo','Μπάμπω Θράκης','Κυρίως',AMTH,'3 ώρες 10 λ.',3,'+ 8 ώρες μούλιασμα','Χωρίς γλουτένη'),
 ('platsenta','Πλατσέντα της Λέσβου','Γλυκά',BA,'1 ώρα 45 λ.',2,'+ 3 ώρες','Χορτοφαγικό'),
 ('batsara','Μπατσάρα Ηπείρου','Πίτες',IP,'1 ώρα 30 λ.',1,'','Vegan'),
 ('poutrida','Πουτρίδα Κεφαλονιάς','Κυρίως',IO,'1 ώρα 50 λ.',1,'','Χωρίς γλουτένη'),
 ('sarmades','Σαρμάδες Καστοριάς','Κυρίως',DM,'2 ώρες 15 λ.',2,'','Χωρίς γλουτένη'),
 ('spargana','Σπάργανα Ζαγορίου','Γλυκά',IP,'55 λεπτά',1,'','Vegan'),
 ('lalaggia','Λαλάγγια της Μάνης','Γλυκά',PE,'1 ώρα 10 λ.',2,'+ 2 ώρες φούσκωμα','Χορτοφαγικό'),
 ('kouloura','Ζακυνθινή χριστουγεννιάτικη κουλούρα','Γλυκά',IO,'2 ώρες 10 λ.',2,'','Χορτοφαγικό'),
 ('ntakos','Ντάκος','Σαλάτες',KR,'10 λεπτά',1,'','Χορτοφαγικό'),
 (None,'Μακαρόνια με τυριά στο φούρνο','Κυρίως',DE,'1 ώρα',1,'','Χορτοφαγικό'),
 (None,'Πλεξούδες με κόκκινη σάλτσα, αντζούγιες και ελιές','Κυρίως',AMTH,'30 λεπτά',1,'',''),
]
DIFF = {1:'Εύκολη',2:'Μέτρια',3:'Απαιτητική'}
D = json.load(open(os.path.join(os.path.dirname(__file__), '../../wordpress-plugin/ellada-map/public/regions-mini.json')))
def pts(p):
    n = [float(x) for x in re.findall(r'-?\d+\.?\d*', p)]
    return n[0::2], n[1::2]
CNT = {}
for r in R: CNT[r[3]] = CNT.get(r[3], 0) + 1
NUDGE = {AMTH:(4,2), KM:(-6,4), IO:(-6,10), BA:(4,10), PE:(0,6), KR:(0,0), DE:(-2,4)}
def gmap(sel=None):
    o = f'<svg viewBox="{D["viewBox"]}" aria-hidden="true" style="display:block;width:100%;height:auto">'
    for k, p in D['regions'].items():
        on = k in CNT
        fill = '#D97745' if (on and (sel is None or sel == k)) else ('#E7B89A' if on else '#D7DFD8')
        o += f'<path d="{p}" fill="{fill}" fill-opacity="{".9" if on else "1"}" stroke="#FAF8F2" stroke-width=".8"/>'
    for k, n in CNT.items():
        xs, ys = pts(D['regions'][k]); dx, dy = NUDGE.get(k, (0, 0))
        x = (min(xs)+max(xs))/2+dx; y = (min(ys)+max(ys))/2+dy
        o += f'<circle cx="{x:.1f}" cy="{y:.1f}" r="8" fill="#174C4B" stroke="#FAF8F2" stroke-width="1.6"/><text x="{x:.1f}" y="{y+3.6:.1f}" text-anchor="middle" font-family="Fira Sans, sans-serif" font-weight="700" font-size="10" fill="#F6F2E9">{n}</text>'
    return o + '</svg>'
def regmini(k):
    xs, ys = pts(D['regions'][k]); pad = 4
    vb = f'{min(xs)-pad:.1f} {min(ys)-pad:.1f} {max(xs)-min(xs)+2*pad:.1f} {max(ys)-min(ys)+2*pad:.1f}'
    return f'<svg viewBox="{vb}" aria-hidden="true" style="display:block;width:46%;height:auto;max-height:70%"><path d="{D["regions"][k]}" fill="#D97745" fill-opacity=".9" stroke="#F6F2E9" stroke-width=".6"/></svg>'

STAR = lambda s, c='#D29A48', op=1: f'<svg width="{s}" height="{s}" viewBox="0 0 24 24" aria-hidden="true" style="display:block;opacity:{op}"><path d="M12 0l2.4 9.6L24 12l-9.6 2.4L12 24l-2.4-9.6L0 12l9.6-2.4z" fill="{c}"/></svg>'
DOTS = lambda d: '<span style="display:inline-flex;gap:3px;vertical-align:middle">' + ''.join(f'<span style="width:6px;height:6px;border-radius:50%;background:{"#D97745" if i < d else "#D7DFD8"}"></span>' for i in range(3)) + '</span>'
DISP = "font-family:'Fira Sans Extra Condensed',sans-serif;font-weight:800"
EY = 'margin:0;font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase'
HEAD = '''<!doctype html>
<html lang="el">
<head>
<meta charset="utf-8">
<title>%s</title>
<script src="./support.js"></script>
</head>
<body>
<x-dc>
<helmet>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fira+Sans+Extra+Condensed:wght@700;800&amp;family=Fira+Sans:wght@400;500;600;700&amp;display=swap">
<style>
body{margin:0}
a{color:#174C4B}
</style>
</helmet>
'''
FOOT = '''</x-dc>
<script type="text/x-dc" data-dc-script data-props='{"$preview":{"width":%d,"height":%d}}'>
class Component extends DCLogic {
renderVals() { return {}; }
}
</script>
</body>
</html>
'''
HEART = '<span aria-label="Αποθήκευση" style="position:absolute;right:12px;top:12px;width:34px;height:34px;border-radius:50%;background:rgba(250,248,242,.94);display:grid;place-items:center;color:#174C4B;font-size:16px">♡</span>'
def media(r, h):
    if r[0]:
        return f'<img src="{B}{IMG[r[0]]}" alt="" style="width:100%;height:100%;object-fit:cover;display:block">'
    return f'<div style="width:100%;height:100%;background:#174C4B;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px">{regmini(r[3])}<span style="font-size:11px;letter-spacing:.12em;font-weight:700;color:#A9BDB8">ΦΩΤΟΓΡΑΦΙΑ ΣΥΝΤΟΜΑ</span></div>'
def meta(r, small=False):
    rest = f'<span style="color:#A8461A;font-weight:600"> {r[6]}</span>' if r[6] else ''
    return f'<span style="font-size:{13 if small else 14}px;color:#58615E;line-height:1.4">⏱ {r[4]}{rest}</span><span style="font-size:13px;color:#58615E;display:flex;align-items:center;gap:8px">{DOTS(r[5])} {DIFF[r[5]]}</span>'
def card(r):
    diet = f'<span style="position:absolute;left:12px;top:12px;padding:5px 10px;border-radius:999px;background:#F6F2E9;color:#174C4B;font-size:12px;font-weight:700">{r[7]}</span>' if r[7] else ''
    return (f'<article style="background:#FAF8F2;border-radius:20px;overflow:hidden;box-shadow:0 18px 36px -26px rgba(18,60,59,.45);display:flex;flex-direction:column">'
            f'<div style="position:relative;height:210px">{media(r,210)}{diet}{HEART}<span style="position:absolute;left:12px;bottom:12px;padding:5px 10px;border-radius:999px;background:rgba(23,76,75,.92);color:#F6F2E9;font-size:12px;font-weight:700">{SHORT[r[3]]}</span></div>'
            f'<div style="padding:16px 18px 18px;display:flex;flex-direction:column;gap:6px"><span style="font-size:12px;font-weight:700;letter-spacing:.1em;color:#A8461A;text-transform:uppercase">{r[2]}</span><b style="font-size:18px;line-height:1.25;color:#343B39">{r[1]}</b>{meta(r)}</div></article>')
def row_m(r):
    return (f'<article style="position:relative;display:flex;gap:12px;background:#FAF8F2;border-radius:16px;overflow:hidden;box-shadow:0 12px 24px -20px rgba(18,60,59,.5)">'
            f'<div style="flex:none;width:112px;min-height:112px">{media(r,112)}</div>'
            f'<div style="padding:10px 40px 10px 0;display:flex;flex-direction:column;gap:3px;min-width:0"><span style="font-size:11px;font-weight:700;letter-spacing:.1em;color:#A8461A;text-transform:uppercase">{r[2]} · {SHORT[r[3]]}</span><b style="font-size:16px;line-height:1.2;color:#343B39">{r[1]}</b>{meta(r, True)}</div>'
            f'<span style="position:absolute;right:8px;top:8px;color:#174C4B;font-size:17px">♡</span></article>')

CATS = [('Όλες',16,True),('Κυρίως',9,False),('Γλυκά',4,False),('Ορεκτικά',1,False),('Πίτες',1,False),('Σαλάτες',1,False)]
SEASON = ['Λάχανο','Πράσα','Κουνουπίδι','Σπανάκι','Πορτοκάλια','Ρόδια','Κάστανα']

def topbar(m):
    if m:
        return (f'<div style="background:#123C3B;color:#F6F2E9;padding:9px 16px;display:flex;align-items:center;gap:8px;font-size:12px">{STAR(12)}<span style="flex:1"><b>Χριστουγεννιάτικο τραπέζι</b> · <span style="color:#DDB06C">12 μέρες</span></span><span style="color:#A9BDB8">✕</span></div>'
                f'<div style="background:#174C4B;padding:12px 16px;display:flex;justify-content:space-between;align-items:center"><div style="{DISP};line-height:.9;font-size:18px;color:#F6F2E9">ΕΛΛΑΔΑ<br><span style="color:#D97745">ΣΤΟ ΠΙΑΤΟ</span></div><div style="display:flex;gap:4px;color:#F6F2E9;font-size:18px"><span style="width:40px;height:40px;display:grid;place-items:center">👤</span><span style="width:40px;height:40px;display:grid;place-items:center">⌕</span><span style="width:40px;height:40px;display:grid;place-items:center">☰</span></div></div>')
    return (f'<div style="background:#123C3B;color:#F6F2E9;height:40px;display:flex;align-items:center;justify-content:center;gap:14px;font-size:13px">{STAR(12)}<span><b>Το χριστουγεννιάτικο τραπέζι:</b> 13 συνταγές από όλη την Ελλάδα</span><span style="padding:3px 10px;border-radius:999px;border:1px solid #2C6866;color:#DDB06C;font-size:12px;font-weight:700">12 μέρες ως τα Χριστούγεννα</span></div>'
            f'<div style="background:#174C4B;height:64px;padding:0 64px;display:flex;align-items:center;justify-content:space-between"><div style="{DISP};line-height:.9;font-size:18px;color:#F6F2E9">ΕΛΛΑΔΑ<br><span style="color:#D97745">ΣΤΟ ΠΙΑΤΟ</span></div><div style="display:flex;gap:28px;color:#D7DFD8;font-size:14px;font-weight:600"><span>Αρχική</span><span style="color:#F6F2E9;border-bottom:2px solid #D29A48;padding-bottom:4px">Συνταγές</span><span>Εξερευνήστε</span><span>Ήθη &amp; έθιμα</span></div><div style="display:flex;gap:8px"><span style="width:38px;height:38px;border-radius:10px;border:1px solid #2C6866;display:grid;place-items:center;color:#F6F2E9">👤</span><span style="width:38px;height:38px;border-radius:10px;border:1px solid #2C6866;display:grid;place-items:center;color:#F6F2E9">⌕</span></div></div>')

def now_cards(m):
    w = '' if m else 'flex:1;'
    col = (f'<a href="#" style="{w}position:relative;display:flex;flex-direction:column;justify-content:flex-end;min-height:{190 if m else 230}px;border-radius:22px;overflow:hidden;text-decoration:none;color:#F6F2E9;background:#123C3B">'
           f'<div style="position:absolute;inset:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-template-rows:repeat(2,minmax(0,1fr));gap:2px">' + ''.join(f'<img src="{B}{IMG[k]}" alt="" style="width:100%;height:100%;object-fit:cover;display:block">' for k in ['msoura','kouloura','spargana','pichti']) + '</div>'
           f'<span style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(18,60,59,.1) 20%,rgba(18,60,59,.95) 78%)"></span>'
           f'<div style="position:relative;padding:18px 20px;display:flex;flex-direction:column;gap:4px"><span style="align-self:flex-start;display:inline-flex;gap:6px;align-items:center;padding:4px 10px;border-radius:999px;background:#D29A48;color:#123C3B;font-size:12px;font-weight:700">{STAR(10,"#123C3B")}Συλλογή</span><b style="{DISP};font-size:28px;line-height:1">Χριστουγεννιάτικο τραπέζι</b><span style="font-size:14px;color:#D7DFD8">13 συνταγές · 7 περιφέρειες · 7 έθιμα →</span></div></a>')
    fast = (f'<a href="#" style="{w}display:flex;flex-direction:column;gap:10px;padding:20px;border-radius:22px;background:#174C4B;color:#F6F2E9;text-decoration:none;min-height:{0 if m else 230}px">'
            f'<p style="{EY};color:#DDB06C;font-size:11px">Αυτές τις μέρες</p><b style="{DISP};font-size:28px;line-height:1">Σαραντάμερο</b>'
            f'<span style="font-size:14px;line-height:1.5;color:#D7DFD8">Η νηστεία των Χριστουγέννων: όσπρια, λαδερά και πίτες με χόρτα.</span>'
            f'<span style="margin-top:auto;align-self:flex-start;padding:9px 14px;border-radius:999px;background:#F6F2E9;color:#174C4B;font-weight:700;font-size:14px">Νηστίσιμες συνταγές · 2 →</span></a>')
    chips = ''.join(f'<span style="padding:6px 11px;border-radius:999px;background:#FAF8F2;border:1px solid #E7E2D5;font-size:13px;color:#343B39">{"<b style=&quot;color:#D97745&quot;>●</b> " if s in ("Λάχανο","Πράσα") else ""}{s}</span>' for s in SEASON)
    seas = (f'<div style="{w}display:flex;flex-direction:column;gap:12px;padding:20px;border-radius:22px;background:#EFE8D8;min-height:{0 if m else 230}px;position:relative;overflow:hidden">'
            f'<span style="position:absolute;right:-6px;bottom:-18px;{DISP};font-size:110px;line-height:1;color:#E4DAC4">ΔΕΚ</span>'
            f'<p style="{EY};color:#A8461A;font-size:11px;position:relative">Στον πάγκο τον Δεκέμβριο</p><div style="display:flex;flex-wrap:wrap;gap:6px;position:relative">{chips}</div>'
            f'<span style="margin-top:auto;font-size:13px;color:#58615E;position:relative"><b style="color:#D97745">●</b> = έχουμε συνταγή · <a href="#" style="font-weight:700;color:#A8461A;text-decoration:none">Με λάχανο & πράσο: 4 →</a></span></div>')
    if m:
        return f'<div style="display:flex;flex-direction:column;gap:10px">{col}<div style="display:flex;gap:10px;overflow:hidden;margin-right:-16px"><div style="flex:none;width:280px;display:flex">{fast}</div><div style="flex:none;width:280px;display:flex">{seas}</div></div></div>'
    return f'<div style="display:flex;gap:20px;align-items:stretch"><div style="flex:1.25;display:flex">{col}</div>{fast}{seas}</div>'

def desktop():
    h = [HEAD % 'Σελίδα «Συνταγές» · υπολογιστής', '<div style="width:1280px;box-sizing:border-box;background:#F6F2E9;color:#343B39;font-family:\'Fira Sans\',sans-serif;display:flex;flex-direction:column">\n', topbar(False)]
    reg = ''.join(f'<span style="display:inline-flex;align-items:center;gap:6px;padding:6px 10px 6px 6px;border-radius:999px;background:#FAF8F2;border:1px solid #E7E2D5;font-size:13px;color:#343B39"><b style="width:20px;height:20px;border-radius:50%;background:#174C4B;color:#F6F2E9;font-size:11px;display:grid;place-items:center">{n}</b>{SHORT[k]}</span>' for k, n in sorted(CNT.items(), key=lambda x: -x[1]))
    h.append(f'''<section style="padding:48px 64px 32px;display:flex;gap:48px;align-items:center">
<div style="flex:1;display:flex;flex-direction:column;gap:16px">
<h1 style="margin:0;{DISP};font-size:88px;line-height:.85;text-transform:uppercase;color:#174C4B">Συνταγές</h1>
<p style="margin:0;font-size:18px;line-height:1.55;color:#58615E;max-width:600px">Συνταγές από κάθε γωνιά της Ελλάδας, όπως τις μαγειρεύουν στον τόπο τους: με τα υλικά της εποχής, τα μυστικά της γιαγιάς και τις ιστορίες τους.</p>
<div style="display:flex;align-items:center;gap:10px;max-width:620px;padding:8px 8px 8px 20px;border-radius:999px;background:#FAF8F2;border:1.5px solid #D7DFD8;box-shadow:0 14px 28px -22px rgba(18,60,59,.5)"><span style="color:#174C4B;font-size:18px">⌕</span><span style="flex:1;font-size:16px;color:#58615E">Συνταγή, υλικό ή τόπος — π.χ. «λάχανο», «Ήπειρος»</span><span style="padding:11px 20px;border-radius:999px;background:#174C4B;color:#F6F2E9;font-weight:700;font-size:15px">Αναζήτηση</span></div>
<p style="margin:4px 0 0;font-size:14px;color:#58615E"><b style="color:#174C4B">16 συνταγές</b> από <b style="color:#174C4B">9 περιφέρειες</b> · νέες κάθε εβδομάδα</p></div>
<div style="flex:0 0 360px;display:flex;flex-direction:column;gap:10px"><div style="background:#FAF8F2;border-radius:24px;padding:20px;box-shadow:0 24px 48px -32px rgba(18,60,59,.5)">{gmap()}</div><span style="font-size:13px;color:#58615E;text-align:center">Πατήστε μια περιφέρεια για να δείτε τις συνταγές της</span></div></section>''')
    h.append(f'<section style="padding:8px 64px 0;display:flex;flex-direction:column;gap:14px"><div style="display:flex;align-items:baseline;gap:12px"><p style="{EY};color:#A8461A">Τώρα στην κουζίνα</p><span style="font-size:13px;color:#58615E">αλλάζει με την εποχή</span></div>{now_cards(False)}</section>')
    tabs = ''.join(f'<span style="padding:10px 16px;border-radius:999px;font-size:15px;font-weight:600;{"background:#174C4B;color:#F6F2E9" if on else "color:#174C4B"}">{n} <span style="opacity:.7;font-weight:500">{c}</span></span>' for n, c, on in CATS)
    dd = ''.join(f'<span style="padding:9px 14px;border-radius:999px;border:1px solid {"#174C4B" if a else "#D7DFD8"};background:{"#D7DFD8" if a else "#FAF8F2"};font-size:14px;color:#174C4B;font-weight:{700 if a else 500}">{t} ▾</span>' for t, a in [('Περιφέρεια', False), ('Διατροφή', False), ('Χρόνος', False)])
    h.append(f'''<section style="padding:56px 64px 0;display:flex;flex-direction:column;gap:18px">
<div style="display:flex;align-items:flex-end;justify-content:space-between"><h2 style="margin:0;{DISP};font-size:44px;line-height:1;color:#174C4B">Όλες οι συνταγές</h2><span style="font-size:14px;color:#58615E">Ταξινόμηση: <b style="color:#174C4B">Νεότερες ▾</b></span></div>
<div style="position:relative;padding:8px;border-radius:999px;background:#FAF8F2;box-shadow:0 16px 32px -24px rgba(18,60,59,.55);display:flex;align-items:center;justify-content:space-between"><div style="display:flex;gap:4px;background:#EEEAE0;border-radius:999px;padding:4px">{tabs}</div><div style="display:flex;gap:8px">{dd}</div></div>
<div style="display:flex;align-items:center;gap:8px;font-size:14px;color:#58615E"><span>Επιλεγμένα:</span><span style="padding:6px 12px;border-radius:999px;background:#D97745;color:#fff;font-weight:700;font-size:13px">Χωρίς γλουτένη ×</span><span style="font-weight:700;color:#A8461A">Καθαρισμός</span><span style="margin-left:auto">16 συνταγές</span></div>
<div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px">{"".join(card(r) for r in R[:6])}</div>
<div style="display:flex;align-items:center;gap:24px;padding:22px 28px;border-radius:22px;background:#FAF8F2;border:1px solid #E7E2D5"><span style="flex:none;width:52px;height:52px;border-radius:50%;background:#174C4B;display:grid;place-items:center">{STAR(20)}</span><div style="flex:1;display:flex;flex-direction:column;gap:2px"><b style="font-size:18px;color:#174C4B">Ψάχνετε κάτι γρήγορο;</b><span style="font-size:14px;color:#58615E">Ντάκος σε 10 λεπτά, πλεξούδες σε 30, μπατσάρα σε 1½ ώρα.</span></div><span style="padding:10px 16px;border-radius:999px;border:1.5px solid #174C4B;color:#174C4B;font-weight:700;font-size:14px">Έως 1 ώρα · 4 →</span></div>
<div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px">{"".join(card(r) for r in R[6:])}</div>
<p style="margin:4px 0 0;text-align:center;font-size:14px;color:#58615E">Είδατε και τις 16 συνταγές · όλες σε μία σελίδα, χωρίς «Επόμενες»</p></section>''')
    h.append(f'''<section style="padding:56px 64px 72px"><div style="display:flex;align-items:center;gap:32px;padding:32px 40px;border-radius:28px;background:#FAF8F2;border:1px solid #E7E2D5;box-shadow:0 24px 48px -36px rgba(18,60,59,.5)">
<div style="flex:none;width:84px;height:84px;border-radius:50%;background:#D97745;display:grid;place-items:center;color:#FFF9F2;{DISP};font-size:40px">✎</div>
<div style="flex:1;display:flex;flex-direction:column;gap:6px"><p style="{EY};color:#A8461A">Από τη δική σας κουζίνα</p><b style="{DISP};font-size:36px;line-height:1;color:#174C4B">Έχετε μια συνταγή του τόπου σας;</b><span style="font-size:16px;color:#58615E">Στείλτε τη όπως τη φτιάχνετε· τα υπόλοιπα θα τα γράψουμε μαζί, με το όνομά σας αν θέλετε.</span></div>
<span style="flex:none;padding:14px 22px;border-radius:999px;background:#D97745;color:#123C3B;font-weight:700;font-size:15px">Στείλτε τη συνταγή →</span></div></section>''')
    h.append('<div style="padding:18px 64px;background:#E7E2D5;color:#58615E;font-size:13px;text-align:center">Από εδώ και κάτω: το footer όπως είναι σήμερα.</div></div>\n')
    return ''.join(h) + FOOT % (1280, 3500)

def mobile():
    h = [HEAD % 'Σελίδα «Συνταγές» · κινητό', '<div style="width:390px;box-sizing:border-box;background:#F6F2E9;color:#343B39;font-family:\'Fira Sans\',sans-serif;display:flex;flex-direction:column">\n', topbar(True)]
    h.append(f'''<section style="padding:24px 16px 8px;display:flex;flex-direction:column;gap:12px">
<h1 style="margin:0;{DISP};font-size:60px;line-height:.85;text-transform:uppercase;color:#174C4B">Συνταγές</h1>
<p style="margin:0;font-size:15px;line-height:1.5;color:#58615E">Από κάθε γωνιά της Ελλάδας, όπως τις μαγειρεύουν στον τόπο τους.</p>
<div style="display:flex;align-items:center;gap:8px;padding:6px 6px 6px 16px;border-radius:999px;background:#FAF8F2;border:1.5px solid #D7DFD8"><span style="color:#174C4B">⌕</span><span style="flex:1;font-size:14px;color:#58615E">Συνταγή, υλικό ή τόπος</span><span style="padding:9px 14px;border-radius:999px;background:#174C4B;color:#F6F2E9;font-weight:700;font-size:13px">Βρες</span></div>
<p style="margin:0;font-size:13px;color:#58615E"><b style="color:#174C4B">16 συνταγές</b> από <b style="color:#174C4B">9 περιφέρειες</b></p></section>''')
    h.append(f'<section style="padding:12px 16px 0;display:flex;flex-direction:column;gap:10px;overflow:hidden"><p style="{EY};color:#A8461A;font-size:11px">Τώρα στην κουζίνα</p>{now_cards(True)}</section>')
    tabs = ''.join(f'<span style="flex:none;padding:8px 13px;border-radius:999px;font-size:14px;font-weight:600;{"background:#174C4B;color:#F6F2E9" if on else "background:#FAF8F2;color:#174C4B;border:1px solid #E7E2D5"}">{n} <span style="opacity:.7">{c}</span></span>' for n, c, on in CATS)
    h.append(f'''<div style="margin-top:28px;padding:0 16px"><h2 style="margin:0;{DISP};font-size:32px;line-height:1;color:#174C4B">Όλες οι συνταγές</h2></div>
<div style="margin-top:10px;padding:10px 16px;background:#F6F2E9;box-shadow:0 8px 16px -14px rgba(18,60,59,.6);display:flex;flex-direction:column;gap:8px">
<div style="display:flex;gap:6px;overflow:hidden">{tabs}</div>
<div style="display:flex;gap:6px;align-items:center"><span style="padding:8px 14px;border-radius:999px;background:#FAF8F2;border:1.5px solid #174C4B;color:#174C4B;font-weight:700;font-size:13px">⚙ Φίλτρα · 1</span><span style="padding:7px 11px;border-radius:999px;background:#D97745;color:#fff;font-weight:700;font-size:12px">Χωρίς γλουτένη ×</span><span style="margin-left:auto;font-size:12px;color:#58615E">Νεότερες ▾</span></div></div>''')
    rows = ''.join(row_m(r) for r in R[:6])
    rows += f'<div style="display:flex;align-items:center;gap:12px;padding:14px 16px;border-radius:16px;background:#FAF8F2;border:1px solid #E7E2D5"><span style="flex:none;width:38px;height:38px;border-radius:50%;background:#174C4B;display:grid;place-items:center">{STAR(15)}</span><div style="flex:1;display:flex;flex-direction:column"><b style="font-size:15px;color:#174C4B">Ψάχνετε κάτι γρήγορο;</b><span style="font-size:13px;color:#58615E">4 συνταγές έως 1 ώρα →</span></div></div>'
    rows += ''.join(row_m(r) for r in R[6:])
    h.append(f'<section style="padding:14px 16px 0;display:flex;flex-direction:column;gap:12px">{rows}</section>')
    h.append(f'<section style="padding:28px 16px 36px"><div style="padding:20px;border-radius:20px;background:#FAF8F2;border:1px solid #E7E2D5;display:flex;flex-direction:column;gap:10px"><div style="display:flex;gap:12px;align-items:center"><span style="flex:none;width:46px;height:46px;border-radius:50%;background:#D97745;display:grid;place-items:center;color:#FFF9F2;font-size:22px">✎</span><b style="{DISP};font-size:26px;line-height:1;color:#174C4B">Έχετε μια συνταγή του τόπου σας;</b></div><span style="font-size:14px;line-height:1.45;color:#58615E">Στείλτε τη όπως τη φτιάχνετε· τα υπόλοιπα θα τα γράψουμε μαζί.</span><span style="padding:12px;border-radius:999px;background:#D97745;color:#123C3B;font-weight:700;text-align:center;font-size:14px">Στείλτε τη συνταγή →</span></div></section>')
    h.append('</div>\n')
    return ''.join(h) + FOOT % (390, 3550)

def sheet():
    h = [HEAD % 'Φίλτρα συνταγών · κινητό', '<div style="position:relative;width:390px;height:844px;box-sizing:border-box;background:#F6F2E9;font-family:\'Fira Sans\',sans-serif;overflow:hidden">\n']
    h.append(f'<div style="position:absolute;inset:0;padding:20px 16px;display:flex;flex-direction:column;gap:12px;opacity:.5">{"".join(row_m(r) for r in R[:4])}</div><div style="position:absolute;inset:0;background:rgba(18,60,59,.55)"></div>')
    def grp(t, items, sel):
        return f'<div style="display:flex;flex-direction:column;gap:8px"><b style="font-size:14px;color:#174C4B">{t}</b><div style="display:flex;flex-wrap:wrap;gap:6px">' + ''.join(f'<span style="padding:8px 12px;border-radius:999px;font-size:13px;{"background:#174C4B;color:#F6F2E9;font-weight:700" if i in sel else "background:#FAF8F2;border:1px solid #D7DFD8;color:#343B39"}">{i}</span>' for i in items) + '</div></div>'
    regs = ['Όλη η Ελλάδα'] + [f'{SHORT[k]} · {n}' for k, n in sorted(CNT.items(), key=lambda x: -x[1])]
    h.append(f'''<div style="position:absolute;left:0;right:0;bottom:0;height:640px;background:#F6F2E9;border-radius:24px 24px 0 0;padding:10px 18px 0;display:flex;flex-direction:column;gap:16px;box-shadow:0 -20px 40px -20px rgba(0,0,0,.4)">
<span style="align-self:center;width:44px;height:5px;border-radius:3px;background:#C9CFC9"></span>
<div style="display:flex;justify-content:space-between;align-items:center"><b style="{DISP};font-size:28px;color:#174C4B">Φίλτρα</b><span style="font-size:22px;color:#58615E">✕</span></div>
{grp('Περιφέρεια', regs, ['Όλη η Ελλάδα'])}
{grp('Διατροφή', ['Vegan · 2','Νηστίσιμο · 2','Χορτοφαγικό · 5','Χωρίς γλουτένη · 6'], ['Χωρίς γλουτένη · 6'])}
{grp('Χρόνος', ['Οποιοσδήποτε','Έως 30 λεπτά','Έως 1 ώρα'], ['Οποιοσδήποτε'])}
<div style="margin-top:auto;display:flex;gap:10px;padding:14px 0 22px;border-top:1px solid #E7E2D5"><span style="padding:14px 18px;border-radius:999px;color:#A8461A;font-weight:700;font-size:15px">Καθαρισμός</span><span style="flex:1;padding:14px;border-radius:999px;background:#174C4B;color:#F6F2E9;font-weight:700;text-align:center;font-size:15px">Δείτε 6 συνταγές</span></div></div>''')
    h.append('</div>\n')
    return ''.join(h) + FOOT % (390, 844)

os.makedirs(OUT, exist_ok=True)
open(os.path.join(OUT, 'Syntages.dc.html'), 'w').write(desktop())
open(os.path.join(OUT, 'SyntagesMobile.dc.html'), 'w').write(mobile())
open(os.path.join(OUT, 'SyntagesFiltra.dc.html'), 'w').write(sheet())
