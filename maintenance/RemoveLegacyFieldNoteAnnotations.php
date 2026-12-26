<?php

declare(strict_types=1);
namespace AEWI\SWS\Maintenance;

use MediaWiki\Maintenance\Maintenance;
use MediaWiki\MediaWikiServices;
use MediaWiki\Content\ContentHandler;
use MediaWiki\CommentStore\CommentStoreComment;
use MediaWiki\Context\RequestContext;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Title\Title;
use Wikimedia\Rdbms\IDBAccessObject;
use AEWI\SWS\SWSExtension;

$basePath=getenv('MW_INSTALL_PATH')!==false?getenv('MW_INSTALL_PATH'):__DIR__.'/../../..';
require_once $basePath.'/maintenance/Maintenance.php';

/** Run against the old installation before installing 1.0.2. Only current schema revisions are edited. */
final class RemoveLegacyFieldNoteAnnotations extends Maintenance {
    public function __construct() {
        parent::__construct();
        $this->requireExtension('SemanticWikiSchema');
        $this->addDescription('Inspect or remove the former fieldNotes.annotate schema setting. Preserves field notes, identities, values and all other schema options.');
        $this->addOption('user','Existing user with read and edit permissions for the schemas',true,true);
        $this->addOption('apply','Save ordinary schema revisions; without this option only inspect.');
    }

    public static function clean(string $source): array {
        $data=json_decode($source,false,512,JSON_THROW_ON_ERROR);
        if (!$data instanceof \stdClass || !isset($data->propertyDefinitions) || !$data->propertyDefinitions instanceof \stdClass) {
            throw new \RuntimeException('Expected an object with propertyDefinitions');
        }
        $count=0;
        foreach($data->propertyDefinitions as $definition){
            if ($definition instanceof \stdClass && isset($definition->fieldNotes) && $definition->fieldNotes instanceof \stdClass && property_exists($definition->fieldNotes,'annotate')) {
                if (!is_bool($definition->fieldNotes->annotate)) { throw new \RuntimeException('Invalid legacy annotation flag'); }
                unset($definition->fieldNotes->annotate);++$count;
            }
        }
        return [$count===0?$source:json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_PRESERVE_ZERO_FRACTION),$count];
    }

    public function execute(): bool {
        $services=MediaWikiServices::getInstance();
        $user=$services->getUserFactory()->newFromName($this->getOption('user'));
        if (!$user || !$user->isRegistered() || $user->isSystemUser()) { $this->fatalError('Use an existing registered, non-system user.'); }
        RequestContext::getMain()->setUser($user);
        $db=$services->getDBLoadBalancerFactory()->getAutoCommitPrimaryConnection();
        $after=0;$pages=0;$flags=0;$apply=$this->hasOption('apply');
        try {
            do {
                $ids=$db->newSelectQueryBuilder()->select('page_id')->from('page')->where(['page_namespace'=>SWSExtension::NS_SCHEMA,'page_is_redirect'=>0])->andWhere($db->expr('page_id','>',$after))->orderBy('page_id')->limit(100)->caller(__METHOD__)->fetchFieldValues();
                foreach($ids as $id){
                    $after=(int)$id;
                    $title=Title::newFromID($after);
                    if (!$title || !$user->authorizeRead('read',$title)) { throw new \RuntimeException('Unreadable schema page ID '.$after); }
                    $revision=$services->getRevisionLookup()->getRevisionByTitle($title,0,IDBAccessObject::READ_LATEST);
                    if (!$revision || !$revision->userCan(RevisionRecord::DELETED_TEXT,$user)) { throw new \RuntimeException('Unreadable current schema revision: '.$title->getPrefixedText()); }
                    $content=$revision->getContent('main',RevisionRecord::FOR_THIS_USER,$user);
                    if (!$content || $content->getModel()!=='SWSSchema') { throw new \RuntimeException('Unexpected schema content model: '.$title->getPrefixedText()); }
                    [$new,$count]=self::clean($content->getText());
                    if (!$count) { continue; }
                    if (!$user->authorizeWrite('edit',$title)) { throw new \RuntimeException('Edit denied: '.$title->getPrefixedText()); }
                    if ($apply) {
                        $updater=$services->getWikiPageFactory()->newFromTitle($title)->newPageUpdater($user);
                        if ($updater->hasEditConflict($revision->getId())) { throw new \RuntimeException('Concurrent schema edit: '.$title->getPrefixedText()); }
                        $updater->setContent('main',ContentHandler::makeContent($new,$title,'SWSSchema'));
                        $saved=$updater->saveRevision(CommentStoreComment::newUnsavedComment('SWS 1.0.2: remove obsolete field-note annotation setting'),EDIT_UPDATE);
                        if (!$saved || !$updater->wasSuccessful()) { throw new \RuntimeException('Schema save failed: '.$title->getPrefixedText().' '.$updater->getStatus()->getWikiText()); }
                        if (!$this->commitTransactionRound(__METHOD__)) { throw new \RuntimeException('Commit acknowledgement failed'); }
                    }
                    ++$pages;$flags+=$count;$this->output(($apply?'Updated ':'Would update ').$title->getPrefixedText().': '.$count." flags\n");
                }
            } while ($ids!==[]);
            $this->output(($apply?'Updated ':'Would update ').$pages.' schemas; '.$flags." obsolete flags.\n");
            return true;
        } catch (\Throwable $e) { $this->rollbackTransactionRound(__METHOD__);$this->error($e->getMessage());return false; }
    }
}
$maintClass=RemoveLegacyFieldNoteAnnotations::class;
require_once RUN_MAINTENANCE_IF_MAIN;
