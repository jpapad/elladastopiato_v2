# Σχέδιο σελίδας συλλογής «Χριστουγεννιάτικο τραπέζι» (197) — 2 artboards για τον καμβά WzZJPH8cCrAbZuDWtdzxdu
import json, re, sys, os
OUT = sys.argv[1]
B = '/_blob/'
IMG = dict(agrio='97604317005eff2fd67fc76cc7aac93a', batsara='48569ad1dc7ccc04249f53f684bc1fa1', giaprakia='ee7d4e1abf57b27201540ff016ef87ee',
  karvavitsa='d1f9cf108b63cf7d0e24069267aac3ff', kouloura='d6c3702a7a18a49f161e301fdbb34e1e', lalaggia='8c1b2d34f3c93af2b7a9506c39de03ba',
  mpampo='e6b587d571e6f399ca60b8e225509158', msoura='231e90014e134ed70373df063ac2fd88', pichti='4dd6ce11742bb24a76c125e3c8ffc5e4',
  platsenta='4cb18c21411c210995a4665d6830473c', poutrida='b3b1204fab92646b51f11462dea8a5bb', sarmades='08670d9437a471a89f4cfa4b6a181823',
  spargana='f2ef044de90d4cb51c772c5b85a3941c')
AMTH, KM, DM, BA, IP, IO, PE = 'Ανατολική Μακεδονία και Θράκη','Κεντρική Μακεδονία','Δυτική Μακεδονία','Βόρειο Αιγαίο','Ήπειρος','Ιόνια Νησιά','Πελοπόννησος'
SHORT = {AMTH:'Α. Μακεδονία & Θράκη', KM:'Κ. Μακεδονία', DM:'Δ. Μακεδονία', BA:'Β. Αιγαίο', IP:'Ήπειρος', IO:'Ιόνια', PE:'Πελοπόννησος'}
# key, τίτλος, course, τόπος, περιφέρεια, χρόνος, δυσκολία(1-3), αναμονή, περιγραφή
R = [
 ('pichti','Πηχτή Σάμου','arxi','Σάμος',BA,'3 ώρες 20 λ.',2,'+ 6 ώρες πήξιμο','Χοιρινό σε δροσερό ζελέ με σκόρδο, ξίδι και πολύ λεμόνι.'),
 ('batsara','Μπατσάρα Ηπείρου','arxi','Ήπειρος',IP,'1 ώρα 30 λ.',1,'','Χορτόπιτα χωρίς φύλλο, με καλαμποκάλευρο και μυρωδικά.'),
 ('msoura','Μσούρα του Μελισσοχωρίου','kyrio','Δήμος Ωραιοκάστρου',KM,'7 ώρες',3,'+ 2½ ώρες στράγγισμα','Χοιρινό, μοσχάρι και γεμιστό κοτόπουλο ψημένα για ώρες σε γάστρα, ανάμεσα σε στρώσεις πράσου.'),
 ('agrio','Αγριογούρουνο σαλμί','kyrio','Ιωάννινα',IP,'2 ώρες 45 λ.',2,'+ 24 ώρες μαρινάρισμα','Μαριναρισμένο σε κρασί και μυρωδικά, σε βελούδινη σάλτσα.'),
 ('giaprakia','Γιαπράκια Κοζάνης','kyrio','Κοζάνη',DM,'1 ώρα 55 λ.',2,'','Λαχανοντολμάδες με αρμιά, σε κόκκινη σάλτσα με μπούκοβο.'),
 ('sarmades','Σαρμάδες Καστοριάς','kyrio','Καστοριά',DM,'2 ώρες 15 λ.',2,'','Πιπεράτοι ντολμάδες με λάχανο τουρσί και χοιρινό κιμά.'),
 ('mpampo','Μπάμπω Θράκης','kyrio','Θράκη',AMTH,'3 ώρες 10 λ.',3,'+ 8 ώρες μούλιασμα','Έντερο γεμιστό με κρέας, συκωτάκια, ρύζι και πράσο.'),
 ('karvavitsa','Καρβαβίτσα Θράκης','kyrio','Θράκη',AMTH,'6 ώρες 30 λ.',3,'','Έντερα γεμιστά με συκωταριά και μπαχάρι, σιγοβρασμένα.'),
 ('poutrida','Πουτρίδα Κεφαλονιάς','kyrio','Κεφαλονιά',IO,'1 ώρα 50 λ.',1,'','Χοιρινό με λάχανο και πάπρικα, πριν έρθει η γαλοπούλα.'),
 ('kouloura','Ζακυνθινή χριστουγεννιάτικη κουλούρα','glyko','Ζάκυνθος',IO,'2 ώρες 10 λ.',2,'','Αρωματικό γιορτινό ψωμί με μαστίχα, πορτοκάλι και σταφίδα Ζακύνθου.'),
 ('platsenta','Πλατσέντα της Λέσβου','glyko','Λέσβος',BA,'1 ώρα 45 λ.',2,'+ 3 ώρες','Τραγανά φύλλα με ούζο, σιρόπι κανέλας και καρύδι.'),
 ('spargana','Σπάργανα Ζαγορίου','glyko','Ζαγόρι',IP,'55 λεπτά',1,'','Λεπτές τηγανίτες σε τρίγωνα, με ζεστό σιρόπι και καρύδι.'),
 ('lalaggia','Λαλάγγια της Μάνης','glyko','Μάνη',PE,'1 ώρα 10 λ.',2,'+ 2 ώρες φούσκωμα','Τραγανά τηγανητά κορδονάκια ζύμης, με μέλι ή με φέτα.'),
]
DIFF = {1:'Εύκολη',2:'Μέτρια',3:'Απαιτητική'}
COURSES = [('arxi','01','Για αρχή','Μεζέδες και πίτες που μπαίνουν πρώτοι στο τραπέζι.'),
           ('kyrio','02','Το κυρίως','Τα φαγητά που σιγοψήνονται από το πρωί: χοιρινό, λάχανο, γάστρα.'),
           ('glyko','03','Τα γλυκά','Σιρόπι, καρύδι, μέλι και η κουλούρα της γιορτής.')]
