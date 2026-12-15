"""Build the Buying House ERP proposal PDF (Softech Bangladesh).

Usage:  python build.py            (run from any folder)
Needs:  Python 3.11+, playwright (with Chromium installed), pymupdf, pypdf.
Icons:  Tabler outline SVGs are read from assets/icons/. Missing icons are copied
        from a local @tabler/icons package (set TABLER_ICONS_DIR) on first build.
Output: ../Buying-House-ERP-Proposal-and-SRS-Softech-Bangladesh.pdf
"""
from __future__ import annotations

import os
import re
import shutil
import sys
from pathlib import Path

import pymupdf
from playwright.sync_api import sync_playwright
from pypdf import PdfReader, PdfWriter

SRC = Path(__file__).resolve().parent
ICONS = SRC / "assets" / "icons"
OUT = SRC.parent / "Buying-House-ERP-Proposal-and-SRS-Softech-Bangladesh.pdf"
PREVIEW_DIR = Path(os.environ.get("PROPOSAL_PREVIEW_DIR", "")) if os.environ.get("PROPOSAL_PREVIEW_DIR") else None
TABLER = Path(os.environ.get("TABLER_ICONS_DIR", ""))

# Static (non-variable) font files, so Chromium embeds real TrueType fonts instead of Type3 glyphs.
# Inter and Poppins are licensed under the SIL Open Font License 1.1 (files from @fontsource).
FONTS = "<style>" + "".join(
    f"@font-face{{font-family:'{fam}';font-style:normal;font-weight:{w};"
    f"src:url(assets/fonts/{fam.lower()}-latin-{w}-normal.woff2) format('woff2');}}"
    for fam, weights in (("Inter", (400, 500, 600, 700)), ("Poppins", (500, 600, 700))) for w in weights) + "</style>"

MERMAID_INIT = """
<script src="assets/vendor/mermaid.min.js"></script>
<script>
mermaid.initialize({startOnLoad:false, theme:'base', securityLevel:'loose',
  themeVariables:{fontFamily:'Inter, sans-serif', fontSize:'13px', primaryColor:'#eaf2fc',
    primaryBorderColor:'#1f63b5', primaryTextColor:'#0f1b2d', lineColor:'#6b7a93',
    secondaryColor:'#e8f6ee', tertiaryColor:'#fff7da', edgeLabelBackground:'#ffffff'},
  flowchart:{curve:'basis', useMaxWidth:true, htmlLabels:true, nodeSpacing:30, rankSpacing:34},
  er:{useMaxWidth:true}});
window.renderDiagrams = async () => {
  await document.fonts.ready;
  await mermaid.run({querySelector:'pre.mermaid'});
  // cap each diagram's height (data-maxh in mm, default 120) by narrowing it proportionally
  document.querySelectorAll('pre.mermaid svg').forEach(svg => {
    const box = svg.closest('.diagram'); const maxPx = parseFloat((box && box.dataset.maxh) || 120) * 3.7795;
    const vb = svg.viewBox.baseVal; if (!vb || !vb.width) return;
    const shown = Math.min(svg.parentElement.clientWidth, parseFloat(svg.style.maxWidth) || vb.width);
    if (shown * vb.height / vb.width > maxPx) svg.style.maxWidth = (maxPx * vb.width / vb.height) + 'px';
  });
  return document.querySelectorAll('pre.mermaid svg').length;
};
</script>"""


def icon_svg(name: str) -> str:
    target = ICONS / f"{name}.svg"
    if not target.exists():
        source = TABLER / f"{name}.svg"
        if not source.exists():
            sys.exit(f"Icon not found: {name} (looked in {ICONS} and {TABLER})")
        ICONS.mkdir(parents=True, exist_ok=True)
        shutil.copy(source, target)
    svg = target.read_text(encoding="utf-8")
    svg = re.sub(r"<!--.*?-->", "", svg, flags=re.S)
    svg = re.sub(r'\s(width|height)="24"', "", svg, count=2)
    return re.sub(r"<svg\b", '<svg class="ti"', svg.strip(), count=1)


