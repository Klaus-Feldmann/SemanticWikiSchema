<?php
declare(strict_types=1);

require __DIR__ . '/../src/Domain/Schema/NodeFieldEligibility.php';

use AEWI\SWS\Domain\Schema\NodeFieldEligibility;

$excluded = ['wikitext', 'wikitextValue', 'image', 'relation'];
$eligible = ['text', 'number', 'boolean', 'date', 'dateTime', 'historicalDate', 'monolingualText', 'page', 'url', 'select'];
$count = 0;
foreach (array_merge($excluded, $eligible) as $type) {
    $expected = !in_array($type, $excluded, true);
    $schema = ['nodeField' => 'F', 'propertyDefinitions' => ['F' => ['type' => $type]]];
    if (NodeFieldEligibility::isTypeEligible($type) !== $expected ||
        NodeFieldEligibility::isSelectionValid($schema) !== $expected) {
        throw new RuntimeException("Unexpected eligibility: $type");
    }
    $count++;
}
foreach ([[], ['nodeField' => null], ['nodeField' => 'Missing', 'propertyDefinitions' => []]] as $i => $schema) {
    if (NodeFieldEligibility::isSelectionValid($schema) !== ($i < 2)) {
        throw new RuntimeException("Unexpected selection: $i");
    }
    $count++;
}
echo "$count eligibility cases passed\n";