CUST = [
 ('Χριστούγεννα','Φλώρινα','Οι φωτιές της Φλώρινας','Οι μεγάλες φωτιές στις γειτονιές, το πιο γνωστό έθιμο της πόλης.'),
 ('Χριστούγεννα','Κρήτη','Το χριστόψωμο','Το γιορτινό ψωμί ζυμώνεται με τα καλύτερα υλικά του σπιτιού.'),
 ('Χριστούγεννα – Φώτα','Μακεδονία','Το χριστόξυλο','Ένα γερό κλαδί καίει στο τζάκι από τα Χριστούγεννα ως τα Φώτα.'),
 ('Πρωτοχρονιά','Τρίκαλα','Η βασιλόπιτα με τα σημάδια','Η πίτα δεν έκρυβε μόνο φλουρί: κάθε σημάδι είχε το νόημά του.'),
 ('Πρωτοχρονιά','Χανιά','Η Καλή Χέρα','Τα παιδιά γυρίζουν τα σπίτια και φέρνουν την καλή χρονιά.'),
 ('Πρωτοχρονιά','Μυτιλήνη','Το ποδαρικό με το αμίλητο νερό','Νερό από την εκκλησία, που κουβαλιέται χωρίς κουβέντα.'),
 ('Πρωτοχρονιά','Θάσος','Το σπόρδισμα των φύλλων','Φύλλα στη φωτιά δείχνουν πώς θα πάει η χρονιά.'),
]
PLAN = [('2 μέρες πριν','23 Δεκ.',[('agrio','Αγριογούρουνο: στη μαρινάδα (24 ώρες)'),('giaprakia','Γιαπράκια & σαρμάδες: βρείτε λάχανο τουρσί')]),
        ('Παραμονή','24 Δεκ.',[('pichti','Πηχτή: στο ψυγείο να πήξει (6 ώρες)'),('mpampo','Μπάμπω: μούλιασμα των εντέρων (8 ώρες)'),('kouloura','Κουλούρα & λαλάγγια: κρατάνε μέρες')]),
        ('Ανήμερα το πρωί','25 Δεκ.',[('msoura','Μσούρα: στον φούρνο από νωρίς (7 ώρες)'),('agrio','Αγριογούρουνο: σιγομαγείρεμα')]),
        ('Στο τραπέζι','μεσημέρι',[('spargana','Σπάργανα: φρέσκα, την ώρα του γλυκού (55 λ.)')])]
SOON = ['Χριστουγεννιάτικη σούπα της Καστοριάς','Πρωτοχρονιάτικο σαραγλί','Πίτα Πρωτοχρονιάς','Βασιλόπιτα με γλάσο σοκολάτας','Πρωτοχρονιάτικη πίτα με σημάδια','Χριστοκούλουρο']

D = json.load(open(os.path.join(os.path.dirname(__file__), '../../wordpress-plugin/ellada-map/public/regions-mini.json')))
def centroid(p):
    n = [float(x) for x in re.findall(r'-?\d+\.?\d*', p)]
    xs, ys = n[0::2], n[1::2]
    return (min(xs)+max(xs))/2, (min(ys)+max(ys))/2
CNT = {}
for r in R: CNT[r[4]] = CNT.get(r[4], 0) + 1
NUDGE = {AMTH:(4,2), KM:(-6,4), IO:(-6,10), BA:(4,10), PE:(0,6), IP:(0,0), DM:(0,0)}
def gmap():
    o = f'<svg viewBox="{D["viewBox"]}" aria-hidden="true" style="display:block;width:100%;height:auto">'
    for k, p in D['regions'].items():
        on = k in CNT
        o += f'<path d="{p}" fill="{"#D97745" if on else "#D7DFD8"}" fill-opacity="{".85" if on else "1"}" stroke="#FAF8F2" stroke-width=".8"/>'
    for k, n in CNT.items():
        x, y = centroid(D['regions'][k]); dx, dy = NUDGE.get(k, (0, 0)); x += dx; y += dy
        o += f'<circle cx="{x:.1f}" cy="{y:.1f}" r="8" fill="#174C4B" stroke="#FAF8F2" stroke-width="1.6"/><text x="{x:.1f}" y="{y+3.6:.1f}" text-anchor="middle" font-family="Fira Sans, sans-serif" font-weight="700" font-size="10" fill="#F6F2E9">{n}</text>'
    return o + '</svg>'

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
def meta(r, m=False):
    rest = f'<span style="color:#A8461A;font-weight:600"> {r[7]}</span>' if r[7] else ''
    return f'<span style="font-size:{13 if m else 14}px;color:#58615E;line-height:1.4">⏱ {r[5]}{rest}</span><span style="font-size:13px;color:#58615E;display:flex;align-items:center;gap:8px">{DOTS(r[6])} {DIFF[r[6]]}</span>'
def pill(r, pos='left:12px;bottom:12px'):
    return f'<span style="position:absolute;{pos};padding:5px 10px;border-radius:999px;background:rgba(23,76,75,.92);color:#F6F2E9;font-size:12px;font-weight:700">{r[3]}</span>'
