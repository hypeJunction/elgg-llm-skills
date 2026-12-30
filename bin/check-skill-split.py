#!/usr/bin/env python3
"""Report non-trivial lines of an old SKILL.md that appear nowhere in the new
SKILL.md or references/**/*.md of the skill (content-preservation check).

Usage: bin/check-skill-split.py <old-SKILL.md | git-rev> <skill-dir>
  e.g. bin/check-skill-split.py HEAD~3 skills/elgg-migrate     (git rev; reads <skill-dir>/SKILL.md at that rev)
       bin/check-skill-split.py /tmp/old.md skills/elgg-migrate (saved copy)
Exit 1 if any line is missing. A line is non-trivial when >= 40 chars after
stripping whitespace and leading markdown bullets/numbering.
"""
import os, re, subprocess, sys

def norm(l):
    l = l.strip()
    l = re.sub(r'^(?:[-*+]|\d+[.)])\s+', '', l)
    return l.strip()

def main():
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    old, sd = sys.argv[1], os.path.abspath(sys.argv[2])
    if os.path.isfile(old):
        text = open(old, encoding='utf-8').read()
    else:
        top = subprocess.check_output(['git', '-C', sd, 'rev-parse', '--show-toplevel'], text=True).strip()
        rel = os.path.relpath(os.path.join(sd, 'SKILL.md'), top)
        text = subprocess.check_output(['git', '-C', top, 'show', f'{old}:{rel}'], text=True)
    hay = [open(os.path.join(sd, 'SKILL.md'), encoding='utf-8').read()]
    for r, _, fs in os.walk(os.path.join(sd, 'references')):
        for f in fs:
            if f.endswith('.md'):
                hay.append(open(os.path.join(r, f), encoding='utf-8').read())
    hay = '\n'.join(hay)
    hay_lines = {norm(l) for l in hay.split('\n')}
    missing = []
    for n, l in enumerate(text.split('\n'), 1):
        s = norm(l)
        if len(s) >= 40 and s not in hay_lines:
            missing.append((n, s))
    for n, s in missing:
        print(f'MISSING old:{n}: {s}')
    print(f'{sd}: {len(missing)} missing non-trivial line(s)')
    sys.exit(1 if missing else 0)

main()
