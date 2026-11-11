import os
import re

po_path = r'c:\ndeascloud\yetustream\yetustream\sport-stream-live\wp-plugin\yetustream\languages\yetustream-pt_PT.po'
with open(po_path, 'r', encoding='utf-8', errors='ignore') as f:
    lines = f.readlines()

total = 0
empty = 0
translated = 0
wizard_count = 0
non_wizard_count = 0

current_msgid = ""
current_msgstr = ""
current_files = []
in_msgid = False
in_msgstr = False

for line in lines:
    line = line.strip()
    if line.startswith("#:"):
        current_files.append(line)
    elif line.startswith("msgid "):
        if current_msgid and current_msgid != '""':
            total += 1
            is_empty = (current_msgstr == '""' or current_msgstr == '')
            if is_empty:
                empty += 1
            else:
                translated += 1
                is_wizard = any('wizard' in f for f in current_files)
                if is_wizard:
                    wizard_count += 1
                else:
                    non_wizard_count += 1
        current_msgid = line[6:]
        current_msgstr = ""
        current_files = []
        in_msgid = True
        in_msgstr = False
    elif line.startswith("msgstr ") or line.startswith("msgstr[0] "):
        in_msgid = False
        in_msgstr = True
        current_msgstr = line.split(" ", 1)[1]
    elif line.startswith('"') and in_msgstr:
        current_msgstr += line

if current_msgid and current_msgid != '""':
    total += 1
    if current_msgstr == '""' or current_msgstr == '':
        empty += 1
    else:
        translated += 1
        if any('wizard' in f for f in current_files):
            wizard_count += 1
        else:
            non_wizard_count += 1

print(f"Total entries: {total}")
print(f"Empty (untranslated): {empty}")
print(f"Translated: {translated}")
print(f"Translated in wizard: {wizard_count}")
print(f"Translated in other files: {non_wizard_count}")
