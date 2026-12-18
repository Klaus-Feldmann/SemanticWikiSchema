<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints\REST;

use InvalidArgumentException;
use MediaWiki\Rest\Response;
use MediaWiki\Rest\SimpleHandler;
use MediaWiki\Rest\StringStream;
use MediaWiki\Title\TitleValue;
use AEWI\SWS\Domain\Schema\Schema;
use AEWI\SWS\Domain\Schema\SchemaName;
use AEWI\SWS\SWSExtension;

class GetSchemaSummariesApi extends SimpleHandler {

	use CursorPaginationTrait;
	use ReadOnlyEndpoint;

	public function run(): Response {
		$params = $this->getValidatedParams();
		$extension = SWSExtension::getInstance();
		$schemaLookup = $extension->getSchemaLookup();

		$page = $this->buildPage(
			$extension->getSchemaNameLookup()->getReadableSchemaNames( $this->pageIdFromCursor( $params['cursor'] ) ),
			$params['limit'],
			function ( TitleValue $title ) use ( $schemaLookup ): ?array {
				try {
					$schemaName = new SchemaName( $title->getText() );
				} catch ( InvalidArgumentException ) {
					// A title that names no Schema, like the reserved "Subject" an import can leave behind.
					return null;
				}

				$schema = $schemaLookup->getSchema( $schemaName );
				return $schema === null ? null : $this->schemaToSummary( $schema );
			}
		);

		$result = [
			'schemas' => $page['items'],
			'nextCursor' => $page['nextCursor'],
		];

		$response = $this->getResponseFactory()->create();
		$response->setBody( new StringStream( json_encode( $result ) ) );
		$response->setHeader( 'Content-Type', 'application/json' );

		return $response;
	}

	public function getParamSettings(): array {
		return $this->paginationParamSettings();
	}

	/**
	 * @return array{name: string, description: string, propertyCount: int, subjectsAreDependent: bool}
	 */
	private function schemaToSummary( Schema $schema ): array {
		return [
			...( $schema->getTablePage() === null ? [] : [ 'tablePage' => $schema->getTablePage() ] ),
			...( $schema->getNodeField() === null ? [] : [ 'nodeField' => $schema->getNodeField() ] ),
			'name' => $schema->getName()->getText(),
            ...( $schema->getId() === null ? [] : [ 'id'=>$schema->getId()->text ] + $schema->getIdentity()->toJson() ),
			'description' => $schema->getDescription(),
			'propertyCount' => count( $schema->getAllProperties()->asMap() ),
			'subjectsAreDependent' => $schema->subjectsAreDependent(),
		];
	}

}
