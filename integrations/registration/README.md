# Optional Wikidata registration

SchemaBaseBridge registers a Wikidata Q-ID as `unlinkedwikibase_id` on the parsed page. SchemaBaseBridge uses that association for Wikidata-bound fields. It requires UnlinkedWikibase; existing page-to-source registrations can be used without this helper. No Wikidata or local Wikibase edits are made.

[LocalSettings setup](../../docs/operations/install/integrations.md#wikidata-association) · [Deutsch](README.de.md)

## Invocation

```wikitext
{{#sws-wikidata:Q-ID|Wikipedia title|automatic (1/0)|missing-link category}}
```

A supplied Q-ID is validated. With no Q-ID and automatic resolution enabled, the title is resolved through the German Wikipedia sitelink; without an explicit title the current prefixed page title is used. A Wikipedia title alone counts as an explicit invocation for namespace eligibility. Resolution is not a universal identity matcher. A conflicting second Q-ID on the same parse is refused. Keep the UnlinkedWikibase job/cache workflow running and verify the registered association.

The bundled [minimal template](Vorlage-SemanticWikiSchema-Wikidata.wikitext) can be imported as `Template:SemanticWikiSchema/Wikidata`, then invoked on the corresponding page as `{{SemanticWikiSchema/Wikidata|Q=Q2063917}}`. Alternatively call the parser function directly. Do not put one fixed person's Q-ID into a shared person schema for all pages.

## Settings

| Variable | Default | Meaning |
|---|---|---|
| `$wgSWSBaseBridgeWikidataExplicitNamespaces` | `null` | Every non-virtual namespace. An array restricts the selection. |
| `$wgSWSBaseBridgeWikidataAutoNamespaces` | `[ NS_MAIN ]` | Namespaces for automatic resolution of the current title. |

Redirects are skipped. `#aewiwikidata` remains an alias. When SMW is loaded, the existing `$wgAewiWikidataSmwProperty` setting controls the annotation. It defaults to `Wikidata-ID`. An empty string disables it.
