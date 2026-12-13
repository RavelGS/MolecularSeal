"""Read page-local hyperlink rectangles from the MS60 PowerPoint spreads."""
import hashlib
import json
import re
import sys
from pathlib import Path
from zipfile import ZipFile
import xml.etree.ElementTree as ET

PAGE_REF = re.compile(r"(?:halaman|hlm\.?|·)\s*(\d+)", re.I)
HASH = "fc85299bcd05be545eea82b50dfe8370c2661758466cb4a78df12067a1bfb53e"


def extract(path: Path) -> list[dict]:
    if hashlib.sha256(path.read_bytes()).hexdigest() != HASH:
        raise ValueError("PPTX berbeda dari MS60 Refactor Navigasi.")
    pages = {n: dict(number=n, title=f"Halaman {n}", links=[]) for n in range(0, 61)}
    with ZipFile(path) as deck:
        size = ET.fromstring(deck.read("ppt/presentation.xml")).find("{*}sldSz")
        width, height = int(size.get("cx")) / 2, int(size.get("cy"))
        for i in range(1, 33):
            slide = ET.fromstring(deck.read(f"ppt/slides/slide{i}.xml"))
            rel = ET.fromstring(deck.read(f"ppt/slides/_rels/slide{i}.xml.rels"))
            targets = {r.get("Id"): r.get("Target") for r in rel}
            titles = {}
            for shape in slide.findall(".//{*}sp"):
                label = " ".join(" ".join(t.text or "" for t in shape.findall(".//{*}t")).split())
                if not label:
                    continue
                transform = shape.find("{*}spPr/{*}xfrm")
                off, ext = transform.find("{*}off"), transform.find("{*}ext")
                x, y = int(off.get("x")), int(off.get("y"))
                side = int(x >= width)
                number = 0 if i == 1 and side == 1 else 2*i-4+side
                if i == 2 and number == 0:
                    continue
                if number not in pages:
                    continue
                titles.setdefault(number, []).append(label)
                for link in shape.findall(".//{*}hlinkClick"):
                    rel_id = next((v for k, v in link.attrib.items() if k.endswith("}id")), "")
                    dest = re.fullmatch(r"slide(\d+)\.xml", targets.get(rel_id, ""))
                    if not dest:
                        raise ValueError(f"Tautan tanpa slide pada p{number}: {label}")
                    possible = {2*int(dest[1])-4, 2*int(dest[1])-3} & pages.keys()
                    for text in (label, link.get("tooltip", "")):
                        matches = {int(n) for n in PAGE_REF.findall(text)} & possible
                        if len(matches) == 1:
                            target = matches.pop()
                            break
                    else:
                        raise ValueError(f"Tujuan ambigu pada p{number}: {label}")
                    left, top = (x-side*width)/width, y/height
                    w, h = int(ext.get("cx"))/width, int(ext.get("cy"))/height
                    if not (0 <= left < left + w <= 1 and 0 <= top < top + h <= 1):
                        raise ValueError(f"Area tautan di luar p{number}: {label}")
                    row = [target, label, left, top, w, h]
                    if row not in pages[number]["links"]:
                        pages[number]["links"].append(row)
            for number, labels in titles.items():
                if len(labels) > 1:
                    pages[number]["title"] = labels[1]
    return list(pages.values())


if __name__ == "__main__":
    print(json.dumps(extract(Path(sys.argv[1])), ensure_ascii=True))

