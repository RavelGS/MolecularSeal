"""Extract printed exercises from the MS60 Verifikasi Kasus spreads, pp. 4–40."""
import json
import re
import sys
import xml.etree.ElementTree as ET
from pathlib import Path
from zipfile import ZipFile


def read_pages(source: Path) -> dict[int, list[str]]:
    with ZipFile(source) as book:
        pages: dict[int, list[str]] = {}
        for i in [*range(4, 23), 25, 26]:
            slide = ET.fromstring(book.read(f"ppt/slides/slide{i}.xml"))
            for shape in slide.findall(".//{*}sp"):
                value = " ".join(" ".join((t.text or "" for t in shape.findall(".//{*}t"))).split())
                if value:
                    right = int(shape.find(".//{*}off").attrib["x"]) >= 7620000
                    pages.setdefault(2*i - 4 + right, []).append(value)
        return pages


def exercise(parts: list[str], key: str) -> dict:
    code = parts[0].split(" / ")[1]
    options = []
    for item in parts[4:7]:
        label, content = item.split(" ", 1)
        text, target = content.rsplit(" Ke halaman ", 1)
        options.append(dict(id=label.lower(), label=label, text=text, next_page_id="p"+target))
    if not parts[7].startswith("Hint cetak: ") or [o["label"] for o in options] != list("ABC"):
        raise ValueError(f"Format soal berubah pada {code}")
    return dict(id=code, title=parts[1], intro=parts[2], question=parts[3],
                hint=parts[7].removeprefix("Hint cetak: "), correct_option_id=key.lower(), options=options)


def draft(source: dict[int, list[str]], series: int) -> dict:
    keys = {int(n): (code, key) for code, key, n in re.findall(
        r"(Q\d+) · Kunci ([ABC]) · Kuis p(\d+)", " ".join(" ".join(source[n]) for n in (46, 47, 48)))}
    if len(keys) != 15:
        raise ValueError("Pembahasan MS60 tidak lengkap")
    skip = {1: {8, 9, 14, 15, 28, 29}, 2: {6, 7, 16, 17, 26, 27}}[series]
    included = sorted(set(range(4, 41)) - skip)
    intro = 4 + 2*series
    pages = []
    for n in included:
        parts = source[n]
        quizzes, links, body = [], [], []
        if n in keys:
            code, key = keys[n]
            quiz = exercise(parts, key)
            if quiz["id"] != code:
                raise ValueError(f"Kode p{n} berbeda dari pembahasan")
            quizzes.append(quiz)
        else:
            for line in parts[2:]:
                target = re.search(r"Buka halaman (\d+)$", line)
                if target and int(target[1]) in included and n != 40:
                    links.append(dict(label=line, target_page_id="p"+target[1]))
                elif not target and not line.startswith("Jejak soal"):
                    body.append(line)
            if n == 32:
                for extra in [intro, 30]:
                    links.append(dict(label=source[extra][1], target_page_id=f"p{extra}"))
        pages.append(dict(id=f"p{n}", number=n, label=f"HALAMAN {n}", title=parts[1],
                          kind="quiz" if quizzes else "ending" if n == 40 else "story",
                          body="\n".join(body), ar_reference={5: "AN01", 11: "AN02"}.get(n),
                          marker_page=n if n in (5, 11) else None, links=links, quizzes=quizzes))
    return dict(title=source[intro][1], synopsis=source[intro][3], entry_page_id="p5", pages=pages)


if __name__ == "__main__":
    spreads = read_pages(Path(sys.argv[1]))
    output = {f"ms60-k{i}": draft(spreads, i) for i in (1, 2)}
    Path("storage/app/private/ms60-test/drafts.json").write_text(json.dumps(output, ensure_ascii=False), encoding="utf8")
