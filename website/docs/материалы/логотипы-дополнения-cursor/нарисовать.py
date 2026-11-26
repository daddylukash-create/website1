# -*- coding: utf-8 -*-
"""Эскизы к бренду «Крутая тропа».

Второй заход (картинки 07–12): одна тропа зигзагом, как маршрут на карте.
Прямой путь, если он есть, показан пунктиром. Раздвоение троп — только в картинках 01–06.

Картинки DeepSeek в папке «логотипы-крутая-тропа» этот скрипт не открывает и не перезаписывает.
Шрифты Segoe UI — заменители, как в его эскизах. Цвета те же, что уже стоят на сайте.
"""
import math
import os
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

FONTS = r"C:\Windows\Fonts"
OUT = Path(__file__).resolve().parent

W, H = 1600, 1000
HV = (31, 77, 69)
TER = (196, 65, 26)
CREAM = (246, 243, 238)
INK = (26, 32, 30)
GREY = (138, 131, 120)
SAND = (226, 216, 200)
CREAM_DIM = (206, 198, 184)


def font(name, size):
    return ImageFont.truetype(os.path.join(FONTS, name), size)


def tracked_width(draw, text, face, tracking):
    return sum(draw.textlength(ch, font=face) for ch in text) + tracking * max(0, len(text) - 1)


def draw_tracked(draw, xy, text, face, fill, tracking=0):
    x, y = xy
    for ch in text:
        draw.text((x, y), ch, font=face, fill=fill, anchor="ls")
        x += draw.textlength(ch, font=face) + tracking


def center_tracked(draw, text, face, fill, tracking, cx, y):
    width = tracked_width(draw, text, face, tracking)
    draw_tracked(draw, (cx - width / 2, y), text, face, fill, tracking)


def card(title, note, dark=False):
    img = Image.new("RGB", (W, H), HV if dark else CREAM)
    draw = ImageDraw.Draw(img)
    fg = CREAM if dark else HV
    sub = CREAM_DIM if dark else GREY
    draw.text((86, 64), title, font=font("seguisb.ttf", 23), fill=sub)
    draw.line([(86, 852), (W - 86, 852)], fill=sub, width=2)
    draw.text((86, 878), note, font=font("segoeui.ttf", 21), fill=sub)
    return img, draw, fg, sub


def name_below(draw, cx, y, fg, size=78):
    center_tracked(draw, "Крутая тропа", font("seguisb.ttf", size), fg, 1, cx, y)
    center_tracked(draw, "от прогулки до восхождения", font("segoeui.ttf", 24), GREY, 1, cx, y + 48)


def two_paths(draw, ox, oy, scale, color, accent):
    """Развилка: общий старт, длинная пологая прогулка и короткий крутой подъём."""

    def pt(x, y):
        return (ox + x * scale, oy + y * scale)

    width = max(2, int(round(16 * scale)))
    draw.line([pt(0, 168), pt(64, 156)], fill=color, width=width, joint="curve")
    draw.line([pt(64, 156), pt(180, 146), pt(300, 140)], fill=color, width=width, joint="curve")
    draw.line([pt(64, 156), pt(118, 88), pt(162, 22)], fill=color, width=width, joint="curve")
    for x, y, radius, fill in (
        (0, 168, 11, color),
        (300, 140, 6, color),
        (162, 22, 12, accent),
    ):
        cx, cy = pt(x, y)
        r = radius * scale
        draw.ellipse([cx - r, cy - r, cx + r, cy + r], fill=fill)


def cairn(draw, cx, top, scale, color, accent):
    """Три камня стопкой. Верхний — рыжий, это цель."""
    stones = ((18, 16, True), (34, 20, False), (52, 22, False))
    gap = 9 * scale
    y = top
    for hw, h, hot in stones:
        hh = h * scale
        hww = hw * scale
        yb = y + hh
        draw.polygon(
            [
                (cx - hww, yb),
                (cx - hww * 0.72, y + hh * 0.28),
                (cx - hww * 0.12, y + hh * 0.04),
                (cx + hww * 0.2, y),
                (cx + hww * 0.78, y + hh * 0.3),
                (cx + hww * 0.96, yb - hh * 0.04),
            ],
            fill=accent if hot else color,
        )
        y = yb + gap
    ground = 130 * scale
    draw.line(
        [(cx - ground / 2, y + 8 * scale), (cx + ground / 2, y + 8 * scale)],
        fill=SAND,
        width=max(2, int(round(3 * scale))),
    )


