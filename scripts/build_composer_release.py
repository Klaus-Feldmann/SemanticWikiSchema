#!/usr/bin/env python3
"""Build a Composer distribution and upgrade bundle from a committed SWS revision."""
import argparse
import hashlib
import io
import json
from pathlib import Path
import stat
import subprocess
from zipfile import ZIP_DEFLATED, ZipFile


ROOT = Path(__file__).resolve().parents[1]
MANIFEST = 'publication/DISTRIBUTION-SHA256SUMS'


def git(*args):
    return subprocess.check_output(['git', *args], cwd=ROOT)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--output', type=Path, required=True)
    parser.add_argument('--ref', default='HEAD')
    args = parser.parse_args()
    ref = git('rev-parse', '--verify', args.ref + '^{commit}').decode().strip()
    metadata = json.loads(git('show', f'{ref}:SEMANTICWIKISCHEMA-VERSION.json'))
    extension = json.loads(git('show', f'{ref}:extension.json'))
    version = extension['version']
    if metadata.get('publicationAllowed') is not True:
        raise ValueError('This revision is not approved for release packaging.')

    source = git('archive', '--format=zip', '--prefix=SemanticWikiSchema/', ref)
    with ZipFile(io.BytesIO(source)) as archive:
        if archive.testzip() is not None or any(stat.S_ISLNK(f.external_attr >> 16) for f in archive.infolist()):
            raise ValueError('Invalid source archive.')
        files = {f.filename[len('SemanticWikiSchema/'):]: archive.read(f)
                 for f in archive.infolist() if not f.is_dir()}
    manifest = ''.join(f'{hashlib.sha256(data).hexdigest()}  {name}\n'
                       for name, data in sorted(files.items()) if name != MANIFEST).encode()
    if files[MANIFEST] != manifest:
        raise ValueError('The committed distribution manifest is out of sync.')

    args.output.mkdir(parents=True, exist_ok=True)
    package = f'SemanticWikiSchema-{version}'
    dist = f'{package}-dist.zip'
    upgrade = f'{package}-Composer-Upgrade.zip'
    (args.output / dist).write_bytes(source)
    payload = {
        dist: source,
        'INSTALLATION.md': files[f'docs/operations/upgrade-{version}.md'],
        'composer-upgrade.py': files['installer/composer-upgrade.py'],
        'COPYING': files['COPYING'],
    }
    for filename, source_path in {
        'RemoveLegacyFieldNoteAnnotations.php': 'maintenance/RemoveLegacyFieldNoteAnnotations.php',
        'INSTALLATION.de.md': f'docs/operations/upgrade-{version}.de.md',
    }.items():
        if source_path in files:
            payload[filename] = files[source_path]
    with ZipFile(args.output / upgrade, 'w', compression=ZIP_DEFLATED) as archive:
        for name, data in payload.items():
            archive.writestr(f'{package}-Composer-Upgrade/{name}', data)
    with ZipFile(args.output / upgrade) as archive:
        if archive.testzip() is not None:
            raise ValueError('The upgrade archive failed verification.')
    with (args.output / 'SHA256SUMS').open('w', encoding='utf-8') as checksums:
        for name in (dist, upgrade):
            checksums.write(f'{hashlib.sha256((args.output / name).read_bytes()).hexdigest()}  {name}\n')
    print(f'{package}: {ref}')


if __name__ == '__main__':
    main()
