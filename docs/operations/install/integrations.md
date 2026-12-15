# Optional sources, SMW and User AI

For the operator adding external data or semantic querying after local data entry works.

## Wikidata without a local Wikibase installation

Load SchemaBaseBridge and UnlinkedWikibase to query Wikidata. Wikibase Repository, Wikibase Client, WikibaseLexeme and EntitySchema are optional for this workflow. A source-bound field needs a Q-ID association and a compatible P-ID. SWS values and labels have precedence.

Load Scribunto to use `mw.swsbase.wikidata` from Lua. When Wikibase Client is absent, SchemaBaseBridge provides the `mw.wikibase` methods used by Wikipedia’s `Module:Wikidata`. [Lua reference](../../authoring/lua-api.md)

## Wikidata association

SchemaBaseBridge registers associations in the `unlinkedwikibase_id` page property. On the page or in a transcluded template, use for example:

```wikitext
{{#sws-wikidata:Q2063917}}
```

An empty Q-ID looks up the supplied or current title through German Wikipedia sitelinks. Automatic lookup defaults to the main namespace. Run the job queue for background lookups.

When upgrading from `AewiWikidataRegistrierung.php`, remove its separate `require_once` from LocalSettings.php. `#aewiwikidata` remains an alias. To customize eligible namespaces, set `$wgSWSBaseBridgeWikidataAutoNamespaces` and `$wgSWSBaseBridgeWikidataExplicitNamespaces`. Existing namespace lists using the old names still apply.

## Semantic MediaWiki

Install and configure SMW separately. SWS can generate annotations from configured fields and field notes; the default property name follows the field label in the wiki content language, falling back to the technical key, without an automatic schema-ID prefix. Field notes follow the same naming. Changing the relevant label changes the generated SMW name after reprocessing; an explicit mapping retains priority. Existing SMW properties still need compatible datatypes. Enable semantic links for any additional namespaces that should receive annotations. Do not change a working SMW database backend simply to install SWS.

SMW is optional. Local SWS storage, the Data tab and direct SWS queries do not require it. `integrations/smw/` supplies the optional wiki-side query material.

## Scribunto

Scribunto enables the `mw.sws` and `mw.swsbase` Lua interfaces.

## User AI (UAI)

[User AI (UAI)](https://www.mediawiki.org/wiki/Extension:User_AI) is the separately installed integration for AI-assisted access to MediaWiki and SWS. Connect through UAI and follow its approval flow in MediaWiki for changes. For category-based searches, use MediaWiki's category memberships alongside SWS entity fields. This also covers categories added by transcluded templates.

The former standalone MediaWiki MCP adapter belongs to earlier SWS releases. UAI supplies its own MCP connector. SWS can also be used independently in the MediaWiki interface.
