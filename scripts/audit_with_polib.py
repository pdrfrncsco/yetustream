import polib

po_path = r'c:\ndeascloud\yetustream\yetustream\sport-stream-live\wp-plugin\yetustream\languages\yetustream-pt_PT.po'
po = polib.pofile(po_path)

total = len(po)
untranslated = [e for e in po if not e.translated()]
translated = [e for e in po if e.translated()]

print(f"Total entries: {total}")
print(f"Translated: {len(translated)}")
print(f"Untranslated: {len(untranslated)}")

by_file = {}
for e in untranslated:
    for occ, line in e.occurrences:
        by_file[occ] = by_file.get(occ, 0) + 1

print("\nUntranslated count by file:")
for f, cnt in sorted(by_file.items(), key=lambda x: -x[1]):
    print(f"  {f}: {cnt}")
