<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints\REST;

use AEWI\SWS\Application\FieldPages\FieldPageReference;
use AEWI\SWS\Application\Queries\GetSchemaTable\GetSchemaTable;
use AEWI\SWS\Application\Queries\GetSchemaTable\SchemaTableOptions;
use AEWI\SWS\Application\Queries\GetSchemaTable\TableOrderLimitExceeded;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryQuery;
use AEWI\SWS\Domain\Identity\SchemaId;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\Domain\Schema\Schema;
use AEWI\SWS\Domain\Schema\SchemaName;
use AEWI\SWS\EntryPoints\FieldPageLinks;
use AEWI\SWS\SWSExtension;
use InvalidArgumentException;
use MediaWiki\MediaWikiServices;
use MediaWiki\Rest\Response;
use MediaWiki\Rest\SimpleHandler;
use MediaWiki\Title\Title;
use Wikimedia\ParamValidator\ParamValidator;
use Wikimedia\ParamValidator\TypeDef\IntegerDef;

class GetSchemaTableApi extends SimpleHandler {

	use ReadOnlyEndpoint;

	public function run(): Response {
		$params = $this->getValidatedParams();
		return $this->executeTable( $params );
	}

	protected function executeTable( array $params, string $source = '', array $context = [] ): Response {
		$contentLanguage = MediaWikiServices::getInstance()->getContentLanguage()->getCode();
		$lang = preg_match( '/^[a-z0-9-]{1,35}$/Di', $params['lang'] ) ? $params['lang'] : $contentLanguage;
		try {
			if ( strlen( $params['options'] ) > 16000 ) {
				throw new InvalidArgumentException( 'Invalid table options' );
			}
			$raw = json_decode( $params['options'], true, 5, JSON_THROW_ON_ERROR );
			if ( !is_array( $raw ) ) {
				throw new InvalidArgumentException( 'Invalid table options' );
			}
			$options = SchemaTableOptions::parse( $raw );
			$options->setOrder( $params['orderkind'], $params['order'], $params['direction'] );
			if ( $params['filtercolumn'] !== '' ) {
				$options->showFilteredColumn = $params['filtercolumn'] === 'show';
			}
			$options->pageSize = $params['limit'];
			$options->language = $lang;
			$options->source = $source;
			$options->setSearch( $params['search'] );
			$options->setColumnFilters( $params['columnfilters'] );
			if ( $params['schema'] === ClassificationTable::NAME ) {
				if ( $params['field'] !== '' || $params['option'] !== '' ) {
					return $this->invalidOptions();
				}
				$options->meta = $options->meta === [] ? [ 'label' ] : $options->meta;
				try {
					$rows = ( new ClassificationTable() )->read( $this->getAuthority(), $options, $params['cursor'] );
				} catch ( TableOrderLimitExceeded ) {
					return $this->getResponseFactory()->createHttpError( 503, [ 'errorType' => 'table-order-limit' ] );
				}
				return $this->getResponseFactory()->createJson( $context + $rows );
			}
			$id = new SchemaId( $params['schema'] );
			if ( $params['page'] !== '' && $options->filter !== null ) {
				$title = Title::newFromText( $params['page'] );
				$reference = new FieldPageReference( $id, ...$options->filter );
				$options->hideFilterForPage = $title !== null && !$title->isExternal() &&
					$title->getNamespace() === SWSExtension::NS_FIELD && $title->getDBkey() === $reference->localPageKey();
			}
			$after = $options->decodeCursor( $id->text, $params['cursor'] );
		} catch ( InvalidArgumentException | \JsonException ) {
			return $this->invalidOptions();
		}
		$authority = $this->getAuthority();
		$sws = SWSExtension::getInstance();
		$schema = $sws->getSchemaLookupFor( $authority )->getSchema( new SchemaName( $id->text ) );
		if ( $schema === null ) {
			return $this->getResponseFactory()->createHttpError( 404, [ 'message' => 'Schema unavailable' ] );
		}
		if ( $params['field'] !== '' ) {
			return $this->fieldInfo( $schema, $id, $params['field'], $params['option'], $lang, $contentLanguage );
		}
		$links = new FieldPageLinks( $authority );
		$read = new GetSchemaTable(
			$sws->newSubjectSummaryLookup( $authority ),
			$sws->newIdentityPresentationLookup( $authority ),
			$links->resolve( ... ),
			static function ( string $name ): string {
				$title = Title::newFromText( $name );
				return $title !== null && !$title->isExternal() ? $title->getText() : $name;
			},
			static fn ( bool $value ): string => wfMessage( $value ? 'sws-table-yes' : 'sws-table-no' )->inLanguage( $lang )->text()
		);
		$query = new SubjectSummaryQuery(
			$schema->getName(), '', $options->sort, $options->direction(), $after, $params['limit'],
			continueOnScanLimit: true
		);
		try {
			$result = $read->read( $schema, $query, $lang, $contentLanguage, $options );
		} catch ( InvalidArgumentException ) {
			return $this->invalidOptions();
		} catch ( TableOrderLimitExceeded ) {
			return $this->getResponseFactory()->createHttpError( 503, [ 'errorType' => 'table-order-limit' ] );
		}
		$result['subjectFirst'] = $sws->isSubjectFirst();
		$result['nextCursor'] = $options->encodeCursor( $id->text, $result['nextCursor'] );
		return $this->getResponseFactory()->createJson( $context + $result );
	}

