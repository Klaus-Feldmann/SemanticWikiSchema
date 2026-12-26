# SWSGeneratedWikitext

Optional MediaWiki hook fired by the SWS Parsoid DOM processor immediately after it appends the schema-generated content to the page body. No consumer is required.

Arguments (in order):

- `Wikimedia\Parsoid\Ext\ParsoidExtensionAPI $extApi`: the active Parsoid extension API and metadata.
- `Wikimedia\Parsoid\DOM\Element $root`: the page body.
- `Wikimedia\Parsoid\DOM\Element $generated`: the newly appended SWS wrapper.

A consumer whose normal DOM pass has already run may process the appended subtree and merge its metadata. A consumer that will run later can ignore the hook. Do not retain DOM references beyond the parse or serialize generated content into the main slot.
