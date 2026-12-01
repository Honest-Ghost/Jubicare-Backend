"""Usage: python3 gen_api_docs.py <openapi.yaml> <examples.md or none> <out dir>
Generate docs/api/endpoints.md and docs/api/reference/*.md from openapi.yaml (+ HTTP_EXAMPLES.md)."""
import json, os, re, sys, yaml

src, examples_md, out = sys.argv[1], sys.argv[2], sys.argv[3]
d = yaml.safe_load(open(src, encoding='utf-8'))
os.makedirs(os.path.join(out, 'reference'), exist_ok=True)

GROUP_ORDER = ['Auth', 'Master', 'Staff', 'Patients', 'Reports', 'Appointments', 'Cases',
               'Dispensing', 'Stock', 'Medicine requests', 'Field ops', 'Dashboard', 'Home', 'Uploads']
GROUP_TITLE = {'Master': 'Master data', 'Field ops': 'Field operations', 'Home': 'Home summary'}
ROLE_ABBR = {'ADMIN': 'A', 'COUNSELLOR': 'C', 'DOCTOR': 'D', 'PHARMACIST': 'P'}


def slug(t):
    return re.sub(r'[^a-z0-9]+', '-', t.lower()).strip('-')


def roles_of(desc):
    if desc.startswith('Public'):
        return 'Public', []
    if desc.startswith('Any authenticated'):
        return 'Any role', list(ROLE_ABBR)
    m = re.match(r'Roles: ([A-Z, ]+)\.', desc)
    rs = [r.strip() for r in m.group(1).split(',')] if m else []
    return ', '.join(r.title() for r in rs), rs


def resolve(s):
    if isinstance(s, dict) and '$ref' in s:
        name = s['$ref'].split('/')[-1]
        return d['components']['schemas'][name]
    return s


def typ(s):
    s = resolve(s)
    t = s.get('type')
    if isinstance(t, list):
        base = [x for x in t if x != 'null']
        tt = (base[0] if base else 'null') + (' or null' if 'null' in t else '')
    else:
        tt = t or ('one of' if 'anyOf' in s or 'oneOf' in s else 'any')
    if t == 'array' or (isinstance(t, list) and 'array' in t):
        tt = f"array of {typ(s.get('items', {})).split(' or')[0]}"
    return tt


def constraints(s):
    s = resolve(s)
    c = []
    if 'enum' in s:
        vals = [str(v) for v in s['enum'] if v is not None]
        c.append('one of ' + ', '.join(f'`{v}`' for v in vals[:12]) + (' …' if len(vals) > 12 else ''))
    for k, label in [('minLength', 'min length'), ('maxLength', 'max length'), ('minimum', 'min'),
                     ('maximum', 'max'), ('minItems', 'min items'), ('maxItems', 'max items')]:
        if k in s:
            c.append(f'{label} {s[k]}')
    if 'pattern' in s:
        c.append(f"pattern `{s['pattern']}`")
    if 'format' in s:
        c.append(s['format'])
    return '; '.join(c)


def sample(s, name='', depth=0):
    s = resolve(s)
    if depth > 6:
        return None
    for k in ('anyOf', 'oneOf'):
        if k in s:
            return sample(s[k][0], name, depth + 1)
    if 'enum' in s:
        vals = [v for v in s['enum'] if v is not None]
        return vals[0] if vals else None
    t = s.get('type')
    if isinstance(t, list):
        t = next((x for x in t if x != 'null'), 'null')
    if t == 'object' or 'properties' in s:
        return {k: sample(v, k, depth + 1) for k, v in (s.get('properties') or {}).items()}
    if t == 'array':
        return [sample(s.get('items', {}), name, depth + 1)]
    if t == 'integer':
        return s.get('minimum', 1) if s.get('minimum', 0) > 1 else 1
    if t == 'number':
        return 1.5
    if t == 'boolean':
        return True
    if t == 'null':
        return None
    if t == 'string':
        f = s.get('format')
        if f == 'date-time':
            return '2026-12-01T09:30:00Z'
        if f == 'date' or 'date' in name.lower():
            return '2026-12-01'
        if s.get('pattern') == r'^\d+$' or name.lower().endswith('id'):
            return '1'
        if 'url' in name.lower():
            return '/api/v1/files/1'
        return name or 'text'
    return None


