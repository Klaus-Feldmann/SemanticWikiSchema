<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use AEWI\SWS\Application\FieldPages\FieldPageReference;
use AEWI\SWS\Application\Queries\GetSchemaTable\SchemaTableOptions;
use AEWI\SWS\Domain\Identity\SchemaId;
use InvalidArgumentException;
use AEWI\SWS\EntryPoints\REST\ClassificationTable;
use MediaWiki\Html\Html;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\Parser;

final class SchemaTableParserFunction {

	public static function render( Parser $parser, string $schema = '', string ...$options ): array {
		$schema = preg_replace( '/^Schema:\\s*/i', 'S', trim( $schema ) );
		if ( $schema !== ClassificationTable::NAME && !preg_match( '/^S[1-9][0-9]{0,17}$/D', $schema ) ) {
			return self::error( $parser );
		}
		try {
			$table = SchemaTableOptions::parse( $options );
			if ( $schema === ClassificationTable::NAME && $table->meta === [] ) {
				$options[] = 'meta=label';
				$table->meta = [ 'label' ];
			}
			$config = json_encode( $options, JSON_THROW_ON_ERROR );
			if ( strlen( $config ) > 16000 ) {
				return self::error( $parser );
			}
		} catch ( InvalidArgumentException | \JsonException ) {
			return self::error( $parser );
		}
		$parser->getOutput()->addModules( [ 'ext.sws.schemaTable' ] );
		return [
			Html::element( 'div', [
				'class' => 'ext-sws-schema-table',
				'data-schema' => $schema,
				'data-meta' => implode( ',', $table->meta ),
				'data-options' => $config,
				'data-rest-path' => MediaWikiServices::getInstance()->getMainConfig()->get( MainConfigNames::RestPath ),
				'aria-live' => 'polite',
			], wfMessage( 'sws-table-loading' )->inLanguage( $parser->getTargetLanguage() )->text() ),
			'noparse' => true,
			'isHTML' => true,
		];
	}

	public static function renderField( Parser $parser, string $schema = '', string $key = '', string $option = '' ): array {
		try {
			$ref = new FieldPageReference(
				new SchemaId( trim( $schema ) ), rawurldecode( trim( $key ) ),
				$option === '' ? null : rawurldecode( trim( $option ) )
			);
		} catch ( InvalidArgumentException ) {
			return self::error( $parser );
		}
		$parser->getOutput()->addModules( [ 'ext.sws.schemaTable' ] );
		return [
			Html::element( 'div', [
				'class' => 'ext-sws-field-info',
				'data-schema' => $ref->schema->text,
				'data-field' => $ref->field,
				'data-option' => $ref->option ?? '',
				'data-rest-path' => MediaWikiServices::getInstance()->getMainConfig()->get( MainConfigNames::RestPath ),
			] ),
			'noparse' => true,
			'isHTML' => true,
		];
	}

	private static function error( Parser $parser ): array {
		return [
			Html::element( 'span', [ 'class' => 'error' ],
				wfMessage( 'sws-table-invalid' )->inLanguage( $parser->getTargetLanguage() )->text() ),
			'noparse' => true,
			'isHTML' => true,
		];
	}
}
