import polib
import json

po_path = r'c:\ndeascloud\yetustream\yetustream\sport-stream-live\wp-plugin\yetustream\languages\yetustream-pt_PT.po'
po = polib.pofile(po_path)

untranslated = []
for e in po:
    if not e.translated():
        untranslated.append({
            "msgid": e.msgid,
            "msgctxt": e.msgctxt or "",
            "occurrences": [f"{f}:{l}" for f, l in e.occurrences]
        })

with open(r'c:\ndeascloud\yetustream\yetustream\scripts\untranslated.json', 'w', encoding='utf-8') as f:
    json.dump(untranslated, f, indent=2, ensure_ascii=False)

print(f"Exported {len(untranslated)} untranslated entries to untranslated.json")