RIB = f'<span style="position:absolute;left:12px;top:12px;display:inline-flex;align-items:center;gap:6px;padding:5px 11px 5px 9px;border-radius:999px;background:#D29A48;color:#123C3B;font-size:12px;font-weight:700">{STAR(10,"#123C3B")}Χριστούγεννα</span>'
HEART = '<span aria-label="Αποθήκευση" style="position:absolute;right:12px;top:12px;width:34px;height:34px;border-radius:50%;background:rgba(250,248,242,.94);display:grid;place-items:center;color:#174C4B;font-size:16px">♡</span>'
def card(r, imgh=200):
    return (f'<article style="background:#FAF8F2;border-radius:20px;overflow:hidden;box-shadow:0 18px 36px -26px rgba(18,60,59,.45);display:flex;flex-direction:column">'
            f'<div style="position:relative;height:{imgh}px"><img src="{B}{IMG[r[0]]}" alt="" style="width:100%;height:100%;object-fit:cover;display:block">{RIB}{HEART}{pill(r)}</div>'
            f'<div style="padding:16px 18px 18px;display:flex;flex-direction:column;gap:6px"><b style="font-size:18px;line-height:1.2;color:#343B39">{r[1]}</b>{meta(r)}</div></article>')
def row_m(r):
    return (f'<article style="display:flex;gap:12px;background:#FAF8F2;border-radius:16px;overflow:hidden;box-shadow:0 12px 24px -20px rgba(18,60,59,.5)">'
            f'<div style="position:relative;flex:none;width:112px;height:112px"><img src="{B}{IMG[r[0]]}" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div>'
            f'<div style="padding:10px 12px 10px 0;display:flex;flex-direction:column;gap:3px;min-width:0"><span style="font-size:11px;font-weight:700;letter-spacing:.1em;color:#A8461A;text-transform:uppercase">{r[3]}</span><b style="font-size:16px;line-height:1.2;color:#343B39">{r[1]}</b>{meta(r, True)}</div></article>')

