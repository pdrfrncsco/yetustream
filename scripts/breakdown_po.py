import os

po_path = r'c:\ndeascloud\yetustream\yetustream\sport-stream-live\wp-plugin\yetustream\languages\yetustream-pt_PT.po'
with open(po_path, 'r', encoding='utf-8', errors='ignore') as f:
    lines = f.readlines()

by_file = {}
current_files = []
current_msgid = ""
current_msgstr = ""
in_msgstr = False

for line in lines:
    line = line.strip()
    if line.startswith("#:"):
        current_files.append(line)
    elif line.startswith("msgid "):
        if current_msgid and current_msgid != '""':
            is_empty = (current_msgstr == '""' or current_msgstr == '')
            for cf in current_files:
                fname = cf.replace("#: ", "").split(":")[0]
                if fname not in by_file:
                    by_file[fname] = {"total": 0, "empty": 0, "translated": 0}
                by_file[fname]["total"] += 1
                if is_empty:
                    by_file[fname]["empty"] += 1
                else:
                    by_file[fname]["translated"] += 1
        current_msgid = line[6:]
        current_msgstr = ""
        current_files = []
        in_msgstr = False
    elif line.startswith("msgstr ") or line.startswith("msgstr[0] "):
        in_msgstr = True
        current_msgstr = line.split(" ", 1)[1]
    elif line.startswith('"') and in_msgstr:
        current_msgstr += line

if current_msgid and current_msgid != '""':
    is_empty = (current_msgstr == '""' or current_msgstr == '')
    for cf in current_files:
        fname = cf.replace("#: ", "").split(":")[0]
        if fname not in by_file:
            by_file[fname] = {"total": 0, "empty": 0, "translated": 0}
        by_file[fname]["total"] += 1
        if is_empty:
            by_file[fname]["empty"] += 1
        else:
            by_file[fname]["translated"] += 1

print(f"{'File':<35} | {'Total':<6} | {'Empty':<6} | {'Translated':<6}")
print("-" * 60)
for k, v in sorted(by_file.items()):
    print(f"{k:<35} | {v['total']:<6} | {v['empty']:<6} | {v['translated']:<6}")
