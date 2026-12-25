#!/usr/bin/env bash
# Commit edilmiş sürümü GitHub'da yayınlar.
set -euo pipefail
cd "$(dirname "$0")"
S=$(sed -n 's/^ \* Version: //p' ilginc-gorunum.php)
[[ $S =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]
grep -q "IG_SURUM = '$S'" ilginc-gorunum.php || { echo "Sürüm numaraları farklı"; exit 1; }
[[ -z $(git status --porcelain) ]] || { echo "Önce commit et"; exit 1; }
G=$(mktemp -d)
git archive --format=zip --prefix=ilginc-gorunum/ -o "$G/ilginc-gorunum.zip" HEAD
printf '{"version":"%s"}\n' "$S" > "$G/surum.json"
git push origin main
gh release create "v$S" "$G/ilginc-gorunum.zip" "$G/surum.json" --target "$(git rev-parse HEAD)" --title "$S" --notes "${1:-Sürüm $S}"
