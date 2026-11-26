# -*- coding: utf-8 -*-
"""Исполнения знака «серпантин» по предложению Cursor (15-Логотип-дополнения.md).

Восемь листов: шесть конструкций знака + шапки RU/EN + мелочи (вкладка, нашивка).
Рисуется кодом: браузер в песочнице запустить нельзя.
"""
import math
import os
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

FONTS = r"C:\Windows\Fonts"
OUT = Path(__file__).resolve().parent
OUT.mkdir(parents=True, exist_ok=True)

W, H = 1600, 1000
HV = (31, 77, 69)
TER = (196, 65, 26)
CREAM = (246, 243, 238)
GREY = (138, 131, 120)
SAND = (226, 216, 200)


def f(name, size):
    return ImageFont.truetype(os.path.join(FONTS, name), size)


def tw(draw, text, font, tracking=0):
    return sum(draw.textlength(ch, font=font) for ch in text) + tracking * max(0, len(text) - 1)


def tracked(draw, xy, text, font, fill, tracking=0, anchor="ls"):
    x, y = xy
    for ch in text:
        draw.text((x, y), ch, font=font, fill=fill, anchor=anchor)
        x += draw.textlength(ch, font=font) + tracking


def centered(draw, text, font, fill, tracking, cx, y):
    tracked(draw, (cx - tw(draw, text, font, tracking) / 2, y), text, font, fill, tracking)


def card(title, note, dark=False):
    img = Image.new("RGB", (W, H), HV if dark else CREAM)
    d = ImageDraw.Draw(img)
    fg = CREAM if dark else HV
    sub = (206, 198, 184) if dark else GREY
    d.text((86, 56), title, font=f("seguisb.ttf", 23), fill=sub)
    d.line([(86, 862), (W - 86, 862)], fill=sub, width=2)
    d.text((86, 886), note, font=f("segoeui.ttf", 21), fill=sub)
    return img, d, fg, sub


def zigzag(x_left, x_right, y_bottom, n, rise):
    pts = [(x_left, y_bottom)]
    x = x_left
    y = y_bottom
    for _ in range(n):
        x = x_right if x == x_left else x_left
        y -= rise
        pts.append((x, y))
    return pts



def zig_custom(x0, y0, lengths, rise):
    pts = [(x0, y0)]
    x, y = x0, y0
    direction = 1
    for L in lengths:
        x += direction * L
        y -= rise
        pts.append((x, y))
        direction = -direction
    return pts

def trail(draw, pts, color, width=16):
    draw.line(pts, fill=color, width=width, joint="curve")


def ring(draw, p, color, bg, r=16, w=7):
    draw.ellipse([p[0] - r, p[1] - r, p[0] + r, p[1] + r], fill=bg)
    draw.ellipse([p[0] - r, p[1] - r, p[0] + r, p[1] + r], outline=color, width=w)


def dot(draw, p, color, r=13):
    draw.ellipse([p[0] - r, p[1] - r, p[0] + r, p[1] + r], fill=color)


def arrow_tip(draw, tip, prev, color, length=34, spread=26, width=15):
    ang = math.atan2(tip[1] - prev[1], tip[0] - prev[0])
    for s in (-1, 1):
        a = ang + math.pi + s * math.radians(spread)
        draw.line([tip, (tip[0] + length * math.cos(a), tip[1] + length * math.sin(a))],
                  fill=color, width=width)


def wordmark(d, cx, y, fg, ter, size=98, en="NO FLAT CLUB", desc="от прогулки до восхождения"):
    centered(d, "КРУТАЯ ТРОПА", f("arialnb.ttf", size), fg, 12, cx, y)
    centered(d, en, f("seguisb.ttf", 26), ter, 9, cx, y + 50)
    if desc:
        centered(d, desc, f("segoeui.ttf", 21), GREY, 2, cx, y + 92)


# ---------------------------------------------------------------- A. классический
def a():
    img, d, fg, sub = card(
        "A · КЛАССИЧЕСКИЙ СЕРПАНТИН",
        "Три переезда, углы 17–24°, острые повороты · кольцо-старт, точка-цель",
    )
    pts = zig_custom(646, 508, [272, 250, 228], 74)
    trail(d, pts, fg)
    ring(d, pts[0], fg, CREAM)
    dot(d, pts[-1], TER)
    wordmark(d, 800, 620, fg, TER)
    img.save(OUT / "A-классический.png")


# ---------------------------------------------------------------- B. стрелка на конце
def b():
    img, d, fg, sub = card(
        "B · СТРЕЛКА НА КОНЦЕ (НАПРАВЛЕНИЕ МАРШРУТА)",
        "Вместо точки — стрелка: видно, куда идём · точка читалась как конец графика",
    )
    pts = zig_custom(646, 508, [272, 250, 228], 74)
    trail(d, pts, fg)
    ring(d, pts[0], fg, CREAM)
    arrow_tip(d, pts[-1], pts[-2], TER)
    wordmark(d, 800, 620, fg, TER)
    img.save(OUT / "B-стрелка.png")


