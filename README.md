# Semantic WikiSchema (SWS) 1.0.6

With Class 0.3.0-alpha.2 or newer, schema-generated assignments are recognized in either extension load order. Neither extension requires the other.

SWS is a standalone system for structured data entry, querying and presentation in MediaWiki. Its optional integrations with Class and User AI (UAI) extend its capabilities without introducing mutual dependencies. **SWS is an independent fork of [NeoWiki](https://neowiki.ai), not maintained or supported by Professional Wiki.**

[Installation](publication/INSTALLATION.md) · [Composer upgrade](docs/operations/upgrade-1.0.6.md) · [Release notes](RELEASE-NOTES.md)

## What this version provides

- Stable **S-IDs for schemas** and **E-IDs for entities**, with editable multilingual labels and descriptions. Changing a schema label keeps its identity and references intact.
- Schema-local field keys of any valid spelling, automatic stored-key transfer and multilingual display labels; moving fields or changing labels keeps query keys stable.
- Schema-driven input forms, field notes, category assignment, and namespace-filtered page suggestions through PrefixSearch.
- Text, user-entered Wikitext, centrally executed schema templates, historical dates, images, page links, relations and structured URLs.
- A local entity store for configured Wikidata/Wikibase values. `store` is the default; the previous cached resolution is available as `cache`. Own SWS labels and entered values have precedence over imported labels and values.
- Direct SWS queries from Wikitext and Lua.
- A bundled Graph Explorer with the current schema IDs and labels, linked entity cards, images and source identities. It requires a separately configured SPARQL service.
- Optional node supplements for Class hierarchies and native category hierarchies rendered by Class.
- JSON/RDF exports and [optional User AI (UAI) integration](docs/operations/install/integrations.md#user-ai-uai).

A source binding makes data available only when the associated entity, property and usable source response exist. SWS does not infer missing research facts.

With WBB 1.0.2 or newer, title search uses stored Wikidata descriptions as a fallback without requiring a local entity. Existing SWS and native descriptions retain precedence.

## Optional integrations

Selected production checks on 28 December 2026 used SWS 1.0.5, WikiBaseBridge 1.0.0, User AI 0.6.6, Class 0.3.0, RefreshPageLinks 0.5.0 and ParserProbe 0.1.0-beta. These are historical observations, not mandatory version dependencies. See the [integration examples](docs/operations/install/integrations.md). On 30 December, SWS 1.0.6 and WBB 1.0.2 were verified together in production.

## Installation and upgrade

Use the [first-installation guide](docs/operations/install/README.md) for a new SWS installation or the [upgrade guide](docs/operations/upgrade-1.0.6.md) for an existing one. Built browser assets are included. Stop persistent PHP/job processes before replacing the extension and restart them afterward.

## Documentation and support

[Configurable outward names](docs/operations/naming.md) · [Documentation index](docs/README.md) · [Release notes](RELEASE-NOTES.md) · [Source and third-party notices](publication/THIRD-PARTY.md) · [Contact](mailto:info@aufeinwort.info)

This fork is maintained by AufEinWort, not by Professional Wiki or the original NeoWiki maintainers. Send SWS-specific reports to the contact above.

## Credits and license

**Softwaredesign: Klaus Feldmann / AufEinWort, Programmierung: ChatGPT/Sophos.**

Based on NeoWiki by Professional Wiki, Jeroen De Dauw, Morne Alberts, Alistair3149 and the upstream contributors. Their copyright notices and the **GPL-2.0-or-later** license are retained; see [COPYING](COPYING) and [the original project description](README-UPSTREAM.md).

The bundled Zazuko Graph Explorer retains its **LGPL** license, corresponding sources and dependency notices. This publication does not imply endorsement by the upstream projects or OpenAI.

Optional [WikiBaseBridge](https://github.com/Klaus-Feldmann/WikiBaseBridge).
