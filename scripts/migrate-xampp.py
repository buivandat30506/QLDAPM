"""Copy the active Docker databases into NEW XAMPP schemas; retain source and backups.

Requires Python 3.10+, running airline containers, and XAMPP MySQL on 3306.
Refuses to overwrite destination schemas. Never runs migrations or seeders.
"""
import argparse
from datetime import datetime
import json
import os
from pathlib import Path
import re
import subprocess

ROOT = Path(__file__).resolve().parents[1]


def run(args, **kwargs):
    kwargs.setdefault('cwd', ROOT)
    return subprocess.run(args, check=True, **kwargs)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--xampp', default='E:/xampp')
    parser.add_argument('--project', default='airline')
    args = parser.parse_args()
    mysql = str(Path(args.xampp) / 'mysql/bin/mysql.exe')
    php = str(Path(args.xampp) / 'php/php.exe')
    env_file = ROOT / 'backend/.env'
    original = env_file.read_text(encoding='utf-8-sig')
    values = dict(re.findall(r'^([A-Z0-9_]+)=(.*)$', original, re.M))
    source = values['DB_DATABASE'].strip('"\'')
    if not re.fullmatch(r'[a-zA-Z0-9_]+', source):
        raise RuntimeError('Invalid source schema')
    local = [mysql, '-h', '127.0.0.1', '-P', '3306', '-u', 'root']
    # Root password, if needed, is read by the client from MYSQL_PWD.
    existing = run(local + ['-N', '-e', 'SHOW DATABASES'], capture_output=True).stdout.decode().split()
    targets = {'ops': 'airline_ops', 'mysql': 'airline_commerce', 'finance': 'airline_finance'}
    if set(targets.values()) & set(existing):
        raise RuntimeError('Destination already exists; refusing to overwrite')
    backup = ROOT / 'backups' / ('xampp-migration-' + datetime.now().strftime('%Y%m%d-%H%M%S'))
    backup.mkdir(parents=True)
    (backup / 'backend.env.before').write_text(original, encoding='utf-8')
    containers = [f'{args.project}-{s}-1' for s in ['app', 'worker', 'mail-worker']]
    run(['docker', 'stop', *containers])
    try:
        # A stopped writer plus a consistent dump prevents cross-node drift.
        metadata = json.loads(run(['docker', 'inspect', containers[0]], capture_output=True).stdout)[0]
        network = next(iter(metadata['NetworkSettings']['Networks']))
        snapshot = run(['docker', 'run', '--rm', '--volumes-from', containers[0],
                        '--network', network, '--workdir', '/app', '--env-file', 'backend/.env',
                        '--entrypoint', 'php', metadata['Config']['Image'],
                        'tools/storage-snapshot.php'], capture_output=True).stdout
        before = json.loads(snapshot)
        (backup / 'source-counts-hashes.json').write_bytes(snapshot)
        for number, (node, target) in enumerate(targets.items(), 1):
            container = f'{args.project}-db{number}-1'
            command = 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -u root --single-transaction --no-tablespaces --set-gtid-purged=OFF --hex-blob --routines --events --triggers '
            # Preserve ALL non-system schemas, including historical/test copies, in an archive.
            list_command = 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root -N -e "SHOW DATABASES"'
            schemas = run(['docker', 'exec', container, 'sh', '-c', list_command], capture_output=True).stdout.decode().split()
            schemas = [s for s in schemas if s not in ['mysql', 'sys', 'information_schema', 'performance_schema']]
            if not all(re.fullmatch(r'[a-zA-Z0-9_]+', s) for s in schemas):
                raise RuntimeError('Invalid archive schema name')
            with (backup / f'db{number}-all-user-databases.sql').open('wb') as stream:
                run(['docker', 'exec', container, 'sh', '-c', command + '--databases ' + ' '.join(schemas)], stdout=stream)
            dump = backup / f'{target}.sql'
            with dump.open('wb') as stream:
                run(['docker', 'exec', container, 'sh', '-c', command + source], stdout=stream)
            # MySQL 8's default collation is unavailable in MariaDB.
            raw = dump.read_bytes().replace(b'utf8mb4_0900_ai_ci', b'utf8mb4_unicode_ci')
            dump.write_bytes(raw)
            run(local + ['-e', f'CREATE DATABASE `{target}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'])
            with dump.open('rb') as stream:
                run(local + [target], stdin=stream)
            print(f'Copied {node} -> {target}', flush=True)
        overrides = {'DB_HOST': '127.0.0.1', 'DB1_HOST': '127.0.0.1', 'DB3_HOST': '127.0.0.1',
                     'DB_PORT': '3306', 'DB_DATABASE': targets['mysql'], 'DB1_DATABASE': targets['ops'],
                     'DB3_DATABASE': targets['finance'], 'DB_USERNAME': 'root', 'DB_PASSWORD': os.environ.get('MYSQL_PWD', ''),
                     'DB_TOPOLOGY': 'single-server', 'MAIL_MAILER': 'log', 'MAIL_HOST': '127.0.0.1'}
        new_env = original
        for key, value in overrides.items():
            if re.search(rf'^{key}=', new_env, re.M):
                new_env = re.sub(rf'^{key}=.*$', lambda _: f'{key}={value}', new_env, flags=re.M)
            else:
                new_env += f'\n{key}={value}\n'
        env_file.write_text(new_env, encoding='utf-8')
        run([php, 'artisan', 'config:clear'], cwd=ROOT / 'backend')
        after_raw = run([php, 'tools/storage-snapshot.php'], cwd=ROOT / 'backend', capture_output=True).stdout
        after = json.loads(after_raw)
        (backup / 'xampp-counts-hashes.json').write_bytes(after_raw)
        if before != after:
            raise RuntimeError('Row/hash comparison failed; inspect snapshots')
        empty = {n: [t for t, v in tables.items() if v['rows'] == 0] for n, tables in after.items()}
        (backup / 'verification.json').write_text(json.dumps({'identical': True, 'targets': targets, 'empty_tables': empty}, indent=2), encoding='utf-8')
        run(['docker', 'stop', *[f'{args.project}-{s}-1' for s in ['db1', 'db2', 'db3', 'mailpit']]])
        print(f'Verified every table and row hash. Backup: {backup}')
        print('Empty tables inherited from source: ' + json.dumps(empty))
    except Exception:
        env_file.write_text(original, encoding='utf-8')
        run(['docker', 'start', *containers])
        raise


if __name__ == '__main__':
    main()
