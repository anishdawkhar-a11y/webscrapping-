import glob
import os

os.chdir('c:/xampp/htdocs/main_project')
for f in glob.glob('*.php'):
    with open(f, 'r', encoding='utf-8') as file:
        content = file.read()
    
    old_str = 'new mysqli(getenv("DB_HOST") or "localhost", getenv("DB_USER") or "root", getenv("DB_PASS") or "", getenv("DB_NAME") or "price_comparison")'
    new_str = 'new mysqli(getenv("DB_HOST") ?: "localhost", getenv("DB_USER") ?: "root", getenv("DB_PASS") ?: "", getenv("DB_NAME") ?: "price_comparison")'
    
    new_content = content.replace(old_str, new_str)
    
    with open(f, 'w', encoding='utf-8') as file:
        file.write(new_content)

print("Patch fixed!")
