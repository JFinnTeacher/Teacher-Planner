# One-off (2026-12-08): turn reference/Theory Tracker 2025-26.xlsx into text to paste into Setup → Topics
# (a Topics box and a Learning outcomes box per subject), plus a summary of the ticks per class.
# Standard library only. Usage: python -I tools/theory-tracker-to-text.py "reference/Theory Tracker 2025-26.xlsx" reference/topic-lists
import sys, os, re, zipfile, xml.etree.ElementTree as ET

M = '{http://schemas.openxmlformats.org/spreadsheetml/2006/main}'
R = '{http://schemas.openxmlformats.org/officeDocument/2006/relationships}'
xlsx, out_dir = sys.argv[1], sys.argv[2]
z = zipfile.ZipFile(xlsx)
shared = [''.join(t.text or '' for t in si.iter(M + 't'))
          for si in ET.fromstring(z.read('xl/sharedStrings.xml')).findall(M + 'si')]
wb = ET.fromstring(z.read('xl/workbook.xml'))
rels = {r.get('Id'): r.get('Target') for r in ET.fromstring(z.read('xl/_rels/workbook.xml.rels'))}


def col(ref):
    return re.match(r'[A-Z]+', ref).group()


def read_sheet(path):
    """{row number: {column letter: value}}, values as text ('1'/'0' for TRUE/FALSE)."""
    rows = {}
    for row in ET.fromstring(z.read(path)).find(M + 'sheetData').findall(M + 'row'):
        cells = {}
        for c in row.findall(M + 'c'):
            v = c.find(M + 'v')
            val = v.text if v is not None else None
            if c.get('t') == 's' and val is not None:
                val = shared[int(val)]
            if val not in (None, ''):
                cells[col(c.get('r'))] = val.strip()
        rows[int(row.get('r'))] = cells
    return rows


os.makedirs(out_dir, exist_ok=True)
summary = []
for sh in wb.find(M + 'sheets'):
    name = sh.get('name')
    if name == 'Dashboard':
        continue
    rows = read_sheet('xl/' + rels[sh.get(R + 'id')].replace('/xl/', '').lstrip('/'))
    header = rows[3]  # Topic | classes… | Notes | Strand | LO Ref | LO map
    by_name = {v: k for k, v in header.items()}
    class_cols = [k for k, v in sorted(header.items()) if k != 'A' and v not in ('Notes', 'Strand', 'LO Ref', 'LO map')]
    ref_col, notes_col = by_name.get('LO Ref'), by_name.get('Notes')

    topics, ticks, notes = [], {header[c]: [] for c in class_cols}, []
    n = 4
    while rows.get(n, {}).get('A'):
        r = rows[n]
        title = r['A'].replace('[', '(').replace(']', ')')
        codes = [c.strip() for c in r.get(ref_col, '').split(',') if c.strip()]
        topics.append(title + (' [' + ', '.join(codes) + ']' if codes else ''))
        for c in class_cols:
            if r.get(c) == '1':
                ticks[header[c]].append(title)
        if notes_col and r.get(notes_col):
            notes.append(f'{title}: {r[notes_col]}')
        n += 1

    outcomes = []
    start = next(k for k, r in rows.items() if r.get('A') == 'Learning Outcome') + 1
    for k in sorted(rows):
        if k >= start and rows[k].get('A'):
            m = re.match(r'^(\d+(?:\.\d+)*[a-z]?)\s+(.+)$', rows[k]['A'], re.S)
            if m:
                outcomes.append(m.group(1) + ' ' + ' '.join(m.group(2).split()))

    # Placeholder rows from the template aren't worth importing.
    topics = [t for t in topics if not t.startswith('Example Topic')]
    for kind, lines in (('topics', topics), ('outcomes', outcomes)):
        with open(os.path.join(out_dir, f'{name} - {kind}.txt'), 'w', encoding='utf-8', newline='\n') as f:
            f.write('\n'.join(lines) + '\n')
    summary.append(f'## {name}: {len(topics)} topics, {len(outcomes)} learning outcomes')
    for cls, done in ticks.items():
        done = [t for t in done if not t.startswith('Example Topic')]
        summary.append(f'- {cls}: {len(done)} ticked' + (': ' + '; '.join(done) if done else ''))
    if notes:
        summary.append('- Notes: ' + ' | '.join(notes))
    summary.append('')

with open(os.path.join(out_dir, 'ticks-summary.md'), 'w', encoding='utf-8', newline='\n') as f:
    f.write('\n'.join(summary))
print('\n'.join(summary))
