<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use AEWI\SWS\Application\FieldPages\FieldPageReference;
use AEWI\SWS\Domain\Identity\SchemaId;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\Domain\Schema\Schema;
use AEWI\SWS\Domain\Schema\SchemaName;
use AEWI\SWS\SWSExtension;
use MediaWiki\Page\PageIdentity;
use MediaWiki\Permissions\Authority;

final class FieldPageMetadata {

	public static function resolve( PageIdentity $page, Authority $authority ): ?array {
		if ( $page->getNamespace() !== SWSExtension::NS_FIELD ||
			preg_match( '/^(S[1-9][0-9]{0,17})-/D', $page->getDBkey(), $match ) !== 1 ||
			!$authority->authorizeRead( 'read', $page )
		) {
			return null;
		}
		$id = new SchemaId( $match[1] );
		$schema = SWSExtension::getInstance()->getSchemaLookupFor( $authority )
			->getSchema( new SchemaName( $id->text ) );
		return $schema === null ? null : self::match( $page->getDBkey(), $id, $schema );
	}

	public static function match( string $dbKey, SchemaId $id, Schema $schema ): ?array {
		foreach ( $schema->getAllProperties()->asMap() as $key => $field ) {
			if ( (string)$key === '' || strlen( (string)$key ) > 255 ) {
				continue;
			}
			$ref = new FieldPageReference( $id, (string)$key );
			$fieldPage = $ref->localPageKey();
			if ( $dbKey === $fieldPage ) {
				return [ $ref, $field, null ];
			}
			if ( $field instanceof SelectProperty && str_starts_with( $dbKey, $fieldPage . '/' ) ) {
				foreach ( $field->getOptionIds() as $optionId ) {
					if ( strlen( $optionId ) > 255 ) {
						continue;
					}
					$optionRef = new FieldPageReference( $id, (string)$key, $optionId );
					if ( $dbKey === $optionRef->localPageKey() ) {
						return [ $optionRef, $field, $field->getOption( $optionId )?->getLabel() ];
					}
				}
			}
		}
		return null;
	}
}
