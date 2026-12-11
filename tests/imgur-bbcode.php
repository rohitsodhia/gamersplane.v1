<?php
define('EMOTICONS_DIR', '/images/emoticons/');
require __DIR__ . '/../javascript/markItUp/markitup.bbcode-parser.php';

$cases = [
    'https://i.imgur.com/a.png?x=1&y=2' => true,
    'HTTP://I.IMGUR.COM/a.png' => true,
    'https://i.imgur.com.evil.test/a.png' => false,
    'https://i.imgur.com:8443/a.png' => false,
    'https://user@i.imgur.com/a.png' => false,
    'ftp://i.imgur.com/a.png' => false,
    '/images/example.png' => false,
    'https://other.test/a.png' => false,
    'https://proxy.duckduckgo.com/iu/?u=x' => false,
];
foreach ($cases as $url => $shouldProxy) {
    $bbcode = '[img]' . $url . '[/img]';
    $direct = BBCode2Html($bbcode);
    $rendered = BBCode2Html($bbcode, true);
    if (!$shouldProxy && $rendered !== $direct) {
        fwrite(STDERR, "Unexpected change: $url\n");
        exit(1);
    }
    $expectedSource = $shouldProxy
        ? 'https://proxy.duckduckgo.com/iu/?u=' . rawurlencode($url)
        : $url;
    if (strpos($direct, 'src="' . $url . '"') === false ||
        strpos($rendered, 'src="' . $expectedSource . '"') === false) {
        fwrite(STDERR, "Failed: $url\nDirect: $direct\nEnabled: $rendered\n");
        exit(1);
    }
}

$image = '[img]https://i.imgur.com/a.png[/img]';
$currentUser = (object) ['proxyImgurImages' => '1'];
$loggedIn = true;
foreach ([
    ['', true, '1', false],
    ['unknown', true, '1', false],
    ['duckduckgo', false, '1', false],
    ['duckduckgo', true, '0', false],
    ['duckduckgo', true, '1', true],
] as [$provider, $loggedIn, $preference, $expected]) {
    putenv('IMGUR_PROXY_PROVIDER=' . $provider);
    $currentUser->proxyImgurImages = $preference;
    $proxied = strpos(BBCode2Html($image), 'src="https://proxy.duckduckgo.com/') !== false;
    if ($proxied !== $expected) {
        fwrite(STDERR, "Provider or viewer preference test failed.\n");
        exit(1);
    }
}
echo "BBCode image URL cases passed.\n";
