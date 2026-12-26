<?php

declare( strict_types = 1 );
namespace AEWI\SWS\Integration\WikiBase;

use WikiBaseBridge\PageAssociationService;


use AEWI\SWS\Domain\Page\PagePropertyProvider;
use AEWI\SWS\Domain\Page\PagePropertyProviderContext;

final class WikidataPagePropertyProvider implements PagePropertyProvider {
	public function getProperties( PagePropertyProviderContext $context ): array {
		$service = PageAssociationService::create();
		$selector = $service->parsedSelector( $context->pageId->id, $context->namespaceId, $context->pageTitle, $context->parserProperties );
		$result = $selector ? $service->known( $selector ) : [];
		return ( $result['status'] ?? null ) === 'resolved' ? [ 'wikidataId' => $result['id'] ] : [];
	}
}
