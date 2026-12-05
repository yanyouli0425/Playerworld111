"""Build local SVG presentation assets without changing the source gem artwork."""
import base64
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1] / 'public/images/identity'


def mix(a, b, amount):
    return tuple(x + (y - x) * amount for x, y in zip(a, b))


def color(rgb):
    return '#' + ''.join(f'{round(channel):02x}' for channel in rgb)


for level in range(1, 76):
    source = ROOT / 'source' / f'honor-{level:02}.png'
    encoded = base64.b64encode(source.read_bytes()).decode()
    depth = (level - 1) / 74
    # Map luminance into the brand-blue family; retain every original facet and silhouette.
    base = mix((108, 190, 255), (22, 117, 246), depth * 2) if depth <= .5 else mix((22, 117, 246), (5, 29, 111), (depth - .5) * 2)
    shades = [tuple(c * .28 for c in base), tuple(c * .68 for c in base), base, mix(base, (255, 255, 255), .48), (255, 255, 255)]
    functions = ''.join(f'<feFunc{channel} type="table" tableValues="' + ' '.join(f'{shade[index]/255:.4f}' for shade in shades) + '"/>' for index, channel in enumerate('RGB'))
    target = ROOT / 'spending' / f'level-{level:02}.svg'
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_text(f'''<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="96" height="48" viewBox="0 0 96 48" role="img" aria-label="平台消费等级{level}级">
<title>平台消费等级 {level} 级</title>
<defs><filter id="brand-blue" color-interpolation-filters="sRGB"><feColorMatrix type="saturate" values="0"/><feComponentTransfer><feFuncR type="gamma" amplitude="1" exponent=".65" offset="0"/><feFuncG type="gamma" amplitude="1" exponent=".65" offset="0"/><feFuncB type="gamma" amplitude="1" exponent=".65" offset="0"/></feComponentTransfer><feComponentTransfer>{functions}</feComponentTransfer></filter></defs>
<image width="96" height="48" filter="url(#brand-blue)" xlink:href="data:image/png;base64,{encoded}"/>
</svg>''')

for level in range(1, 21):
    depth = (level - 1) / 19
    if depth < .5:
        base = mix((255, 214, 225), (239, 48, 82), depth * 2)
    else:
        base = mix((239, 48, 82), (133, 10, 43), (depth - .5) * 2)
    light = color(mix(base, (255, 255, 255), .48))
    primary = color(base)
    dark = color(tuple(c * .69 for c in base))
    ink = '#ffffff'
    # The numeral belongs to the rounded heart; shop names remain live application text.
    edge = '<path d="m139 36 8-8-1 8-7 3Z" fill="#d9e8ff" opacity=".75"/>' if level >= 13 else ''
    target = ROOT / 'fans' / f'level-{level:02}.svg'
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_text(f'''<svg xmlns="http://www.w3.org/2000/svg" width="150" height="48" viewBox="0 0 150 48" role="img" aria-label="店铺粉丝灯牌{level}级">
<title>店铺粉丝灯牌 {level} 级</title>
<defs>
<linearGradient id="glass" x1="0" y1="0" x2=".35" y2="1" gradientUnits="objectBoundingBox"><stop stop-color="{light}"/><stop offset=".5" stop-color="{primary}"/><stop offset="1" stop-color="{dark}"/></linearGradient>
<linearGradient id="heart" x2=".7" y2="1"><stop stop-color="{light}"/><stop offset=".6" stop-color="{primary}"/><stop offset="1" stop-color="{dark}"/></linearGradient>
<linearGradient id="shine" x2="0" y2="1"><stop stop-color="white" stop-opacity=".65"/><stop offset="1" stop-color="white" stop-opacity="0"/></linearGradient>
</defs>
<rect x="13" y="9" width="134" height="35" rx="17.5" fill="{dark}" opacity=".23"/>
<rect x="12" y="7" width="136" height="35" rx="17.5" fill="url(#glass)" stroke="{light}" stroke-width="1.5"/>
<rect x="14" y="9" width="132" height="30" rx="15" fill="none" stroke="white" stroke-opacity=".72"/>
<path d="M40 10h88a12 12 0 0 1 12 9H40Z" fill="url(#shine)"/>
{edge}
<path d="M25 44C19 38 3 29 3 16C3 4 17 0 25 10C33 0 47 4 47 16C47 29 31 38 25 44Z" fill="{dark}" opacity=".25" transform="translate(0 2)"/>
<path d="M25 43C19 37 3 28 3 15C3 3 17-1 25 9C33-1 47 3 47 15C47 28 31 37 25 43Z" fill="url(#heart)" stroke="{light}" stroke-width="1.7"/>
<path d="M25 40C18 33 5 26 5 15C5 5 17 2 25 12C33 2 45 5 45 15C45 26 32 33 25 40Z" fill="none" stroke="white" stroke-opacity=".68" stroke-width=".8"/>
<path d="M8 13c1-6 7-8 11-5" fill="none" stroke="white" stroke-opacity=".9" stroke-width="3" stroke-linecap="round"/>
<text x="25" y="28" text-anchor="middle" font-family="Arial,sans-serif" font-weight="700" font-size="{20 if level < 10 else 18}" fill="{ink}">{level}</text>
</svg>''')

    # Keep the heart and numeral at full scale; shorten only the name capsule.
    short = target.read_text().replace('width="150"', 'width="116"').replace('viewBox="0 0 150 48"', 'viewBox="0 0 116 48"')
    short = short.replace('width="134"', 'width="100"').replace('width="136"', 'width="102"').replace('width="132"', 'width="98"')
    short = short.replace('M40 10h88', 'M40 10h54').replace('m139 36', 'm105 36')
    target.with_name(f'level-{level:02}-short.svg').write_text(short)

print('Built 75 blue gem badges and 20 red heart fan badges in two widths.')
