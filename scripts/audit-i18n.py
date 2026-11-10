from pathlib import Path

plugin_dir = Path("sport-stream-live/wp-plugin/yetustream")
po_path = plugin_dir / "languages" / "yetustream-pt_PT.po"

content = po_path.read_text(encoding="utf-8")
blocks = content.split("\n\n")

untranslated_by_file = {}
translated_count = 0
untranslated_count = 0

for b in blocks:
    if 'msgid ""' in b and 'msgstr ""' in b and 'Project-Id-Version' in b:
        continue
    files = []
    msgid = ""
    msgstr = ""
    for line in b.splitlines():
        if line.startswith("#: "):
            files.extend(line[3:].split())
        elif line.startswith("msgid "):
            msgid = line[6:].strip('"')
        elif line.startswith("msgstr "):
            msgstr = line[7:].strip('"')
    
    if msgid:
        if msgstr:
            translated_count += 1
        else:
            untranslated_count += 1
            main_file = files[0].split(":")[0] if files else "unknown"
            if main_file not in untranslated_by_file:
                untranslated_by_file[main_file] = []
            untranslated_by_file[main_file].append(msgid)

print(f"Translated: {translated_count}")
print(f"Untranslated: {untranslated_count}")
print("\nUntranslated count by file:")
for f, items in sorted(untranslated_by_file.items(), key=lambda x: len(x[1]), reverse=True):
    print(f"  {f}: {len(items)} strings untranslated")

print("\nSamples of untranslated in class-ssl-settings.php:")
for item in untranslated_by_file.get("includes/class-ssl-settings.php", [])[:15]:
    print(f"  - {item}")

print("\nSamples of untranslated in class-ssl-cpt.php:")
for item in untranslated_by_file.get("includes/class-ssl-cpt.php", [])[:15]:
    print(f"  - {item}")