def field_rows(s, prefix='', depth=0, req=()):
    s = resolve(s)
    rows = []
    if depth > 3:
        return rows
    props = s.get('properties') or {}
    required = set(s.get('required') or [])
    for k, v in props.items():
        v = resolve(v)
        full = f'{prefix}{k}'
        rows.append((full, typ(v), 'yes' if k in required else 'no', constraints(v)))
        inner = v
        if typ(v).startswith('array'):
            inner = resolve(v.get('items', {}))
            if inner.get('properties'):
                rows += field_rows(inner, full + '[].', depth + 1)
        elif inner.get('properties'):
            rows += field_rows(inner, full + '.', depth + 1)
    return rows


# Real captured examples, keyed by "METHOD /path"
real = {}
text = open(examples_md, encoding='utf-8').read() if os.path.exists(examples_md) else ''
for block in re.split(r'\n## ', text)[1:]:
    title = block.split('\n', 1)[0].strip()
    m = re.search(r'```http\n(\w+) /api/v1(\S+)', block)
    jm = re.findall(r'\*\*(\d+)\*\*\s*\n\s*```json\n(.*?)```', block, re.S)
    if m and jm:
        path = m.group(2).split('?')[0]
        real.setdefault(f'{m.group(1)} {path}', []).append((title, jm[0][0], jm[0][1].strip(), block))


def match_real(method, path):
    pat = '^' + re.sub(r'\\\{[^}]+\\\}', r'[^/]+', re.escape(path)) + '$'
    for key, v in real.items():
        m, p = key.split(' ', 1)
        if m == method and re.match(pat, p):
            return v
    return []


ops = []
for path, items in d['paths'].items():
    for method, o in items.items():
        auth, roles = roles_of(o.get('description', ''))
        ops.append(dict(path=path, method=method.upper(), o=o, auth=auth, roles=roles,
                        group=o['tags'][0], csv='format=csv' in o.get('description', '')))

groups = {g: [x for x in ops if x['group'] == g] for g in GROUP_ORDER}
assert sum(len(v) for v in groups.values()) == len(ops), 'unknown tag'

# ---------- endpoints.md ----------
L = ['# API endpoints', '',
     'Every route under `/api/v1`, generated from the OpenAPI contract. Do not edit by hand: regenerate with `python3 docs/tools/gen_api_docs.py docs/api/openapi.yaml none docs/api` (frontend repo).',
     '', '> [!NOTE]',
     f'> **TL;DR:** {len(ops)} operations. **Roles** is the list the server allows (`routes/api.php`); every other role gets `403`. Field roles only ever see records inside their assigned villages. Request and response details for each route are on the group pages below.',
     '', '## Examples for every route', '', 'Each group page shows the parameters, the request body and a sample response.', '',
     '| Group | Routes |', '| --- | --- |']
for g in GROUP_ORDER:
    t = GROUP_TITLE.get(g, g)
    L.append(f'| [{t}](reference/{slug(g)}.md) | {len(groups[g])} |')
L.append('')
for g in GROUP_ORDER:
    L += [f'## {GROUP_TITLE.get(g, g)}', '', '| Method | Path | Roles | What it does |', '| --- | --- | --- | --- |']
    for x in groups[g]:
        extra = ' (CSV export with `format=csv`)' if x['csv'] else ''
        L.append(f"| `{x['method']}` | `{x['path']}` | {x['auth']} | {x['o'].get('summary', '')}{extra} |")
    L.append('')

