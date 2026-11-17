"""Builds every logo/icon file from resources/brand/sarilikha-logo.png.

    python resources/brand/build-icons.py

Outputs (all from the one source, so they always match):
  public/images/logo.png              emblem on cream, 512 px — header badge, x-brand-logo, print/PDF reports
  public/images/logo-full.png         emblem + "SariLikha / Smart Market Access", 1200 px wide
  public/favicon.ico                  round emblem, 16/32/48 px, transparent corners
  public/images/icons/favicon-*.png   round emblem, 32 and 96 px (the offline page embeds the 96 px one)
  public/images/icons/icon-*.png      PWA / home-screen icons: emblem on cream
  public/images/icons/icon-maskable-* emblem inside Android's 80% safe zone
  public/images/icons/splash-*.png    iOS splash screens: the full logo centred on cream

The source is the 2000 x 2000 logo: emblem (circle + basket) centred at
x 1001, y 836 with a radius of ~420 px, the two text lines below it.
"""
from pathlib import Path

from PIL import Image, ImageDraw

ROOT = Path(__file__).resolve().parents[2]
SRC = ROOT / 'resources/brand/sarilikha-logo.png'
OUT = ROOT / 'public'
CREAM = (251, 239, 213)

CX, CY, R = 1001, 836, 420               # emblem centre and radius in the source
FULL_BOX = (447, 450, 1511, 1625)        # emblem + both text lines

src = Image.open(SRC).convert('RGBA')

# The emblem alone on cream: wider crops (app icons, maskable) must never
# reach the wording below it.
EMBLEM_BOX = (CX - R - 20, CY - R - 20, CX + R + 20, CY + R + 10)
emblem_src = Image.new('RGBA', (src.width * 2, src.height * 2), CREAM + (255,))
OFFSET = src.width // 2  # room for crops wider than the source
emblem_src.paste(src.crop(EMBLEM_BOX), (EMBLEM_BOX[0] + OFFSET, EMBLEM_BOX[1] + OFFSET))


def emblem(size: int, fill: float, round_mask: bool = False) -> Image.Image:
    """The emblem filling `fill` of a `size` px square (cream background)."""
    half = R / fill
    cx, cy = CX + OFFSET, CY + OFFSET
    crop = emblem_src.crop((int(cx - half), int(cy - half), int(cx + half), int(cy + half)))
    img = crop.resize((size, size), Image.LANCZOS)
    if round_mask:
        # draw the mask big and shrink it for a smooth edge
        big = Image.new('L', (size * 4, size * 4), 0)
        ImageDraw.Draw(big).ellipse((0, 0, size * 4 - 1, size * 4 - 1), fill=255)
        img.putalpha(big.resize((size, size), Image.LANCZOS))
    return img


def save_png(img: Image.Image, path: Path) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    img.save(path, 'PNG', optimize=True)
    print(f'{path.relative_to(ROOT)}  {img.size[0]}x{img.size[1]}')


# Header / badge logo — shown in a circle (rounded-full), so the emblem fills ~93%.
save_png(emblem(512, 0.93).convert('RGB'), OUT / 'images/logo.png')

# Full lockup with the wording, on cream.
full = src.crop(FULL_BOX)
pad = 60
canvas = Image.new('RGB', (full.width + pad * 2, full.height + pad * 2), CREAM)
canvas.paste(full, (pad, pad), full)
width = 1200
save_png(canvas.resize((width, round(canvas.height * width / canvas.width)), Image.LANCZOS), OUT / 'images/logo-full.png')

# Browser-tab icons: round, transparent corners, emblem fills the circle.
for size in (32, 96):
    save_png(emblem(size, 0.98, round_mask=True), OUT / f'images/icons/favicon-{size}x{size}.png')
ico = emblem(256, 0.98, round_mask=True)
ico.save(OUT / 'favicon.ico', sizes=[(16, 16), (32, 32), (48, 48)])
print('public/favicon.ico  16/32/48')

# PWA "any" icons: emblem at 86% on cream.
for size in (72, 96, 128, 144, 152, 192, 384, 512):
    save_png(emblem(size, 0.86).convert('RGB'), OUT / f'images/icons/icon-{size}x{size}.png')

# Maskable icons: the emblem stays inside the 80% safe circle.
for size in (192, 512):
    save_png(emblem(size, 0.74).convert('RGB'), OUT / f'images/icons/icon-maskable-{size}x{size}.png')

# iOS splash screens: full logo at ~55% of the short side, centred on cream.
for name in ('640x1136', '750x1334', '828x1792', '1125x2436', '1242x2208', '1242x2688',
             '1536x2048', '1668x2224', '1668x2388', '2048x2732'):
    w, h = map(int, name.split('x'))
    splash = Image.new('RGB', (w, h), CREAM)
    target = int(min(w, h) * 0.55)
    scaled = full.resize((target, round(full.height * target / full.width)), Image.LANCZOS)
    splash.paste(scaled, ((w - scaled.width) // 2, (h - scaled.height) // 2), scaled)
    save_png(splash, OUT / f'images/icons/splash-{name}.png')