def expand_icons(html: str) -> str:
    return re.sub(r"\[\[i:([a-z0-9-]+)\]\]", lambda m: icon_svg(m.group(1)), html)


def page_doc(body: str, css: str, with_mermaid: bool) -> str:
    return (f'<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">{FONTS}'
            f'<style>{css}</style>{MERMAID_INIT if with_mermaid else ""}</head><body>{body}</body></html>')


def build_toc(body: str, pages: dict[str, int]) -> str:
    rows = []
    for m in re.finditer(r'id="([a-z0-9]+)"[^>]*data-toc(-part)?="([^"]+)"', body):
        sid, is_part, title = m.group(1), m.group(2), m.group(3)
        no = "" if is_part else f'<span class="pill" style="min-width:30px;text-align:center">{sid.upper()}</span> '
        cls = "row ph" if is_part else "row"
        pg = pages.get(sid, "")
        rows.append(f'<div class="{cls}">{no}<span>{title}</span><span class="dots"></span><span class="pg">{pg}</span></div>')
    return "\n".join(rows)


def add_markers(body: str) -> str:
    # invisible tokens let us find on which PDF page each TOC target lands
    body = re.sub(r'(<h2 class="sec" id="([a-z0-9]+)"[^>]*>)', r'\1<span class="mk">@@\2@@</span>', body)
    body = re.sub(r'(<div class="part" id="([a-z0-9]+)"[^>]*>)', r'\1<span class="mk">@@\2@@</span>', body)
    return body


def render(pw, html: str, pdf_path: Path, mermaid: bool) -> None:
    tmp = SRC / f"_tmp_{pdf_path.stem}.html"
    tmp.write_text(html, encoding="utf-8")
    browser = pw.chromium.launch()
    page = browser.new_page()
    errors: list[str] = []
    page.on("pageerror", lambda e: errors.append(str(e)))
    page.goto(tmp.as_uri(), wait_until="networkidle")
    page.evaluate("document.fonts.ready")
    if mermaid:
        count = page.evaluate("window.renderDiagrams()")
        expected = html.count('<pre class="mermaid">')
        if count != expected:
            sys.exit(f"Mermaid rendered {count} of {expected} diagrams: {errors}")
    if errors:
        sys.exit(f"JS errors: {errors}")
    page.pdf(path=str(pdf_path), prefer_css_page_size=True, print_background=True)
    browser.close()
    tmp.unlink()


def find_pages(pdf_path: Path, ids: list[str], offset: int) -> dict[str, int]:
    doc = pymupdf.open(pdf_path)
    found = {}
    for i, pg in enumerate(doc):
        text = pg.get_text()
        for sid in ids:
            if sid not in found and f"@@{sid}@@" in text:
                found[sid] = i + 1 + offset
    doc.close()
    return found


def stamp(pdf_path: Path, first_body: int, last_body: int) -> None:
    doc = pymupdf.open(pdf_path)
    total = len(doc)
    stripe = [(0.071, 0.565, 0.29), (0.831, 0.165, 0.165), (0.965, 0.788, 0.082), (0.122, 0.388, 0.71)]
    for i in range(first_body, last_body + 1):
        pg = doc[i]
        w, h = pg.rect.width, pg.rect.height
        mx = 42.5  # 15 mm
        pg.insert_text((mx, 34), "Softech Bangladesh  |  Proposal & SRS for A Reputed Buying House",
                       fontsize=7.2, fontname="helv", color=(0.45, 0.5, 0.58))
        conf = "Confidential"
        pg.insert_text((w - mx - pymupdf.get_text_length(conf, "helv", 7.2), 34), conf,
                       fontsize=7.2, fontname="helv", color=(0.45, 0.5, 0.58))
        seg = (w - 2 * mx) / 4
        for k, col in enumerate(stripe):
            pg.draw_rect(pymupdf.Rect(mx + k * seg, h - 36, mx + (k + 1) * seg, h - 34.6), color=None, fill=col)
        pg.insert_text((mx, h - 22), "softech.com.bd  ·  info@softech.com.bd  ·  +880 1779-325718",
                       fontsize=7.2, fontname="helv", color=(0.45, 0.5, 0.58))
        label = f"Page {i + 1} of {total}"
        pg.insert_text((w - mx - pymupdf.get_text_length(label, "helv", 7.6), h - 22), label,
                       fontsize=7.6, fontname="helv", color=(0.06, 0.11, 0.18))
    doc.set_metadata({"title": "Proposal & SRS: Buying House ERP (order to cash, quality, LC and accounts)",
                      "author": "Md. Abu Taleb, Softech Bangladesh", "subject": "Prepared for A Reputed Buying House",
                      "keywords": "proposal, SRS, ERP, buying house, garments, export, LC, commission, Laravel"})
    doc.save(str(pdf_path) + ".tmp", garbage=3, deflate=True)
    doc.close()
    os.replace(str(pdf_path) + ".tmp", pdf_path)


