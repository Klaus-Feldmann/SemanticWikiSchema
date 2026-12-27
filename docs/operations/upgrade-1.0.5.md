# SemanticWikiSchema 1.0.5 — Composer upgrade

MediaWiki 1.47+, PHP 8.3+, Composer 2. [Deutsch](upgrade-1.0.5.de.md).

This update changes saved schema tables only. From 1.0.4, no database update, schema migration, data rebuild or global refreshLinks is required. For versions before 1.0.4, first follow the [1.0.4 migration guide](upgrade-1.0.4.md). For new installations see [first installation](install/README.md).

Back up the existing wiki database, extension and Composer configuration and lock file. Stop persistent PHP/job workers. Extract the complete Composer upgrade bundle outside the web root, keeping the distribution ZIP alongside its helper. From the MediaWiki root:

```sh
python3 /path/to/bundle/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.5.json
```

Inspect the generated configuration before replacing the original.

```sh
cp composer.local.sws-1.0.5.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Use the actual MediaWiki version. All three checks must report 1.0.5. Stop on errors; do not bypass platform requirements. Restart PHP and job workers.

## Verification

- Special:Version reports 1.0.5.
- Existing `meta=label` tables show linked entity names under Entity.
- To include the wiki page column, add `page` to the saved table's metadata selection, e.g. `{{#sws-table:S11|meta=label,page|sort=name}}`. Entity and Page links have distinct destinations; search, filter and sort by the Page column.
- Check one classification table (`#sws-table:Einordnungen`) for direct page links.

Targeted PHP query and jsdom browser tests, frontend message registration and an isolated Composer replacement of 1.0.4 passed. Package audit was unavailable in the offline test. Live verification on the installed 1.0.5 wiki remains to be performed.
