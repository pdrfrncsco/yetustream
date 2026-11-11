import os

po_path = r'c:\ndeascloud\yetustream\yetustream\sport-stream-live\wp-plugin\yetustream\languages\yetustream-pt_PT.po'
with open(po_path, 'r', encoding='utf-8', errors='ignore') as f:
    lines = f.readlines()

untranslated = []
current_id = ""
current_str = ""
current_files = []
current_ctxt = ""

for line in lines:
    line = line.strip()
    if line.startswith("#:"):
        current_files.append(line[3:])
    elif line.startswith("msgctxt "):
        current_ctxt = line[8:].strip('"')
    elif line.startswith("msgid "):
        if current_id and current_id != '""':
            if current_str == '""' or current_str == '':
                untranslated.append({
                    "id": current_id.strip('"'),
                    "ctxt": current_ctxt,
                    "files": current_files
                })
        current_id = line[6:]
        current_str = ""
        current_files = []
        current_ctxt = ""
    elif line.startswith("msgstr "):
        current_str = line[7:]
    elif line.startswith('"') and current_str:
        current_str += line

if current_id and current_id != '""':
    if current_str == '""' or current_str == '':
        untranslated.append({
            "id": current_id.strip('"'),
            "ctxt": current_ctxt,
            "files": current_files
        })

print(f"Total untranslated: {len(untranslated)}")
for item in untranslated[:25]:
    print(f"[{item['ctxt']}] {item['id']} ({', '.join(item['files'])})")
