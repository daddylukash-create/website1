# -*- coding: utf-8 -*-
"""Сравнение трёх вариантов нашивки: два дуговых и два прямых подхода.

Рисуется кодом; шрифты — заменители.
"""
import math
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

FONTS = r"C:\Windows\Fonts"
OUT = Path(__file__).resolve().parent

W, H = 1600, 1100
HV = (31, 77, 69)
TER = (196, 65, 26)
CREAM = (246, 243, 238)
GREY = (138, 131, 120)
SAND = (226, 216, 200)


def f(name, size):
    return ImageFont.truetype(str(Path(FONTS) / name), size)


def tw(draw, text, font, tracking=0):
    return sum(draw.textlength(ch, font=font) for ch in text) + tracking * max(0, len(text) - 1)


def centered(draw, text, font, fill, tracking, cx, y):
    w = tw(draw, text, font, tracking)
    x = cx - w / 2
    for ch in text:
        draw.text((x, y), ch, font=font, fill=fill, anchor="ls")
        x += draw.textlength(ch, font=font) + tracking


def zigzag(x_left, x_right, y_bottom, n, rise):
    pts = [(x_left, y_bottom)]
    x, y = x_left, y_bottom
    for _ in range(n):
        x = x_right if x == x_left else x_left
        y -= rise
        pts.append((x, y))
    return pts


def trail(draw, pts, color, width):
    draw.line(pts, fill=color, width=width, joint="curve")


def ring(draw, p, color, bg, r, w):
    draw.ellipse([p[0] - r, p[1] - r, p[0] + r, p[1] + r], fill=bg)
    draw.ellipse([p[0] - r, p[1] - r, p[0] + r, p[1] + r], outline=color, width=w)


def arrow_tip(draw, tip, prev, color, length, spread=26, width=None):
    width = width or max(6, int(length * 0.42))
    ang = math.atan2(tip[1] - prev[1], tip[0] - prev[0])
    for s in (-1, 1):
        a = ang + math.pi + s * math.radians(spread)
        draw.line([tip, (tip[0] + length * math.cos(a), tip[1] + length * math.sin(a))], fill=color, width=width)


def arc_text(img, center, radius, text, font, fill, start_deg, end_deg, tracking):
    d0 = ImageDraw.Draw(img)
    widths = [int(d0.textlength(ch, font=font)) for ch in text]
    total = sum(widths) + tracking * (len(text) - 1)
    span = math.radians(end_deg - start_deg)
    scale = abs(span) * radius / total
    sign = 1 if end_deg > start_deg else -1
    a = math.radians(start_deg)
    box = font.size * 2 + 90
    for ch, cw in zip(text, widths):
        step = sign * (cw + tracking) * scale / radius
        ang = a + step / 2
        px = center[0] + radius * math.cos(ang)
        py = center[1] + radius * math.sin(ang)
        tmp = Image.new("RGBA", (box, box), (0, 0, 0, 0))
        ImageDraw.Draw(tmp).text((box / 2, font.size + 45), ch, font=font, fill=fill, anchor="ms")
        tmp = tmp.rotate(270 - math.degrees(ang), resample=Image.BICUBIC, center=(box / 2, box / 2))
        img.paste(tmp, (int(px - box / 2), int(py - font.size - 45 + font.size / 2)), tmp)
        a += step


def badge(kind, size):
    """kind: 'arcs' — две дуги (Cursor); 'arc-straight' — дуга сверху, прямая снизу;
    'straight' — без дуг, две прямые строки."""
    s = 4  # рисуем крупно и уменьшаем для честной проверки
    n = size * s
    img = Image.new("RGBA", (n, n), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    k = n / 560
    cx = cy = n / 2
    r = 262 * k
    d.ellipse([cx - r, cy - r, cx + r, cy + r], fill=HV)
    d.ellipse([cx - r + 12 * k, cy - r + 12 * k, cx + r - 12 * k, cy + r - 12 * k], outline=TER, width=max(2, int(4 * k)))
    trail_w = max(3, int(13 * k))
    if kind in ("arcs", "arc-straight"):
        arc_text(img, (cx, cy), r - 62 * k, "КРУТАЯ ТРОПА", f("seguisb.ttf", max(10, int(30 * k))), CREAM, 198, 342, 4)
    if kind == "arcs":
        arc_text(img, (cx, cy), r - 60 * k, "NO FLAT", f("seguisb.ttf", max(9, int(26 * k))), TER, 158, 22, 4)
    if kind == "straight":
        centered(d, "КРУТАЯ ТРОПА", f("seguisb.ttf", max(10, int(30 * k))), CREAM, 3, cx, cy - 128 * k)
    pts = zigzag(cx - 100 * k, cx + 104 * k, cy + 54 * k, 3, 40 * k)
    trail(d, pts, CREAM, trail_w)
    ring(d, pts[0], CREAM, HV, 13 * k, max(2, int(5 * k)))
    arrow_tip(d, pts[-1], pts[-2], TER, 30 * k, width=max(3, int(12 * k)))
    if kind == "arc-straight":
        d.text((cx, cy + 150 * k), "NO FLAT", font=f("seguisb.ttf", max(9, int(28 * k))), fill=TER, anchor="ms")
    if kind == "straight":
        d.text((cx, cy + 140 * k), "NO FLAT", font=f("seguisb.ttf", max(9, int(28 * k))), fill=TER, anchor="ms")
    return img.resize((size, size), Image.LANCZOS)


def main():
    img = Image.new("RGB", (W, H), CREAM)
    d = ImageDraw.Draw(img)
    d.text((80, 50), "НАШИВКА · ТРИ ВАРИАНТА, ДВА РАЗМЕРА", font=f("seguisb.ttf", 26), fill=HV)
    d.text((80, 92), "Слева и в центре — нашивка Cursor и моя правка; справа — вариант без дуг. Нижний ряд — как это будет на куртке (3,5 см)",
           font=f("segoeui.ttf", 20), fill=GREY)

    kinds = [("arcs", "1 · ДВЕ ДУГИ (Cursor)"), ("arc-straight", "2 · ДУГА СВЕРХУ, NO FLAT ПРЯМО"), ("straight", "3 · БЕЗ ДУГ")]
    x = 90
    for kind, label in kinds:
        big = badge(kind, 440)
        small = badge(kind, 140)
        img.paste(big, (x, 200), big)
        img.paste(small, (x + 150, 690), small)
        d.text((x, 860), label, font=f("seguisb.ttf", 22), fill=HV)
        d.text((x, 892), "3,5 см на ткани" if False else "размер для печати 440 px", font=f("segoeui.ttf", 18), fill=GREY)
        d.text((x + 150, 840), "3,5 см", font=f("segoeui.ttf", 18), fill=GREY)
        x += 500

    d.line([(80, 980), (W - 80, 980)], fill=SAND, width=2)
    d.text((80, 1000), "Проверка: на 3,5 см дуга и стрелка ещё читаются, пунктир — нет · поэтому на ткани только сплошная линия",
           font=f("segoeui.ttf", 19), fill=GREY)
    img.save(OUT / "сравнение-нашивок.png")


if __name__ == "__main__":
    main()
    print("ok")
