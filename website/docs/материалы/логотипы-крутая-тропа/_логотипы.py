# -*- coding: utf-8 -*-
"""Десять вариантов логотипа «Крутая тропа / No Flat Club» — эскизы для брендбука.

Рисуется кодом (Pillow): в песочнице нельзя запустить браузер для рендера SVG.
Шрифты Segoe UI / Arial Narrow — заменители; финальные шрифты указаны в брендбуке.
"""
import math
import os
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

FONTS = r"C:\Windows\Fonts"
OUT = Path(__file__).resolve().parent

W, H = 1600, 1000
HV = (31, 77, 69)        # хвоя
TER = (196, 65, 26)      # терракота
CREAM = (246, 243, 238)  # тёплый фон
INK = (24, 30, 28)
GREY = (138, 131, 120)
SAND = (226, 216, 200)


def f(name, size):
    return ImageFont.truetype(os.path.join(FONTS, name), size)


def tracked_width(draw, text, font, tracking):
    return sum(draw.textlength(ch, font=font) for ch in text) + tracking * max(0, len(text) - 1)


def draw_tracked(draw, xy, text, font, fill, tracking=0, anchor="ls"):
    x, y = xy
    for ch in text:
        draw.text((x, y), ch, font=font, fill=fill, anchor=anchor)
        x += draw.textlength(ch, font=font) + tracking


def center_tracked(draw, text, font, fill, tracking, cx, y):
    w = tracked_width(draw, text, font, tracking)
    draw_tracked(draw, (cx - w / 2, y), text, font, fill, tracking)


def card(title, note, dark=False):
    img = Image.new("RGB", (W, H), HV if dark else CREAM)
    d = ImageDraw.Draw(img)
    fg = CREAM if dark else HV
    sub = (206, 198, 184) if dark else GREY
    d.text((86, 64), title, font=f("seguisb.ttf", 23), fill=sub)
    d.line([(86, 852), (W - 86, 852)], fill=sub, width=2)
    d.text((86, 878), note, font=f("segoeui.ttf", 21), fill=sub)
    return img, d, fg, sub


def wordmark_below(d, cx, y, fg, ter, russian_size=104, en="NO FLAT CLUB", desc="от прогулки до восхождения"):
    center_tracked(d, "КРУТАЯ ТРОПА", f("arialnb.ttf", russian_size), fg, 12, cx, y)
    center_tracked(d, en, f("seguisb.ttf", 27), ter, 9, cx, y + 52)
    if desc:
        center_tracked(d, desc, f("segoeui.ttf", 21), GREY, 2, cx, y + 94)


# ---------------------------------------------------------------- 1. горизонт
def v1():
    img, d, fg, sub = card(
        "ВАРИАНТ 1 · ГОРИЗОНТ, КОТОРЫЙ СЛОМАЛСЯ",
        "Наследие: S1 «перечёркнутая равнина» без крестика · Мировой опыт: знак одной линией",
    )
    d.line([(636, 470), (762, 470), (866, 312)], fill=fg, width=14, joint="curve")
    d.ellipse([636 - 9, 470 - 9, 636 + 9, 470 + 9], fill=fg)
    d.ellipse([866 - 17, 312 - 17, 866 + 17, 312 + 17], fill=TER)
    wordmark_below(d, 800, 620, fg, TER)
    img.save(OUT / "01-горизонт.png")


# ---------------------------------------------------------------- 2. ступени
def v2():
    img, d, fg, sub = card(
        "ВАРИАНТ 2 · СТУПЕНИ НАВЕРХ",
        "Наследие: минимальная серия S · Мировой опыт: пошаговый знак, читается в 24 точках",
    )
    pts = [(636, 520), (716, 520), (716, 448), (796, 448), (796, 376), (876, 376), (876, 304)]
    d.line(pts, fill=fg, width=16, joint="curve")
    d.ellipse([876 - 15, 304 - 15, 876 + 15, 304 + 15], fill=TER)
    wordmark_below(d, 800, 620, fg, TER)
    img.save(OUT / "02-ступени.png")


# ---------------------------------------------------------------- 3. срез
def v3():
    img, d, fg, sub = card(
        "ВАРИАНТ 3 · СРЕЗ (ЗНАК ДЛЯ ИКОНКИ)",
        "Наследие: знак-маршрут T2, но без «загогулины» · Мировой опыт: негативное пространство",
    )
    d.rounded_rectangle([660, 216, 940, 496], radius=28, fill=fg)
    d.line([(700, 456), (790, 456), (884, 286)], fill=CREAM, width=26, joint="curve")
    d.ellipse([884 - 13, 286 - 13, 884 + 13, 286 + 13], fill=TER)
    center_tracked(d, "КРУТАЯ ТРОПА", f("arialnb.ttf", 100), fg, 12, 800, 610)
    center_tracked(d, "NO FLAT CLUB", f("seguisb.ttf", 26), TER, 9, 800, 662)
    center_tracked(d, "от прогулки до восхождения", f("segoeui.ttf", 21), GREY, 2, 800, 704)
    img.save(OUT / "03-срез.png")


