from pathlib import Path

po_file = Path("sport-stream-live/wp-plugin/yetustream/languages/yetustream-pt_PT.po")
po = po_file.read_text(encoding="utf-8")

terms = [
    "Sports Events", 
    "General & VPS", 
    "Live Sports Operator Console", 
    "Live Match Operator", 
    "Add New Match / Event",
    "Stream Configuration & Ingest Keys",
    "Scoreboard Overlay Customizer",
    "Sport Rules & Scoring Mode"
]

for term in terms:
    target = f'msgid "{term}"'
    found = target in po
    print(f"\n--- Searching: {term} (Found: {found}) ---")
    if found:
        start = po.find(target)
        # find the preceding msgctxt if any
        prev_ctxt = po.rfind('msgctxt', max(0, start - 150), start)
        snippet_start = prev_ctxt if prev_ctxt != -1 else start
        print(po[snippet_start:start + len(target) + 80])