def size_chip(base, mark, label, xy, dark=False):
    """Маленький квадрат: как знак живёт в иконке вкладки."""
    x, y = xy
    tile = Image.new("RGB", (92, 118), HV if dark else CREAM)
    td = ImageDraw.Draw(tile)
    td.rounded_rectangle([8, 8, 84, 84], radius=16, outline=SAND, width=2)
    mark(td)
    td.text((46, 100), label, font=font("segoeui.ttf", 16), fill=GREY, anchor="ms")
    base.paste(tile, (x, y))


def v1():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 1 · ДВЕ ТРОПЫ",
        "Один клуб, два масштаба: пологая прогулка уходит вдаль, крутой подъём — к рыжей точке.",
    )
    two_paths(draw, 628, 300, 1.05, fg, TER)
    name_below(draw, 800, 680, fg)

    def big(td):
        two_paths(td, 14, 22, 0.20, HV, TER)

    def tiny(td):
        two_paths(td, 16, 24, 0.18, CREAM, TER)

    size_chip(img, big, "крупно", (1320, 250))
    size_chip(img, tiny, "на тёмном", (1320, 390), dark=True)
    img.save(OUT / "01-две-тропы.png")


def v2():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 2 · КАМНИ НА ТРОПЕ",
        "Пирамидка из камней: в горах так метят «ты на тропе». Верхний камень — цель.",
    )
    cairn(draw, 800, 250, 2.4, fg, TER)
    name_below(draw, 800, 680, fg)

    def big(td):
        cairn(td, 46, 14, 0.62, HV, TER)

    def tiny(td):
        cairn(td, 46, 16, 0.52, CREAM, TER)

    size_chip(img, big, "крупно", (1320, 250))
    size_chip(img, tiny, "на тёмном", (1320, 390), dark=True)
    img.save(OUT / "02-камни.png")


def v3():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 3 · СЛОВО НА ТРОПЕ",
        "Буквы стоят ровно, чтобы имя легко читалось. Вверх уходит тропа под словом.",
    )
    face = font("seguisb.ttf", 92)
    text = "Крутая тропа"
    width = tracked_width(draw, text, face, 1)
    x0 = 800 - width / 2
    draw_tracked(draw, (x0, 400), text, face, fg, 1)
    path_left = x0 - 8
    path_flat = x0 + width + 6
    tip_x, tip_y = path_flat + 78, 392
    draw.polygon(
        [
            (path_left, 492),
            (path_flat, 492),
            (tip_x, tip_y),
            (tip_x - 18, tip_y + 36),
            (path_flat + 10, 534),
            (path_left, 534),
        ],
        fill=fg,
    )
    draw.ellipse([tip_x - 12, tip_y - 12, tip_x + 12, tip_y + 12], fill=TER)
    center_tracked(draw, "от прогулки до восхождения", font("segoeui.ttf", 26), GREY, 1, 800, 640)
    img.save(OUT / "03-слово-на-тропе.png")


