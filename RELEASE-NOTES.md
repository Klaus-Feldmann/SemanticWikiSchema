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
