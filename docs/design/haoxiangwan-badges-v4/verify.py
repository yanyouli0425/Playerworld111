from pathlib import Path
import hashlib,json,xml.etree.ElementTree as ET
root=Path(__file__).resolve().parent
manifest=json.loads((root/'manifest.json').read_text())
for row in manifest['files']:
    p=root/row['path']
    assert p.is_file(),row['path']
    assert p.stat().st_size==row['bytes'],row['path']
    assert hashlib.sha256(p.read_bytes()).hexdigest()==row['sha256'],row['path']
for p in root.rglob('*.svg'):ET.parse(p)
print(f"Verified {len(manifest['files'])} files; SVGs and checksums are valid.")
