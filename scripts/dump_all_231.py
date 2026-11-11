import json

with open(r'c:\ndeascloud\yetustream\yetustream\scripts\untranslated.json', 'r', encoding='utf-8') as f:
    items = json.load(f)

for i, x in enumerate(items):
    ctxt = f"[{x['msgctxt']}] " if x['msgctxt'] else ""
    print(f"{i+1:3d}. {ctxt}{repr(x['msgid'])}")
