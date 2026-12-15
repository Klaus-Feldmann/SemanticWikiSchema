#!/usr/bin/env python3
"""Stage a Composer configuration for the SemanticWikiSchema 0.9.0 distribution."""
import argparse
import hashlib
import json
from pathlib import Path
from zipfile import ZipFile

NAME = 'aufeinwort/semantic-wikischema'
VERSION = '0.9.0'
DIST = Path(__file__).with_name(f'SemanticWikiSchema-{VERSION}-dist.zip')


def sws_repository(entry):
    package = entry.get('package') if isinstance(entry, dict) and entry.get('type') == 'package' else None
    return isinstance(package, dict) and package.get('name') == NAME


def prepare(local, archive, first_install=False):
    requirements = local.setdefault('require', {})
    if not isinstance(requirements, dict):
        raise ValueError('Expected require to be an object in composer.local.json.')
    if first_install and NAME in requirements:
        raise ValueError(f'{NAME} is already configured. Run the helper without --first-install.')
    if not first_install and NAME not in requirements:
        raise ValueError(f'Expected an existing {NAME} requirement in composer.local.json.')
    with ZipFile(archive) as distribution:
        if distribution.testzip() is not None:
            raise ValueError('The SWS distribution ZIP failed verification.')
        package = json.loads(distribution.read('SemanticWikiSchema/composer.json'))
        extension = json.loads(distribution.read('SemanticWikiSchema/extension.json'))
    if (package['name'], package['version'], extension['version']) != (NAME, VERSION, VERSION):
        raise ValueError('Unexpected SWS distribution version.')
    for key in ('scripts', 'scripts-descriptions', 'config'):
        package.pop(key, None)
    with archive.open('rb') as handle:
        digest = hashlib.sha1()
        for block in iter(lambda: handle.read(1024 * 1024), b''):
            digest.update(block)
    package['dist'] = {'type': 'zip', 'url': str(archive), 'shasum': digest.hexdigest(),
                       'reference': digest.hexdigest()}
    new_repository = {'type': 'package', 'only': [NAME], 'package': package}
    repositories = local.get('repositories', [])
    if isinstance(repositories, list):
        local['repositories'] = [entry for entry in repositories if not sws_repository(entry)] + [new_repository]
    elif isinstance(repositories, dict):
        key = 'sws-release-' + VERSION.replace('.', '-')
        if key in repositories and not sws_repository(repositories[key]):
            raise ValueError(f'Repository name already in use: {key}')
        local['repositories'] = {name: entry for name, entry in repositories.items()
                                 if not sws_repository(entry)} | {key: new_repository}
    else:
        raise ValueError('Expected repositories as an array or object.')
    local['require'][NAME] = VERSION
    return local


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--input', required=True, type=Path)
    parser.add_argument('--output', required=True, type=Path)
    parser.add_argument('--archive', type=Path, default=DIST)
    parser.add_argument('--first-install', action='store_true', help='Add SWS to an existing MediaWiki.')
    args = parser.parse_args()
    result = prepare(json.loads(args.input.read_text(encoding='utf-8')),
                     args.archive.resolve(strict=True), args.first_install)
    with args.output.open('x', encoding='utf-8') as output:
        json.dump(result, output, ensure_ascii=False, indent=4)
        output.write('\n')


if __name__ == '__main__':
    main()