def v4():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 4 · КАК ЭТО СТОИТ В ШАПКЕ САЙТА",
        "Русская шапка без английского имени. Английское имя — только на английской странице.",
    )
    draw.text((100, 188), "РУССКАЯ ШАПКА", font=font("seguisb.ttf", 18), fill=GREY)
    draw.rounded_rectangle([86, 224, 1514, 400], radius=18, fill=CREAM, outline=SAND, width=2)
    two_paths(draw, 118, 258, 0.42, HV, TER)
    draw.text((330, 286), "Крутая тропа", font=font("seguisb.ttf", 42), fill=HV, anchor="ls")
    draw.text((330, 338), "от прогулки до восхождения", font=font("segoeui.ttf", 20), fill=GREY, anchor="ls")
    menu = ("Расписание", "Туры", "Команда")
    mx = 980
    for item in menu:
        draw.text((mx, 312), item, font=font("segoeui.ttf", 20), fill=INK, anchor="ls")
        mx += int(draw.textlength(item, font=font("segoeui.ttf", 20))) + 28
    draw.rounded_rectangle([1324, 286, 1476, 338], radius=26, fill=TER)
    draw.text((1400, 312), "Записаться", font=font("seguisb.ttf", 18), fill=CREAM, anchor="ms")

    draw.text((100, 448), "АНГЛИЙСКАЯ ШАПКА", font=font("seguisb.ttf", 18), fill=GREY)
    draw.rounded_rectangle([86, 484, 1514, 660], radius=18, fill=HV)
    two_paths(draw, 118, 518, 0.42, CREAM, TER)
    draw.text((330, 546), "No Flat Club", font=font("seguisb.ttf", 42), fill=CREAM, anchor="ls")
    draw.text((330, 598), "from a walk to a summit", font=font("segoeui.ttf", 20), fill=CREAM_DIM, anchor="ls")
    img.save(OUT / "04-шапка.png")


def v5():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 5 · ШУТКА ДЛЯ ФУТБОЛКИ",
        "«Без дивана» — отдельная фраза для вещей и соцсетей. Это не замена имени клуба.",
        dark=True,
    )
    two_paths(draw, 673, 230, 0.78, CREAM, TER)
    center_tracked(draw, "Без дивана", font("seguisb.ttf", 108), CREAM, 1, 800, 560)
    draw.line([(620, 600), (980, 600)], fill=TER, width=4)
    center_tracked(draw, "Крутая тропа", font("segoeui.ttf", 28), CREAM_DIM, 2, 800, 660)
    img.save(OUT / "05-без-дивана.png")


def v6():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 6 · ГДЕ КАКОЕ ИМЯ",
        "Три роли. В одной подписи два имени рядом не ставим.",
    )
    columns = (
        (100, "Сайт по-русски", "Крутая тропа", "от прогулки до восхождения", "Так говорим, ищем и пишем в шапке."),
        (580, "Вещи и чат", "NO FLAT", "без дивана", "Нашивка, наклейка, ник. Шутка — отдельно."),
        (1060, "Сайт по-английски", "No Flat Club", "from a walk to a summit", "Английская страница и письма туда."),
    )
    note_face = font("segoeui.ttf", 22)
    for x, where, main, second, why in columns:
        draw.rounded_rectangle([x, 200, x + 440, 760], radius=22, outline=SAND, width=2)
        draw.text((x + 36, 248), where, font=font("seguisb.ttf", 20), fill=GREY)
        draw.text((x + 36, 360), main, font=font("seguisb.ttf", 40), fill=HV)
        draw.text((x + 36, 430), second, font=font("segoeui.ttf", 24), fill=TER)
        line = ""
        yy = 560
        for word in why.split():
            trial = word if not line else line + " " + word
            if draw.textlength(trial, font=note_face) <= 368:
                line = trial
            else:
                draw.text((x + 36, yy), line, font=note_face, fill=INK)
                yy += 32
                line = word
        if line:
            draw.text((x + 36, yy), line, font=note_face, fill=INK)
    img.save(OUT / "06-где-какое-имя.png")


# Маршрут читается снизу вверх: длинные шаги поперёк склона, короткие подъёмы.
# Так на карте выглядит серпантин, а не график и не развилка.
ROUTE = (
    (18, 214),
    (210, 200),
    (132, 154),
    (248, 138),
    (158, 88),
    (268, 70),
    (198, 14),
)


