# -*- coding: utf-8 -*-
"""Собрать Word для всех текстов в docs/.

Запуск из папки website:

    python docs/собрать-все-word.py

Каждый .md получает .docx рядом с собой. Файл из подпапки не затирает
одноимённый файл в корне docs.
"""
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent
SCRIPT = ROOT / "_md_to_docx.py"


def main():
    files = sorted(p for p in ROOT.rglob("*.md") if p.is_file())
    failed = []
    for md in files:
        rel_md = md.relative_to(ROOT).as_posix()
        rel_docx = md.with_suffix(".docx").relative_to(ROOT).as_posix()
        result = subprocess.run(
            [sys.executable, str(SCRIPT), rel_md, rel_docx],
            cwd=str(ROOT.parent),
        )
        if result.returncode != 0:
            failed.append(rel_md)
    if failed:
        print("Не собрались: " + ", ".join(failed))
        sys.exit(1)
    print("Готово: %d файлов" % len(files))


if __name__ == "__main__":
    main()
