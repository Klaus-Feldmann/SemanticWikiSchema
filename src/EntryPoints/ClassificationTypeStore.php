<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use MediaWiki\MediaWikiServices;

final class ClassificationTypeStore {

	public const RIGHT = 'sws-classification-edit';
	public const TABLE = 'sws_classification_type';

	/** @return array<string,string> */
	public function load( bool $primary = false ): array {
		$connections = MediaWikiServices::getInstance()->getConnectionProvider();
		$db = $primary ? $connections->getPrimaryDatabase() : $connections->getReplicaDatabase();
		$rows = $db->newSelectQueryBuilder()
			->select( [ 'swsct_name', 'swsct_type' ] )
			->from( self::TABLE )
			->caller( __METHOD__ )
			->fetchResultSet();
		$types = [];
		foreach ( $rows as $row ) {
			$types[$row->swsct_name] = $row->swsct_type;
		}
		return $types;
	}

	public function save( string $name, string $type ): void {
		$db = MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase();
		$db->newInsertQueryBuilder()
			->insertInto( self::TABLE )
			->row( [ 'swsct_name' => $name, 'swsct_type' => $type ] )
			->onDuplicateKeyUpdate()
			->uniqueIndexFields( [ 'swsct_name' ] )
			->set( [ 'swsct_type' => $type ] )
			->caller( __METHOD__ )
			->execute();
	}
}
