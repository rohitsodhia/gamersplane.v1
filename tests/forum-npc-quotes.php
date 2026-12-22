<?php
// Run with php -d short_open_tag=1 tests/forum-npc-quotes.php
require_once __DIR__ . '/../includes/forums/Post.class.php';

$guide = '[npc=Guide]/guide.png[/npc]Welcome';
$scout = '[npc="Scout"]/scout.png[/npc]Hello';
$quote = '[quote="Village Guide"]' . $guide . '[/quote]';
$nested = "[quote]Before\n" . $quote . "\nAfter[/quote]";
$identity = ['name' => 'Scout', 'avatar' => '/scout.png'];
$cases = [
    'plain reply' => ['Hello', null],
    'direct NPC' => [$scout, $identity],
    'named quote' => [$quote . 'Thanks', null],
    'unnamed quote' => ['[quote]' . $guide . '[/quote]', null],
    'nested quote' => [$nested, null],
    'NPC after quote' => [$quote . $scout, $identity],
    'NPC before quote' => [$scout . $quote, $identity],
    'NPC between quotes' => [$nested . $scout . $quote, $identity],
    'NPC inside outer quote after inner quote' => ['[quote]' . $quote . $scout . '[/quote]', null],
    'two direct NPCs' => [$guide . $scout, null],
    'literal quote in code' => ['[code][quote]' . $guide . '[/code]' . $scout, $identity],
];
foreach ($cases as $label => [$message, $expected]) {
    if (Post::extractPostingNpc($message) !== $expected) {
        throw new RuntimeException("Failed: $label");
    }
}
echo count($cases) . " NPC attribution checks passed\n";
