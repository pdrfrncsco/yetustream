from pathlib import Path

plugin_dir = Path("sport-stream-live/wp-plugin/yetustream")
po_path = plugin_dir / "languages" / "yetustream-pt_PT.po"

content = po_path.read_text(encoding="utf-8")
blocks = content.split("\n\n")

untranslated_by_file = {}

for b in blocks:
    if 'msgid ""' in b and 'msgstr ""' in b and 'Project-Id-Version' in b:
        continue
    files = []
    msgid = ""
    msgstr = ""
    msgctxt = ""
    for line in b.splitlines():
        if line.startswith("#: "):
            files.extend(line[3:].split())
        elif line.startswith("msgctxt "):
            msgctxt = line[8:].strip('"')
        elif line.startswith("msgid "):
            msgid = line[6:].strip('"')
        elif line.startswith("msgstr "):
            msgstr = line[7:].strip('"')
    
    if msgid and not msgstr:
        file_key = files[0].split(":")[0] if files else "other"
        if file_key not in untranslated_by_file:
            untranslated_by_file[file_key] = []
        untranslated_by_file[file_key].append((msgctxt, msgid))

for f, items in sorted(untranslated_by_file.items(), key=lambda x: len(x[1]), reverse=True):
    print(f"\n=======================================================")
    print(f"FILE: {f} ({len(items)} untranslated)")
    print(f"=======================================================")
    for ctxt, mid in items:
        ctxt_str = f" [context: {ctxt}]" if ctxt else ""
        print(f" - {mid!r}{ctxt_str}")
