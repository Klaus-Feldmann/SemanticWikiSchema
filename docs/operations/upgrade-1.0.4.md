# SemanticWikiSchema 1.0.4 — installation and upgrades

MediaWiki 1.47+, PHP 8.3+, Composer 2. [Deutsch](upgrade-1.0.4.de.md).

Choose the path matching the **installed** version:

| Starting point | Procedure |
| --- | --- |
| No SWS | [First installation](install/README.md) |
| 1.0.0 (previous public release), 1.0.1 | Full migration below, including schema cleanup and one SWS rebuild |
| 1.0.2 | [Bridge migration](upgrade-1.0.3.md), using the 1.0.4 bundle and WikiBaseBridge 1.0.0-alpha.3 instead of the earlier versions; no extra SWS rebuild |
| 1.0.3 | Composer replacement only; no database update, SWS rebuild or global refreshLinks required |
| Earlier versions | Follow the appropriate [historical upgrade](upgrading.md) first |

SWS now runs independently of the bundled SchemaBaseBridge and SMW integration. WikiBaseBridge (WBB) is optional for fresh SWS installations; install it when using Wikidata/source data. A local Wikibase and Class remain optional and separately managed.

## 1. Before changing an existing installation

Back up the complete database, configuration, current extension directories, composer.local.json and composer.lock. Check restoration. For 1.0.0/1.0.1, **also preserve the old UnlinkedWikibase object cache**, its keys, cache selector and source URL; a SQL backup alone may not include Redis/Memcached objects. Do not clear the cache before migration. Keep the existing source configuration until WBB has imported available records. Expired or missing cache entries cannot be reconstructed by the importer.

