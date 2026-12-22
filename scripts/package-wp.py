import os
import zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
WP_ROOT = os.path.join(ROOT, "woocommerce-plugin")
PLUGIN_DIR = os.path.join(WP_ROOT, "unboxing-proof-shield")
DIST_DIR = os.path.join(ROOT, "dist")
ZIP_PATH = os.path.join(DIST_DIR, "unboxing-proof-shield-woocommerce.zip")

os.makedirs(DIST_DIR, exist_ok=True)

with zipfile.ZipFile(ZIP_PATH, "w", zipfile.ZIP_DEFLATED) as zf:
    for dirpath, _, filenames in os.walk(PLUGIN_DIR):
        for fn in sorted(filenames):
            full = os.path.join(dirpath, fn)
            rel = os.path.relpath(full, WP_ROOT).replace(os.sep, "/")
            zf.write(full, rel)

print(f"Packaged Linux-safe WordPress ZIP: {ZIP_PATH}")
with zipfile.ZipFile(ZIP_PATH, "r") as zf:
    for info in zf.infolist():
        print(f"  {info.filename} ({info.file_size} bytes)")
        assert "\\" not in info.filename, f"Backslash found in {info.filename}"
        if info.filename.endswith(".php"):
            data = zf.read(info.filename).decode("utf-8")
            assert data.startswith("<?php"), f"{info.filename} missing <?php header"
            assert data.count("{") == data.count("}"), f"{info.filename} unbalanced braces"
            assert data.count("(") == data.count(")"), f"{info.filename} unbalanced parens"
print("All POSIX ZIP & PHP sanity checks PASSED!")
