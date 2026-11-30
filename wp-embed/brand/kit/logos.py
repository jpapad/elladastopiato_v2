"""Λογότυπα «Ελλάδα στο Πιάτο» — όλες οι εκδοχές ως SVG (κείμενο σε paths, δεν χρειάζεται γραμματοσειρά).
Τρέξιμο: python3 logos.py  → out/logo/*.svg   (μετά: node render.cjs για PNG και γραφικά social)
"""
import json, math, os
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '../../..'))
OUT = os.path.join(HERE, 'out', 'logo'); os.makedirs(OUT, exist_ok=True)

PET = '#174C4B'; DARK = '#123C3B'; CREAM = '#F6F2E9'; TERRA = '#D97745'; GOLD = '#D29A48'; LAND = '#F5F4F2'

# ---- χάρτης (Κρήτη χωριστά) ----
G = json.load(open(os.path.join(ROOT, 'public/greece-regions.geojson')))
k = math.cos(math.radians(38.5)); polys = []
for f in G['features']:
    crete = f['properties']['name_greek'] == 'Κρήτη'
    g = f['geometry']; cs = g['coordinates'] if g['type'] == 'MultiPolygon' else [g['coordinates']]
    for poly in cs:
        pts = [(lon * k, -lat) for lon, lat in poly[0]]
        a = abs(sum(pts[i][0] * pts[(i + 1) % len(pts)][1] - pts[(i + 1) % len(pts)][0] * pts[i][1] for i in range(len(pts)))) / 2
        polys.append((crete, a, pts))
maxa = max(p[1] for p in polys)
keep = [p for p in polys if p[1] > maxa * 0.0012 or (p[0] and p[1] > maxa * 0.0005)]
xs = [x for p in keep for x, _ in p[2]]; ys = [y for p in keep for _, y in p[2]]
minx, maxx, miny, maxy = min(xs), max(xs), min(ys), max(ys); GW = maxx - minx; GH = maxy - miny


def mappath(cx, cy, size):
    s = size / max(GW, GH); ox = cx - GW * s / 2; oy = cy - GH * s / 2; w = []; r = []
    for crete, a, pts in keep:
        d = 'M' + ' L'.join('%.1f,%.1f' % (ox + (x - minx) * s, oy + (y - miny) * s) for x, y in pts) + 'Z'
        (r if crete else w).append(d)
    return ''.join(w), ''.join(r)


# ---- κείμενο σε paths ----
font = TTFont(os.path.join(ROOT, 'wp-embed/wordpress-plugin/ellada-map/public/fonts/FiraSansExtraCondensed_800ExtraBold.ttf'))
gs = font.getGlyphSet(); cmap = font.getBestCmap(); upm = font['head'].unitsPerEm; hmtx = font['hmtx']


def textpath(txt, x, y, size, track=0):
    sc = size / upm; out = []; cx = x
    for ch in txt:
        gn = cmap.get(ord(ch))
        if not gn: continue
        pen = SVGPathPen(gs); gs[gn].draw(TransformPen(pen, (sc, 0, 0, -sc, cx, y))); out.append(pen.getCommands())
        cx += hmtx[gn][0] * sc + track * size
    return ' '.join(out), cx - x - track * size


def tw(txt, size, track=0): return textpath(txt, 0, 0, size, track)[1]


def caph(size):
    bp = BoundsPen(gs); gs[cmap[ord('Ε')]].draw(bp); return bp.bounds[3] * size / upm


# ---- σήμα ----
_mid = [0]


def emblem(cx, cy, r, mode='color'):
    """mode: color (σκούρο πετρόλ κύκλος, λευκή Ελλάδα, κεραμιδί Κρήτη) · mono:<χρώμα> (κύκλος με «κομμένη» Ελλάδα)"""
    w, red = mappath(cx, cy + r * 0.02, r * 1.42)
    if mode == 'color':
        return (f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="{DARK}"/>'
                f'<circle cx="{cx}" cy="{cy}" r="{r*0.9}" fill="none" stroke="#0B2B2A" stroke-width="{r*0.018}" opacity=".9"/>'
                f'<circle cx="{cx}" cy="{cy}" r="{r*0.9}" fill="none" stroke="{TERRA}" stroke-width="{r*0.006}" opacity=".35"/>'
                f'<path d="{w}" fill="{LAND}"/><path d="{red}" fill="{TERRA}"/>')
    col = mode.split(':')[1]; _mid[0] += 1; m = f'm{_mid[0]}'
    return (f'<mask id="{m}" maskUnits="userSpaceOnUse"><rect x="{cx-r-2}" y="{cy-r-2}" width="{2*r+4}" height="{2*r+4}" fill="#fff"/>'
            f'<path d="{w}{red}" fill="#000"/></mask><circle cx="{cx}" cy="{cy}" r="{r}" fill="{col}" mask="url(#{m})"/>')


