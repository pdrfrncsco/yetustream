import json

with open(r'c:\ndeascloud\yetustream\yetustream\scripts\untranslated.json', 'r', encoding='utf-8') as f:
    items = json.load(f)

print(f"Total: {len(items)}")
# Print by occurrences file
cpt = [x for x in items if any('class-ssl-cpt.php' in o for o in x['occurrences'])]
settings = [x for x in items if any('class-ssl-settings.php' in o for o in x['occurrences'])]
operator = [x for x in items if any('class-ssl-operator.php' in o for o in x['occurrences'])]
others = [x for x in items if x not in cpt and x not in settings and x not in operator]

print(f"CPT: {len(cpt)}")
print(f"Settings: {len(settings)}")
print(f"Operator: {len(operator)}")
print(f"Others: {len(others)}")
