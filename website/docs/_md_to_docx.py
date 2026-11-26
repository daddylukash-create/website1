# -*- coding: utf-8 -*-
"""Сборка Word из markdown. Запуск: python docs/_md_to_docx.py [файл.md] [файл.docx]
Без аргументов собирает 06-Название-клуба.md (как раньше).
"""
import re
import sys
from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

ROOT = Path(__file__).resolve().parent
SRC = ROOT / (sys.argv[1] if len(sys.argv) > 1 else "06-Название-клуба.md")
OUT = ROOT / (sys.argv[2] if len(sys.argv) > 2 else SRC.with_suffix(".docx").name)


def set_run_font(run, size=None, bold=None, italic=None, color=None, mono=False):
    run.font.name = "Consolas" if mono else "Calibri"
    run._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    if size:
        run.font.size = Pt(size)
    if bold is not None:
        run.bold = bold
    if italic is not None:
        run.italic = italic
    if color:
        run.font.color.rgb = RGBColor(*color)


def add_formatted_runs(paragraph, s, base_size=11):
    pattern = re.compile(
        r"(\*\*[^*]+\*\*|\*[^*]+\*|`[^`]+`|\[[^\]]+\]\([^)]+\))"
    )
    for part in pattern.split(s):
        if not part:
            continue
        if part.startswith("**") and part.endswith("**"):
            r = paragraph.add_run(part[2:-2])
            set_run_font(r, size=base_size, bold=True)
        elif part.startswith("*") and part.endswith("*"):
            r = paragraph.add_run(part[1:-1])
            set_run_font(r, size=base_size, italic=True)
        elif part.startswith("`") and part.endswith("`"):
            r = paragraph.add_run(part[1:-1])
            set_run_font(r, size=base_size, mono=True)
        elif part.startswith("[") and "](" in part:
            m = re.match(r"\[([^\]]+)\]\(([^)]+)\)", part)
            if m:
                r = paragraph.add_run(m.group(1))
                set_run_font(r, size=base_size, color=(0x0B, 0x57, 0xD0))
                r.underline = True
            else:
                r = paragraph.add_run(part)
                set_run_font(r, size=base_size)
        else:
            r = paragraph.add_run(part)
            set_run_font(r, size=base_size)


def clean_cell(val):
    val = re.sub(r"\*\*([^*]+)\*\*", r"\1", val)
    val = re.sub(r"\*([^*]+)\*", r"\1", val)
    val = re.sub(r"`([^`]+)`", r"\1", val)
    return val.strip()


def shade_header(cell):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), "F2F2F2")
    shd.set(qn("w:val"), "clear")
    tc_pr.append(shd)


def add_table(doc, rows):
    if not rows:
        return
    cols = max(len(r) for r in rows)
    table = doc.add_table(rows=len(rows), cols=cols)
    table.style = "Table Grid"
    for i, row in enumerate(rows):
        for j in range(cols):
            cell = table.cell(i, j)
            cell.text = ""
            p = cell.paragraphs[0]
            val = clean_cell(row[j] if j < len(row) else "")
            r = p.add_run(val)
            set_run_font(r, size=10, bold=(i == 0))
            if i == 0:
                shade_header(cell)
    doc.add_paragraph()


def main():
    text = SRC.read_text(encoding="utf-8")
    doc = Document()
    for s in doc.sections:
        s.top_margin = Cm(2)
        s.bottom_margin = Cm(2)
        s.left_margin = Cm(2.5)
        s.right_margin = Cm(2)

    style = doc.styles["Normal"]
    style.font.name = "Calibri"
    style.font.size = Pt(11)
    style._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")

    lines = text.splitlines()
    i = 0
    table_buf = []
    in_code = False

    def flush_table():
        nonlocal table_buf
        if not table_buf:
            return
        rows = []
        for tl in table_buf:
            if re.match(r"^\s*\|?\s*:?-+:?\s*(\|\s*:?-+:?\s*)+\|?\s*$", tl):
                continue
            cells = [c.strip() for c in tl.strip().strip("|").split("|")]
            rows.append(cells)
        add_table(doc, rows)
        table_buf = []

    while i < len(lines):
        line = lines[i]

        if "|" in line and line.strip().startswith("|"):
            table_buf.append(line)
            i += 1
            continue
        flush_table()

        if not line.strip():
            i += 1
            continue

        stripped = line.strip()

        # картинка: ![подпись](путь относительно папки docs)
        m = re.match(r"^!\[([^\]]*)\]\(([^)]+)\)$", stripped)
        if m:
            rel = m.group(2)
            img_path = (SRC.parent / rel).resolve()
            if img_path.exists():
                doc.add_picture(str(img_path), width=Cm(15.5))
                doc.paragraphs[-1].alignment = WD_ALIGN_PARAGRAPH.CENTER
                if m.group(1).strip():
                    cap = doc.add_paragraph()
                    cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
                    r = cap.add_run(m.group(1).strip())
                    set_run_font(r, size=9, italic=True, color=(0x88, 0x88, 0x88))
            else:
                p = doc.add_paragraph()
                add_formatted_runs(p, f"[нет картинки: {rel}]", base_size=10)
            i += 1
            continue

        # блоки кода ```
        if stripped.startswith("```"):
            in_code = not in_code
            i += 1
            continue
        if in_code:
            p = doc.add_paragraph()
            p.paragraph_format.space_before = Pt(1)
            p.paragraph_format.space_after = Pt(1)
            r = p.add_run(line.rstrip())
            set_run_font(r, size=10, mono=True)
            i += 1
            continue

        if line.strip() == "---":
            p = doc.add_paragraph()
            r = p.add_run("─" * 42)
            set_run_font(r, size=9, color=(0x99, 0x99, 0x99))
            i += 1
            continue

        m = re.match(r"^(#{1,6})\s+(.*)$", line)
        if m:
            level = len(m.group(1))
            title = m.group(2).strip()
            if level <= 3:
                p = doc.add_heading(level=level)
                add_formatted_runs(p, title, base_size={1: 18, 2: 14, 3: 12}[level])
            else:
                p = doc.add_paragraph()
                add_formatted_runs(p, title, base_size=11)
                for run in p.runs:
                    run.bold = True
            i += 1
            continue

        if line.lstrip().startswith(">"):
            content = re.sub(r"^>\s?", "", line)
            while i + 1 < len(lines) and lines[i + 1].lstrip().startswith(">"):
                i += 1
                content += " " + re.sub(r"^>\s?", "", lines[i])
            p = doc.add_paragraph()
            p.paragraph_format.left_indent = Cm(0.75)
            add_formatted_runs(p, content, base_size=11)
            for run in p.runs:
                run.italic = True
                run.font.color.rgb = RGBColor(0x33, 0x33, 0x33)
            i += 1
            continue

        m = re.match(r"^(\s*)([-*]|\d+\.)\s+(.*)$", line)
        if m:
            content = m.group(3)
            content = re.sub(r"^\[ \]\s*", "☐ ", content)
            content = re.sub(r"^\[x\]\s*", "☑ ", content, flags=re.I)
            p = doc.add_paragraph(style="List Bullet")
            add_formatted_runs(p, content, base_size=11)
            i += 1
            continue

        p = doc.add_paragraph()
        add_formatted_runs(p, line.strip(), base_size=11)
        i += 1

    flush_table()
    doc.save(OUT)
    print(f"OK: {OUT} ({OUT.stat().st_size} bytes)")


if __name__ == "__main__":
    main()
