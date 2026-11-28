#!/usr/bin/env python3
"""Start local services with PHP dependencies on a Docker Linux volume.

Run again after installing/updating dependencies in backend/vendor.
Source code, .env, sessions and databases stay in their existing locations.
"""
import argparse
import hashlib
import os
from pathlib import Path
import subprocess
import sys
import tarfile
import tempfile

ROOT = Path(__file__).resolve().parents[1]


def run(args):
    subprocess.run(args, cwd=ROOT, check=True)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--project', default='airline')
    parser.add_argument('--refresh', action='store_true', help='Force a fresh vendor copy')
    args = parser.parse_args()
    if not (ROOT / 'backend/vendor/autoload.php').is_file():
        raise RuntimeError('Install backend Composer dependencies first (scripts/demo.py).')
    digest = hashlib.sha256()
    for name in ['composer.lock', 'vendor/composer/installed.php',
                 'vendor/composer/autoload_static.php']:
        digest.update((ROOT / 'backend' / name).read_bytes())
    fingerprint = digest.hexdigest()
    compose = ['docker', 'compose', '--env-file', 'backend/.env',
               '--project-name', args.project, '-f', 'compose.yaml',
               '-f', 'compose.local-fast.yaml']
    if not args.refresh:
        cached = subprocess.run(compose + [
            'run', '--rm', '--no-deps', 'app', 'sh', '-ec',
            'test -f /app/vendor/autoload.php && test -f /app/vendor/.local-fast-fingerprint && '
            'test "$(cat /app/vendor/.local-fast-fingerprint)" = "$1"',
            'local-fast', fingerprint], cwd=ROOT, stdout=subprocess.DEVNULL)
        if cached.returncode == 0:
            run(compose + ['up', '-d', 'app', 'worker', 'mail-worker'])
            print('Linux vendor cache is current. Local fast runtime started.')
            return
    # The Compose volume name/mount are resolved by Compose, including --project.
    # Copy into a staging directory, then replace only this dedicated vendor cache.
    prepare = '''set -eu
if [ "$4" != refresh ] && [ -f /app/vendor/autoload.php ] && [ -f /app/vendor/.local-fast-fingerprint ] && [ "$(cat /app/vendor/.local-fast-fingerprint)" = "$3" ]; then
    echo 'Linux vendor cache is current.'
    exit 0
fi
echo 'Copying Composer dependencies to the Linux volume (first run can take several minutes).'
rm -rf /app/vendor/.local-fast-next
mkdir -p /app/vendor/.local-fast-next
tar -xf /tmp/local-vendor.tar -C /app/vendor/.local-fast-next
find /app/vendor -mindepth 1 -maxdepth 1 ! -name .local-fast-next -exec rm -rf -- {} +
find /app/vendor/.local-fast-next -mindepth 1 -maxdepth 1 -exec mv -- {} /app/vendor/ ";"
rmdir /app/vendor/.local-fast-next
chown -R "$1:$2" /app/vendor
printf '%s' "$3" > /app/vendor/.local-fast-fingerprint
chown "$1:$2" /app/vendor/.local-fast-fingerprint
'''
    # Override only the one-off container's user; application processes keep their UID.
    values = dict(line.split('=', 1) for line in
                  (ROOT / 'backend/.env').read_text(encoding='utf-8-sig').splitlines()
                  if '=' in line and not line.startswith('#'))
    uid = values.get('LOCAL_UID', '1000').strip('"\'')
    gid = values.get('LOCAL_GID', '1000').strip('"\'')
    # Archive using the host filesystem, avoiding thousands of cross-VM reads.
    # Keep the archive in the workspace so both Docker Desktop and WSL can mount it.
    archive_dir = ROOT / 'backend/storage/app/private'
    archive_dir.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(prefix='local-vendor-', dir=archive_dir) as tmp:
        archive = Path(tmp) / 'vendor.tar'
        print('Preparing vendor archive...', flush=True)
        vendor = ROOT / 'backend/vendor'
        excluded = {'.git', '.svn', '.local-fast-next', 'tests', 'Tests', 'test', '.github'}
        # Windows cannot open WSL reparse points (dependency tooling/test symlinks).
        # Identify them with scandir's cached attributes before tarfile opens them.
        windows_links = set()
        if os.name == 'nt':
            pending = [vendor]
            while pending:
                with os.scandir(pending.pop()) as entries:
                    for entry in entries:
                        if entry.name in excluded:
                            continue
                        if entry.stat(follow_symlinks=False).st_file_attributes & 0x400:
                            windows_links.add(Path(entry.path).relative_to(vendor).as_posix())
                        elif entry.is_dir(follow_symlinks=False):
                            pending.append(Path(entry.path))
        with tarfile.open(archive, 'w', dereference=False) as bundle:
            def runtime_files(info):
                # Source checkouts include test-only WSL symlinks that Windows cannot read.
                relative = Path(info.name)
                return None if any(p in excluded for p in relative.parts) or relative.as_posix() in windows_links else info
            for entry in sorted(vendor.iterdir()):
                print('Archiving ' + entry.name, flush=True)
                bundle.add(entry, arcname=entry.name, filter=runtime_files)
        # Stop PHP only once the archive is ready. No database is stopped.
        run(compose + ['stop', 'app', 'worker', 'mail-worker'])
        try:
            run(compose + ['run', '--rm', '--no-deps', '--user', '0:0',
                           '--volume', str(archive) + ':/tmp/local-vendor.tar:ro',
                           'app', 'sh', '-ec', prepare, 'local-fast', uid, gid,
                           fingerprint, 'refresh' if args.refresh else 'cached'])
        except subprocess.CalledProcessError:
            # Restore the bind-mounted runtime if preparing the cache fails.
            run(['docker', 'compose', '--env-file', 'backend/.env', '--project-name',
                 args.project, '-f', 'compose.yaml', 'up', '-d',
                 'app', 'worker', 'mail-worker'])
            raise
    run(compose + ['up', '-d', 'app', 'worker', 'mail-worker'])
    print('Local fast runtime started. PHP/Blade edits remain live in backend/.')


if __name__ == '__main__':
    try:
        main()
    except (OSError, RuntimeError, subprocess.CalledProcessError) as error:
        print(f'Local startup failed: {error}', file=sys.stderr)
        sys.exit(1)
