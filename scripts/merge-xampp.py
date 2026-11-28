"""Back up three local XAMPP schemas and switch the app to the verified airline schema."""
from datetime import datetime
import json
import os
from pathlib import Path
import re
import subprocess

ROOT = Path(__file__).resolve().parents[1]
PHP = 'E:/xampp/php/php.exe'
MYSQL = 'E:/xampp/mysql/bin/mysql.exe'
DUMP = 'E:/xampp/mysql/bin/mysqldump.exe'


def run(args, **kwargs):
    kwargs.setdefault('cwd', ROOT)
    return subprocess.run(args, check=True, **kwargs)


def main():
    path = ROOT / 'backend/.env'
    original = path.read_text(encoding='utf-8-sig')
    values = dict(re.findall(r'^([A-Z0-9_]+)=(.*)$', original, re.M))
    if values.get('DB_TOPOLOGY') != 'single-server':
        raise RuntimeError('Only the existing three-schema XAMPP installation may be merged.')
    client_env = dict(os.environ, MYSQL_PWD=values.get('DB_PASSWORD', '').strip('"\''))
    client = ['-h', '127.0.0.1', '-P', values.get('DB_PORT', '3306'), '-u', values.get('DB_USERNAME', 'root')]
    existing = run([MYSQL, *client, '-N', '-e', 'SHOW DATABASES'], env=client_env, capture_output=True).stdout.decode().split()
    if 'airline' in existing:
        raise RuntimeError('Destination airline already exists. No data will be overwritten.')
    backup = ROOT / 'backups' / ('single-database-' + datetime.now().strftime('%Y%m%d-%H%M%S'))
    backup.mkdir(parents=True)
    (backup / 'backend.env.before').write_text(original, encoding='utf-8')
    run(['powershell', '-ExecutionPolicy', 'Bypass', '-File', 'scripts/xampp.ps1', 'stop'])
    try:
        for schema in ['airline_ops', 'airline_commerce', 'airline_finance']:
            with (backup / (schema + '.sql')).open('wb') as output:
                run([DUMP, *client, '--single-transaction', '--hex-blob', '--routines', '--triggers', '--events', schema], env=client_env, stdout=output)
        result = run([PHP, 'tools/merge-xampp-databases.php', str(backup)], cwd=ROOT / 'backend', capture_output=True)
        summary = json.loads(result.stdout)
        if not summary.get('all_rows_identical'):
            raise RuntimeError('Copy was not verified')
        updated = original
        updated = re.sub(r'^DB(?:1|3)_(?:HOST|DATABASE)=.*\n?', '', updated, flags=re.M)
        for key, value in {'DB_DATABASE': 'airline', 'DB_TOPOLOGY': 'single-database'}.items():
            updated = re.sub(rf'^{key}=.*$', lambda _: f'{key}={value}', updated, flags=re.M)
        path.write_text(updated, encoding='utf-8')
        run([PHP, 'artisan', 'config:clear'], cwd=ROOT / 'backend')
        verified = run([PHP, 'tools/verify-xampp.php'], cwd=ROOT / 'backend', capture_output=True)
        verification = json.loads(verified.stdout)
        (backup / 'final-verification.json').write_bytes(verified.stdout)
        with (backup / 'airline.sql').open('wb') as output:
            run([DUMP, *client, '--single-transaction', '--hex-blob', 'airline'], env=client_env, stdout=output)
        (backup / 'summary.json').write_text(json.dumps(summary, indent=2), encoding='utf-8')
        print(json.dumps(summary, indent=2))
        print('Backup:', backup)
    except Exception:
        path.write_text(original, encoding='utf-8')
        raise
    finally:
        run(['powershell', '-ExecutionPolicy', 'Bypass', '-File', 'scripts/xampp.ps1', 'start'])


if __name__ == '__main__':
    main()
