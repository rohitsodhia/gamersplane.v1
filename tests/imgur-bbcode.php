<?php
define('EMOTICONS_DIR', '/images/emoticons/');
require __DIR__ . '/../javascript/markItUp/markitup.bbcode-parser.php';

$cases = [
    'https://i.imgur.com/a.png?x=1&y=2' => true,
    'HTTP://I.IMGUR.COM/a.png' => true,
    'https://i.imgur.com.evil.test/a.png' => false,
    'https://other.test/a.png' => false,
    'https://proxy.duckduckgo.com/iu/?u=x' => false,
];
foreach ($cases as $url => $shouldProxy) {
    $bbcode = '[img]' . $url . '[/img]';
    $direct = BBCode2Html($bbcode);
    $rendered = BBCode2Html($bbcode, true);
    $expectedSource = $shouldProxy
        ? 'https://proxy.duckduckgo.com/iu/?u=' . rawurlencode($url)
        : $url;
    if (strpos($direct, 'src="' . $url . '"') === false ||
        strpos($rendered, 'src="' . $expectedSource . '"') === false) {
        fwrite(STDERR, "Failed: $url\nDirect: $direct\nEnabled: $rendered\n");
        exit(1);
    }
}
echo "BBCode image URL cases passed.\n";
