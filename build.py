#!/usr/bin/env python3
"""Tiny static build: assembles src/pages/*.html with src/partials/*.html into the repo root.

Syntax inside a page or partial:
  <!-- include:header -->        insert src/partials/header.html
  <!-- set:key=value -->          define a variable for this page
  {{key}}                        print a variable or an icon (see ICONS)

Typography: after short words (a, the, of, to ...) and before dashes a non-breaking
space is inserted, so a short word never hangs at the end of a line.
Run:  python3 build.py
"""
import hashlib
import pathlib
import re

ROOT = pathlib.Path(__file__).parent
BASE = "https://antonbychkow-beep.github.io/bankmodels/"  # change to the real domain on launch
SRC = ROOT / "src"
VER = hashlib.md5(b"".join((ROOT / f).read_bytes() for f in ("css/style.css", "js/main.js"))).hexdigest()[:8]  # cache-busting for css/js
FAQLD = (SRC / "faq.json").read_text().strip() if (SRC / "faq.json").exists() else "{}"

ICONS = {
    "arrow": '<svg class="i-arrow" viewBox="0 0 32 10" aria-hidden="true"><path d="M0 5H31M26.6 9.2L31 5L26.6 0.8" fill="none" stroke="currentColor" stroke-width="1"/></svg>',
    "diamond": '<svg class="i-diamond" viewBox="0 0 9 9" aria-hidden="true"><path d="M4.5 0L9 4.5L4.5 9L0 4.5Z" fill="currentColor"/></svg>',
    "lock": '<svg class="i-lock" viewBox="0 0 15 18" aria-hidden="true"><path class="lock-body" d="M.41 7.34h14.18v10.24H.41z" fill="none" stroke="currentColor" stroke-width="1.2"/><path class="lock-shackle" d="M3.41 7.34V4.85a4.09 4.09 0 0 1 8.18 0v2.49" fill="none" stroke="currentColor" stroke-width="1.2"/><path d="M7.5 11.08v2.77" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>',
    "play": '<svg class="i-play" viewBox="0 0 10.26 12.54" aria-hidden="true"><path d="M.57.57l9.12 5.7-9.12 5.7z" fill="none" stroke="currentColor" stroke-width=".7" stroke-linejoin="round"/></svg>',
    "prev": '<svg viewBox="0 0 24 10" aria-hidden="true"><path d="M23 5H1M5.6 9.2L1 5L5.6.8" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>',
    "next": '<svg viewBox="0 0 24 10" aria-hidden="true"><path d="M1 5H23M18.4 9.2L23 5L18.4.8" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>',
    "up": '<svg viewBox="0 0 10 24" aria-hidden="true"><path d="M5 23V1M.8 5.6L5 1l4.2 4.6" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>',
    "close": '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 2l16 16M18 2L2 18" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>',
}

SHORT = ("a|an|the|of|to|in|on|at|by|for|and|or|nor|but|is|are|was|be|as|we|you|our|your|my|it|its|if|so|no|not|with|from|into|than|via|per|up|i|me|he|she|they|her|his|who|how|why|all|any|each|every|this|that")
SHORT_RE = re.compile(r"(?<![\w&;-])(" + SHORT + r") (?=\S)", re.I)
DASH_RE = re.compile(r" ([—–]) ")


def typo(text: str) -> str:
    text = SHORT_RE.sub(lambda m: m.group(1) + "&nbsp;", text)
    text = SHORT_RE.sub(lambda m: m.group(1) + "&nbsp;", text)  # chains: "in the"
    text = DASH_RE.sub(lambda m: "&nbsp;" + m.group(1) + " ", text)
    return text


def apply_typo(html: str) -> str:
    out, i = [], 0
    skip = re.compile(r"<(script|style|svg|textarea|title)\b.*?</\1>", re.S | re.I)
    tag = re.compile(r"<[^>]+>|<!--.*?-->", re.S)
    pos = 0
    pieces = []
    for m in skip.finditer(html):
        pieces.append((html[pos:m.start()], True))
        pieces.append((m.group(0), False))
        pos = m.end()
    pieces.append((html[pos:], True))
    for chunk, process in pieces:
        if not process:
            out.append(chunk)
            continue
        p = 0
        for t in tag.finditer(chunk):
            out.append(typo(chunk[p:t.start()]))
            out.append(t.group(0))
            p = t.end()
        out.append(typo(chunk[p:]))
    return "".join(out)


def render(text: str, vars_: dict) -> str:
    def inc(m):
        return render((SRC / "partials" / (m.group(1) + ".html")).read_text(), vars_)
    text = re.sub(r"<!-- include:([\w-]+) -->", inc, text)
    return re.sub(r"\{\{(\w+)\}\}", lambda m: vars_.get(m.group(1), ICONS.get(m.group(1), m.group(0))), text)


def img_attrs(html: str) -> str:
    """SEO/CLS: every <img> gets real width/height, async decoding and lazy loading (except priority ones)."""
    try:
        from PIL import Image
    except ImportError:
        return html
    cache = {}
    def fix(m):
        tag = m.group(0)
        src = re.search(r'src="([^"]+)"', tag)
        if not src or src.group(1).endswith(".svg") or not (ROOT / src.group(1)).exists():
            return tag
        path = src.group(1)
        if path not in cache:
            with Image.open(ROOT / path) as im:
                cache[path] = im.size
        w, h = cache[path]
        tag = re.sub(r'\s(width|height)="\d+"', "", tag)
        extra = f' width="{w}" height="{h}"'
        small = path[:-5] + "-600.webp"
        if path.endswith(".webp") and (ROOT / small).exists() and "srcset=" not in tag:
            name = path.rsplit("/", 1)[-1]
            if name.startswith(("hero", "skyline")):
                sizes = "100vw"
            elif name.startswith("post"):
                sizes = "(max-width: 1099px) 92vw, 900px"
            else:
                sizes = "(max-width: 767px) 92vw, (max-width: 1099px) 46vw, 420px"
            extra += f' srcset="{small} 600w, {path} {w}w" sizes="{sizes}"'
        if "decoding=" not in tag:
            extra += ' decoding="async"'
        if "loading=" not in tag and "fetchpriority" not in tag:
            extra += ' loading="lazy"'
        return tag[:-1].rstrip("/ ") + extra + ">"
    return re.sub(r"<img\b[^>]*>", fix, html)


def main():
    for page in sorted((SRC / "pages").glob("*.html")):
        raw = page.read_text()
        vars_ = {"base": BASE, "page": "" if page.name == "index.html" else page.name, "ogtype": "website", "ogimage": "hero.jpg", "preload": "hero.webp", "faqld": FAQLD, "ver": VER}
        vars_.update(re.findall(r"<!-- set:(\w+)=(.*?) -->", raw))
        raw = re.sub(r"<!-- set:\w+=.*? -->\n?", "", raw)
        html = img_attrs(apply_typo(render(raw, vars_)))
        (ROOT / page.name).write_text(html)
        print("built", page.name)


if __name__ == "__main__":
    main()
