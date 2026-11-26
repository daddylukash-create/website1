# -*- coding: utf-8 -*-
"""Собирает контрольные листы (контактные сетки) из папки logos/.

Зачем: 156 эскизов логотипа неудобно смотреть по одному. Скрипт делает 6 картинок,
на которых все варианты видны сразу — для разговора с заказчиком и для выбора.

Запуск (из любой папки, нужен Pillow):
    python docs/материалы/скрипты/листы-логотипов.py

Куда пишет: docs/материалы/логотипы/*.jpg
Откуда берёт: ../../../../logos
"""
import os
import sys
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

HERE = Path(__file__).resolve().parent          # docs/материалы/скрипты
MATERIALS = HERE.parent                         # docs/материалы
SITE = MATERIALS.parents[1]                     # website
PROJECT = SITE.parent                           # Website1
SRC = PROJECT / "logos"
OUT = MATERIALS / "логотипы"

GROUPS = {
    "unflat-1.jpg": [
        "logo-unflat-c1-bilingual-native.jpg", "logo-unflat-c2-bilingual-native.jpg", "logo-unflat-c3-bilingual-native.jpg",
        "logo-unflat-t1-bi.jpg", "logo-unflat-t2-bi.jpg", "logo-unflat-t3-bi.jpg",
        "logo-unflat-w1-bilingual-native.jpg", "logo-unflat-w2-bilingual-native.jpg", "logo-unflat-w3-bilingual-native.jpg",
    ],
    "unflat-2.jpg": [
        "logo-unflat-s1-bi.jpg", "logo-unflat-s2-bi.jpg", "logo-unflat-s3-bi.jpg",
        "logo-unflat-s4-bi.jpg", "logo-unflat-s5-bi.jpg", "logo-unflat-s6-bi.jpg",
        "logo-unflat-1-wordmark.jpg", "logo-unflat-2-monogram.jpg", "logo-unflat-3-stamp.jpg",
    ],
    "flatexit-1.jpg": [
        "logo-flatexit-c1-bilingual-native.jpg", "logo-flatexit-c2-bilingual-native.jpg", "logo-flatexit-c3-bilingual-native.jpg",
        "logo-flatexit-t1-bi.jpg", "logo-flatexit-t2-bi.jpg", "logo-flatexit-t3-bi.jpg",
        "logo-flatexit-w1-bilingual-native.jpg", "logo-flatexit-w2-bilingual-native.jpg", "logo-flatexit-w3-bilingual-native.jpg",
    ],
    "flatexit-2.jpg": [
        "logo-flatexit-s1-bi.jpg", "logo-flatexit-s2-bi.jpg", "logo-flatexit-s3-bi.jpg",
        "logo-flatexit-s4-bi.jpg", "logo-flatexit-s5-bi.jpg", "logo-flatexit-s6-bi.jpg",
        "logo-flatexit-1-arrow.jpg", "logo-flatexit-2-door.jpg", "logo-flatexit-3-stacked.jpg",
    ],
    "noflat-прочее.jpg": [
        "logo-noflat-badge1-ru-klub-bez-ravnin.jpg", "logo-noflat-badge2-ru-klub-bez-ravnin.jpg",
        "logo-noflat-badge3-ru-klub-bez-ravnin.jpg", "logo-noflat-badge4-ru-klub-bez-ravnin.jpg",
        "logo-noflat-quiet-bilingual.jpg", "logo-noflat-c1-ru-full.jpg",
        "logo-flatexit-arrow-ru-vyhod-vverh.jpg", "logo-flatexit-door-ceiling-ru.jpg",
        "logo-noflat-2-badge.jpg",
    ],
}

SHORTLIST = [
    ("logo-noflat-c1-ru-full.jpg", "1. «А = пик», русская версия"),
    ("logo-noflat-w1-bilingual-native.jpg", "2. «А = пик», английская версия"),
    ("logo-noflat-t1-bi.jpg", "3. Тихий wordmark (запасной)"),
    ("logo-noflat-badge3-ru-klub-bez-ravnin.jpg", "4. Нашивка для мерча"),
]


def font(size):
    for name in ("arialbd.ttf", "arial.ttf", "DejaVuSans-Bold.ttf", "DejaVuSans.ttf"):
        try:
            return ImageFont.truetype(name, size)
        except Exception:
            continue
    return ImageFont.load_default()


def sheet(name, files, cols=3, cell=520):
    files = [f for f in files if (SRC / f).exists()]
    if not files:
        print("пропуск:", name, "— файлов нет")
        return
    rows = (len(files) + cols - 1) // cols
    canvas = Image.new("RGB", (cols * cell, rows * (cell + 28)), (235, 235, 235))
    d = ImageDraw.Draw(canvas)
    f = font(18)
    for i, fn in enumerate(files):
        im = Image.open(SRC / fn).convert("RGB")
        im.thumbnail((cell - 8, cell - 8))
        x, y = (i % cols) * cell, (i // cols) * (cell + 28)
        canvas.paste(im, (x + (cell - im.width) // 2, y + (cell - im.height) // 2))
        d.text((x + 6, y + cell + 4), fn.replace("logo-", "").replace(".jpg", ""), fill=(20, 20, 20), font=f)
    canvas.save(OUT / name, quality=88)
    print("готово:", OUT / name)


def shortlist():
    cell, cap = 620, 34
    canvas = Image.new("RGB", (cell * 2, (cell + cap) * 2), (246, 243, 238))
    d = ImageDraw.Draw(canvas)
    f = font(22)
    for i, (fn, label) in enumerate(SHORTLIST):
        path = SRC / fn
        if not path.exists():
            print("пропуск элемента:", fn)
            continue
        im = Image.open(path).convert("RGB")
        im.thumbnail((cell - 16, cell - 16))
        x, y = (i % 2) * cell, (i // 2) * (cell + cap)
        canvas.paste(im, (x + (cell - im.width) // 2, y + (cell - im.height) // 2))
        d.text((x + 12, y + cell + 6), label, fill=(27, 31, 29), font=f)
    canvas.save(OUT / "shortlist.jpg", quality=90)
    print("готово:", OUT / "shortlist.jpg")


def main():
    if not SRC.is_dir():
        sys.exit(f"Не нашёл папку с эскизами: {SRC}")
    OUT.mkdir(parents=True, exist_ok=True)
    for name, files in GROUPS.items():
        sheet(name, files)
    shortlist()


if __name__ == "__main__":
    main()