# ---------------------------------------------------------------- C. плоскость + серпантин
def c():
    img, d, fg, sub = card(
        "C · ПЛОСКОСТЬ ВНИЗУ, ТРОПА ВВЕРХ",
        "Тонкая линия — плоскость; кольцо на ней — старт · соединяет «плоско — нет» и серпантин",
    )
    d.line([(606, 522), (986, 522)], fill=SAND, width=5)
    pts = zig_custom(640, 522, [276, 252, 228], 74)
    trail(d, pts, fg)
    ring(d, pts[0], fg, CREAM)
    arrow_tip(d, pts[-1], pts[-2], TER)
    wordmark(d, 800, 620, fg, TER)
    img.save(OUT / "C-плоско-и-повороты.png")


# ---------------------------------------------------------------- D. склон
def d_variant():
    img, d, fg, sub = card(
        "D · ПЕРСПЕКТИВА: ПЕРЕЕЗДЫ КОРОЧЕ КВЕРХУ",
        "Дальние переезды короче · читается как подъём, без лишней линии",
    )
    pts = zig_custom(646, 508, [294, 236, 180], 64)
    trail(d, pts, fg)
    ring(d, pts[0], fg, CREAM)
    arrow_tip(d, pts[-1], pts[-2], TER)
    wordmark(d, 800, 620, fg, TER)
    img.save(OUT / "D-на-склоне.png")


# ---------------------------------------------------------------- E. иконка
def e():
    img, d, fg, sub = card(
        "E · ЗНАК-ИКОНКА (ВКЛАДКА, АВАТАР)",
        "Тропа в плашке, без кольца и стрелки · три переезда, один цвет",
    )
    d.rounded_rectangle([652, 196, 948, 492], radius=36, fill=fg)
    pts = zigzag(700, 900, 440, 3, 66)
    trail(d, pts, CREAM, width=19)
    centered(d, "КРУТАЯ ТРОПА", f("arialnb.ttf", 96), fg, 12, 800, 612)
    centered(d, "NO FLAT CLUB", f("seguisb.ttf", 26), TER, 9, 800, 660)
    centered(d, "от прогулки до восхождения", f("segoeui.ttf", 21), GREY, 2, 800, 700)
    img.save(OUT / "E-иконка.png")


# ---------------------------------------------------------------- F. две тропы пунктиром
def f_variant():
    img, d, fg, sub = card(
        "F · ПРЯМОЙ ПУТЬ ПУНКТИРОМ (ТОЛЬКО КРУПНО)",
        "Пунктир — короткая дорога, которой не идём · годится для плаката, не для шапки",
    )
    pts = zigzag(646, 946, 470, 3, 76)
    # пунктир от старта к финишу
    x1, y1 = pts[0]
    x2, y2 = pts[-1]
    steps = 26
    for i in range(steps):
        if i % 2:
            continue
        t0, t1 = i / steps, (i + 1) / steps
        d.line([(x1 + (x2 - x1) * t0, y1 + (y2 - y1) * t0),
                (x1 + (x2 - x1) * t1, y1 + (y2 - y1) * t1)], fill=SAND, width=6)
    trail(d, pts, fg)
    ring(d, pts[0], fg, CREAM)
    arrow_tip(d, pts[-1], pts[-2], TER)
    wordmark(d, 800, 620, fg, TER)
    img.save(OUT / "F-пунктир.png")


# ---------------------------------------------------------------- G. шапки
def g():
    img = Image.new("RGB", (W, H), CREAM)
    d = ImageDraw.Draw(img)
    d.text((86, 56), "G · ШАПКИ САЙТА: РУССКАЯ И АНГЛИЙСКАЯ", font=f("seguisb.ttf", 23), fill=GREY)
    d.line([(86, 862), (W - 86, 862)], fill=GREY, width=2)
    d.text((86, 886), "Один знак, две подписи · в русской шапке английского имени нет", font=f("segoeui.ttf", 21), fill=GREY)

    for i, (bg, title, desc, menu, button, fg, sub) in enumerate([
        (CREAM, "Крутая тропа", "от прогулки до восхождения", ["Расписание", "Туры", "Команда"], "Записаться", HV, GREY),
        (HV, "No Flat Club", "from a walk to a summit", ["Schedule", "Trips", "Team"], "Book", CREAM, (206, 198, 184)),
    ]):
        top = 150 + i * 300
        if bg == CREAM:
            d.rounded_rectangle([86, top, 1514, top + 210], radius=18, fill=(252, 250, 246), outline=SAND, width=2)
        else:
            d.rounded_rectangle([86, top, 1514, top + 210], radius=18, fill=HV)
        pts = zigzag(150, 300, top + 168, 3, 34)
        trail(d, pts, fg, width=9)
        ring(d, pts[0], fg, bg if bg != CREAM else (252, 250, 246), r=10, w=5)
        arrow_tip(d, pts[-1], pts[-2], TER, length=20, spread=26, width=9)
        d.text((340, top + 66), title, font=(f("seguisb.ttf", 42) if bg == CREAM else f("arialnb.ttf", 44)), fill=fg)
        d.text((342, top + 122), desc, font=f("segoeui.ttf", 22), fill=sub)
        mx = 900
        for item in menu:
            d.text((mx, top + 104), item, font=f("segoeui.ttf", 23), fill=fg)
            mx += d.textlength(item, font=f("segoeui.ttf", 23)) + 40
        d.rounded_rectangle([1310, top + 78, 1478, top + 138], radius=30, fill=TER)
        d.text((1332, top + 96), button, font=f("seguisb.ttf", 21), fill=CREAM)
        d.text((86, top + 222), "русская версия" if bg == CREAM else "английская версия",
               font=f("segoeui.ttf", 20), fill=GREY)

    img.save(OUT / "G-шапки.png")


