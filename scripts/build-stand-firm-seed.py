#!/usr/bin/env python3
"""Convert stand-firm-lessons.md into includes/data/plan-seed-stand-firm.php.

Faithful markdown → HTML. Does not rewrite, summarize, or drop lesson wording.
"""

from __future__ import annotations

import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
MD_PATH = ROOT / "stand-firm-lessons.md"
OUT_PATH = Path(__file__).resolve().parents[1] / "includes" / "data" / "plan-seed-stand-firm.php"

EXPECTED_ANCHORS = {
    1: "1 Corinthians 16:13–14",
    2: "James 1:19–20",
    3: "2 Timothy 3:16–17",
    4: "Job 31:1",
    5: "Psalm 50:14–15",
    6: "Luke 15:17–20",
    7: "2 Corinthians 1:3–4",
    8: "Proverbs 27:17",
    9: "Matthew 18:15",
    10: "Colossians 3:23–24",
    11: "1 Timothy 5:8",
    12: "Micah 6:8",
    13: "Galatians 6:1–2",
    14: "Malachi 2:14–15",
    15: "Joel 2:25",
    16: "Luke 18:1–8",
}

CONTENT_HTML = """<p>I'm not a preacher. These sixteen lessons are what I know about standing when it's hard —
from a man who got a lot of it wrong along the way. Read one a week with a group, or one a day on
your own. Every lesson ends with something to do, and most of them end with telling one other man.
That part's not optional.</p>

<p><strong>Leading a group?</strong> There's a free Leader's Guide — how to run the night, what to
ask, what to do when a man says something heavy, and what to do when nobody talks.
<a href="HWBL_STAND_FIRM_GUIDE_URL">Read the Leader's Guide</a> (or <a href="HWBL_STAND_FIRM_GUIDE_PDF_URL">download the PDF</a>).</p>

<p><em>Scripture quotations taken from The Holy Bible, New International Version® NIV®
Copyright © 1973 1978 1984 2011 by Biblica, Inc. TM Used by permission. All rights reserved
worldwide.</em></p>"""

EXCERPT = (
    "Sixteen lessons from a man who got a lot of it wrong and found the Word still standing "
    "where he left it. Anger, what you look at, coming back to church, the year everything fell "
    "apart, the one you can't take back, and learning to wait. Plain talk, no pretending, written "
    "for men."
)


def php_single(s: str) -> str:
    return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"


def inline_md(text: str) -> str:
    """Convert inline markdown. Order: bold, then italic."""
    text = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", text)
    text = re.sub(r"(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)", r"<em>\1</em>", text)
    return text


def join_wrapped(lines: list[str]) -> str:
    return re.sub(r"[ \t]+\n[ \t]+", " ", "\n".join(lines)).replace("\n", " ")


def convert_blockquote(lines: list[str]) -> str:
    """Preserve paragraph breaks inside a blockquote (blank > lines)."""
    raw = [re.sub(r"^>\s?", "", ln) for ln in lines]
    paras: list[list[str]] = []
    cur: list[str] = []
    for ln in raw:
        if ln.strip() == "":
            if cur:
                paras.append(cur)
                cur = []
            continue
        cur.append(ln)
    if cur:
        paras.append(cur)
    inner = "".join(f"<p>{inline_md(join_wrapped(p).strip())}</p>" for p in paras)
    return f"<blockquote>{inner}</blockquote>"


def convert_list(lines: list[str], ordered: bool) -> str:
    tag = "ol" if ordered else "ul"
    items: list[str] = []
    cur: list[str] = []
    pattern = re.compile(r"^\d+\.\s+" if ordered else r"^-\s+")
    for ln in lines:
        if pattern.match(ln):
            if cur:
                items.append(cur)
            cur = [pattern.sub("", ln, count=1)]
        else:
            # continuation indent
            cur.append(ln.strip())
    if cur:
        items.append(cur)
    lis = "".join(f"<li>{inline_md(join_wrapped(it).strip())}</li>" for it in items)
    return f"<{tag}>{lis}</{tag}>"