def dashed(draw, a, b, fill, width, dash, gap):
    x1, y1 = a
    x2, y2 = b
    dist = math.hypot(x2 - x1, y2 - y1)
    if dist == 0:
        return
    ux, uy = (x2 - x1) / dist, (y2 - y1) / dist
    t = 0
    while t < dist:
        t2 = min(dist, t + dash)
        draw.line([(x1 + ux * t, y1 + uy * t), (x1 + ux * t2, y1 + uy * t2)], fill=fill, width=width)
        t = t2 + gap


def zigzag(draw, ox, oy, scale, color, accent, paper, straight=False):
    """Одна тропа зигзагом. straight=True добавляет прямой путь пунктиром."""
    pts = [(ox + x * scale, oy + y * scale) for x, y in ROUTE]
    width = max(3, int(round(18 * scale)))
    if straight:
        dashed(
            draw,
            pts[0],
            pts[-1],
            GREY,
            max(2, int(round(4 * scale))),
            max(6, 16 * scale),
            max(5, 12 * scale),
        )
    radius = width / 2
    for a, b in zip(pts, pts[1:]):
        draw.line([a, b], fill=color, width=width)
    for x, y in pts[1:-1]:
        draw.ellipse([x - radius, y - radius, x + radius, y + radius], fill=color)
    sx, sy = pts[0]
    ring = max(5, 14 * scale)
    draw.ellipse([sx - ring, sy - ring, sx + ring, sy + ring], fill=paper)
    draw.ellipse(
        [sx - ring, sy - ring, sx + ring, sy + ring],
        outline=color,
        width=max(2, int(round(4 * scale))),
    )
    ex, ey = pts[-1]
    end = max(5, 13 * scale)
    draw.ellipse([ex - end, ey - end, ex + end, ey + end], fill=accent)


def arc_text(base, center, radius, text, face, fill, start_deg, end_deg, tracking=0):
    d0 = ImageDraw.Draw(base)
    widths = [int(d0.textlength(ch, font=face)) for ch in text]
    total = sum(widths) + tracking * (len(text) - 1)
    span = math.radians(end_deg - start_deg)
    arc_len = abs(span) * radius
    fit = arc_len / total if total else 1
    sign = 1 if end_deg > start_deg else -1
    box = face.size * 2 + 80
    baseline_y = face.size + 40
    angle = math.radians(start_deg)
    for ch, cw in zip(text, widths):
        step = sign * ((cw + tracking) * fit / radius)
        ang = angle + step / 2
        x = center[0] + radius * math.cos(ang)
        y = center[1] + radius * math.sin(ang)
        tmp = Image.new("RGBA", (box, box), (0, 0, 0, 0))
        td = ImageDraw.Draw(tmp)
        td.text((box / 2, baseline_y), ch, font=face, fill=fill, anchor="ms")
        tmp = tmp.rotate(270 - math.degrees(ang), resample=Image.BICUBIC, center=(box / 2, box / 2))
        base.alpha_composite(tmp, (int(x - box / 2), int(y - baseline_y + face.size / 2)))
        angle += step


def v7():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 7 · СЕРПАНТИН",
        "Одна тропа, не прямая: так на карте рисуют маршрут. Кольцо — старт, рыжая точка — цель.",
    )
    zigzag(draw, 560, 210, 1.35, fg, TER, CREAM)
    name_below(draw, 800, 680, fg)

    def big(td):
        zigzag(td, 8, 10, 0.26, HV, TER, CREAM)

    def tiny(td):
        zigzag(td, 10, 12, 0.22, CREAM, TER, HV)

    size_chip(img, big, "крупно", (1320, 250))
    size_chip(img, tiny, "на тёмном", (1320, 390), dark=True)
    img.save(OUT / "07-серпантин.png")


