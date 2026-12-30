"""Make side-by-side reviews of synthetic captures; run after browser.cjs."""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

root = Path(__file__).resolve().parents[1]
reference = root.parent / "design-handoff/reference"
evidence = root / "evidence"
font = ImageFont.truetype("DejaVuSans-Bold.ttf", 17)
for ref in sorted(reference.glob("*.jpg")):
    actual = evidence / ref.name
    if not actual.exists():
        continue
    width = 390 if ref.name.startswith("phone") else 768 if ref.name.startswith("tablet") else 930
    panels = []
    for path in (ref, actual):
        image = Image.open(path).convert("RGB")
        panels.append(image.resize((width, round(image.height * width / image.width)), Image.Resampling.LANCZOS))
    sheet = Image.new("RGB", (width * 2 + 12, 45 + max(i.height for i in panels)), "#ede8e6")
    draw = ImageDraw.Draw(sheet)
    for idx, label in enumerate(("Reference (offline design)", "WordPress (synthetic data)")):
        x = idx * (width + 12)
        draw.text((x+12, 10), label, font=font, fill="#802640")
        sheet.paste(panels[idx], (x, 45))
    sheet.save(evidence / ("compare-" + ref.name), quality=89)
