#!/usr/bin/env bash
#
# Builds the printable guides from their Markdown. Run on your Mac from anywhere:
#   docs/pdf/build.sh                       every guide
#   docs/pdf/build.sh docs/trial/TRIAL.md   one guide (the PDF lands next to it)
# Markdown becomes HTML with league/commonmark (already installed with Laravel), and
# headless Google Chrome prints it, because Chrome shapes Bangla text correctly.
# Rebuild and commit a PDF whenever its Markdown changes.
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$DIR/../.." && pwd)"
CHROME="${CHROME:-/Applications/Google Chrome.app/Contents/MacOS/Google Chrome}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

if [[ $# -eq 0 ]]; then
    set -- docs/DEPLOY.md docs/LAUNCH.md docs/trial/TRIAL.md
fi

for source in "$@"; do
    relative="${source#"$ROOT"/}"
    markdown="$ROOT/$relative"
    [[ -f "$markdown" ]] || { echo "No such file: $relative" >&2; exit 1; }
    pdf="${markdown%.md}.pdf"
    html="$TMP/$(basename "${markdown%.md}").html"

    php "$DIR/render.php" "$markdown" "$DIR/guide.css" "$relative" > "$html"
    "$CHROME" --headless=new --disable-gpu --no-pdf-header-footer --run-all-compositor-stages-before-draw \
        --virtual-time-budget=5000 --print-to-pdf="$pdf" "file://$html" 2>/dev/null
    echo "Built ${relative%.md}.pdf"
done
