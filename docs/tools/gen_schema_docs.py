"""Usage: python3 gen_schema_docs.py <backend repo dir> <out dir>
Generate docs/database/schema.md (Mermaid ER diagrams) from database/sql/schema.mysql.sql + later migrations."""
import re, sys, os

backend, out = sys.argv[1], sys.argv[2]
sql = open(os.path.join(backend, 'database/sql/schema.mysql.sql'), encoding='utf-8').read()
mig_dir = os.path.join(backend, 'database/migrations')
extra = ''
for f in sorted(os.listdir(mig_dir)):
    txt = open(os.path.join(mig_dir, f), encoding='utf-8').read()
    for m in re.finditer(r"DB::statement\('(CREATE TABLE.*?)'\)", txt, re.S):
        extra += '\n-- ───────── Added by migration ' + f + ' ─────────\n' + m.group(1) + ';\n'
    for m in re.finditer(r"ALTER TABLE (\w+) ADD COLUMN (\w+) ([A-Z]+(?:\([\d,]+\))?)( NULL| NOT NULL)?", txt):
        extra += f'\n-- @addcol {m.group(1)} {m.group(2)} {m.group(3)}\n'

tables, order, section_of = {}, [], {}
section = 'Other'
for line_block in re.split(r'\n(?=-- ─|CREATE TABLE|ALTER TABLE|-- @addcol)', sql + extra):
    s = line_block.strip()
    m = re.match(r'-- ─+ (.*?) ─+', s)
    if m:
        section = m.group(1).strip()
        continue
    m = re.match(r'-- @addcol (\w+) (\w+) (\S+)', s)
    if m and m.group(1) in tables:
        tables[m.group(1)]['cols'].append((m.group(2), m.group(3), False, ''))
        continue
    m = re.match(r'CREATE TABLE\s+`?(\w+)`?\s*\((.*)\)\s*ENGINE', s, re.S)
    if m:
        name, body = m.group(1), m.group(2)
        cols, fks, uniques = [], [], []
        for raw in re.split(r',\s*\n', body):
            raw = re.sub(r'--.*', '', raw).strip().rstrip(',')
            if not raw:
                continue
            fk = re.search(r'FOREIGN KEY \((\w+)\) REFERENCES (\w+)\((\w+)\)', raw)
            if fk:
                fks.append((fk.group(1), fk.group(2)))
                continue
            if re.match(r'(UNIQUE|KEY|INDEX|PRIMARY KEY|CONSTRAINT|CHECK|FULLTEXT)\b', raw, re.I):
                um = re.match(r'UNIQUE KEY \w+ \(([^)]*)\)', raw)
                if um:
                    uniques.append(um.group(1))
                continue
            cm = re.match(r'`?(\w+)`?\s+([A-Z]+)(\([^)]*\))?', raw)
            if cm:
                ty = cm.group(2).lower()
                cols.append((cm.group(1), ty, 'PRIMARY KEY' in raw.upper(), raw))
        tables[name] = dict(cols=cols, fks=fks, uniques=uniques, section=section)
        order.append(name)
        continue
    for fk in re.finditer(r'ALTER TABLE (\w+)\s+ADD CONSTRAINT \w+ FOREIGN KEY \((\w+)\) REFERENCES (\w+)', s):
        if fk.group(1) in tables:
            tables[fk.group(1)]['fks'].append((fk.group(2), fk.group(3)))

# Laravel-managed table (not in the SQL file)
tables['personal_access_tokens'] = dict(cols=[('id', 'bigint', True, ''), ('tokenable_type', 'varchar', False, ''),
    ('tokenable_id', 'bigint', False, ''), ('name', 'varchar', False, ''), ('token', 'varchar', False, ''),
    ('abilities', 'text', False, ''), ('last_used_at', 'timestamp', False, ''), ('expires_at', 'timestamp', False, '')],
    fks=[], uniques=['token'], section='Identity')
order.insert(order.index('captcha_challenges') + 1, 'personal_access_tokens')

sections = []
for t in order:
    sec = tables[t]['section']
    if sec.startswith('Added by migration'):
        sec = {'staff_checkins': 'Field operations', 'stored_files': 'Files'}.get(t, sec)
        tables[t]['section'] = sec
    if sec not in sections:
        sections.append(sec)