def v8():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 8 · МАРШРУТ НА КАРТЕ",
        "Тот же знак на листе карты. Буква N показывает, что это направление, а не украшение.",
    )
    x0, y0, x1, y1 = 560, 200, 1040, 620
    draw.rounded_rectangle([x0, y0, x1, y1], radius=28, outline=fg, width=6)
    for i in range(1, 4):
        yy = y0 + (y1 - y0) * i / 4
        draw.line([(x0 + 28, yy), (x1 - 28, yy)], fill=SAND, width=2)
    draw.arc([700, 230, 1000, 560], 200, 340, fill=SAND, width=3)
    nx, ny = 980, 248
    draw.line([(nx, ny + 36), (nx, ny)], fill=fg, width=4)
    draw.polygon([(nx, ny - 10), (nx - 8, ny + 8), (nx + 8, ny + 8)], fill=fg)
    draw.text((nx + 14, ny + 8), "N", font=font("seguisb.ttf", 22), fill=fg)
    zigzag(draw, 640, 250, 1.15, fg, TER, CREAM)
    center_tracked(draw, "Крутая тропа", font("seguisb.ttf", 64), fg, 1, 800, 720)
    img.save(OUT / "08-карта.png")


def v9():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 9 · ПРЯМОЙ ПУТЬ ПУНКТИРОМ",
        "Пунктир — прямой путь. Сплошная линия — тот, которым идём. Прямых путей не ищем.",
    )
    zigzag(draw, 560, 200, 1.4, fg, TER, CREAM, straight=True)
    center_tracked(draw, "Прямых путей не ищем", font("seguisb.ttf", 48), fg, 1, 800, 680)
    center_tracked(draw, "Крутая тропа", font("segoeui.ttf", 26), GREY, 1, 800, 740)
    img.save(OUT / "09-пунктир.png")


def v10():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 10 · ШАПКА САЙТА, РУССКАЯ И АНГЛИЙСКАЯ",
        "Один и тот же знак. В русской шапке английского имени нет.",
    )
    draw.text((100, 188), "РУССКАЯ ВЕРСИЯ САЙТА", font=font("seguisb.ttf", 18), fill=GREY)
    draw.rounded_rectangle([86, 224, 1514, 400], radius=18, fill=CREAM, outline=SAND, width=2)
    zigzag(draw, 118, 242, 0.48, HV, TER, CREAM)
    draw.text((330, 292), "Крутая тропа", font=font("seguisb.ttf", 42), fill=HV, anchor="ls")
    draw.text((330, 344), "от прогулки до восхождения", font=font("segoeui.ttf", 20), fill=GREY, anchor="ls")
    menu_x = 980
    menu_face = font("segoeui.ttf", 20)
    for item in ("Расписание", "Туры", "Команда"):
        draw.text((menu_x, 318), item, font=menu_face, fill=INK, anchor="ls")
        menu_x += int(draw.textlength(item, font=menu_face)) + 28
    draw.rounded_rectangle([1324, 292, 1476, 344], radius=26, fill=TER)
    draw.text((1400, 318), "Записаться", font=font("seguisb.ttf", 18), fill=CREAM, anchor="ms")

    draw.text((100, 448), "АНГЛИЙСКАЯ ВЕРСИЯ САЙТА", font=font("seguisb.ttf", 18), fill=GREY)
    draw.rounded_rectangle([86, 484, 1514, 660], radius=18, fill=HV)
    zigzag(draw, 118, 502, 0.48, CREAM, TER, HV)
    draw.text((330, 552), "No Flat Club", font=font("seguisb.ttf", 42), fill=CREAM, anchor="ls")
    draw.text((330, 604), "from a walk to a summit", font=font("segoeui.ttf", 20), fill=CREAM_DIM, anchor="ls")
    img.save(OUT / "10-шапка-серпантин.png")


def v11():
    img, draw, fg, sub = card(
        "ДОПОЛНЕНИЕ 11 · МЕРЧ",
        "Крупная фраза для футболки и кружки. Имя клуба остаётся, просто тише.",
        dark=True,
    )
    zigzag(draw, 640, 200, 0.95, CREAM, TER, HV)
    center_tracked(draw, "Прямых путей", font("seguisb.ttf", 78), CREAM, 1, 800, 560)
    center_tracked(draw, "не ищем", font("seguisb.ttf", 78), CREAM, 1, 800, 650)
    center_tracked(draw, "Крутая тропа", font("segoeui.ttf", 26), CREAM_DIM, 2, 800, 730)
    img.save(OUT / "11-мерч.png")


