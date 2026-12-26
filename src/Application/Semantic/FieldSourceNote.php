<?php

declare( strict_types = 1 );
namespace AEWI\SWS\Application\Semantic;

/** Notes are a separate projection. Never turn a source state into a field value. */
final class FieldSourceNote {
    public static function sourceText( array $field ): ?string {
        if (($field['external']['storageMode'] ?? '') === 'store' && !($field['external']['recorded'] ?? false)) { return null; }
        $status = $field['sourceStatus'] ?? $field['status'] ?? '';
        if ( !in_array( $status, [ 'unavailable', 'missing', 'unsupported', 'manual' ], true ) || !isset( $field['externalProperty'] ) ) { return null; }
        $binding = $field['externalProperty'];
        return wfMessage( 'sws-notes-source-' . $status, $binding['source'] === 'wikidata' ? 'Wikidata' : 'Wikibase', $binding['id'] )->inContentLanguage()->text();
    }

}
