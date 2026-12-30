"""Build the private installable ZIP from a clean public checkout and the RC10 ZIP."""
import hashlib
import io
from pathlib import Path
import subprocess
import sys
import tarfile
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parent
SLUG = "noghravi-child/"
BASE_SHA256 = "9d516db83e6af984167022efd2a8eccabf0df575724b841fc5c90b28d634c122"
OVERLAY_DIRS = ("inc/", "woocommerce/", "template-parts/")


def owned(name):
    return (name == "style.css" or name.startswith(OVERLAY_DIRS)
            or (name.startswith("assets/ng/") and name.endswith((".css", ".js", "OFL.txt", "Vazirmatn.woff2"))))


def package(base, destination):
    data = base.read_bytes()
    if hashlib.sha256(data).hexdigest() != BASE_SHA256:
        raise ValueError("Expected the original private RC10 noghravi-child.zip")
    with ZipFile(io.BytesIO(data)) as archive:
        files = {n: archive.read(n) for n in archive.namelist() if not owned(n[len(SLUG):])}

    # Read the committed tree only. No private, untracked or working files.
    overlay = subprocess.check_output(["git", "archive", "--format=tar", "HEAD", SLUG], cwd=ROOT)
    with tarfile.open(fileobj=io.BytesIO(overlay)) as archive:
        for entry in archive:
            if entry.isdir():
                continue
            name = entry.name
            if (not name.startswith(SLUG) or not owned(name[len(SLUG):])
                    or not entry.isfile()):
                raise ValueError(f"Unexpected overlay entry: {name}")
            files[name] = archive.extractfile(entry).read()
    for required in ("style.css", "functions.php", "header.php", "inc/storefront.php", "inc/demo.php"):
        if not files.get(SLUG + required):
            raise ValueError(f"Missing theme file: {required}")
    # Never replace an existing package, including the input.
    with ZipFile(destination, "x") as archive:
        for name in sorted(files, key=lambda n: n.split("/")):
            info = ZipInfo(name, (2026, 12, 29, 0, 0, 0))
            info.external_attr = 0o100644 << 16
            archive.writestr(info, files[name], compress_type=ZIP_DEFLATED)
    with ZipFile(destination) as archive:
        if archive.testzip() is not None:
            raise ValueError("ZIP integrity check failed")
    print(hashlib.sha256(destination.read_bytes()).hexdigest(), destination)


if __name__ == "__main__":
    if len(sys.argv) != 3:
        raise SystemExit("Usage: python3 package_theme.py PRIVATE_RC10.zip NEW_OUTPUT.zip")
    package(Path(sys.argv[1]), Path(sys.argv[2]))
