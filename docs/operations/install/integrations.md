# Optional sources and User AI

## Wikidata and Wikibase

Install WikiBaseBridge 1.0.0-alpha.3 separately; no UnlinkedWikibase, WikibaseClient or local Wikibase is required for public Wikidata. A local Wikibase remains optional. Scribunto enables `mw.wbb` and the compatible `mw.wikibase` library when WikibaseClient is absent. `#property` and `#statements` are supported by the Bridge in that configuration.

The Bridge resolves a page automatically by its title against the configured source wiki (default `dewiki`, main namespace by default) and persists confirmed entities and associations. Use `{{#sws-wikidata:Q2063917}}` for an explicit ID; `{{#sws-wikidata:|Source title}}` for a different source title; `{{#sws-wikidata:||0}}` to disable automatic assignment. See [Lua reference](../../authoring/lua-api.md). Confirmed data survives connection failures. Updates occur on demand and on save according to Bridge configuration; do not install the retired registration helper.

SWS 1.0.2 no longer writes SMW annotations. Its own `[[name::value]]` classification syntax remains available. Do not combine competing parsers for this syntax.

## User AI (UAI)

[User AI (UAI)](https://www.mediawiki.org/wiki/Extension:User_AI) is the separately installed integration for AI-assisted access to MediaWiki and SWS. Connect through UAI and follow its approval flow in MediaWiki for changes. For category-based searches, use MediaWiki's category memberships alongside SWS entity fields. This also covers categories added by transcluded templates.

The former standalone MediaWiki MCP adapter belongs to earlier SWS releases. UAI supplies its own MCP connector. SWS can also be used independently in the MediaWiki interface.

For existing installations UAI 0.6.0 includes the read-only editor tool `sws-get-upgrade-status`. See the [version-specific upgrade instructions](../upgrade-1.0.4.md) before making any changes to persistent data.