# ---------------------------------------------------------------- 4. склон в шрифте
def v4():
    img, d, fg, sub = card(
        "ВАРИАНТ 4 · СКЛОН В ШРИФТЕ",
        "Наследие: тихий wordmark T1 · Мировой опыт: наклонная базовая линия, текст-тропа",
    )
    text = "КРУТАЯ ТРОПА"
    font = f("seguisb.ttf", 84)
    tracking = 16
    widths = [d.textlength(ch, font=font) for ch in text]
    total = sum(widths) + tracking * (len(text) - 1)
    x0 = 800 - total / 2
    x = x0
    baseline = 500
    rise = 6.0
    for i, ch in enumerate(text):
        d.text((x, baseline - i * rise), ch, font=font, fill=fg, anchor="ls")
        x += widths[i] + tracking
    d.line([(x0 - 26, baseline + 46), (800 + total / 2 + 26, baseline - (len(text) - 1) * rise + 46)],
           fill=TER, width=5)
    d.ellipse([800 + total / 2 + 26 - 8, baseline - (len(text) - 1) * rise + 46 - 8,
               800 + total / 2 + 26 + 8, baseline - (len(text) - 1) * rise + 46 + 8], fill=TER)
    center_tracked(d, "NO FLAT CLUB", f("seguisb.ttf", 27), GREY, 9, 800, 646)
    img.save(OUT / "04-склон-в-шрифте.png")


# ---------------------------------------------------------------- 5. тире-тропа
def v5():
    img, d, fg, sub = card(
        "ВАРИАНТ 5 · ТИРЕ-ТРОПА",
        "Наследие: продающая серия S · Мировой опыт: скрытая деталь внутри типографики",
    )
    font = f("arialnb.ttf", 112)
    left, right = "КРУТАЯ", "ТРОПА"
    tl, tr = 10, 10
    wl = tracked_width(d, left, font, tl)
    wr = tracked_width(d, right, font, tr)
    gap = 74
    total = wl + gap + 86 + gap + wr
    x = 800 - total / 2
    baseline = 480
    draw_tracked(d, (x, baseline), left, font, fg, tl)
    x += wl + gap
    d.line([(x, baseline - 8), (x + 34, baseline - 8), (x + 86, baseline - 74)], fill=TER, width=9, joint="curve")
    d.ellipse([x + 86 - 7, baseline - 74 - 7, x + 86 + 7, baseline - 74 + 7], fill=TER)
    x += 86 + gap
    draw_tracked(d, (x, baseline), right, font, fg, tr)
    center_tracked(d, "NO FLAT CLUB", f("seguisb.ttf", 27), GREY, 9, 800, 570)
    img.save(OUT / "05-тире-тропа.png")


# ---------------------------------------------------------------- 6. А = пик
def v6():
    img, d, fg, sub = card(
        "ВАРИАНТ 6 · А = ПИК (НАСЛЕДИЕ УТВЕРЖДЁННОЙ ИДЕИ)",
        "Наследие: «А = пик» из 10-Бренд-решение · Мировой опыт: буква как знак",
    )
    font = f("arialnb.ttf", 112)
    head = "КРУТАЯ ТРОП"
    tracking = 12
    wh = tracked_width(d, head, font, tracking)
    gap = 4
    hw, cap, stroke = 34, 80, 15
    total = wh + gap + hw * 2
    x = 800 - total / 2
    baseline = 480
    draw_tracked(d, (x, baseline), head, font, fg, tracking)
    ax = x + wh + gap + hw
    top = baseline - cap
    bot = baseline
    # ноги «А» и перекладина
    d.line([(ax - hw, bot), (ax, top)], fill=fg, width=stroke, joint="curve")
    d.line([(ax, top), (ax + hw, bot)], fill=fg, width=stroke, joint="curve")
    d.line([(ax - hw + 6, bot - cap * 0.30), (ax + hw - 6, bot - cap * 0.30)], fill=fg, width=stroke - 2)
    # терракотовый пик в просвете
    d.polygon([(ax, top + stroke * 2.0), (ax + hw - stroke * 1.6, bot - cap * 0.36), (ax - hw + stroke * 1.6, bot - cap * 0.36)], fill=TER)
    center_tracked(d, "NO FLAT CLUB", f("seguisb.ttf", 27), TER, 9, 800, 560)
    img.save(OUT / "06-а-пик.png")


