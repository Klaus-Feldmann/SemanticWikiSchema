import type { Schema } from '@/domain/Schema';

// Keep aligned with AEWI\SWS\Domain\Schema\NodeFieldEligibility.
export function isNodeFieldTypeEligible( type: string ): boolean {
	return ![ 'wikitext', 'image', 'relation', 'wikitextValue' ].includes( type );
}

export function isNodeFieldEligible( schema: Pick<Schema, 'getPropertyDefinitions'>, key: string ): boolean {
	return Array.from( schema.getPropertyDefinitions() ).some(
		property => property.name.toString() === key && isNodeFieldTypeEligible( property.type )
	);
}
