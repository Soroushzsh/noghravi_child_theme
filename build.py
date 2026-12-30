"""Offline packaging: use supplied baseline for a readable source diff. No installs."""
import difflib
import hashlib
import zipfile
from pathlib import Path

root = Path(__file__).resolve().parent
dist = root / "dist"
dist.mkdir(exist_ok=True)
original = root.parent / "current-theme/flatsome-child.zip"
packages = ("noghravi-child", "noghravi-store")
artifacts = []
lines = []

# Fail before writing archives if the embedded design drifts from its editable source.
theme = root / "noghravi-child"
assert (theme / "inc/demo-homepage.txt").read_bytes() == (root / "builder/homepage.txt").read_bytes()
for module in ("demo", "demo-content", "demo-menu", "demo-media"):
    assert (theme / "inc" / (module + ".php")).is_file(), module
for image in (4, 5, 6, 7, 8, 9, 10, 11, 18, 19, 20, 21, 35):
    assert (theme / "assets/ng" / f"{image}.webp").read_bytes()[8:12] == b"WEBP"


def add_file(archive, name, data):
    info = zipfile.ZipInfo(name, (2026, 12, 29, 0, 0, 0))
    info.external_attr = 0o100644 << 16
    archive.writestr(info, data, compress_type=zipfile.ZIP_DEFLATED)


with zipfile.ZipFile(original) as baseline:
    for package in packages:
        path = dist / (package + ".zip")
        artifacts.append(path)
        with zipfile.ZipFile(path, "w") as archive:
            for f in sorted((root / package).rglob("*")):
                if f.is_symlink() or f.name.startswith("."):
                    raise ValueError(f)
                if not f.is_file():
                    continue
                name = f.relative_to(root).as_posix()
                old = name.replace("noghravi-child/", "flatsome-child/", 1)
                contents = f.read_bytes()
                add_file(archive, name, contents)
                prior = baseline.read(old) if old in baseline.namelist() else b""
                if prior == contents:
                    continue
                if f.suffix not in (".php", ".css", ".js", ".txt"):
                    lines.append(("Changed asset: " if prior else "Added asset: ") + name + "\n")
                    continue
                lines.extend(difflib.unified_diff(
                    [s + "\n" for s in prior.decode().splitlines()],
                    [s + "\n" for s in contents.decode().splitlines()],
                    fromfile=old if prior else "/dev/null", tofile=name))
        with zipfile.ZipFile(path) as archive:
            assert archive.testzip() is None
            if package == "noghravi-child":
                for base in baseline.namelist():
                    if not base.endswith("/"):
                        target = base.replace("flatsome-child/", "noghravi-child/", 1)
                        if base.split("/", 1)[1] not in ("style.css", "functions.php", "header.php", "screenshot.png"):
                            assert baseline.read(base) == archive.read(target), base
            for member in archive.namelist():
                assert member.startswith(package + "/") and ".." not in member.split("/")
                assert not member.endswith(("store.js.map", "catalog.js", ".html", ".zip"))

diff = dist / "changes.diff"
diff.write_text("Baseline flatsome-child/ → noghravi-child/. Unchanged files omitted.\n" + "".join(lines))
artifacts.append(diff)
docs = dist / "noghravi-handoff.zip"
with zipfile.ZipFile(docs, "w") as archive:
    for name in ("docs", "builder", "tests", "evidence", "README.md", "HANDOFF.md", "build.py", "package_theme.py"):
        folder = root / name
        for f in sorted(folder.rglob("*") if folder.is_dir() else [folder]):
            if f.is_file() and not f.is_symlink() and f.suffix in (".png", ".jpg", ".md", ".txt", ".json", ".php", ".py", ".cjs", ".html"):
                add_file(archive, f.relative_to(root).as_posix(), f.read_bytes())
    for artifact in artifacts:
        add_file(archive, artifact.name, artifact.read_bytes())
with zipfile.ZipFile(docs) as archive:
    assert archive.testzip() is None
artifacts.append(docs)
manifest = "".join(hashlib.sha256(f.read_bytes()).hexdigest() + "  " + f.name + "\n" for f in artifacts)
(dist / "SHA256SUMS").write_text(manifest)
print(manifest)
