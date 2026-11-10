from pathlib import Path

plugin_dir = Path("sport-stream-live/wp-plugin/yetustream")
po_path = plugin_dir / "languages" / "yetustream-pt_PT.po"
content = po_path.read_text(encoding="utf-8")

matches = [line for line in content.splitlines() if line.startswith("msgid ") and ("Inherit Global Plugin Settings Default" in line or "Broadcast Parameters for Operator" in line)]
for m in matches:
    print(repr(m))
