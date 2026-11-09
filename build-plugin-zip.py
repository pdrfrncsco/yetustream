#!/usr/bin/env python3
"""
YetuStream — Script de Empacotamento Oficial do Plugin WordPress.
Garante 100% de conformidade com a especificação PKZIP para servidores Linux (cPanel, Apache, Nginx),
usando separadores de diretório POSIX ('/') e permissões UNIX (0755/0644).
"""

import os
import sys
import zipfile
import shutil

# Garante suporte a UTF-8 no terminal
if hasattr(sys.stdout, 'reconfigure'):
    sys.stdout.reconfigure(encoding='utf-8')

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
SOURCE_DIR = os.path.join(BASE_DIR, "sport-stream-live", "wp-plugin", "yetustream")
TARGET_ZIPS = [
    os.path.join(BASE_DIR, "yetustream.zip"),
    os.path.join(BASE_DIR, "sport-stream-live", "wp-plugin", "yetustream.zip"),
]

# Ficheiros/Pastas a ignorar
EXCLUDE_NAMES = {".git", ".gitignore", ".DS_Store", "Thumbs.db", "__pycache__"}
EXCLUDE_EXTS = {".zip", ".tar", ".gz", ".log"}

def create_plugin_zip():
    temp_zip = os.path.join(BASE_DIR, "temp_yetustream.zip")
    
    print(f"📦 Empacotando YetuStream a partir de: {SOURCE_DIR}")
    
    with zipfile.ZipFile(temp_zip, "w", zipfile.ZIP_DEFLATED) as zf:
        for root, dirs, files in os.walk(SOURCE_DIR):
            # Filtra diretórios
            dirs[:] = [d for d in dirs if d not in EXCLUDE_NAMES and not d.startswith(".")]
            dirs.sort()
            files.sort()
            
            # Caminho relativo a partir do diretório pai (para raiz ser 'yetustream/')
            rel_root = os.path.relpath(root, os.path.dirname(SOURCE_DIR))
            posix_rel_root = rel_root.replace("\\", "/")
            
            # Adiciona entrada de diretório com permissão Unix 0755
            if posix_rel_root != ".":
                dir_info = zipfile.ZipInfo(posix_rel_root + "/")
                dir_info.external_attr = (0o755 << 16) | 0o040000
                dir_info.create_system = 3  # Unix
                zf.writestr(dir_info, "")
                
            for filename in files:
                if filename in EXCLUDE_NAMES or any(filename.endswith(ext) for ext in EXCLUDE_EXTS):
                    continue
                    
                file_path = os.path.join(root, filename)
                rel_file = os.path.relpath(file_path, os.path.dirname(SOURCE_DIR))
                posix_rel_file = rel_file.replace("\\", "/")
                
                with open(file_path, "rb") as f:
                    content = f.read()
                    
                file_info = zipfile.ZipInfo(posix_rel_file)
                file_info.external_attr = (0o644 << 16) | 0o100000
                file_info.create_system = 3  # Unix
                zf.writestr(file_info, content, compress_type=zipfile.ZIP_DEFLATED)
                print(f"  + {posix_rel_file}")

    # Copia para os destinos finais
    for target in TARGET_ZIPS:
        shutil.copy2(temp_zip, target)
        size_kb = os.path.getsize(target) / 1024
        print(f"✅ Gerado com sucesso: {target} ({size_kb:.1f} KB)")
        
    if os.path.exists(temp_zip):
        os.remove(temp_zip)

if __name__ == "__main__":
    create_plugin_zip()