# ---------------------------------------------------------------- H. мелочи
def _arc_text(img, center, radius, text, font, fill, start_deg, end_deg, tracking=5):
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


def h():
    img = Image.new("RGB", (W, H), CREAM)
    d = ImageDraw.Draw(img)
    d.text((86, 56), "H · МЕЛОЧИ: ВКЛАДКА, АВАТАР, НАШИВКА", font=f("seguisb.ttf", 23), fill=GREY)
    d.line([(86, 862), (W - 86, 862)], fill=GREY, width=2)
    d.text((86, 886), "Проверка размера: 64, 48, 32, 24, 16 точек · и круглая нашивка", font=f("segoeui.ttf", 21), fill=GREY)

    # знак в 256, затем уменьшения
    base = Image.new("RGBA", (256, 256), CREAM + (255,))
    bd = ImageDraw.Draw(base)
    pts = zigzag(48, 208, 200, 3, 52)
    trail(bd, pts, HV, width=18)
    sizes = [64, 48, 32, 24, 16]
    x = 110
    for s in sizes:
        im = base.resize((s, s), Image.LANCZOS)
        img.paste(im, (x, 300 + (64 - s) // 2), im)
        d.text((x, 400), f"{s} px", font=f("segoeui.ttf", 19), fill=GREY)
        x += s + 52

    # нашивка
    cx, cy, r = 1170, 330, 200
    d.ellipse([cx - r, cy - r, cx + r, cy + r], outline=HV, width=7)
    d.ellipse([cx - r + 14, cy - r + 14, cx + r - 14, cy + r - 14], outline=TER, width=3)
    _arc_text(img, (cx, cy), r - 46, "КРУТАЯ ТРОПА", f("seguisb.ttf", 30), HV, 198, 342, tracking=5)
    pts = zigzag(cx - 78, cx + 84, cy + 60, 3, 34)
    trail(d, pts, HV, width=13)
    ring(d, pts[0], HV, CREAM, r=11, w=5)
    arrow_tip(d, pts[-1], pts[-2], TER, length=22, spread=26, width=11)
    d.text((cx - 52, cy + 128), "NO FLAT", font=f("seguisb.ttf", 26), fill=TER)
    img.save(OUT / "H-мелочи.png")


def sheet():
    files = ["A-классический.png", "B-стрелка.png", "C-плоско-и-повороты.png",
             "D-на-склоне.png", "E-иконка.png", "F-пунктир.png", "G-шапки.png", "H-мелочи.png"]
    cols, tw_, th, pad = 2, 780, 488, 26
    rows = (len(files) + cols - 1) // cols
    sb = Image.new("RGB", (cols * tw_ + pad * (cols + 1), rows * th + pad * (rows + 1) + 70), CREAM)
    sd = ImageDraw.Draw(sb)
    sd.text((pad, 22), "СЕРПАНТИН · восемь исполнений (DSH, 23.11.2026)", font=f("seguisb.ttf", 26), fill=HV)
    for i, name in enumerate(files):
        im = Image.open(OUT / name).convert("RGB").resize((tw_, th), Image.LANCZOS)
        c, r = i % cols, i // cols
        x = pad + c * (tw_ + pad)
        y = 70 + pad + r * (th + pad)
        sb.paste(im, (x, y))
        sd.rectangle([x, y, x + tw_, y + th], outline=SAND, width=2)
    sb.save(OUT / "контрольный-лист.png")


if __name__ == "__main__":
    a(); b(); c(); d_variant(); e(); f_variant(); g(); h()
    sheet()
    print("Готово:", len(list(OUT.glob("*.png"))))