def desktop():
    h = [HEAD % 'Συλλογή «Χριστουγεννιάτικο τραπέζι» · υπολογιστής',
         '<div style="width:1280px;box-sizing:border-box;background:#F6F2E9;color:#343B39;font-family:\'Fira Sans\',sans-serif;display:flex;flex-direction:column">\n']
    # λωρίδα + κεφαλίδα
    h.append(f'<div style="background:#123C3B;color:#F6F2E9;height:40px;display:flex;align-items:center;justify-content:center;gap:14px;font-size:13px">{STAR(12)}<span><b>Το χριστουγεννιάτικο τραπέζι:</b> 13 συνταγές από όλη την Ελλάδα</span><span style="padding:3px 10px;border-radius:999px;border:1px solid #2C6866;color:#DDB06C;font-size:12px;font-weight:700">12 μέρες ως τα Χριστούγεννα</span></div>')
    h.append(f'<div style="background:#174C4B;height:64px;padding:0 64px;display:flex;align-items:center;justify-content:space-between"><div style="display:flex;align-items:center;gap:10px"><div style="position:relative;width:36px;height:36px;border-radius:50%;border:3px solid #D97745;background:#F6F2E9"><span style="position:absolute;top:-11px;left:50%;transform:translateX(-50%)">{STAR(13)}</span></div><div style="{DISP};line-height:.9;font-size:18px;color:#F6F2E9">ΕΛΛΑΔΑ<br><span style="color:#D97745">ΣΤΟ ΠΙΑΤΟ</span></div></div><div style="display:flex;gap:28px;color:#D7DFD8;font-size:14px;font-weight:600"><span>Αρχική</span><span style="color:#F6F2E9">Συνταγές</span><span>Εξερευνήστε</span><span>Ήθη &amp; έθιμα</span></div><div style="display:flex;gap:8px"><span style="width:38px;height:38px;border-radius:10px;border:1px solid #2C6866;display:grid;place-items:center;color:#F6F2E9">👤</span><span style="width:38px;height:38px;border-radius:10px;border:1px solid #2C6866;display:grid;place-items:center;color:#F6F2E9">⌕</span></div></div>')
    # HERO
    stars = ''.join(f'<span style="position:absolute;left:{x}%;top:{y}%">{STAR(s,"#DDB06C",o)}</span>' for x,y,s,o in [(4,12,12,.8),(31,8,9,.6),(46,20,14,.9),(38,78,10,.6),(8,86,8,.5),(52,60,9,.5),(26,40,7,.4)])
    h.append(f'''<section style="position:relative;background:#174C4B;color:#F6F2E9;overflow:hidden;padding:56px 64px 64px;display:flex;gap:48px;align-items:center">
<div style="position:absolute;inset:0;pointer-events:none">{stars}</div>
<div style="position:relative;flex:0 0 520px;display:flex;flex-direction:column;gap:20px">
<p style="{EY};color:#DDB06C;font-size:12px">Συνταγές › Συλλογές</p>
<p style="{EY};color:#DDB06C;display:flex;align-items:center;gap:8px">{STAR(14)}Αφιέρωμα · Χριστούγεννα &amp; Πρωτοχρονιά</p>
<h1 style="margin:0;{DISP};font-size:76px;line-height:.92;text-transform:uppercase">Χριστουγεννιάτικο<br><span style="color:#D29A48">τραπέζι</span></h1>
<p style="margin:0;font-size:18px;line-height:1.55;color:#D7DFD8">Κάθε τόπος στρώνει το γιορτινό του τραπέζι με τον δικό του τρόπο: σιροπιαστά σπάργανα στο Ζαγόρι, λαλάγγια στη Μάνη, πηχτή στη Σάμο, μπάμπω στη Θράκη. Μαζέψαμε τις συνταγές σε ένα μενού, από τον μεζέ ως το γλυκό.</p>
<div style="display:flex;gap:10px;flex-wrap:wrap">
<span style="padding:9px 14px;border-radius:999px;background:#123C3B;font-size:14px"><b style="color:#D29A48;font-size:17px">13</b> συνταγές</span>
<span style="padding:9px 14px;border-radius:999px;background:#123C3B;font-size:14px"><b style="color:#D29A48;font-size:17px">7</b> περιφέρειες</span>
<span style="padding:9px 14px;border-radius:999px;background:#123C3B;font-size:14px"><b style="color:#D29A48;font-size:17px">7</b> έθιμα</span>
<span style="padding:9px 14px;border-radius:999px;background:#123C3B;font-size:14px"><b style="color:#D29A48;font-size:17px">3</b> εύκολες</span></div>
<div style="display:flex;gap:12px;align-items:center"><a href="#menu" style="padding:14px 22px;border-radius:999px;background:#D29A48;color:#123C3B;font-weight:700;text-decoration:none;font-size:15px">Στρώστε το τραπέζι ↓</a><a href="#ethima" style="padding:13px 20px;border-radius:999px;border:1.5px solid #2C6866;color:#F6F2E9;font-weight:600;text-decoration:none;font-size:15px">Τα έθιμα των γιορτών</a></div>
</div>
<div style="position:relative;flex:1;height:470px">
<div style="position:absolute;left:0;top:30px;width:330px;height:300px;border-radius:24px;overflow:hidden;box-shadow:0 30px 60px -20px rgba(0,0,0,.5);transform:rotate(-2deg)"><img src="{B}{IMG['msoura']}" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div>
<div style="position:absolute;right:0;top:0;width:290px;height:220px;border-radius:24px;overflow:hidden;box-shadow:0 30px 60px -20px rgba(0,0,0,.5);transform:rotate(2deg);border:6px solid #F6F2E9"><img src="{B}{IMG['kouloura']}" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div>
<div style="position:absolute;right:30px;bottom:0;width:300px;height:220px;border-radius:24px;overflow:hidden;box-shadow:0 30px 60px -20px rgba(0,0,0,.5);transform:rotate(-1.5deg)"><img src="{B}{IMG['spargana']}" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div>
<div style="position:absolute;left:60px;bottom:10px;width:200px;height:150px;border-radius:20px;overflow:hidden;box-shadow:0 30px 60px -20px rgba(0,0,0,.5);transform:rotate(3deg);border:6px solid #F6F2E9"><img src="{B}{IMG['pichti']}" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div>
<span style="position:absolute;left:300px;top:220px;padding:10px 16px;border-radius:999px;background:#F6F2E9;color:#174C4B;font-weight:700;font-size:14px;box-shadow:0 10px 24px -10px rgba(0,0,0,.5);display:flex;align-items:center;gap:8px">{STAR(12,"#D97745")}από τη Ζάκυνθο ως τον Έβρο</span>
</div></section>''')
    # ΧΑΡΤΗΣ
    reg = ''
    for k in [AMTH, KM, DM, IP, IO, BA, PE]:
        names = ' · '.join(r[1].split(' ')[0] if r[0] != 'kouloura' else 'Κουλούρα' for r in R if r[4] == k)
        reg += f'<div style="display:flex;align-items:baseline;gap:12px;padding:12px 0;border-bottom:1px solid #E7E2D5"><span style="flex:none;width:26px;height:26px;border-radius:50%;background:#174C4B;color:#F6F2E9;font-size:13px;font-weight:700;display:grid;place-items:center">{CNT[k]}</span><b style="flex:none;width:190px;font-size:15px;color:#174C4B">{SHORT[k]}</b><span style="font-size:15px;color:#58615E">{names}</span></div>'
    h.append(f'''<section style="padding:64px 64px 24px;display:flex;gap:56px;align-items:center">
<div style="flex:0 0 420px;background:#FAF8F2;border-radius:28px;padding:28px;box-shadow:0 24px 48px -32px rgba(18,60,59,.5)">{gmap()}</div>
<div style="flex:1;display:flex;flex-direction:column;gap:10px"><p style="{EY};color:#A8461A">Από πού έρχονται</p><h2 style="margin:0;{DISP};font-size:44px;line-height:1;color:#174C4B">Ένα τραπέζι, όλη η Ελλάδα</h2><p style="margin:0 0 6px;font-size:16px;color:#58615E">Οι αριθμοί στον χάρτη δείχνουν πόσες συνταγές έχει κάθε περιφέρεια. Πατήστε μια περιφέρεια για να δείτε μόνο τις δικές της.</p>{reg}</div></section>''')
    # ΦΙΛΤΡΑ
    tabs = [('Όλο το τραπέζι', 13, True), ('Για αρχή', 2, False), ('Το κυρίως', 7, False), ('Τα γλυκά', 4, False)]
    t = ''.join(f'<span style="padding:10px 18px;border-radius:999px;font-size:15px;font-weight:600;{"background:#174C4B;color:#F6F2E9" if on else "color:#174C4B"}">{n} <span style="opacity:.7;font-weight:500">{c}</span></span>' for n, c, on in tabs)
    chips = ''.join(f'<span style="padding:8px 14px;border-radius:999px;border:1px solid #D7DFD8;background:#FAF8F2;font-size:14px;color:#343B39">{x}</span>' for x in ['Εύκολες', 'Έως 2 ώρες', 'Γίνονται από πριν'])
    h.append(f'<div id="menu" style="margin:40px 64px 0;padding:10px;border-radius:999px;background:#FAF8F2;box-shadow:0 16px 32px -24px rgba(18,60,59,.5);display:flex;align-items:center;justify-content:space-between"><div style="display:flex;gap:4px;background:#EEEAE0;border-radius:999px;padding:4px">{t}</div><div style="display:flex;gap:8px;align-items:center">{chips}</div></div>')
    # ΜΕΝΟΥ
    for key, num, title, sub in COURSES:
        rs = [r for r in R if r[2] == key]
        head = f'<div style="display:flex;align-items:flex-end;gap:20px;border-bottom:2px solid #174C4B;padding-bottom:14px"><span style="{DISP};font-size:64px;line-height:.8;color:#D29A48">{num}</span><div style="display:flex;flex-direction:column;gap:4px"><h2 style="margin:0;{DISP};font-size:40px;line-height:1;color:#174C4B">{title}</h2><span style="font-size:15px;color:#58615E">{sub}</span></div><span style="margin-left:auto;font-size:14px;color:#58615E">{len(rs)} συνταγές</span></div>'
        if key == 'arxi':
            body = '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px">' + ''.join(
                f'<article style="display:flex;background:#FAF8F2;border-radius:20px;overflow:hidden;box-shadow:0 18px 36px -26px rgba(18,60,59,.45)"><div style="position:relative;flex:0 0 260px;height:200px"><img src="{B}{IMG[r[0]]}" alt="" style="width:100%;height:100%;object-fit:cover;display:block">{RIB}</div><div style="padding:20px 22px;display:flex;flex-direction:column;gap:8px"><span style="font-size:12px;font-weight:700;letter-spacing:.12em;color:#A8461A;text-transform:uppercase">{r[3]}</span><b style="font-size:20px;color:#343B39">{r[1]}</b><span style="font-size:14px;line-height:1.45;color:#58615E">{r[8]}</span>{meta(r)}</div></article>' for r in rs) + '</div>'
            sec = f'<section style="padding:48px 64px 0;display:flex;flex-direction:column;gap:24px">{head}{body}</section>'
        elif key == 'kyrio':
            f0 = rs[0]
            big = (f'<article style="position:relative;height:420px;border-radius:24px;overflow:hidden;box-shadow:0 30px 60px -30px rgba(18,60,59,.6)"><img src="{B}{IMG[f0[0]]}" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"><span style="position:absolute;inset:0;background:linear-gradient(90deg,rgba(18,60,59,.96) 0%,rgba(18,60,59,.85) 34%,rgba(18,60,59,0) 62%)"></span>'
                   f'<div style="position:relative;width:440px;height:100%;box-sizing:border-box;padding:40px;display:flex;flex-direction:column;justify-content:center;gap:12px;color:#F6F2E9"><span style="align-self:flex-start;display:inline-flex;gap:6px;align-items:center;padding:6px 12px;border-radius:999px;background:#D29A48;color:#123C3B;font-size:12px;font-weight:700">{STAR(10,"#123C3B")}Το πιάτο της γιορτής</span><b style="{DISP};font-size:44px;line-height:.98">{f0[1]}</b><span style="font-size:16px;line-height:1.5;color:#D7DFD8">{f0[8]}</span><span style="font-size:14px;color:#DDB06C">⏱ {f0[5]} {f0[7]} · {DIFF[f0[6]]} · {SHORT[f0[4]]}</span><a href="#" style="align-self:flex-start;margin-top:6px;padding:12px 20px;border-radius:999px;background:#F6F2E9;color:#174C4B;font-weight:700;text-decoration:none;font-size:15px">Δείτε τη συνταγή →</a></div></article>')
            grid = '<div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px">' + ''.join(card(r) for r in rs[1:]) + '</div>'
            sec = f'<section style="padding:56px 64px 0;display:flex;flex-direction:column;gap:24px">{head}{big}{grid}</section>'
        else:
            grid = '<div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px">' + ''.join(card(r, 180) for r in rs) + '</div>'
            sec = f'<section style="margin-top:56px;padding:48px 64px 56px;background:#E7E2D5;display:flex;flex-direction:column;gap:24px">{head}{grid}</section>'
        h.append(sec)
    # ΠΛΑΝΟ
    cols = ''
    for i, (t1, t2, items) in enumerate(PLAN):
        it = ''.join(f'<div style="display:flex;gap:10px;align-items:center;background:#FAF8F2;border-radius:14px;padding:8px"><img src="{B}{IMG[k]}" alt="" style="flex:none;width:48px;height:48px;border-radius:10px;object-fit:cover"><span style="font-size:14px;line-height:1.35;color:#343B39">{txt}</span></div>' for k, txt in items)
        cols += f'<div style="flex:1;display:flex;flex-direction:column;gap:12px"><div style="display:flex;align-items:center;gap:10px"><span style="width:16px;height:16px;border-radius:50%;background:{"#D97745" if i == 2 else "#D29A48"};border:3px solid #F6F2E9;box-shadow:0 0 0 2px #174C4B"></span><b style="font-size:17px;color:#174C4B">{t1}</b><span style="font-size:13px;color:#58615E">{t2}</span></div>{it}</div>'
    h.append(f'''<section style="padding:64px 64px 0"><div style="background:#D7DFD8;border-radius:28px;padding:36px 40px;display:flex;flex-direction:column;gap:24px">
<div style="display:flex;justify-content:space-between;align-items:flex-end"><div style="display:flex;flex-direction:column;gap:6px"><p style="{EY};color:#A8461A">Οργάνωση</p><h2 style="margin:0;{DISP};font-size:40px;line-height:1;color:#174C4B">Τι ετοιμάζεται από πριν</h2><span style="font-size:15px;color:#58615E">Από τους χρόνους αναμονής των συνταγών: τι πρέπει να ξεκινήσει μέρες πριν και τι γίνεται τελευταία στιγμή.</span></div><span style="flex:none;padding:10px 16px;border-radius:999px;background:#174C4B;color:#F6F2E9;font-size:14px;font-weight:600">🖨 Εκτύπωση πλάνου</span></div>
<div style="position:relative;display:flex;gap:20px"><span style="position:absolute;left:8px;right:8px;top:8px;height:2px;background:#174C4B;opacity:.25"></span>{cols}</div></div></section>''')
    # ΕΘΙΜΑ
    groups = [('Χριστούγεννα', '24–25 Δεκ.'), ('Χριστούγεννα – Φώτα', 'Δωδεκαήμερο'), ('Πρωτοχρονιά', '31 Δεκ. – 1 Ιαν.')]
    gc = ''
    for g, d in groups:
        cs = ''.join(f'<article style="background:#F6F2E9;color:#343B39;border-radius:18px;padding:18px 20px;display:flex;flex-direction:column;gap:6px"><span style="font-size:12px;font-weight:700;color:#A8461A">📍 {c[1]}</span><b style="font-size:18px;line-height:1.2;color:#174C4B">{c[2]}</b><span style="font-size:14px;line-height:1.45;color:#58615E">{c[3]}</span><a href="#" style="margin-top:4px;font-size:14px;font-weight:700;color:#A8461A;text-decoration:none">Διαβάστε το έθιμο →</a></article>' for c in CUST if c[0] == g)
        gc += f'<div style="display:flex;flex-direction:column;gap:14px;{"flex:1.4" if g == "Πρωτοχρονιά" else "flex:1"}"><div style="display:flex;align-items:center;gap:10px;padding-bottom:10px;border-bottom:1px solid #2C6866">{STAR(14)}<b style="font-size:17px">{g}</b><span style="font-size:13px;color:#A9BDB8">{d}</span></div><div style="display:grid;grid-template-columns:repeat({2 if g == "Πρωτοχρονιά" else 1},minmax(0,1fr));gap:12px">{cs}</div></div>'
    h.append(f'''<section id="ethima" style="margin-top:64px;background:#174C4B;color:#F6F2E9;padding:56px 64px 64px;display:flex;flex-direction:column;gap:28px">
<div style="display:flex;justify-content:space-between;align-items:flex-end"><div style="display:flex;flex-direction:column;gap:8px"><p style="{EY};color:#DDB06C">Παράδοση</p><h2 style="margin:0;{DISP};font-size:48px;line-height:1;text-transform:uppercase">Έθιμα <span style="color:#D29A48">των γιορτών</span></h2><span style="font-size:16px;color:#D7DFD8">Πέρα από το τραπέζι: πώς υποδέχονται τις γιορτές σε κάθε γωνιά της Ελλάδας, με τη σειρά του ημερολογίου.</span></div><a href="#" style="flex:none;color:#DDB06C;font-weight:700;text-decoration:none">Όλα τα ήθη &amp; έθιμα →</a></div>
<div style="display:flex;gap:28px;align-items:flex-start">{gc}</div></section>''')
    # ΕΡΧΟΝΤΑΙ + CTA
    soon = ''.join(f'<span style="padding:9px 14px;border-radius:999px;border:1.5px dashed #C9B58F;color:#58615E;font-size:14px">{s}</span>' for s in SOON)
    h.append(f'''<section style="padding:56px 64px 72px;display:flex;gap:28px">
<div style="flex:1.3;display:flex;flex-direction:column;gap:14px;padding:28px 32px;border-radius:24px;background:#FAF8F2;border:1px solid #E7E2D5"><p style="{EY};color:#A8461A;display:flex;gap:8px;align-items:center">{STAR(12,"#D97745")}Έρχονται για την Πρωτοχρονιά</p><b style="font-size:22px;color:#174C4B">Ακόμα 6 συνταγές στον φούρνο</b><div style="display:flex;flex-wrap:wrap;gap:8px">{soon}</div></div>
<div style="flex:1;display:flex;flex-direction:column;gap:12px;padding:28px 32px;border-radius:24px;background:#D97745;color:#FFF9F2"><b style="{DISP};font-size:34px;line-height:1">Η γιαγιά σας έφτιαχνε κάτι άλλο;</b><span style="font-size:15px;line-height:1.5">Στείλτε μας τη γιορτινή συνταγή του τόπου σας και θα τη βάλουμε στο τραπέζι.</span><div style="display:flex;gap:10px;margin-top:4px"><a href="#" style="padding:12px 18px;border-radius:999px;background:#123C3B;color:#F6F2E9;font-weight:700;text-decoration:none;font-size:14px">Στείλτε τη συνταγή →</a><a href="#" style="padding:11px 16px;border-radius:999px;border:1.5px solid #FFF9F2;color:#FFF9F2;font-weight:600;text-decoration:none;font-size:14px">Μοιραστείτε τη συλλογή</a></div></div></section>''')
    h.append('<div style="padding:18px 64px;background:#E7E2D5;color:#58615E;font-size:13px;text-align:center">Από εδώ και κάτω: το footer όπως είναι σήμερα (με την ευχή «Καλά Χριστούγεννα και καλή χρονιά»).</div>')
    h.append('</div>\n')
    return ''.join(h) + FOOT % (1280, 5300)