Recommended optional assistant: [UserAI](https://www.mediawiki.org/wiki/Extension:User_AI) 0.6.0 with an assigned editor account. Ask it to run `sws-get-upgrade-status` before and after the migration, following all schema pages. It reports versions, tables, old metadata, queue observations and obsolete options; it does not verify backups, cache contents or stopped processes, and cannot execute server commands. If UAI is not already installed, safeguard the old cache before any UAI installation involving a database update. UAI is **not required**.

Put the wiki into maintenance (no concurrent edits). On the old runtime, inspect relevant jobs:

```sh
php maintenance/run.php showJobs --group
```

If registered old job types remain, finish them using the old runtime, e.g. `runJobs --type swsWikidataRegistrationRefresh`, `runJobs --type UnlinkedWikibaseFetch` or `runJobs --type swsbaseWikidataRefresh` as applicable. Such jobs may use the external source. Do not assume an unregistered type or zero queued count proves all work stopped. Resolve failed/abandoned jobs as appropriate; stop automatic runners and web/PHP workers during the switch. Do not delete unknown jobs or tables.

## 2. Schema cleanup for 1.0.0 / 1.0.1 only

Extract the complete 1.0.4 Composer bundle outside the web root (keep the inner distribution ZIP there). Run the supplied maintenance script **with the old SWS still installed** from the MediaWiki root. Replace the path and the example user with an existing authorized administrator:

```sh
MW_INSTALL_PATH="$PWD" php maintenance/run.php /path/to/bundle/RemoveLegacyFieldNoteAnnotations.php --user YourAdmin
```

This dry run identifies only obsolete boolean `propertyDefinitions.*.fieldNotes.annotate` options. Review its output; malformed options or unreadable schemas must be resolved rather than ignored. If changes are needed:

```sh
MW_INSTALL_PATH="$PWD" php maintenance/run.php /path/to/bundle/RemoveLegacyFieldNoteAnnotations.php --user YourAdmin --apply
```

Repeat the dry run; expect zero affected schemas/flags. Field notes, values, identities and the historical revisions are preserved. Finish newly scheduled old-runtime jobs as needed before replacement.

## 3. Composer replacement (all upgrade paths)

Prepare the configuration without modifying the input. Replace /path/to/bundle with the absolute path where the complete bundle was unpacked.

```sh
python3 /path/to/bundle/composer-upgrade.py --input composer.local.json --output composer.local.sws-1.0.4.json
```

Inspect the generated configuration, then:

```sh
cp composer.local.sws-1.0.4.json composer.local.json
COMPOSER_ROOT_VERSION=1.47.0 composer update aufeinwort/semantic-wikischema --with-dependencies --no-dev --no-scripts --prefer-dist
composer show aufeinwort/semantic-wikischema
composer show --locked aufeinwort/semantic-wikischema
php -r 'echo json_decode(file_get_contents("extensions/SemanticWikiSchema/extension.json"), true)["version"], PHP_EOL;'
composer check-platform-reqs --no-dev
```

Use the actual version of MediaWiki as COMPOSER_ROOT_VERSION. All three SWS version checks must say 1.0.4. Stop on errors; do not bypass platform requirements. Review Composer security advisories, including those for MediaWiki core dependencies; update core through the supported MediaWiki security releases, not by overriding arbitrary pinned dependencies for SWS.

For 1.0.3, the update ends after restarting PHP and job runners, followed by verification below.

## 4. Bridge switch (1.0.0–1.0.2)

Download [WikiBaseBridge 1.0.0-alpha.3](https://github.com/Klaus-Feldmann/WikiBaseBridge/releases) and extract to extensions/WikiBaseBridge if using Wikidata. Remove the old bundled SchemaBaseBridge loader and old standalone UnlinkedWikibase loader when no independent functionality depends on it. Do not load competing bridge implementations. Keep the SWS loader exactly once, add `wfLoadExtension( 'WikiBaseBridge' );` when needed. Rename only existing `$wgSWSBaseBridge...` settings to `$wgWikiBaseBridge...` preserving their values (see [setting list](upgrade-1.0.3.md)). Remove the obsolete SWS SMW mapping configuration and registration-helper inclusion. Do not delete independent SMW or Wikibase data; independent integrations must be evaluated separately. Audit uses of old direct UnlinkedWikibase parser/library interfaces before switching; SWS's `#sws-wikidata` and compatible WBB interfaces remain available.

On 1.0.0/1.0.1 preserve the old `$wgUnlinkedWikibaseCache` and source URL for the importer. On 1.0.2, WBB instead renames existing bridge tables in place. If both old and new table names coexist, stop and investigate rather than delete either.

```sh
php maintenance/run.php update
php maintenance/run.php rebuildLocalisationCache --force
```

Check updater output: for 1.0.0/1.0.1 WBB creates storage and imports supported available legacy records; for 1.0.2 it renames the four existing tables. Legacy page property names may remain intentionally. Inspect missing cache records before deciding which sources need targeted refresh.

For 1.0.0/1.0.1 only, perform one SWS rebuild after the migration:

```sh
php maintenance/run.php SemanticWikiSchema:RebuildData
```

No blanket refreshLinks or forced total external data refresh is required. After success, restart PHP processes and the normal job runners. Confirm the wiki works before reopening edits. For rollback after data changes restore the coordinated pre-upgrade database, cache, configuration, lock and code snapshot, not just older extension files.

## 5. Verify operation

- Special:Version reports SWS 1.0.4 and, when installed, WikiBaseBridge 1.0.0-alpha.3; no bundled SchemaBaseBridge.
- Compare representative existing schema/entity revisions, fields, notes, rendered sources and associations.
- With UAI use `sws-get-upgrade-status`, `wbb-get-wikidata-status` and `sws-get-processing-status`.
- Check a freshly processed SWS page: `categoryReconciliation.status=verified`, no missing or extra categories. Old processing records may not contain the new evidence.

CategoryReconciliation uses the final ParserOutput and MediaWiki native LinksUpdate, checks category membership on the primary database and retries the native update at most once if necessary. It reports failure rather than claiming successful processing. It does not write directly to categorylinks, alter sort keys or require a new category table.

Qualification: the exact public 1.0.0 → 1.0.4 migration and repeated maintenance were tested on isolated MediaWiki 1.47 with SQLite and MariaDB 13.1.2, including persistent synthetic Wikidata data, entity values and notes, schema revisions, page associations and categories. On MariaDB the actual Composer package was upgraded using the MediaWiki Composer manifest. Composer first installation was independently tested. PostgreSQL and a full-size production migration were not tested. SWS 1.0.4 and UAI 0.6.0 diagnostics were exercised on AufEinWort.
