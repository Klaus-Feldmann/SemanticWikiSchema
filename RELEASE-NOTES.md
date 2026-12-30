# 1.0.6

The optional WBB 1.0.2 description is a fallback in the SWS title search, after the existing SWS and native descriptions. No entity is required. WBB availability is detected through its ResourceLoader feature flag; existing search behaviour remains when WBB is absent or older. No data migration, configuration, reindex or rebuild is required from 1.0.5.

# 1.0.5

Saved schema tables now use the same Entity and Page headings as the schema listing. Entity names and IDs link to the entity in the configured wiki mode; the optional `meta=label,page` column links directly to the host wiki page and supports server-side filtering, global search and sorting. Existing `meta=label` tables retain their column selection and gain working entity links. Classification table page links remain direct. No database update, migration or rebuild is required from 1.0.4. [Upgrade](docs/operations/upgrade-1.0.5.md). Also registers the previously missing message for selection-value target pages in the schema editor.


# 1.0.4

`CategoryReconciliation` verifies native category membership against the primary database before completing SWS processing. Missing native updates or membership mismatches trigger at most one extra native update; failure is explicit. Processing status exposes the evidence. No new category table. No migration or global rebuild is required when upgrading from 1.0.3 only. Upgrading from the previous public 1.0.0 requires schema cleanup, WBB migration where applicable and one SWS rebuild. See the [upgrade guide](docs/operations/upgrade-1.0.4.md). The direct path and repeat were verified on SQLite and MariaDB. User AI 0.6.0 provides optional upgrade diagnostics.

# 1.0.3

Splits the optional Wikidata source implementation into independently installed WikiBaseBridge. Schema-specific data views, property binding validation and exports remain SWS contracts.

# SemanticWikiSchema 1.0.1

## 1.0.2

Removes SMW integration, its field-note annotation flag and old UnlinkedWikibase registration job/helper. Bundles tested SchemaBaseBridge 1.0.0-alpha.3. See [upgrade guide](docs/operations/upgrade-1.0.2.md). Older entries below are historical, not installation instructions.


- Adds the optional `SWSGeneratedWikitext` hook after appending the generated Parsoid DOM fragment. With Class 0.3.0-alpha.2, assignments are collected in either load order.
- No new dependencies, database changes or data migration. Standalone operation remains supported.
- Both load orders and standalone operation tested on an isolated MediaWiki 1.47.0 installation. Production verification pending.

[Composer upgrade](docs/operations/upgrade-1.0.1.md)

# SemanticWikiSchema 1.0.0

- The node supplement selector offers eligible field types only; invalid assignments are also rejected on save.
- The node supplement is a dedicated schema setting beside the table page, visible when opening the schema editor. Select an exact field key or clear the selection.
- Customize its label with `MediaWiki:Sws-schema-node-name`.
- Retains the existing `nodeField` schema property and independent integrations. No database migration or new dependency.
- Installed in the AufEinWort production wiki (MediaWiki 1.47.0); schema editor and eligible-field filter accepted by the operator. 3,870 automated frontend tests passed.

[Composer upgrade](docs/operations/upgrade-1.0.0.md)

# SemanticWikiSchema 0.10.0

- Optional Class node supplement from a selected field of the main entity; direct page classification fallback via `#sws-set-node` and `#sws-set`.
- Text field supplements honor value linking, target namespace and source-target preferences. Empty values produce no supplement.
- SWS remains independent of Class and User AI. No database schema change relative to 0.10.0-beta.1.
- Rebuild a managed page whose stored fallback selector is missing with `SemanticWikiSchema:RebuildData --page PAGE_ID`.

[Composer upgrade](docs/operations/upgrade-0.10.0.md)

# SemanticWikiSchema 0.9.0

- **Saved table pages.** Set an optional table page on a schema. The schema and its entities link to the page, and User AI can discover and query it.
- **Parsoid.** SWS supplies section metadata for generated schema wikitext, fixing warnings during data rebuilds under Parsoid 0.24.2.
- **SchemaBaseBridge 0.21.4.** Query Wikidata through SchemaBaseBridge and UnlinkedWikibase without installing Wikibase Client or Repository. Lua classification queries have been extended for modules such as Kategoriestufen.

[Composer upgrade](docs/operations/upgrade-0.9.0.md) · [Wikidata setup](docs/operations/install/integrations.md#wikidata-without-a-local-wikibase-installation)

# SemanticWikiSchema 0.8.0

Tested on MediaWiki 1.47.0 with Parsoid. This release adds page classifications and tables, supports schema-level wikitext in Parsoid, and persists the Wikidata registration after an asynchronous title lookup through the AufEinWort registration helper and UnlinkedWikibase. Follow the [Composer upgrade guide](docs/operations/upgrade-0.8.0.md).

# Semantic WikiSchema 0.8.0-beta16

The SWS overview links to Graph Explorer. Change the address through `MediaWiki:Sws-graph-explorer-url`. The mapping section is labeled **RDF-mapping**.

# Semantic WikiSchema 0.8.0-beta15

The **Classification** card appears below **Entities** in the overview and links to the classification special page.

# Semantic WikiSchema 0.8.0-beta14

**Special:Classification** lets administrators set a datatype per classification. The datatype controls display, sorting and link targets. The page count links to the matching pages. Existing classifications are available after the database update.

# Semantic WikiSchema 0.7.0.4

Wikis can use the unprefixed page title as the fallback name of an unnamed main entity. The setting affects SWS name search and the displayed entity name. Saved names take precedence. The default continues to use the prefixed page title.

[Installation](docs/operations/install/README.md) · [Upgrade and configuration](docs/operations/upgrade-0.7.0.4.md) · [Deutsch](RELEASE-NOTES.de.md)
