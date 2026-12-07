<?php

declare( strict_types = 1 );

namespace MediaWiki\Html {
	final class Html {
		public static function element( string $tag, array $attrs, string $text ): string {
			return '<' . $tag . '>' . htmlspecialchars( $text, ENT_QUOTES ) . '</' . $tag . '>';
		}
	}
}

namespace MediaWiki\Page {
	interface PageIdentity {}
}

namespace MediaWiki\Permissions {
	interface Authority {}
}

namespace MediaWiki\Output {
	final class OutputPage implements \MediaWiki\Page\PageIdentity, \MediaWiki\Permissions\Authority {
		public ?string $heading = null;
		public ?string $htmlTitle = null;
		public array $subtitles = [];
		public function __construct( public string $key, public bool $readable = true, public string $action = 'view' ) {
		}
		public function getTitle(): self { return $this; }
		public function getAuthority(): self { return $this; }
		public function isArticle(): bool { return true; }
		public function authorizeRead( string $right, self $title ): bool { return $this->readable; }
		public function getNamespace(): int { return 7482; }
		public function getActionName(): string { return $this->action; }
		public function getDBkey(): string { return $this->key; }
		public function getNsText(): string { return 'Feld'; }
		public function getPrefixedText(): string { return 'Feld:' . $this->key; }
		public function setPageTitle( string $heading ): void { $this->heading = $heading; }
		public function setHTMLTitle( string $title ): void { $this->htmlTitle = $title; }
		public function msg( string $key ): self { return $this; }
		public function plaintextParams( string $text ): string { return $text; }
		public function addSubtitle( string $text ): void { $this->subtitles[] = $text; }
	}
}

namespace AEWI\SWS {
	final class SWSExtension {
		public const int NS_FIELD = 7482;
		public static ?Domain\Schema\Schema $schema = null;
		public static function getInstance(): self { return new self(); }
		public function getSchemaLookupFor( mixed $viewer ): self { return $this; }
		public function getSchema( mixed $name ): ?Domain\Schema\Schema { return self::$schema; }
	}
}

namespace {
	require __DIR__ . '/bootstrap.php';

	use AEWI\SWS\Domain\Identity\LocalizedIdentity;
	use AEWI\SWS\Domain\Identity\SchemaId;
	use AEWI\SWS\Domain\Schema\Property\SelectProperty;
	use AEWI\SWS\Domain\Schema\Property\SelectOption;
	use AEWI\SWS\Domain\Schema\PropertyCore;
	use AEWI\SWS\Domain\Schema\PropertyDefinitions;
	use AEWI\SWS\Domain\Schema\Schema;
	use AEWI\SWS\Domain\Schema\SchemaName;
	use AEWI\SWS\EntryPoints\FieldPageHeading;
	use AEWI\SWS\SWSExtension;
	use MediaWiki\Output\OutputPage;

	SWSExtension::$schema = new Schema(
		new SchemaName( 'S11' ), '', new PropertyDefinitions( [
			'FQ1' => new SelectProperty( new PropertyCore( '', false, null ),
				[ new SelectOption( 'oFeFj2FwNd3GEn5', 'AufEinWort' ), new SelectOption( 'ox', '<em>X</em>' ) ], false ),
		] ), false, new SchemaId( 'S11' ), new LocalizedIdentity( 'de', [ 'de' => 'Vorlage' ] )
	);
	$page = new OutputPage( 'S11-FQ1/oFeFj2FwNd3GEn5' );
	FieldPageHeading::apply( $page );
	if ( $page->heading !== '<bdi>Feld:S11-FQ1/AufEinWort</bdi>' ||
		$page->subtitles !== [ '<code>Feld:S11-FQ1/oFeFj2FwNd3GEn5</code>' ] ||
		$page->getDBkey() !== 'S11-FQ1/oFeFj2FwNd3GEn5'
	) {
		throw new RuntimeException( 'Readable heading and stored title must coexist' );
	}
	$escaped = new OutputPage( 'S11-FQ1/ox' );
	FieldPageHeading::apply( $escaped );
	if ( $escaped->heading !== '<bdi>Feld:S11-FQ1/&lt;em&gt;X&lt;/em&gt;</bdi>' ) {
		throw new RuntimeException( 'Unescaped option heading' );
	}
	foreach ( [ new OutputPage( 'S11-FQ1/unknown' ), new OutputPage( $page->key, false ),
		new OutputPage( $page->key, true, 'edit' ) ] as $untouched
	) {
		FieldPageHeading::apply( $untouched );
		if ( $untouched->heading !== null ) {
			throw new RuntimeException( 'Unexpected heading' );
		}
	}
	echo "SWS readable field page heading and original title OK\n";
}
