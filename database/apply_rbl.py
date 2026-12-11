"""Apply the supplied business settings to the local SQLite installation."""
import re
import sqlite3
from pathlib import Path

root = Path(__file__).resolve().parent
values = re.findall(r"'([^']+)' => '([^']*)'", (root / 'seeders/RblBusinessSeeder.php').read_text())
with sqlite3.connect(root / 'database.sqlite') as connection:
    for key, value in values:
        exists = connection.execute('SELECT 1 FROM settings WHERE key = ?', (key,)).fetchone()
        if exists:
            connection.execute('UPDATE settings SET value = ?, updated_at = CURRENT_TIMESTAMP WHERE key = ?', (value, key))
        else:
            connection.execute('INSERT INTO settings (key, value, created_at, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)', (key, value))
print(f'Applied {len(values)} RBL business settings.')
