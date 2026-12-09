#!/bin/bash
# Rebuild the two download bundles from source:
#   ashna-landing-3.2.0.zip  ← products/ashna/ashna-landing/  (→ parsena.ir/ashna/)
#   parsena-website.zip      ← website/                      (→ parsena.ir/)
# Content is at the archive root (no wrapping folder). Dotfiles such as
# .htaccess are included on purpose. Run from anywhere.
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/.." && pwd)
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

(cd "$ROOT/products/ashna/ashna-landing" && zip -qr "$TMP/ashna-landing-3.2.0.zip" .)
(cd "$ROOT/website" && zip -qr "$TMP/parsena-website.zip" .)

mv -f "$TMP/ashna-landing-3.2.0.zip" "$ROOT/ashna-landing-3.2.0.zip"
mv -f "$TMP/parsena-website.zip" "$ROOT/parsena-website.zip"

cd "$ROOT"
for z in ashna-landing-3.2.0.zip parsena-website.zip; do
  unzip -tq "$z" >/dev/null
  printf '%-26s %8s bytes  %3s files  sha1 %s\n' "$z" \
    "$(stat -c%s "$z")" "$(unzip -Z1 "$z" | wc -l)" "$(sha1sum "$z" | cut -d' ' -f1)"
done
