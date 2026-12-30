#!/usr/bin/env bash
# Compare the latest Elgg/Elgg release of each major line with versions.json.
# Exit 0: up to date (a newer PATCH only prints a note).
# Exit 1: a new MINOR or MAJOR exists that versions.json does not record.
# Exit 2: could not query GitHub.
# Usage (from repo root): bin/check-elgg-releases.sh [path/to/versions.json]
set -euo pipefail
cd "$(dirname "$0")/.."
VERSIONS_FILE="${1:-versions.json}"
TAGS=$(mktemp); trap 'rm -f "$TAGS"' EXIT
if command -v gh >/dev/null 2>&1 && gh auth status >/dev/null 2>&1; then
  gh api 'repos/Elgg/Elgg/tags?per_page=100' --paginate --jq '.[].name' > "$TAGS" || { echo "gh api failed" >&2; exit 2; }
else
  page=1
  while :; do
    out=$(curl -fsS "https://api.github.com/repos/Elgg/Elgg/tags?per_page=100&page=$page") || { echo "curl failed" >&2; exit 2; }
    names=$(printf '%s' "$out" | python3 -c 'import json,sys; print("\n".join(t["name"] for t in json.load(sys.stdin)))')
    [ -z "$names" ] && break
    printf '%s\n' "$names" >> "$TAGS"
    page=$((page+1))
  done
fi
python3 - "$VERSIONS_FILE" "$TAGS" <<'PY'
import json, re, sys
rec = json.load(open(sys.argv[1]))["latest"]
tags = [t.strip() for t in open(sys.argv[2]) if re.fullmatch(r"\d+\.\d+\.\d+", t.strip())]
key = lambda v: tuple(int(x) for x in v.split("."))
latest = {}
for t in tags:
    m = t.split(".")[0]
    if m not in latest or key(t) > key(latest[m]):
        latest[m] = t
if not latest:
    print("no release tags found", file=sys.stderr); sys.exit(2)
fail = False
for major in sorted(latest, key=int):
    cur = latest[major]
    if major not in rec:
        if int(major) > max(int(k) for k in rec):
            print(f"NEW MAJOR: {cur} (versions.json records no {major}.x line)"); fail = True
        continue
    r = rec[major]
    if key(cur) == key(r):
        print(f"ok    {major}.x: {r}")
    elif key(cur)[:2] != key(r)[:2]:
        print(f"NEW MINOR: {major}.x recorded {r}, latest is {cur}"); fail = True
    elif key(cur) > key(r):
        print(f"note  {major}.x: new patch {cur} (recorded {r})")
sys.exit(1 if fail else 0)
PY