# ---------------------------------------------------------------- 7. К = серпантин
def v7():
    img, d, fg, sub = card(
        "ВАРИАНТ 7 · К = СЕРПАНТИН (МОНОГРАММА)",
        "Наследие: серия C1 «буква-пик» · Мировой опыт: монограмма из одного жеста",
    )
    cx, cy, r = 800, 430, 150
    d.ellipse([cx - r, cy - r, cx + r, cy + r], outline=fg, width=10)
    d.line([(742, 340), (742, 520)], fill=fg, width=19)
    d.line([(742, 430), (806, 382), (792, 424), (846, 358)], fill=fg, width=19, joint="curve")
    d.line([(742, 430), (806, 478), (792, 436), (846, 502)], fill=fg, width=19, joint="curve")
    d.ellipse([846 - 11, 358 - 11, 846 + 11, 358 + 11], fill=TER)
    wordmark_below(d, 800, 640, fg, TER)
    img.save(OUT / "07-к-серпантин.png")


# ---------------------------------------------------------------- 8. NF-склон
def v8():
    img, d, fg, sub = card(
        "ВАРИАНТ 8 · NF-СКЛОН (АНГЛИЙСКАЯ СТОРОНА)",
        "Наследие: монограмма T3, но буквы те · Мировой опыт: монограмма-склон для иконки",
        dark=True,
    )
    d.line([(686, 336), (686, 560)], fill=CREAM, width=25)
    d.line([(686, 336), (890, 560)], fill=CREAM, width=25)
    d.line([(890, 336), (890, 560)], fill=CREAM, width=25)
    d.ellipse([890 - 13, 336 - 13, 890 + 13, 336 + 13], fill=TER)
    center_tracked(d, "NO FLAT CLUB", f("arialnb.ttf", 86), CREAM, 12, 800, 640)
    center_tracked(d, "КРУТАЯ ТРОПА", f("seguisb.ttf", 26), TER, 8, 800, 690)
    img.save(OUT / "08-nf-склон.png")


# ---------------------------------------------------------------- 9. нашивка
def _arc_text(base, center, radius, text, font, fill, start_deg, end_deg, tracking=0):
    """Текст по дуге: каждый символ поворачивается так, чтобы стоять вдоль окружности."""
    d0 = ImageDraw.Draw(base)
    widths = [int(d0.textlength(ch, font=font)) for ch in text]
    total = sum(widths) + tracking * (len(text) - 1)
    span = math.radians(end_deg - start_deg)
    arc_len = abs(span) * radius
    scale = arc_len / total if total else 1
    sign = 1 if end_deg > start_deg else -1
    box = font.size * 2 + 80
    baseline_y = font.size + 40
    a = math.radians(start_deg)
    for ch, cw in zip(text, widths):
        step = sign * ((cw + tracking) * scale / radius)
        ang = a + step / 2
        x = center[0] + radius * math.cos(ang)
        y = center[1] + radius * math.sin(ang)
        tmp = Image.new("RGBA", (box, box), (0, 0, 0, 0))
        td = ImageDraw.Draw(tmp)
        td.text((box / 2, baseline_y), ch, font=font, fill=fill, anchor="ms")
        tmp = tmp.rotate(270 - math.degrees(ang), resample=Image.BICUBIC, center=(box / 2, box / 2))
        base.alpha_composite(tmp, (int(x - box / 2), int(y - baseline_y + font.size / 2)))
        a += step


def v9():
    img = Image.new("RGBA", (W, H), HV + (255,))
    d = ImageDraw.Draw(img)
    d.text((86, 64), "ВАРИАНТ 9 · НАШИВКА (МЕРЧ)", font=f("seguisb.ttf", 23), fill=(206, 198, 184))
    d.line([(86, 852), (W - 86, 852)], fill=(206, 198, 184), width=2)
    d.text((86, 878), "Наследие: серия «бейджи» · Мировой опыт: нашивка как второй знак, не главный",
           font=f("segoeui.ttf", 21), fill=(206, 198, 184))
    cx, cy = 800, 470
    r = 268
    d.ellipse([cx - r, cy - r, cx + r, cy + r], outline=CREAM, width=6)
    d.ellipse([cx - r + 15, cy - r + 15, cx + r - 15, cy + r - 15], outline=TER, width=3)
    _arc_text(img, (cx, cy), r - 54, "КРУТАЯ ТРОПА", f("seguisb.ttf", 38), CREAM, 196, 344, tracking=5)
    d.line([(cx - 108, cy + 58), (cx - 18, cy + 58), (cx + 82, cy - 66)], fill=CREAM, width=12, joint="curve")
    d.ellipse([cx + 82 - 12, cy - 66 - 12, cx + 82 + 12, cy - 66 + 12], fill=TER)
    center_tracked(d, "NO FLAT CLUB", f("seguisb.ttf", 24), TER, 6, cx, cy + 158)
    img.convert("RGB").save(OUT / "09-нашивка.png")


