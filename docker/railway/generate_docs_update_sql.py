"""Builds docker/railway/update-docs.sql: ONE statement that refreshes the endpoint docs
(description, Armenian text, params, response example) of an already-initialised docs DB
from legacy-api/openapi.yaml. Matches rows by method + path. Usage: python3 docker/railway/generate_docs_update_sql.py [/new_path ...]
With paths, also writes docker/railway/add-endpoints.sql: ONE statement that inserts those endpoints
(skipping any that already exist) into the 'Patient Scheduling' group."""
import sys
import json, pathlib, yaml
root = pathlib.Path(__file__).resolve().parents[2]
spec = yaml.safe_load(open(root / "legacy-api/openapi.yaml", encoding="utf-8"))
hy = json.load(open(root / "docker/railway/translations_hy.json", encoding="utf-8"))
HY_AUTH = " Պահանջվում է վերնագիր՝ Authorization: Bearer <static API token>։"
def q(s): return "NULL::text" if s is None else "'" + str(s).replace("'", "''") + "'"
def example(s):
    if "example" in s: return s["example"]
    t = s.get("type")
    if t == "object": return {k: example(v) for k, v in s.get("properties", {}).items()}
    if t == "array": return [example(s.get("items", {}))]
    return {"integer": 0, "number": 0, "boolean": True}.get(t, "")
def qex(op):
    return "&".join(f"{p['name']}={p.get('schema',{}).get('example','')}" for p in op.get("parameters", []) if p["in"] == "query")
rows = []
new = {}
for path, ops in spec["paths"].items():
    for method, op in ops.items():
        params = {}
        for p in op.get("parameters", []):
            sch = p.get("schema", {})
            params[p["name"]] = f"{sch.get('type','string')} ({'required' if p.get('required') else 'optional'})" + (f" - {p['description']}" if p.get("description") else "")
        for c in (op.get("requestBody", {}).get("content", {}) or {}).values():
            sch = c.get("schema", {}); req = set(sch.get("required", []))
            for name, ps in sch.get("properties", {}).items():
                t = f"{ps.get('type','string')} ({'required' if name in req else 'optional'})"
                d = ps.get("description") or ("format: " + str(ps["example"]) if "example" in ps else "")
                params[name] = t + (f" - {d}" if d else "")
        resp = None
        for code, r in op.get("responses", {}).items():
            if code.startswith("2"):
                sch = r.get("content", {}).get("application/json", {}).get("schema")
                if sch: resp = json.dumps(example(sch), indent=2, ensure_ascii=False)
                break
        desc = " ".join((op.get("description") or "").split()) + " Requires header: Authorization: Bearer <static API token>."
        hd = hy[path]["description"] + HY_AUTH
        if method == "get" and qex(op):
            desc += f" Example request: GET /legacy-api{path}?{qex(op)}"
            hd += f" Հարցման օրինակ՝ GET /legacy-api{path}?{qex(op)}"
        new[path] = (method, op, desc, hd, params, resp)
        rows.append(f"({q(method.upper())}, {q('/legacy-api' + path)}, {q(desc)}, {q(hd)}, {q(json.dumps(params, ensure_ascii=False)) if params else 'NULL::text'}, {q(resp)})")
sql = ("UPDATE endpoints e SET description = v.description, description_hy = v.description_hy, params = v.params, response_example = v.response_example, updated_at = NOW() FROM (VALUES\n"
       + ",\n".join(rows) + "\n) AS v(method, path, description, description_hy, params, response_example) WHERE e.method = v.method AND e.path = v.path;\n")
(root / "docker/railway/update-docs.sql").write_text(sql, encoding="utf-8")
print(len(rows), "endpoints")

paths = sys.argv[1:]
if paths:
    vals = []
    for i, path in enumerate(paths, 1):
        method, op, desc, hd, params, resp = new[path]
        vals.append(f"({q(method.upper())}, {q('/legacy-api' + path)}, {q(op['summary'])}, {q(hy[path]['summary'])}, {q(desc)}, {q(hd)}, {q(json.dumps(params, ensure_ascii=False)) if params else 'NULL::text'}, {q(resp)}, {i})")
    add = ("INSERT INTO endpoints (group_id, method, path, summary, summary_hy, description, description_hy, status, version, params, response_example, response_status, sort_order, created_by)\n"
           "SELECT (SELECT id FROM groups WHERE name = 'Patient Scheduling' ORDER BY id LIMIT 1), v.method, v.path, v.summary, v.summary_hy, v.description, v.description_hy, 'published', 'v1', v.params, v.response_example, 200,\n"
           "       (SELECT COALESCE(MAX(sort_order), 0) FROM endpoints) + v.n, (SELECT id FROM users WHERE username = 'admin')\nFROM (VALUES\n"
           + ",\n".join(vals) + "\n) AS v(method, path, summary, summary_hy, description, description_hy, params, response_example, n)\n"
           "WHERE NOT EXISTS (SELECT 1 FROM endpoints e WHERE e.method = v.method AND e.path = v.path);\n")
    (root / "docker/railway/add-endpoints.sql").write_text(add, encoding="utf-8")
    print("add-endpoints.sql:", len(vals), "endpoints")
