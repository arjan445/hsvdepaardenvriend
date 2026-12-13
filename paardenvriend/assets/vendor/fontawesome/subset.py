"""Maakt een kleine Font Awesome-set met alleen de iconen uit icons.txt.
Bron: src/ (volledige Font Awesome Free). Uitvoer: css/fa.min.css + webfonts/*.woff2.
Vereist: pip install fonttools brotli"""
import hashlib, os, re
from fontTools import subset
from fontTools.ttLib import TTFont

here = os.path.dirname(os.path.abspath(__file__))
src_css = open(os.path.join(here, 'src', 'fa.min.css'), encoding='utf-8').read()

want = {'solid': set(), 'brands': set()}
for line in open(os.path.join(here, 'icons.txt'), encoding='utf-8'):
    line = line.split('#')[0].strip()
    if line:
        style, names = line.split(':', 1)
        want[style.strip()].update(names.split())

# Icoonregels: .fa-a,.fa-b{--fa:"\f019"}
icon_rule = re.compile(r'((?:\.fa-[a-z0-9-]+,?)+)\{--fa:"((?:\\[0-9a-f]+|\\.|[^"\\]))"\}')
icons = {}
for sel, code in icon_rule.findall(src_css):
    for name in re.findall(r'\.fa-([a-z0-9-]+)', sel):
        icons[name] = code

def cp(code):
    """CSS-tekenreeks (\\f019, \\@ of @) -> codepunt."""
    if code.startswith('\\') and re.fullmatch(r'\\[0-9a-f]+', code):
        return int(code[1:], 16)
    return ord(code[-1])


missing = [n for s in want.values() for n in s if n not in icons]
if missing:
    raise SystemExit('Onbekende iconen: ' + ', '.join(sorted(missing)))

# CSS: basis (alles behalve icoonregels) + gekozen iconen
base = icon_rule.sub('', src_css)
names = sorted(want['solid'] | want['brands'])
css = base.rstrip() + ''.join('.fa-%s{--fa:"%s"}' % (n, icons[n]) for n in names) + '\n'
os.makedirs(os.path.join(here, 'webfonts'), exist_ok=True)
for style, fname in (('solid', 'fa-solid-900.woff2'), ('brands', 'fa-brands-400.woff2')):
    font = TTFont(os.path.join(here, 'src', fname))
    opts = subset.Options()
    opts.flavor = 'woff2'
    opts.layout_features = []
    opts.name_IDs = ['*']
    opts.notdef_outline = True
    s = subset.Subsetter(opts)
    s.populate(unicodes=[cp(icons[n]) for n in want[style]])
    s.subset(font)
    font.flavor = 'woff2'
    font.save(os.path.join(here, 'webfonts', fname))

# Lettertypes krijgen ?v=<hash>: lang gecachete oude versies worden dan niet meer gebruikt.
for fname in ('fa-solid-900.woff2', 'fa-brands-400.woff2'):
    h = hashlib.md5(open(os.path.join(here, 'webfonts', fname), 'rb').read()).hexdigest()[:8]
    css = css.replace('url(../webfonts/%s)' % fname, 'url(../webfonts/%s?v=%s)' % (fname, h))
os.makedirs(os.path.join(here, 'css'), exist_ok=True)
open(os.path.join(here, 'css', 'fa.min.css'), 'w', encoding='utf-8').write(css)

print('Klaar:', len(names), 'iconen')