# ---------------------------------------------------------------- 10. тихий
def v10():
    img, d, fg, sub = card(
        "ВАРИАНТ 10 · ТИХИЙ WORDMARK",
        "Наследие: тихий wordmark T1 (лучшая типографика в папке) · Мировой опыт: премиальный минимализм",
    )
    center_tracked(d, "КРУТАЯ", f("segoeuisl.ttf", 118), fg, 34, 800, 420)
    center_tracked(d, "ТРОПА", f("segoeuisl.ttf", 118), fg, 34, 800, 552)
    d.line([(654, 590), (786, 590)], fill=TER, width=3)
    d.line([(814, 590), (946, 590)], fill=TER, width=3)
    d.ellipse([800 - 5, 590 - 5, 800 + 5, 590 + 5], fill=TER)
    center_tracked(d, "No Flat Club", f("segoeui.ttf", 30), fg, 8, 800, 650)
    center_tracked(d, "от прогулки до восхождения", f("segoeui.ttf", 21), GREY, 3, 800, 692)
    img.save(OUT / "10-тихий-wordmark.png")


# ---------------------------------------------------------------- контрольный лист
def sheet():
    files = ["01-горизонт.png", "02-ступени.png", "03-срез.png", "04-склон-в-шрифте.png",
             "05-тире-тропа.png", "06-а-пик.png", "07-к-серпантин.png", "08-nf-склон.png",
             "09-нашивка.png", "10-тихий-wordmark.png"]
    cols, tw, th, pad = 2, 780, 488, 26
    rows = (len(files) + cols - 1) // cols
    sb = Image.new("RGB", (cols * tw + pad * (cols + 1), rows * th + pad * (rows + 1) + 70), CREAM)
    sd = ImageDraw.Draw(sb)
    sd.text((pad, 22), "КРУТАЯ ТРОПА / NO FLAT CLUB · десять направлений логотипа (23.11.2026)",
            font=f("seguisb.ttf", 26), fill=HV)
    for i, name in enumerate(files):
        im = Image.open(OUT / name).convert("RGB").resize((tw, th), Image.LANCZOS)
        c, r = i % cols, i // cols
        x = pad + c * (tw + pad)
        y = 70 + pad + r * (th + pad)
        sb.paste(im, (x, y))
        sd.rectangle([x, y, x + tw, y + th], outline=SAND, width=2)
    sb.save(OUT / "контрольный-лист.png")


# ---------------------------------------------------------------- палитра
def palette():
    im = Image.new("RGB", (1600, 520), CREAM)
    d = ImageDraw.Draw(im)
    d.text((86, 60), "ПАЛИТРА И ТИПОГРАФИКА", font=f("seguisb.ttf", 23), fill=GREY)
    swatches = [("#1F4D45", "хвоя", HV), ("#C4411A", "терракота", TER), ("#F6F3EE", "тёплый фон", CREAM),
                ("#1A201E", "уголь", INK), ("#E2D8C8", "песок", SAND)]
    x = 86
    for hexv, name, rgb in swatches:
        d.rectangle([x, 130, x + 250, 330], fill=rgb, outline=SAND, width=2)
        d.text((x, 356), hexv, font=f("seguisb.ttf", 28), fill=HV)
        d.text((x, 398), name, font=f("segoeui.ttf", 24), fill=GREY)
        x += 285
    d.text((86, 456), "Шрифты: Onest / Golos Text / Inter (открытая лицензия, кириллица).", font=f("segoeui.ttf", 22), fill=GREY)
    d.text((86, 492), "В эскизах — Segoe UI и Arial Narrow как заменители.", font=f("segoeui.ttf", 22), fill=GREY)
    im.save(OUT / "палитра.png")


if __name__ == "__main__":
    v1(); v2(); v3(); v4(); v5(); v6(); v7(); v8(); v9(); v10()
    sheet(); palette()
    print("Готово. PNG:", len(list(OUT.glob("*.png"))))