def main() -> None:
    css = (SRC / "styles.css").read_text(encoding="utf-8")
    cover_css = (SRC / "cover.css").read_text(encoding="utf-8")
    body = "".join((SRC / f).read_text(encoding="utf-8") for f in ("body_a.html", "body_b.html", "body_c.html"))
    body = re.sub(r'(<table class="tbl[^"]*"[^>]*>)\s*(<tr>\s*<th.*?</tr>)', r'\1<thead>\2</thead>', body, flags=re.S)
    body = add_markers(expand_icons(body))
    ids = re.findall(r'id="([a-z0-9]+)"[^>]*data-toc', body)

    work = SRC / "_work"
    work.mkdir(exist_ok=True)
    with sync_playwright() as pw:
        render(pw, page_doc(expand_icons((SRC / "cover.html").read_text(encoding="utf-8")), cover_css, False), work / "cover.pdf", False)
        render(pw, page_doc(expand_icons((SRC / "back.html").read_text(encoding="utf-8")), cover_css, False), work / "back.pdf", False)
        # pass 1: find section pages; pass 2: final with page numbers in the TOC
        render(pw, page_doc(body.replace("[[TOC]]", build_toc(body, {i: "00" for i in ids})), css, False), work / "body.pdf", False)
        pages = find_pages(work / "body.pdf", ids, offset=1)
        missing = [i for i in ids if i not in pages]
        if missing:
            sys.exit(f"TOC targets not found: {missing}")
        render(pw, page_doc(body.replace("[[TOC]]", build_toc(body, pages)), css, False), work / "body.pdf", False)
        if find_pages(work / "body.pdf", ids, offset=1) != pages:
            sys.exit("Page numbers moved between passes; adjust TOC layout")
        # pass 3: same layout without the invisible page markers (markers are absolutely positioned)
        n_marked = len(PdfReader(work / "body.pdf").pages)
        clean = re.sub(r'<span class="mk">@@[a-z0-9]+@@</span>', "", body)
        render(pw, page_doc(clean.replace("[[TOC]]", build_toc(body, pages)), css, False), work / "body.pdf", False)
        if len(PdfReader(work / "body.pdf").pages) != n_marked:
            sys.exit("Removing markers changed the page count")

    writer = PdfWriter()
    for part in ("cover", "body", "back"):
        for p in PdfReader(work / f"{part}.pdf").pages:
            writer.add_page(p)
    with open(OUT, "wb") as fh:
        writer.write(fh)
    n_body = len(PdfReader(work / "body.pdf").pages)
    stamp(OUT, 1, n_body)
    shutil.rmtree(work)

    if PREVIEW_DIR:
        PREVIEW_DIR.mkdir(parents=True, exist_ok=True)
        doc = pymupdf.open(OUT)
        for i, pg in enumerate(doc):
            pg.get_pixmap(dpi=70).save(PREVIEW_DIR / f"p{i + 1:02d}.png")
        doc.close()
    print(f"OK {OUT} pages={n_body + 2} toc={pages}")


if __name__ == "__main__":
    main()
