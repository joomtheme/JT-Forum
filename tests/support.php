<?php

use Joomla\CMS\Factory;
use JoomlaTR\Component\JtForum\Administrator\Helper\SupportFields;
use JoomlaTR\Component\JtForum\Site\Model\ForumModel;

require __DIR__ . '/bootstrap.php';
Factory::getApplication()->createExtensionNamespaceMap();

function expectSupport(bool $result, string $case): void
{
    if (!$result) {
        throw new RuntimeException($case);
    }
}

$fields = SupportFields::configuration([
    'support_joomla' => 'required',
    'support_joomla_options' => "6.2.2\r\n 6.1 \n6.2.2\nOther",
    'support_php' => 'optional',
    'support_php_options' => "8.4\nUnknown",
    'support_website' => 'optional',
    'support_hosting' => 'optional',
]);
expectSupport($fields['joomla']['options'] === ['6.2.2', '6.1', 'Other'], 'Order and duplicates');
$valid = ['joomla' => 'Other', 'php' => 'Unknown', 'hosting' => 'Örnek', 'website' => 'http://example.org/'];
foreach ([
    ['joomla' => ''], ['joomla' => '5.x'], ['php' => '8.3'], ['php' => ['8.4']],
    ['hosting' => str_repeat('a', 121)], ['website' => 'ftp://example.org/'],
    ['website' => '//example.org'], ['website' => 'https://'], ['website' => 'https://user@example.org/'],
] as $change) {
    try {
        SupportFields::validate($fields, ['support' => $change + $valid]);
        throw new RuntimeException('Unexpected acceptance of ' . array_key_first($change));
    } catch (InvalidArgumentException $expected) {
        expectSupport($expected->getMessage() !== '', 'Validation message');
    }
}
$data = ['support' => $valid];
expectSupport(SupportFields::validate([], $data) === null, 'Disabled fields must not accept input');
$old = ['id' => 1, 'body_format' => 1, 'body' => 'Test', 'support_details' => null];
expectSupport(SupportFields::validate($fields, [], $old) === null, 'Legacy topic');
$saved = $old;
$saved['support_details'] = SupportFields::validate($fields, $data);
expectSupport(SupportFields::stored($saved) === $valid, 'Stored values');
expectSupport(ForumModel::editRevision($old) !== ForumModel::editRevision($saved), 'Support-only conflict');
$fields['joomla']['options'] = ['6.2.2'];
expectSupport(SupportFields::validate($fields, $data, $saved) === $saved['support_details'], 'Retired version');
expectSupport(SupportFields::validate([], [], $saved) === $saved['support_details'], 'Disabled values retained');
echo "Support validation and edit policy passed\n";