def lockup_h(x, y, h, top, bottom, mode='color'):
    r = h / 2; s = emblem(x + r, y + r, r, mode)
    size = h * 0.62; ch = caph(size); gap = h * 0.08; tx = x + h * 1.13; ty = y + (h - ch * 2 - gap) / 2
    p1, _ = textpath('ΕΛΛΑΔΑ', tx, ty + ch, size); p2, _ = textpath('ΣΤΟ ΠΙΑΤΟ', tx, ty + 2 * ch + gap, size)
    s += f'<path d="{p1}" fill="{top}"/><path d="{p2}" fill="{bottom}"/>'
    return s, h * 1.13 + max(tw('ΕΛΛΑΔΑ', size), tw('ΣΤΟ ΠΙΑΤΟ', size))


def lockup_v(cx, y, h, top, bottom, mode='color'):
    r = h / 2; s = emblem(cx, y + r, r, mode)
    size = h * 0.36; ch = caph(size); gap = h * 0.05; ty = y + h + h * 0.16
    w1 = tw('ΕΛΛΑΔΑ', size); w2 = tw('ΣΤΟ ΠΙΑΤΟ', size)
    p1, _ = textpath('ΕΛΛΑΔΑ', cx - w1 / 2, ty + ch, size); p2, _ = textpath('ΣΤΟ ΠΙΑΤΟ', cx - w2 / 2, ty + 2 * ch + gap, size)
    s += f'<path d="{p1}" fill="{top}"/><path d="{p2}" fill="{bottom}"/>'
    return s, ty + 2 * ch + gap - y, max(w1, w2, h)


def wordmark(x, y, size, top, bottom):
    """μόνο κείμενο σε μία γραμμή: ΕΛΛΑΔΑ ΣΤΟ ΠΙΑΤΟ"""
    ch = caph(size); p1, w1 = textpath('ΕΛΛΑΔΑ ', x, y + ch, size); p2, w2 = textpath('ΣΤΟ ΠΙΑΤΟ', x + w1 + size * 0.05, y + ch, size)
    return f'<path d="{p1}" fill="{top}"/><path d="{p2}" fill="{bottom}"/>', w1 + w2 + size * 0.05, ch


def save(name, W, H, body, bg=None):
    b = f'<rect width="{W}" height="{H}" fill="{bg}"/>' if bg else ''
    open(os.path.join(OUT, name + '.svg'), 'w').write(
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{W:.0f}" height="{H:.0f}" viewBox="0 0 {W:.1f} {H:.1f}">{b}{body}</svg>')


P = 20  # περιθώριο
VARIANTS = {  # όνομα: (πάνω γραμμή, κάτω γραμμή, σήμα)
    'gia-skoura': (CREAM, TERRA, 'color'),       # σε πετρόλ / σκούρο φόντο
    'gia-anoixta': (PET, TERRA, 'color'),        # σε κρεμ / λευκό φόντο
    'leuko': ('#FFFFFF', '#FFFFFF', 'mono:#FFFFFF'),
    'petrol': (PET, PET, 'mono:' + PET),
    'mavro': ('#111111', '#111111', 'mono:#111111'),
}
H0 = 1000
for v, (t, b, m) in VARIANTS.items():
    s, w = lockup_h(P, P, H0, t, b, m); save(f'logotypo-orizontio-{v}', w + 2 * P, H0 + 2 * P, s)
    s, h, w = lockup_v(0, 0, H0, t, b, m); cx = w / 2 + P
    s, h, w = lockup_v(cx, P, H0, t, b, m); save(f'logotypo-katheto-{v}', w + 2 * P, h + 2 * P, s)
    s, w, ch = wordmark(P, P, 400, t, b); save(f'logotypo-keimeno-{v}', w + 2 * P, ch + 2 * P, s)
for v, m in {'xroma': 'color', 'leuko': 'mono:#FFFFFF', 'petrol': 'mono:' + PET, 'mavro': 'mono:#111111'}.items():
    save(f'sima-{v}', 2048, 2048, emblem(1024, 1024, 1000, m))
# εικονίδιο εφαρμογής: τετράγωνο πετρόλ με το σήμα
save('sima-tetragono-petrol', 2048, 2048, emblem(1024, 1024, 860, 'color'), bg=PET)
save('sima-tetragono-krem', 2048, 2048, emblem(1024, 1024, 860, 'color'), bg=CREAM)
print(sorted(os.listdir(OUT)))
