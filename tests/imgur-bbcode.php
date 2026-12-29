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

$url = 'https://i.imgur.com/a.png?x=1&y=2';
$proxied = 'https://proxy.duckduckgo.com/iu/?u=' . rawurlencode($url);
foreach ([
    '[npc=Guide]' . $url . '[/npc]' => 'src="' . $proxied . '"',
    '[zoommap="' . $url . '"]Map[/zoommap]' => 'data-mapimage="' . $proxied . '"',
    '[map]' . $url . '[/map]' => 'href="' . $proxied . '"',
    '[f=background-image:url(' . $url . ')]Image[/f]' => 'background-image:url(' . $proxied . ')',
    "[npcs=Friends]\nGuide|" . $url . "\n[/npcs]" => "data-avatar='" . $url . "' src='" . $proxied . "'",
] as $bbcode => $expected) {
    if (strpos(BBCode2Html($bbcode, true), $expected) === false ||
        strpos(BBCode2Html($bbcode, false), $proxied) !== false) {
        fwrite(STDERR, "Additional image path failed: $bbcode\n");
        exit(1);
    }
}

$npcList = "[npcs=Friends]\nTown Guide | " . $url . " \t\nScout|https://other.test/b.png\n[/npcs]";
foreach ([true, false] as $enabled) {
    $html = BBCode2Html($npcList, $enabled);
    $source = $enabled ? $proxied : $url;
    if (strpos($html, "data-avatar='$url' src='$source'") === false ||
        strpos($html, "class='npcList_itemName'>Town Guide</div>") === false) {
        fwrite(STDERR, "NPC list whitespace handling failed with proxy " . ($enabled ? 'on' : 'off') . ".\n");
        exit(1);
    }
}

putenv('IMGUR_PROXY_PROVIDER=duckduckgo');
$otfbm = 'https://otfbm.io/26x14/@c60?bg=' . rawurlencode($url);
$proxiedMap = 'https://otfbm.io/26x14/@c60?bg=' . rawurlencode($proxied);
if (strpos(BBCode2Html('[map]' . $otfbm . '[/map]', true), $proxiedMap) === false ||
    strpos(BBCode2Html('[map]' . $otfbm . '[/map]', false), $proxiedMap) === false) {
    fwrite(STDERR, "OtFBM background rewrite failed.\n");
    exit(1);
}
foreach ([
    'https://otfbm.io/26x14?bg=https://i.imgur.com/a.png' => true,
    'https://otfbm.io.evil.test/26x14?bg=https://i.imgur.com/a.png' => false,
    'https://otfbm.io/26x14?bg=https://example.com/a.png' => false,
    'https://otfbm.io/26x14?bg=https://i.postimg.cc/example/a.jpg' => false,
    'https://otfbm.io/26x14?bg=https://imgur.com/a/album' => false,
    'https://otfbm.io/26x14?bg=https://i.imgur.com.evil.test/a.png' => false,
] as $mapUrl => $shouldProxy) {
    $result = BBCode2Html('[map]' . $mapUrl . '[/map]', true);
    if ((strpos($result, 'proxy.duckduckgo.com') !== false) !== $shouldProxy) {
        fwrite(STDERR, "Unexpected OtFBM background handling: $mapUrl\n");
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
    foreach ([$otfbm, $proxiedMap] as $map) {
        $target = $provider === 'duckduckgo' ? $proxiedMap : $map;
        $html = BBCode2Html('[map]' . $map . '[/map]');
        if (!str_contains($html, 'href="' . $target . '"') || !str_contains($html, 'src="' . $target . '"')) {
            fwrite(STDERR, "Unexpected OtFBM output for provider '$provider', preference $preference: $html\n");
            exit(1);
        }
    }
    $proxied = strpos(BBCode2Html($image), 'src="https://proxy.duckduckgo.com/') !== false;
    if ($proxied !== $expected) {
        fwrite(STDERR, "Provider or viewer preference test failed.\n");
        exit(1);
    }
}
echo "BBCode image URL cases passed.\n";