L = ['# Database schema', '',
     'Every table in the Jubicare MySQL database, grouped by area, with Mermaid ER diagrams.', '',
     '> [!NOTE]',
     f'> **TL;DR:** {len(order)} tables in MySQL 8 (TiDB on the test server). The schema is plain SQL in `database/sql/schema.mysql.sql`, loaded by the first Laravel migration; later migrations add columns and tables. Every row belongs to a partner (tenant), and field data hangs off a village so the API can filter by the caller\'s village scope. Regenerate this page with `python3 docs/tools/gen_schema_docs.py . docs/database` (backend repo).',
     '', '## How to read the diagrams', '',
     '- Each box is a table. `PK` = primary key, `FK` = foreign key, `UK` = part of a unique key.',
     '- A line `A ||--o{ B` means one A has many B (B holds the foreign key).',
     '- Only key columns and a few important fields are drawn; the column list under each diagram is complete.',
     '- Times are stored in UTC (`DATETIME(3)`), business "today" is Asia/Kolkata. IDs are `BIGINT UNSIGNED` and travel as strings in JSON.', '']


def uk_cols(t):
    s = set()
    for u in tables[t]['uniques']:
        s |= {c.strip().strip('`') for c in u.split(',')}
    return s


for sec in sections:
    names = [t for t in order if tables[t]['section'] == sec]
    L += [f'## {sec}', '', '```mermaid', 'erDiagram']
    for t in names:
        fkcols = {c for c, _ in tables[t]['fks']}
        uks = uk_cols(t)
        L.append(f'  {t} {{')
        shown = 0
        for c, ty, pk, _ in tables[t]['cols']:
            keys = []
            if pk: keys.append('PK')
            if c in fkcols: keys.append('FK')
            if c in uks: keys.append('UK')
            if keys or shown < 4:
                L.append(f'    {ty} {c}' + (f' {",".join(keys)}' if keys else ''))
                if not keys:
                    shown += 1
        L.append('  }')
    seen = set()
    for t in names:
        for c, ref in tables[t]['fks']:
            if ref in names and (ref, t, c) not in seen:
                seen.add((ref, t, c))
                L.append(f'  {ref} ||--o{{ {t} : "{c}"')
    L += ['```', '']
    for t in names:
        tb = tables[t]
        outside = sorted({ref for _, ref in tb['fks'] if ref not in names})
        L.append(f'<details>\n<summary><code>{t}</code> ({len(tb["cols"])} columns)</summary>\n')
        L.append('| Column | Type | Notes |')
        L.append('| --- | --- | --- |')
        fkmap = dict(tb['fks'])
        for c, ty, pk, raw in tb['cols']:
            notes = []
            if pk: notes.append('primary key')
            if c in fkmap: notes.append(f'→ `{fkmap[c]}`')
            if raw and 'NOT NULL' not in raw.upper() and not pk: notes.append('nullable')
            em = re.search(r"ENUM\(([^)]*)\)", raw or '')
            if em: notes.append('one of ' + em.group(1).replace("'", '`'))
            dm = re.search(r"DEFAULT ('[^']*'|\S+)", raw or '')
            if dm and 'CURRENT_TIMESTAMP' not in dm.group(1): notes.append(f'default {dm.group(1)}')
            L.append(f'| `{c}` | {ty} | {"; ".join(notes)} |')
        if tb['uniques']:
            L.append('\nUnique: ' + ' · '.join(f'({u})' for u in tb['uniques']))
        if outside:
            L.append('\nAlso references: ' + ', '.join(f'`{o}`' for o in outside))
        L.append('\n</details>\n')

L += ['## Rules the database enforces', '',
      '- Foreign keys are real InnoDB constraints; a few circular ones are added at the end of the SQL file.',
      '- Usernames are unique per partner; refresh tokens and captcha answers are stored only as SHA-256 hashes.',
      '- `patients.national_id_enc` holds the Aadhaar number encrypted with AES-256-GCM (key in `NATIONAL_ID_KEY`); only the last 4 digits are stored in clear for display.',
      '- Business rules that span tables (case submit, delivery, stock deduction, medicine-request transitions) run inside DB transactions in `app/Services`, and are idempotent.', '',
      '## Migrations', '', '| File | What it does |', '| --- | --- |',
      '| `2026_12_01_000001_create_jubicare_schema.php` | Loads `database/sql/schema.mysql.sql` (all core tables) |',
      '| `2026_12_01_000002_create_personal_access_tokens_table.php` | Sanctum access tokens |',
      '| `2026_12_02_000001_add_old_app_parity.php` | Terms acceptance, activity venue, requisition dosage and custom medicine, `staff_checkins` |',
      '| `2026_12_03_000001_create_stored_files_table.php` | `stored_files` for `UPLOADS_DISK=database` (hosts with a wiped disk) |', '']
os.makedirs(out, exist_ok=True)
open(os.path.join(out, 'schema.md'), 'w', encoding='utf-8').write('\n'.join(L) + '\n')
print(len(order), 'tables', sections)