def v12():
    img = Image.new("RGBA", (W, H), HV + (255,))
    draw = ImageDraw.Draw(img)
    draw.text((86, 64), "ДОПОЛНЕНИЕ 12 · НАШИВКА", font=font("seguisb.ttf", 23), fill=CREAM_DIM)
    draw.line([(86, 852), (W - 86, 852)], fill=CREAM_DIM, width=2)
    draw.text(
        (86, 878),
        "На ткани пунктир пропадает, поэтому на нашивке только сплошная тропа.",
        font=font("segoeui.ttf", 21),
        fill=CREAM_DIM,
    )
    cx, cy, r = 800, 470, 250
    draw.ellipse([cx - r, cy - r, cx + r, cy + r], outline=CREAM, width=8)
    draw.ellipse([cx - r + 16, cy - r + 16, cx + r - 16, cy + r - 16], outline=TER, width=3)
    arc_text(img, (cx, cy), r - 58, "КРУТАЯ ТРОПА", font("seguisb.ttf", 36), CREAM, 200, 340, tracking=4)
    zigzag(draw, cx - 118, cy - 95, 0.85, CREAM, TER, HV)
    center_tracked(draw, "NO FLAT", font("seguisb.ttf", 28), TER, 6, cx, cy + 150)
    img.convert("RGB").save(OUT / "12-нашивка.png")


def sheet():
    files = [
        "01-две-тропы.png",
        "02-камни.png",
        "03-слово-на-тропе.png",
        "04-шапка.png",
        "05-без-дивана.png",
        "06-где-какое-имя.png",
    ]
    cols, tw, th, pad = 2, 760, 475, 28
    rows = 3
    board = Image.new("RGB", (cols * tw + pad * (cols + 1), rows * th + pad * (rows + 1) + 80), CREAM)
    sd = ImageDraw.Draw(board)
    sd.text(
        (pad, 24),
        "КРУТАЯ ТРОПА · шесть дополнений Cursor (23.11.2026). Десять эскизов DeepSeek на месте.",
        font=font("seguisb.ttf", 24),
        fill=HV,
    )
    for i, name in enumerate(files):
        im = Image.open(OUT / name).convert("RGB").resize((tw, th), Image.LANCZOS)
        c, r = i % cols, i // cols
        x = pad + c * (tw + pad)
        y = 78 + pad + r * (th + pad)
        board.paste(im, (x, y))
        sd.rectangle([x, y, x + tw - 1, y + th - 1], outline=SAND, width=2)
    board.save(OUT / "контрольный-лист.png")


def sheet_route():
    files = [
        "07-серпантин.png",
        "08-карта.png",
        "09-пунктир.png",
        "10-шапка-серпантин.png",
        "11-мерч.png",
        "12-нашивка.png",
    ]
    cols, tw, th, pad = 2, 760, 475, 28
    rows = 3
    board = Image.new("RGB", (cols * tw + pad * (cols + 1), rows * th + pad * (rows + 1) + 80), CREAM)
    sd = ImageDraw.Draw(board)
    sd.text(
        (pad, 24),
        "КРУТАЯ ТРОПА · серпантин: сайт, карта, пунктир, мерч, нашивка (23.11.2026)",
        font=font("seguisb.ttf", 24),
        fill=HV,
    )
    for i, name in enumerate(files):
        im = Image.open(OUT / name).convert("RGB").resize((tw, th), Image.LANCZOS)
        c, r = i % cols, i // cols
        x = pad + c * (tw + pad)
        y = 78 + pad + r * (th + pad)
        board.paste(im, (x, y))
        sd.rectangle([x, y, x + tw - 1, y + th - 1], outline=SAND, width=2)
    board.save(OUT / "контрольный-лист-серпантин.png")


if __name__ == "__main__":
    v1()
    v2()
    v3()
    v4()
    v5()
    v6()
    v7()
    v8()
    v9()
    v10()
    v11()
    v12()
    sheet()
    sheet_route()
    print("Готово:", len(list(OUT.glob("*.png"))))