	private function fieldInfo(
		Schema $schema, SchemaId $id, string $key, string $option, string $language, string $contentLanguage
	): Response {
		try {
			$reference = new FieldPageReference( $id, $key, $option === '' ? null : $option );
		} catch ( InvalidArgumentException ) {
			return $this->invalidOptions();
		}
		$field = $reference->fieldDefinition( $schema );
		if ( $field === null ) {
			return $this->getResponseFactory()->createHttpError( 404, [ 'message' => 'SWS field unavailable' ] );
		}
		$labels = $field->getLabels();
		$labelLanguage = isset( $labels[$language] ) ? $language :
			( isset( $labels[$contentLanguage] ) ? $contentLanguage : null );
		$type = $field->getPropertyType();
		$typeMessage = wfMessage( 'sws-property-type-' . strtolower( $type ) )->inLanguage( $language );
		return $this->getResponseFactory()->createJson( [
			'field' => $labelLanguage === null ? $key : $labels[$labelLanguage],
			'fieldLanguage' => $labelLanguage,
			'description' => $field->getDescription(),
			'type' => $typeMessage->exists() ? $typeMessage->text() : $type,
			'option' => $reference->option !== null && $field instanceof SelectProperty ?
				$field->getOption( $reference->option )?->getLabel() : null,
		] );
	}

	protected function invalidOptions(): Response {
		return $this->getResponseFactory()->createHttpError( 400, [ 'message' => 'Invalid SWS table fields, options or cursor' ] );
	}

	public function getParamSettings(): array {
		return [
			'schema' => [ self::PARAM_SOURCE => 'path', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_REQUIRED => true ],
			'columnfilters' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '[]' ],
			'search' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'cursor' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'options' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '[]' ],
			'field' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'option' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'filtercolumn' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => [ '', 'show', 'hide' ],
				ParamValidator::PARAM_DEFAULT => '' ],
			'order' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'orderkind' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'direction' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'page' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'lang' => [ self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_DEFAULT => '' ],
			'limit' => [
				self::PARAM_SOURCE => 'query',
				ParamValidator::PARAM_TYPE => 'integer',
				ParamValidator::PARAM_DEFAULT => 50,
				IntegerDef::PARAM_MIN => 1,
				IntegerDef::PARAM_MAX => 1000,
			],
		];
	}
}
