"""Extract the approved layout of the MS60 Refactor Navigasi source."""
import hashlib
import json
import re
import sys
from pathlib import Path
from zipfile import ZipFile
import xml.etree.ElementTree as ET

VERSION = "refactor-navigasi-2026-12-14"
HASH = "fc85299bcd05be545eea82b50dfe8370c2661758466cb4a78df12067a1bfb53e"
PAGE_REF = re.compile(r"(?:halaman|hlm\.?|·)\s*(\d+)", re.I)
OPTION = re.compile(r"([A-D]) (.+) Ke halaman (\d+)$")


def extract(path: Path) -> dict:
    if hashlib.sha256(path.read_bytes()).hexdigest() != HASH:
        raise ValueError("Versi PPTX berbeda. Audit tata letak dan kunci terlebih dahulu.")
    source, issues = {}, []
    with ZipFile(path) as deck:
        for slide in range(2, 33):
            root = ET.fromstring(deck.read(f"ppt/slides/slide{slide}.xml"))
            rel = ET.fromstring(deck.read(f"ppt/slides/_rels/slide{slide}.xml.rels"))
            targets = {r.get("Id"): r.get("Target") for r in rel}
            for shape in root.findall(".//{*}sp"):
                label = " ".join(" ".join(t.text or "" for t in shape.findall(".//{*}t")).split())
                if not label:
                    continue
                number = slide * 2 - 4 + (int(shape.find(".//{*}off").get("x")) >= 7620000)
                if number < 1:
                    continue
                page = source.setdefault(number, dict(slide=slide, shapes=[]))
                target = None
                for link in shape.findall(".//{*}hlinkClick"):
                    rel_id = next((v for k, v in link.attrib.items() if k.endswith("}id")), "")
                    dest = re.fullmatch(r"slide(\d+)\.xml", targets.get(rel_id, ""))
                    refs = PAGE_REF.findall(label) or PAGE_REF.findall(link.get("tooltip", ""))
                    matches = {int(ref) for ref in refs if dest and (int(ref)+4)//2 == int(dest[1])}
                    if len(matches) != 1:
                        # Conditional text can name both halves. Use the explicit tooltip only if unambiguous.
                        refs = PAGE_REF.findall(link.get("tooltip", ""))
                        matches = {int(ref) for ref in refs if dest and (int(ref)+4)//2 == int(dest[1])}
                    if len(matches) != 1 or (target is not None and target not in matches):
                        issues.append(dict(page=number, slide=slide, label=label, issue="Tujuan tautan ambigu"))
                        target = None
                        break
                    target = matches.pop()
                page["shapes"].append((label, target))
    keys = {}
    for n in (46, 47, 48):
        for label, _ in source[n]["shapes"]:
            match = re.fullmatch(r"(Q\d+) · Kunci ([A-D]) · Kuis p(\d+) · Materi p\d+", label)
            if match:
                if int(match[3]) in keys:
                    raise ValueError(f"Kunci ganda p{match[3]}")
                keys[int(match[3])] = (match[1], match[2], n)
    for n, pair in ((58, (49, 44)), (59, (50, 45))):
        matches = [m for label, _ in source[n]["shapes"]
                   if (m := re.match(r"([A-D]) lalu ([A-D]) pada halaman (\d+) dan (\d+)\.", label))]
        if len(matches) == 1 and tuple(map(int, matches[0].groups()[2:])) == pair:
            for page, answer in zip(pair, matches[0].groups()[:2]):
                keys[page] = (None, answer, n)

    pages, review = {}, []
    for n, record in sorted(source.items()):
        shapes = record["shapes"]
        labels = [label for label, _ in shapes]
        options, quizzes = [], []
        for label, target in shapes:
            match = OPTION.fullmatch(label)
            if match:
                if target != int(match[3]):
                    issues.append(dict(page=n, slide=record["slide"], label=label, issue="Rute opsi belum terverifikasi"))
                options.append(dict(id=match[1].lower(), label=match[1], text=match[2],
                                    next_page_id=f"p{target}" if target else None))
        if options or n in keys:
            code, key, key_page = keys.get(n, (None, None, None))
            hint = [label.removeprefix("Petunjuk. ") for label in labels if label.startswith("Petunjuk. ")]
            if len(hint) != 1 or not key or (code and code not in labels[0]) or len(options) < 2:
                issues.append(dict(page=n, slide=record["slide"], issue="Periksa kode, opsi, petunjuk dan kunci"))
            quizzes.append(dict(id=code or f"p{n}", title=labels[1], intro=labels[2], question=labels[3],
                                hint=hint[0] if len(hint) == 1 else None,
                                correct_option_id=key.lower() if key else None, options=options))
            review.append(dict(id=quizzes[0]["id"], code=code, slide=record["slide"], page=n,
                               key_page=key_page, key_slide=(key_page+4)//2 if key_page else None))
        links = [dict(label=label, target_page_id=f"p{target}") for label, target in shapes
                 if target is not None and not OPTION.fullmatch(label)]
        body = [] if quizzes else [label for label, target in shapes[2:] if target is None]
        pages[n] = dict(id=f"p{n}", number=n, title=labels[1], label=f"HALAMAN {n}", body="\n".join(body),
                        kind="quiz" if quizzes else "ending" if labels[0] == "AKHIR CERITA" or not links else "story",
                        ar_reference=None, marker_page=None, links=links, quizzes=quizzes)

    cases = {}
    for entry in (6, 8):
        seen, pending = set(), [entry]
        while pending:
            n = pending.pop()
            if n in seen:
                continue
            seen.add(n)
            page = pages[n]
            for item in page["links"] + [option for q in page["quizzes"] for option in q["options"]]:
                target = item.get("target_page_id", item.get("next_page_id"))
                if target and int(target[1:]) in pages:
                    pending.append(int(target[1:]))
                elif target:
                    issues.append(dict(page=n, issue=f"Halaman {target} di luar ekstraksi"))
        cases[f"ms60-refactor-k{entry//2-2}"] = dict(title=pages[entry]["title"],
            synopsis=source[entry]["shapes"][3][0], entry_page_id=f"p{entry}",
            pages=[pages[n] for n in sorted(seen)])
    return dict(version=VERSION, sha256=HASH, filename=path.name, cases=cases, quizzes=review, issues=issues)


if __name__ == "__main__":
    print(json.dumps(extract(Path(sys.argv[1])), ensure_ascii=True, indent=2))