def mobile():
    h = [HEAD % 'Συλλογή «Χριστουγεννιάτικο τραπέζι» · κινητό',
         '<div style="width:390px;box-sizing:border-box;background:#F6F2E9;color:#343B39;font-family:\'Fira Sans\',sans-serif;display:flex;flex-direction:column">\n']
    h.append(f'<div style="background:#123C3B;color:#F6F2E9;padding:9px 16px;display:flex;align-items:center;gap:8px;font-size:12px">{STAR(12)}<span style="flex:1"><b>Χριστουγεννιάτικο τραπέζι</b> · <span style="color:#DDB06C">12 μέρες ως τα Χριστούγεννα</span></span><span style="color:#A9BDB8">✕</span></div>')
    h.append(f'<div style="background:#174C4B;padding:12px 16px;display:flex;justify-content:space-between;align-items:center"><div style="{DISP};line-height:.9;font-size:18px;color:#F6F2E9">ΕΛΛΑΔΑ<br><span style="color:#D97745">ΣΤΟ ΠΙΑΤΟ</span></div><div style="display:flex;gap:4px;color:#F6F2E9;font-size:18px"><span style="width:40px;height:40px;display:grid;place-items:center">👤</span><span style="width:40px;height:40px;display:grid;place-items:center">⌕</span><span style="width:40px;height:40px;display:grid;place-items:center">☰</span></div></div>')
    strip = ''.join(f'<div style="flex:none;width:{w}px;height:{hh}px;border-radius:18px;overflow:hidden;transform:rotate({rot}deg);box-shadow:0 18px 30px -16px rgba(0,0,0,.6);{"border:4px solid #F6F2E9;" if b else ""}"><img src="{B}{IMG[k]}" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div>' for k, w, hh, rot, b in [('kouloura',150,130,-3,True),('msoura',170,150,2,False),('spargana',150,130,-2,True)])
    h.append(f'''<section style="background:#174C4B;color:#F6F2E9;padding:24px 0 30px;display:flex;flex-direction:column;gap:16px;overflow:hidden">
<div style="display:flex;gap:10px;justify-content:center;padding:6px 0 4px;margin:0 -40px">{strip}</div>
<div style="padding:0 18px;display:flex;flex-direction:column;gap:14px">
<p style="{EY};color:#DDB06C;font-size:11px;display:flex;gap:6px;align-items:center">{STAR(12)}Αφιέρωμα · Χριστούγεννα</p>
<h1 style="margin:0;{DISP};font-size:46px;line-height:.92;text-transform:uppercase">Χριστουγεννιάτικο<br><span style="color:#D29A48">τραπέζι</span></h1>
<p style="margin:0;font-size:16px;line-height:1.5;color:#D7DFD8">Κάθε τόπος στρώνει το γιορτινό του τραπέζι με τον δικό του τρόπο. Μαζέψαμε τις συνταγές σε ένα μενού, από τον μεζέ ως το γλυκό.</p>
<div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;text-align:center">{"".join(f'<div style="background:#123C3B;border-radius:14px;padding:10px 4px"><b style="display:block;color:#D29A48;font-size:20px">{n}</b><span style="font-size:11px;color:#D7DFD8">{t}</span></div>' for n,t in [(13,"συνταγές"),(7,"περιφέρειες"),(7,"έθιμα"),(3,"εύκολες")])}</div>
<a href="#menu" style="padding:14px;border-radius:999px;background:#D29A48;color:#123C3B;font-weight:700;text-decoration:none;text-align:center;font-size:15px">Στρώστε το τραπέζι ↓</a></div></section>''')
    chips = ''.join(f'<span style="flex:none;padding:6px 10px;border-radius:999px;background:#FAF8F2;border:1px solid #E7E2D5;font-size:12px;color:#343B39"><b style="color:#174C4B">{CNT[k]}</b> {SHORT[k]}</span>' for k in [AMTH, KM, DM, IP, IO, BA, PE])
    h.append(f'<section style="padding:28px 16px 8px;display:flex;flex-direction:column;gap:12px"><p style="{EY};color:#A8461A;font-size:11px">Από πού έρχονται</p><h2 style="margin:0;{DISP};font-size:32px;line-height:1;color:#174C4B">Ένα τραπέζι, όλη η Ελλάδα</h2><div style="display:flex;gap:14px;align-items:center"><div style="flex:0 0 150px;background:#FAF8F2;border-radius:18px;padding:10px">{gmap()}</div><div style="display:flex;flex-wrap:wrap;gap:6px">{chips}</div></div></section>')
    tabs = [('Όλα', 13, True), ('Για αρχή', 2, False), ('Κυρίως', 7, False), ('Γλυκά', 4, False)]
    t = ''.join(f'<span style="flex:none;padding:9px 14px;border-radius:999px;font-size:14px;font-weight:600;{"background:#174C4B;color:#F6F2E9" if on else "background:#FAF8F2;color:#174C4B;border:1px solid #E7E2D5"}">{n} <span style="opacity:.7">{c}</span></span>' for n, c, on in tabs)
    h.append(f'<div id="menu" style="margin-top:16px;padding:10px 16px;background:#F6F2E9;border-bottom:1px solid #E7E2D5;box-shadow:0 8px 16px -14px rgba(18,60,59,.6);display:flex;gap:6px;overflow:hidden">{t}</div>')
    for key, num, title, sub in COURSES:
        rs = [r for r in R if r[2] == key]
        head = f'<div style="display:flex;align-items:flex-end;gap:12px;border-bottom:2px solid #174C4B;padding-bottom:10px"><span style="{DISP};font-size:44px;line-height:.8;color:#D29A48">{num}</span><h2 style="margin:0;{DISP};font-size:30px;line-height:1;color:#174C4B">{title}</h2><span style="margin-left:auto;font-size:13px;color:#58615E">{len(rs)}</span></div>'
        body = ''
        if key == 'kyrio':
            f0 = rs[0]; rs = rs[1:]
            body += f'<article style="border-radius:20px;overflow:hidden;background:#123C3B;color:#F6F2E9"><div style="position:relative;height:200px"><img src="{B}{IMG[f0[0]]}" alt="" style="width:100%;height:100%;object-fit:cover;display:block">{RIB}{pill(f0)}</div><div style="padding:16px 18px 18px;display:flex;flex-direction:column;gap:6px"><b style="{DISP};font-size:28px;line-height:1">{f0[1]}</b><span style="font-size:14px;line-height:1.45;color:#D7DFD8">{f0[8]}</span><span style="font-size:13px;color:#DDB06C">⏱ {f0[5]} {f0[7]} · {DIFF[f0[6]]}</span></div></article>'
        body += ''.join(row_m(r) for r in rs)
        bg = 'background:#E7E2D5;margin-top:24px;padding:24px 16px 28px' if key == 'glyko' else 'padding:28px 16px 0'
        h.append(f'<section style="{bg};display:flex;flex-direction:column;gap:12px">{head}{body}</section>')
    items = ''
    for i, (t1, t2, its) in enumerate(PLAN):
        li = ''.join(f'<span style="font-size:14px;line-height:1.4;color:#343B39">• {txt}</span>' for k, txt in its)
        items += f'<div style="position:relative;padding:0 0 16px 26px;display:flex;flex-direction:column;gap:4px"><span style="position:absolute;left:0;top:3px;width:14px;height:14px;border-radius:50%;background:{"#D97745" if i == 2 else "#D29A48"};border:3px solid #D7DFD8;box-shadow:0 0 0 2px #174C4B"></span><b style="font-size:16px;color:#174C4B">{t1} <span style="font-weight:500;font-size:13px;color:#58615E">· {t2}</span></b>{li}</div>'
    h.append(f'<section style="padding:28px 16px 0"><div style="background:#D7DFD8;border-radius:22px;padding:22px 18px 10px;display:flex;flex-direction:column;gap:14px"><h2 style="margin:0;{DISP};font-size:28px;line-height:1;color:#174C4B">Τι ετοιμάζεται από πριν</h2><div style="position:relative"><span style="position:absolute;left:8px;top:8px;bottom:20px;width:2px;background:#174C4B;opacity:.25"></span>{items}</div></div></section>')
    cs = ''.join(f'<article style="flex:none;width:250px;background:#F6F2E9;color:#343B39;border-radius:16px;padding:16px;display:flex;flex-direction:column;gap:6px"><span style="align-self:flex-start;padding:3px 9px;border-radius:999px;background:#174C4B;color:#F6F2E9;font-size:11px;font-weight:700">{c[0]}</span><span style="font-size:12px;font-weight:700;color:#A8461A">📍 {c[1]}</span><b style="font-size:17px;line-height:1.2;color:#174C4B">{c[2]}</b><span style="font-size:13px;line-height:1.45;color:#58615E">{c[3]}</span></article>' for c in CUST)
    h.append(f'<section style="margin-top:28px;background:#174C4B;color:#F6F2E9;padding:28px 0 30px;display:flex;flex-direction:column;gap:14px"><div style="padding:0 16px"><h2 style="margin:0;{DISP};font-size:34px;line-height:1;text-transform:uppercase">Έθιμα <span style="color:#D29A48">των γιορτών</span></h2></div><div style="display:flex;gap:10px;overflow:hidden;padding:0 16px">{cs}</div><span style="padding:0 16px;font-size:13px;color:#A9BDB8">← σύρετε · 7 έθιμα, με τη σειρά του ημερολογίου</span></section>')
    soon = ''.join(f'<span style="padding:6px 10px;border-radius:999px;border:1.5px dashed #C9B58F;color:#58615E;font-size:12px">{s}</span>' for s in SOON)
    h.append(f'<section style="padding:24px 16px 32px;display:flex;flex-direction:column;gap:14px"><div style="padding:18px;border-radius:20px;background:#FAF8F2;border:1px solid #E7E2D5;display:flex;flex-direction:column;gap:10px"><b style="font-size:17px;color:#174C4B">Έρχονται για την Πρωτοχρονιά</b><div style="display:flex;flex-wrap:wrap;gap:6px">{soon}</div></div><div style="padding:20px;border-radius:20px;background:#D97745;color:#FFF9F2;display:flex;flex-direction:column;gap:10px"><b style="{DISP};font-size:26px;line-height:1">Η γιαγιά σας έφτιαχνε κάτι άλλο;</b><span style="font-size:14px;line-height:1.45">Στείλτε μας τη γιορτινή συνταγή του τόπου σας.</span><a href="#" style="padding:12px;border-radius:999px;background:#123C3B;color:#F6F2E9;font-weight:700;text-decoration:none;text-align:center;font-size:14px">Στείλτε τη συνταγή →</a></div></section>')
    h.append('</div>\n')
    return ''.join(h) + FOOT % (390, 4950)

os.makedirs(OUT, exist_ok=True)
open(os.path.join(OUT, 'Syllogi.dc.html'), 'w').write(desktop())
open(os.path.join(OUT, 'SyllogiMobile.dc.html'), 'w').write(mobile())
