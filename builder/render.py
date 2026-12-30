"""Compile local UX Builder content without opening a network connection."""
import argparse
import html
import json
from pathlib import Path
import re
from urllib.parse import urlsplit


def render(template, values, origin):
    root = urlsplit(origin)
    if not root.hostname or root.scheme not in ("http", "https") or root.username or root.password:
        raise ValueError("Invalid site origin")

    def replacement(match):
        key = match.group(1)
        value = str(values.get(key, "")).strip()
        if not value or re.search(r'[\x00-\x1f"\'<>\[\]{}\\]', value):
            raise ValueError("Missing or unsafe value: " + key)
        if key.startswith("ATTACHMENT_"):
            if not re.fullmatch(r"[1-9][0-9]*", value):
                raise ValueError("Expected Media Library ID: " + key)
        elif key.startswith(("TERM_", "LINK_")):
            dest = urlsplit(value)
            if (dest.scheme, dest.netloc) != (root.scheme, root.netloc) or " " in value:
                raise ValueError("Expected same-origin absolute URL: " + key)
        return html.escape(value, quote=True)

    result = re.sub(r"\{\{([A-Z0-9_]+)\}\}", replacement, template)
    if "{{" in result or "}}" in result:
        raise ValueError("Unresolved placeholders")
    return result


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--map", type=Path)
    parser.add_argument("--origin")
    args = parser.parse_args()
    text = Path(__file__).with_name("homepage.txt").read_text(encoding="utf-8")
    if not args.map:
        print(json.dumps({k: "" for k in sorted(set(re.findall(r"\{\{([A-Z0-9_]+)\}\}", text)))}, indent=2))
    else:
        if not args.origin:
            parser.error("--origin is required with --map")
        print(render(text, json.loads(args.map.read_text(encoding="utf-8")), args.origin))
