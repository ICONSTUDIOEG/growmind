"""Validate originals and assemble the assets required by the existing PHP app."""
import hashlib
import json
from pathlib import Path

root = Path(__file__).resolve().parents[1]
manifest = json.loads((root / "data/asset_manifest.json").read_text(encoding="utf-8"))
for asset in manifest:
    source = root / asset["path"]
    content = source.read_bytes()
    if len(content) != asset["bytes"] or hashlib.sha256(content).hexdigest() != asset["sha256"]:
        raise SystemExit(f"Asset checksum mismatch: {source}")

assets = {
    file.stem: file for file in (root / "references/characters").iterdir()
    if file.suffix in {".png", ".pdf", ".md"} and file.stem != "malak_aelos_scale_study"
}
assets["script"] = root / "references/client/GrowMind_Before_the_Final_Move_EN.pdf"
target = root / "app/growmind/assets"
target.mkdir(parents=True, exist_ok=True)
for name, source in assets.items():
    (target / (name + ".php")).write_bytes(b"<?php exit; __halt_compiler();\n" + source.read_bytes())

print(f"Verified {len(manifest)} source files and assembled {len(assets)} protected PHP assets.")
