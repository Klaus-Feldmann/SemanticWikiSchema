<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints\REST;

use AEWI\SWS\Application\Queries\GetSchemaTable\SchemaTableOptions;
use InvalidArgumentException;
use MediaWiki\Context\RequestContext;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Rest\Response;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Title\Title;
use Wikimedia\ParamValidator\ParamValidator;
use Wikimedia\ParamValidator\TypeDef\IntegerDef;
use Wikimedia\Rdbms\IDBAccessObject;

final class GetSavedSchemaTableApi extends GetSchemaTableApi {

	public function run(): Response {
		$params = $this->getValidatedParams();
		$title = Title::newFromText( $params['title'] );
		$authority = $this->getAuthority();
		$services = MediaWikiServices::getInstance();
		$page = $title && $title->canExist() && !$title->isExternal()
			? $services->getPageStore()->getPageByName( $title->getNamespace(), $title->getDBkey(), IDBAccessObject::READ_LATEST )
			: null;
		$revision = $page ? $services->getRevisionLookup()->getRevisionById( $page->getLatest(), IDBAccessObject::READ_LATEST ) : null;
		if ( $page === null || !$authority->authorizeRead( 'read', $page ) ||
			$revision === null || $revision->getContent( 'main', RevisionRecord::FOR_THIS_USER, $authority ) === null
		) {
			return $this->getResponseFactory()->createHttpError( 404, [ 'message' => 'Wiki page unavailable' ] );
		}
		$parsed = $services->getParserOutputAccess()->getParserOutput(
			$page, ParserOptions::newFromContext( RequestContext::getMain() ), $revision
		);
		if ( !$parsed->isOK() ) {
			return $this->getResponseFactory()->createHttpError( 503, [ 'message' => 'Wiki page could not be parsed' ] );
		}
		$output = $parsed->getValue();
		$html = method_exists( $output, 'getContentHolderText' ) ? $output->getContentHolderText() : $output->getRawText();
		$definitions = self::tables( $html );
		$info = [
			'title' => $title->getPrefixedText(),
			'pageId' => $page->getId(),
			'revisionId' => $revision->getId(),
			'tables' => array_column( $definitions, 'info' ),
		];
		if ( $params['table'] === 0 && count( $definitions ) !== 1 ) {
			if ( $params['cursor'] !== '' ) {
				return $this->invalidOptions();
			}
			return $this->getResponseFactory()->createJson( $info );
		}
		$selected = $definitions[( $params['table'] ?: 1 ) - 1] ?? null;
		if ( $selected === null ) {
			return $this->getResponseFactory()->createHttpError( 404, [ 'message' => 'SWS table unavailable' ] );
		}
		if ( $params['lang'] === '' ) {
			$params['lang'] = RequestContext::getMain()->getLanguage()->getCode();
		}
		$params += [
			'schema' => $selected['info']['schema'], 'options' => $selected['options'],
			'page' => $info['title'], 'field' => '', 'option' => '',
		];
		// The same page may also render tables supplied by templates. Their definition is part of the cursor.
		$source = $info['pageId'] . ':' . $info['revisionId'] . ':' . $selected['info']['table'] . ':' . hash( 'sha256', $params['options'] );
		return $this->executeTable( $params, $source, $info + [ 'table' => $selected['info']['table'] ] );
	}

	private static function tables( string $html ): array {
		$document = new \DOMDocument();
		$document->loadHTML( '<meta charset="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		$path = new \DOMXPath( $document );
		$tables = [];
		foreach ( $path->query( '//div[contains(concat(" ", normalize-space(@class), " "), " ext-sws-schema-table ")]' ) as $node ) {
			$schema = $node->getAttribute( 'data-schema' );
			$options = $node->getAttribute( 'data-options' );
			if ( ( $schema !== ClassificationTable::NAME && !preg_match( '/^S[1-9][0-9]{0,17}$/D', $schema ) ) || strlen( $options ) > 16000 ) {
				continue;
			}
			try {
				$raw = json_decode( $options, true, 5, JSON_THROW_ON_ERROR );
				if ( !is_array( $raw ) ) {
					continue;
				}
				$table = SchemaTableOptions::parse( $raw );
			} catch ( InvalidArgumentException | \JsonException ) {
				continue;
			}
			$tables[] = [
				'info' => [
					'table' => count( $tables ) + 1, 'schema' => $schema,
					'columns' => $table->columns, 'headings' => (object)$table->headings,
					'filter' => $table->filter, 'meta' => $table->meta,
				],
				'options' => $options,
			];
		}
		return $tables;
	}

	public function getParamSettings(): array {
		$params = parent::getParamSettings();
		unset( $params['schema'], $params['options'], $params['field'], $params['option'], $params['page'] );
		return [
			'title' => [
				self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'string', ParamValidator::PARAM_REQUIRED => true,
			],
			'table' => [
				self::PARAM_SOURCE => 'query', ParamValidator::PARAM_TYPE => 'integer',
				ParamValidator::PARAM_DEFAULT => 0, IntegerDef::PARAM_MIN => 0,
			],
		] + $params;
	}
}
