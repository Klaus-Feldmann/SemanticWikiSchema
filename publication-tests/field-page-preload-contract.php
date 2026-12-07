<?php

declare( strict_types = 1 );

namespace MediaWiki\Permissions {
	interface Authority {
		public function authorizeRead( string $action, mixed $target ): bool;
	}
}

namespace MediaWiki\Title {
	final class Title {
		public static array $existing = [];
		public function __construct( private int $namespace, private string $name ) {
		}
		public static function makeTitleSafe( int $namespace, string $name ): self {
			return new self( $namespace, $name );
		}
		public static function newFromText( string $name ): self {
			return str_starts_with( $name, 'Feld:' ) ?
				new self( 7482, substr( $name, 5 ) ) : new self( 0, $name );
		}
		public function getNamespace(): int { return $this->namespace; }
		public function getPrefixedText(): string {
			return $this->namespace === 7482 ? 'Feld:' . $this->name : $this->name;
		}
		public function getPrefixedDBkey(): string { return $this->getPrefixedText(); }
		public function isExternal(): bool { return false; }
		public function canExist(): bool { return true; }
		public function getFragment(): string { return ''; }
		public function exists(): bool { return isset( self::$existing[$this->getPrefixedText()] ); }
	}
}

namespace MediaWiki\Context {
	final class RequestContext {
		public static array $query = [];
		public static function getMain(): self { return new self(); }
		public function getRequest(): self { return $this; }
		public function getAuthority(): self { return $this; }
		public function getText( string $key ): string { return self::$query[$key] ?? ''; }
	}
}

namespace AEWI\SWS {
	final class SWSExtension {
		public const int NS_FIELD = 7482;
		public static ?Domain\Schema\Schema $schema = null;
		public static function getInstance(): self { return new self(); }
		public function getSchemaLookupFor( mixed $authority ): self { return $this; }
		public function getSchema( mixed $name ): ?Domain\Schema\Schema { return self::$schema; }
	}
}

namespace {
	require __DIR__ . '/bootstrap.php';

	use AEWI\SWS\Application\FieldPages\FieldPageReference;
	use AEWI\SWS\Domain\Identity\LocalizedIdentity;
	use AEWI\SWS\Domain\Identity\SchemaId;
	use AEWI\SWS\Domain\Schema\Property\SelectOption;
	use AEWI\SWS\Domain\Schema\Property\SelectProperty;
	use AEWI\SWS\Domain\Schema\PropertyCore;
	use AEWI\SWS\Domain\Schema\PropertyDefinitions;
	use AEWI\SWS\Domain\Schema\Schema;
	use AEWI\SWS\Domain\Schema\SchemaName;
	use AEWI\SWS\EntryPoints\FieldPageLinks;
	use AEWI\SWS\SWSExtension;
	use MediaWiki\Context\RequestContext;
	use MediaWiki\Permissions\Authority;
	use MediaWiki\Title\Title;

	function wfEscapeWikiText( string $text ): string {
		return strtr( $text, [ '{' => '&#123;', '}' => '&#125;' ] );
	}

	function check( mixed $actual, mixed $expected ): void {
		if ( $actual !== $expected ) {
			throw new RuntimeException( var_export( $actual, true ) . ' != ' . var_export( $expected, true ) );
		}
	}

	$id = new SchemaId( 'S11' );
	$field = new SelectProperty( new PropertyCore( '', false, null, wikiLink: [
		'optionTargets' => [ 'od' => 'Feld:Dokumentation' ],
	] ), [ new SelectOption( 'od', 'Dokumentation' ), new SelectOption( 'of', 'Formatierung' ) ], false );
	SWSExtension::$schema = new Schema( new SchemaName( 'S11' ), '', new PropertyDefinitions( [ 'FK1' => $field ] ),
		false, $id, new LocalizedIdentity( 'de' ) );
	$authority = new class implements Authority {
		public function authorizeRead( string $action, mixed $target ): bool {
			return $target->getPrefixedText() !== 'Feld:S11-FK1/oi';
		}
	};
	$links = new FieldPageLinks( $authority );
	$value = new FieldPageReference( $id, 'FK1', 'of' );
	$red = $links->resolve( $value, null );
	check( $red['page'], 'Feld:S11-FK1/of' );
	RequestContext::$query = $red['create'];
	$text = '';
	FieldPageLinks::onEditFormPreloadText( $text, Title::newFromText( $red['page'] ) );
	check( $text, "<!-- SWS field labels -->\n<div class=\"ext-sws-field-page-labels\">Formatierung</div>\n<!-- /SWS field labels -->\n{{#sws_field:S11|FK1|of}}\n\n{{#sws-table:S11|filter=FK1=of|meta=id,label|sort=name}}\n" );
	$text = '';
	FieldPageLinks::onEditFormPreloadText( $text, Title::newFromText( 'Feld:Fremde Seite' ) );
	check( $text, '' );
	$text = 'Bestehende Vorbelegung';
	FieldPageLinks::onEditFormPreloadText( $text, Title::newFromText( $red['page'] ) );
	check( $text, 'Bestehende Vorbelegung' );
	Title::$existing[$red['page']] = true;
	$text = '';
	FieldPageLinks::onEditFormPreloadText( $text, Title::newFromText( $red['page'] ) );
	check( $text, '' );
	check( ( new FieldPageLinks( $authority ) )->resolve( $value, null ), [ 'page' => $red['page'] ] );
	Title::$existing['Feld:Dokumentation'] = true;
	check( $links->resolve( new FieldPageReference( $id, 'FK1', 'od' ), 'Feld:Dokumentation' ),
		[ 'page' => 'Feld:S11-FK1/od', 'create' => [
			'swsfieldschema' => 'S11', 'swsfieldkey' => 'FK1', 'swsfieldoption' => 'od',
		] ] );
	check( $links->resolve( $value, 'Projekt:Vorhandene Seite' ), [ 'page' => 'Projekt:Vorhandene Seite' ] );
	check( $links->resolve( new FieldPageReference( $id, 'FK1', 'oi' ), null ), null );
	SWSExtension::$schema = null;
	$text = '';
	RequestContext::$query = $links->resolve( new FieldPageReference( $id, 'FK1' ), null )['create'];
	FieldPageLinks::onEditFormPreloadText( $text, Title::newFromText( 'Feld:S11-FK1' ) );
	check( $text, '' );
	echo "SWS field page preload hook contract OK\n";
}