def md_body_to_html(body: str) -> str:
    lines = body.replace("\r\n", "\n").replace("\r", "\n").split("\n")
    # Drop trailing blank lines only; keep all wording.
    while lines and lines[-1].strip() == "":
        lines.pop()

    out: list[str] = []
    i = 0
    n = len(lines)

    while i < n:
        line = lines[i]
        stripped = line.strip()

        if stripped == "":
            i += 1
            continue

        if stripped == "---":
            out.append("<hr>")
            i += 1
            continue

        if stripped.startswith("### "):
            out.append(f"<h4>{inline_md(stripped[4:].strip())}</h4>")
            i += 1
            continue

        if stripped.startswith("## "):
            out.append(f"<h3>{inline_md(stripped[3:].strip())}</h3>")
            i += 1
            continue

        if stripped.startswith("> ") or stripped == ">":
            block = []
            while i < n and (lines[i].startswith(">") or lines[i].strip() == ""):
                # Stop blank-line run that ends the quote when next non-blank is not a quote.
                if lines[i].strip() == "":
                    j = i + 1
                    while j < n and lines[j].strip() == "":
                        j += 1
                    if j >= n or not lines[j].lstrip().startswith(">"):
                        break
                    block.append(">")
                    i += 1
                    continue
                if not lines[i].startswith(">"):
                    break
                block.append(lines[i])
                i += 1
            out.append(convert_blockquote(block))
            continue

        if re.match(r"^\d+\.\s+", stripped):
            block = []
            while i < n:
                s = lines[i].strip()
                if s == "":
                    # peek: list continues?
                    j = i + 1
                    while j < n and lines[j].strip() == "":
                        j += 1
                    if j < n and (
                        re.match(r"^\d+\.\s+", lines[j].strip())
                        or (lines[j].startswith("   ") and block)
                    ):
                        i = j
                        continue
                    break
                if re.match(r"^\d+\.\s+", s) or (lines[i].startswith("   ") and block):
                    block.append(lines[i])
                    i += 1
                    continue
                break
            out.append(convert_list(block, ordered=True))
            continue

        if re.match(r"^-\s+", stripped):
            block = []
            while i < n:
                s = lines[i].strip()
                if s == "":
                    j = i + 1
                    while j < n and lines[j].strip() == "":
                        j += 1
                    if j < n and (
                        re.match(r"^-\s+", lines[j].strip())
                        or (lines[j].startswith("   ") and block)
                    ):
                        i = j
                        continue
                    break
                if re.match(r"^-\s+", s) or (lines[i].startswith("   ") and block):
                    block.append(lines[i])
                    i += 1
                    continue
                break
            out.append(convert_list(block, ordered=False))
            continue

        # Paragraph: gather until blank / structural
        para = [line]
        i += 1
        while i < n:
            s = lines[i].strip()
            if s == "":
                break
            if s == "---" or s.startswith("## ") or s.startswith("### "):
                break
            if s.startswith("> ") or s == ">":
                break
            if re.match(r"^\d+\.\s+", s) or re.match(r"^-\s+", s):
                break
            para.append(lines[i])
            i += 1
        text = join_wrapped(para).strip()
        if text:
            out.append(f"<p>{inline_md(text)}</p>")

    return "".join(out)


def parse_lessons(md: str) -> list[dict]:
    # Drop file header before Lesson 1.
    marker = "# Lesson 1 — Stand Firm"
    idx = md.find(marker)
    if idx < 0:
        raise SystemExit("Could not find Lesson 1 heading")
    md = md[idx:]

    parts = re.split(r"(?m)^# Lesson (\d+) — (.+)$", md)
    # parts[0] may be empty; then n, title, body triples
    lessons = []
    i = 1
    while i + 2 < len(parts):
        num = int(parts[i])
        title = parts[i + 1].strip()
        body = parts[i + 2]
        # Stop body at next lesson is already handled by split; trim trailing --- separators
        body = re.sub(r"(?m)^\-\-\-\s*$", "", body)
        m = re.match(r"(?s)^\s*\*\*Anchor:\s*(.+?)\*\*\s*\n?", body)
        if not m:
            raise SystemExit(f"Lesson {num}: missing Anchor line")
        anchor = m.group(1).strip()
        body = body[m.end() :]
        expected = EXPECTED_ANCHORS.get(num)
        if expected != anchor:
            raise SystemExit(f"Lesson {num}: anchor {anchor!r} != {expected!r}")
        html = md_body_to_html(body)
        lessons.append(
            {
                "day": num,
                "title": title,
                "verse_ref": anchor,
                "body": html,
            }
        )
        i += 3
    if len(lessons) != 16:
        raise SystemExit(f"Expected 16 lessons, got {len(lessons)}")
    return lessons