# RBAC matrix
L += ['## Role matrix', '', 'A = Admin, C = Counsellor, D = Doctor, P = Pharmacist. ✓ = allowed. This is the same matrix the `RbacMatrixTest` checks route by route.', '',
      '| Method | Path | A | C | D | P |', '| --- | --- | :-: | :-: | :-: | :-: |']
for x in ops:
    if x['auth'] == 'Public':
        cells = ['public'] * 4
    else:
        cells = ['✓' if r in x['roles'] else '' for r in ROLE_ABBR]
    L.append(f"| `{x['method']}` | `{x['path']}` | " + ' | '.join(cells) + ' |')
open(os.path.join(out, 'endpoints.md'), 'w', encoding='utf-8').write('\n'.join(L) + '\n')

# ---------- reference/<group>.md ----------
for g in GROUP_ORDER:
    t = GROUP_TITLE.get(g, g)
    R = [f'# API reference: {t}', '', f'Parameters, request bodies and sample responses for the {t.lower()} routes.', '',
         '> [!NOTE]',
         '> **TL;DR:** All paths are relative to `/api/v1`. Send `Authorization: Bearer <accessToken>` on every route that is not public. Samples marked *captured* come from a real run against the demo data; the others are built from the contract schema and show the shape, not real values.',
         '', '[Back to all endpoints](../endpoints.md)', '']
    for x in groups[g]:
        o = x['o']
        R += [f"## {x['method']} {x['path']}", '', o.get('summary', ''), '',
              f"- **Roles:** {x['auth']}"]
        if x['csv']:
            R.append('- **CSV:** add `format=csv` to download every matching row as a CSV file (UTF-8 with BOM, paging ignored).')
        R.append('')
        params = o.get('parameters') or []
        if params:
            R += ['**Parameters**', '', '| Name | In | Type | Required | Rules |', '| --- | --- | --- | --- | --- |']
            for p in params:
                sch = p.get('schema', {})
                R.append(f"| `{p['name']}` | {p['in']} | {typ(sch)} | {'yes' if p.get('required') else 'no'} | {constraints(sch)} |")
            R.append('')
        rb = o.get('requestBody')
        if rb:
            ct = list(rb['content'])[0]
            sch = rb['content'][ct]['schema']
            if ct == 'application/json':
                rows = field_rows(sch)
                if rows:
                    R += ['**Request body** (JSON; unknown fields are rejected with `422`)', '', '| Field | Type | Required | Rules |', '| --- | --- | --- | --- |']
                    R += [f'| `{a}` | {b} | {c} | {e} |' for a, b, c, e in rows]
                    R.append('')
                R += ['```json', json.dumps(sample(sch), indent=2, ensure_ascii=False), '```', '']
            else:
                R += [f'**Request body:** `{ct}` (fields: ' + ', '.join(f'`{k}`' for k in (resolve(sch).get('properties') or {})) + ')', '']
        captured = match_real(x['method'], x['path'])
        ok = o['responses'].get('200') or o['responses'].get('201')
        if captured:
            title, code, body, _ = captured[0]
            R += [f'**Response {code}** (captured: {title})', '', '```json', body, '```', '']
        elif ok and ok.get('content'):
            ct = list(ok['content'])[0]
            if ct == 'application/json':
                R += ['**Response 200** (shape from the schema)', '', '```json',
                      json.dumps(sample(ok['content'][ct]['schema']), indent=2, ensure_ascii=False), '```', '']
            else:
                R += [f'**Response 200:** `{ct}` file download.', '']
        R += ['Errors use the standard envelope; see [error codes](../overview.md#error-codes).', '']
    open(os.path.join(out, 'reference', f'{slug(g)}.md'), 'w', encoding='utf-8').write('\n'.join(R) + '\n')

print(len(ops), 'ops;', sum(1 for x in ops if match_real(x['method'], x['path'])), 'with captured examples')
