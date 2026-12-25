#!/usr/bin/env bash
#
# Builds docs/DEPLOY.pdf from docs/DEPLOY.md. Run on your Mac from anywhere:
#   docs/pdf/build.sh
# Markdown becomes HTML with league/commonmark (already installed with Laravel), and
# headless Google Chrome prints it, because Chrome shapes Bangla text correctly.
# Rebuild and commit the PDF whenever DEPLOY.md changes.
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$DIR/../.." && pwd)"
CHROME="${CHROME:-/Applications/Google Chrome.app/Contents/MacOS/Google Chrome}"
HTML="$(mktemp -d)/DEPLOY.html"

php "$DIR/render.php" "$ROOT/docs/DEPLOY.md" "$DIR/guide.css" > "$HTML"
"$CHROME" --headless=new --disable-gpu --no-pdf-header-footer --run-all-compositor-stages-before-draw \
    --virtual-time-budget=5000 --print-to-pdf="$ROOT/docs/DEPLOY.pdf" "file://$HTML" 2>/dev/null
rm -f "$HTML"
echo "Built docs/DEPLOY.pdf"
