#!/usr/bin/env python3
"""Pemeriksaan statis skema (tanpa PHP dan MySQL): mencocokkan tabel dan kolom yang dipakai kode dengan migrasi.

Memeriksa INSERT INTO t(kolom), UPDATE t SET kolom=, dan ->table('t') di app, tests, scripts terhadap seluruh
CREATE TABLE dan ALTER TABLE ... ADD COLUMN di app/Database/Migrations. Kode keluar 0 bila tidak ada temuan.
Pemakaian: python scripts/check-schema.py   (dijalankan dari folder proyek atau mana saja)
Keterbatasan: SQL yang disusun dinamis ($variabel) dilewati; ini pemeriksaan nama, bukan pengganti uji dengan MySQL.
"""
import glob
import os
import re
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..'))
os.chdir(ROOT)
SKIP_FIRST = re.compile(r'(PRIMARY|UNIQUE|INDEX|KEY|CONSTRAINT|FOREIGN|CHECK|FULLTEXT)$', re.I)


def split_top(s):
    out, depth, cur = [], 0, ''
    for ch in s:
        depth += (ch == '(') - (ch == ')')
        if ch == ',' and depth == 0:
            out.append(cur)
            cur = ''
        else:
            cur += ch
    out.append(cur)
    return out


def load_schema():
    src = ''.join(open(f, encoding='utf-8').read() for f in sorted(glob.glob('app/Database/Migrations/*.php')))
    cols = {}
    for m in re.finditer(r'CREATE TABLE(?: IF NOT EXISTS)? `?(\w+)`?\s*\(', src):
        i, depth = m.end(), 1
        while i < len(src) and depth:
            depth += (src[i] == '(') - (src[i] == ')')
            i += 1
        target = cols.setdefault(m.group(1), set())
        for part in split_top(src[m.end():i - 1]):
            t = part.strip().split()
            if t and not SKIP_FIRST.match(t[0]):
                target.add(t[0].strip('`'))
    for m in re.finditer(r'ALTER TABLE `?(\w+)`?\s+(.*?)(?:"\)\s*;|\'\)\s*;)', src, re.S):
        for cm in re.finditer(r'ADD COLUMN (?:IF NOT EXISTS )?`?(\w+)`?', m.group(2)):
            cols.setdefault(m.group(1), set()).add(cm.group(1))
    views = set(re.findall(r'CREATE (?:OR REPLACE )?VIEW `?(\w+)`?', src))
    return cols, views


def main():
    cols, views = load_schema()
    files = glob.glob('app/**/*.php', recursive=True) + glob.glob('tests/**/*.php', recursive=True) + glob.glob('scripts/*.php')
    bad, checked = set(), 0
    for f in files:
        s = open(f, encoding='utf-8', errors='ignore').read()
        for m in re.finditer(r"INSERT\s+(?:IGNORE\s+)?INTO\s+`?(\w+)`?\s*\(([^)]*)\)", s, re.I):
            t = m.group(1)
            if re.search(r'[$\{]', m.group(2)) or t in views:
                continue
            for c in [x.strip().strip('`') for x in m.group(2).split(',')]:
                checked += 1
                if t not in cols:
                    bad.add((f, f'tabel {t} tidak ada'))
                    break
                if c and c not in cols[t]:
                    bad.add((f, f'INSERT {t}.{c} tidak ada'))
        for m in re.finditer(r"UPDATE\s+(?:IGNORE\s+)?`?(\w+)`?\s+(?:\w+\s+)?SET\s+([^;'\"]*?)(?:WHERE|['\"]|$)", s, re.I):
            t = m.group(1)
            if t in views or t.upper() == 'SET':
                continue
            if t not in cols:
                bad.add((f, f'UPDATE tabel {t} tidak ada'))
                continue
            for c in re.findall(r"(?:^|,)\s*(?:\w+\.)?`?([a-z_][a-z0-9_]*)`?\s*=", m.group(2), re.I):
                checked += 1
                if c not in cols[t]:
                    bad.add((f, f'UPDATE {t}.{c} tidak ada'))
        for m in re.finditer(r"->table\(\s*'(\w+)'", s):
            checked += 1
            if m.group(1) not in cols and m.group(1) not in views:
                bad.add((f, f"table('{m.group(1)}') tidak ada"))
    print(f'Skema: {len(cols)} tabel | referensi diperiksa: {checked} | temuan: {len(bad)}')
    for f, msg in sorted(bad):
        print(' ', f, '->', msg)
    return 1 if bad else 0


if __name__ == '__main__':
    sys.exit(main())
