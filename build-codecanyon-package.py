#!/usr/bin/env python3
# ==============================================================================
# YetuStream — CodeCanyon / Envato Market Package Builder
# Assembles the full master package for submission:
#   - yetustream.zip (WordPress Plugin)
#   - VPS-Media-Engine/ (Docker, MediaMTX, Nginx, install.sh)
#   - Documentation/ (HTML interactive docs)
#   - Licensing/ & README_FIRST.txt
# ==============================================================================

import os
import shutil
import zipfile
import subprocess
import sys

if sys.stdout.encoding != 'utf-8':
    try:
        sys.stdout.reconfigure(encoding='utf-8', errors='replace')
    except Exception:
        pass

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DIST_DIR = os.path.join(BASE_DIR, "dist")
PACKAGE_DIR = os.path.join(DIST_DIR, "yetustream-codecanyon-package")
FINAL_ZIP = os.path.join(DIST_DIR, "yetustream-codecanyon-v1.8.0.zip")
ROOT_PACKAGE_ZIP = os.path.join(BASE_DIR, "yetustream-package.zip")

def main():
    print("=" * 70)
    print("📦 YETUSTREAM PRO — COMPILAÇÃO DO PACOTE FINAL CODECANYON / ENVATO")
    print("=" * 70)

    # 1. Recompilar o plugin WordPress se necessário
    print("\n▶ [1/4] A compilar e verificar yetustream.zip...")
    subprocess.run([sys.executable, os.path.join(BASE_DIR, "build-plugin-zip.py")], check=True)

    plugin_zip = os.path.join(BASE_DIR, "yetustream.zip")
    if not os.path.exists(plugin_zip):
        print("❌ ERRO: yetustream.zip não encontrado!")
        sys.exit(1)

    # 2. Limpar e criar diretório de staging
    print("\n▶ [2/4] A preparar diretório de montagem (staging)...")
    if os.path.exists(PACKAGE_DIR):
        shutil.rmtree(PACKAGE_DIR)
    os.makedirs(PACKAGE_DIR, exist_ok=True)

    # 3. Copiar componentes para o staging
    print("  + Copiando yetustream.zip (Plugin WordPress)...")
    shutil.copy2(plugin_zip, os.path.join(PACKAGE_DIR, "yetustream.zip"))

    print("  + Copiando Documentation/ (Documentação HTML completa)...")
    doc_src = os.path.join(BASE_DIR, "Documentation")
    doc_dst = os.path.join(PACKAGE_DIR, "Documentation")
    shutil.copytree(doc_src, doc_dst)

    print("  + Copiando VPS-Media-Engine/ (Scripts e Docker da VPS)...")
    vps_src = os.path.join(BASE_DIR, "sport-stream-live", "media-engine-vps")
    vps_dst = os.path.join(PACKAGE_DIR, "VPS-Media-Engine")
    shutil.copytree(vps_src, vps_dst, ignore=shutil.ignore_patterns("recordings", ".env"))

    print("  + Copiando Licensing/ & README_FIRST.txt...")
    lic_src = os.path.join(BASE_DIR, "Licensing")
    lic_dst = os.path.join(PACKAGE_DIR, "Licensing")
    shutil.copytree(lic_src, lic_dst)

    readme_src = os.path.join(BASE_DIR, "README_FIRST.txt")
    shutil.copy2(readme_src, os.path.join(PACKAGE_DIR, "README_FIRST.txt"))

    # 4. Criar o ficheiro ZIP final
    print("\n▶ [3/4] A compactar o pacote mestre...")
    with zipfile.ZipFile(FINAL_ZIP, "w", zipfile.ZIP_DEFLATED) as zipf:
        for root, dirs, files in os.walk(PACKAGE_DIR):
            for file in files:
                abs_file = os.path.join(root, file)
                rel_path = os.path.relpath(abs_file, PACKAGE_DIR)
                zipf.write(abs_file, rel_path)
                print(f"    -> {rel_path}")

    # Também copia para raiz como yetustream-package.zip
    shutil.copy2(FINAL_ZIP, ROOT_PACKAGE_ZIP)

    zip_size_kb = os.path.getsize(FINAL_ZIP) / 1024
    print("\n▶ [4/4] Validação do Pacote:")
    print(f"  ✅ Pacote CodeCanyon gerado em: {FINAL_ZIP} ({zip_size_kb:.1f} KB)")
    print(f"  ✅ Pacote raiz gerado em: {ROOT_PACKAGE_ZIP} ({zip_size_kb:.1f} KB)")
    print("=" * 70)
    print("🎉 PACOTE PRONTO PARA SUBMISSÃO OFICIAL NO CODECANYON!")
    print("=" * 70)

if __name__ == "__main__":
    main()
