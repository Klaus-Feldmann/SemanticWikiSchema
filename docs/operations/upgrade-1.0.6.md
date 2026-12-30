# SemanticWikiSchema 1.0.6 — Composer upgrade

MediaWiki 1.47+, PHP 8.3+, Composer 2. [Deutsch](upgrade-1.0.6.de.md).

This update adds the optional WBB search-description fallback only. From 1.0.5, no database update, schema migration, data rebuild or global refreshLinks is required. For versions before 1.0.4, first follow the [1.0.4 migration guide](upgrade-1.0.4.md). For new installations see [first installation](install/README.md).

Back up the existing wiki database, extension and Composer configuration and lock file. Stop persistent PHP/job workers. Extract the complete Composer upgrade bundle outside the web root, keeping the distribution ZIP alongside its helper. From the MediaWiki root:

```sh
python3 /path/to/bundle/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.6.json
```

Inspect the generated configuration before replacing the original.

```sh
cp composer.local.sws-1.0.6.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Use the actual MediaWiki version. All three checks must report 1.0.6. Stop on errors; do not bypass platform requirements. Restart PHP and job workers.

## Verification

- Special:Version reports SWS 1.0.6 and, for the fallback, WBB 1.0.2.
- Reload the search interface; pages with stored WBB data but without Subjects can display descriptions.
- Existing SWS and native descriptions retain precedence; DISPLAYTITLE remains the display name.
- Without WBB 1.0.2, existing search behavior is unchanged.

15 targeted browser tests passed. The isolated Composer upgrade passed. On 30 December 2026, the AufEinWort administrator confirmed the productive search fallback and immediate adoption of an updated SWS entity description, without any links refresh or reindex.