def emit_php(lessons: list[dict]) -> str:
    days_php = []
    for les in lessons:
        days_php.append(
            "\t\t\tarray(\n"
            f"\t\t\t\t'day'       => {les['day']},\n"
            f"\t\t\t\t'title'     => {php_single(les['title'])},\n"
            f"\t\t\t\t'verse_ref' => {php_single(les['verse_ref'])},\n"
            f"\t\t\t\t'framing'   => '',\n"
            f"\t\t\t\t'body'      => {php_single(les['body'])},\n"
            "\t\t\t\t'lesson_id' => null,\n"
            "\t\t\t),"
        )

    html = CONTENT_HTML.strip()
    content_php = (
        php_single(html.split("HWBL_STAND_FIRM_GUIDE_URL")[0])
        + " . HWBL_STAND_FIRM_GUIDE_URL . "
        + php_single(
            html.split("HWBL_STAND_FIRM_GUIDE_URL", 1)[1].split("HWBL_STAND_FIRM_GUIDE_PDF_URL")[0]
        )
        + " . HWBL_STAND_FIRM_GUIDE_PDF_URL . "
        + php_single(html.split("HWBL_STAND_FIRM_GUIDE_PDF_URL", 1)[1])
    )

    return f"""<?php
/**
 * Stand Firm — A Men's Bible Study (16 days).
 *
 * Generated by scripts/build-stand-firm-seed.py from ../stand-firm-lessons.md.
 * Do not hand-edit lesson bodies; re-run the converter.
 *
 * @package Hidden_Word_Bible_Lessons
 */

if ( ! defined( 'ABSPATH' ) ) {{
	exit;
}}

/**
 * Published Leader's Guide page on thehiddenword.org.
 */
if ( ! defined( 'HWBL_STAND_FIRM_GUIDE_URL' ) ) {{
	define( 'HWBL_STAND_FIRM_GUIDE_URL', 'https://thehiddenword.org/stand-firm-leaders-guide/' );
}}

/**
 * Media Library URL for Stand-Firm-LEADERS-GUIDE.pdf.
 */
if ( ! defined( 'HWBL_STAND_FIRM_GUIDE_PDF_URL' ) ) {{
	define( 'HWBL_STAND_FIRM_GUIDE_PDF_URL', 'https://thehiddenword.org/wp-content/uploads/2026/11/Stand-Firm-LEADERS-GUIDE.pdf' );
}}

/**
 * Stand Firm plan payload for upsert.
 *
 * @return array<int, array<string, mixed>>
 */
function hwbl_plan_seed_stand_firm_definitions() {{
	return array(
		array(
			'title'     => 'Stand Firm — A Men\\'s Bible Study (16 days)',
			'topic'     => 'men',
			'shareable' => true,
			'excerpt'   => {php_single(EXCERPT)},
			'content'   => {content_php},
			'status'    => 'publish',
			'days'      => array(
{chr(10).join(days_php)}
			),
		),
	);
}}
"""


def main() -> None:
    md = MD_PATH.read_text(encoding="utf-8")
    lessons = parse_lessons(md)
    # Sanity: no leftover markdown markers that should have been converted.
    for les in lessons:
        for bad in ("**", "##", "Anchor:"):
            if bad in les["body"]:
                # Allow ** only if conversion failed — fail hard.
                raise SystemExit(
                    f"Lesson {les['day']}: body still contains {bad!r} "
                    f"(snippet: {les['body'][max(0, les['body'].find(bad)-40):les['body'].find(bad)+40]!r})"
                )
        words = len(re.findall(r"\S+", re.sub(r"<[^>]+>", " ", les["body"])))
        print(f"Day {les['day']:2d}  {words:5d} words  {les['title']}  [{les['verse_ref']}]")

    OUT_PATH.parent.mkdir(parents=True, exist_ok=True)
    OUT_PATH.write_text(emit_php(lessons), encoding="utf-8")
    print(f"Wrote {OUT_PATH}")


if __name__ == "__main__":
    main()
