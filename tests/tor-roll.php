<?php
// php -d short_open_tag=1 tests/tor-roll.php
define('FILEROOT', dirname(__DIR__));
require FILEROOT.'/includes/packages/tools.package.php';
require FILEROOT.'/includes/forums/_section.php';

function checkTor($ok, $label) {
	if (!$ok) throw new RuntimeException($label);
}

class FixedTorRoll extends TorRoll {
	function withFaces($feat, $success, $options = []) {
		$this->newRoll(count($success), $options);
		$this->resolve($feat, $success);
		return $this->getResults();
	}
}
function torHtml($roll, $all = false) {
	ob_start();
	$roll->showHTML($all);
	return ob_get_clean();
}

$r = new FixedTorRoll();
$res = $r->withFaces([12, 9], [2, 3, 1], ['mode'=>'favored', 'tn'=>12]);
checkTor($res['automatic'] && $res['keep'] === 0 && !$res['icons'], 'Favored rune');
checkTor(str_contains(torHtml($r), 'Automatic success') && str_contains(torHtml($r), '9, discarded'), 'Kept and dropped faces');
foreach (['hero', 'adversary'] as $side) {
	$r->withFaces([12, 6], [5, 6], ['side'=>$side, 'mode'=>'favored']);
	$html = torHtml($r);
	checkTor(substr_count($html, 'class="torRune"') === 1, 'Rune on Feat 12');
	checkTor(preg_match('/<g class="torRune">(.*?)<\/g>/s', $html, $rune)
		&& substr_count($rune[1], '<circle ') === 4, 'Four dots around the rune');
	checkTor(substr_count($html, 'class="torSuccessIcon"') === 1, 'Success icon only on d6 six');
}
foreach (['hero', 'miserable', 'adversary'] as $side) {
	$best = $side === 'adversary' ? 11 : 12;
	$worst = $best === 11 ? 12 : 11;
	$order = array_merge([$worst], range(1, 10), [$best]);
	foreach ($order as $a => $first) foreach ($order as $b => $second) {
		foreach (['favored','ill'] as $mode) {
			$res = $r->withFaces([$first, $second], [], compact('side', 'mode'));
			$expected = $mode === 'favored' ? max($a, $b) : min($a, $b);
			checkTor([$first, $second][$res['keep']] === $order[$expected], 'Feat order');
			checkTor($res['automatic'] === ($expected === 11), 'Automatic face');
			checkTor(($res['outcome'] === 'Automatic failure') === ($side === 'miserable' && !$expected), 'Miserable only on kept Eye');
		}
	}
}
checkTor($r->withFaces([11], [6,6], ['tn'=>12])['outcome'] === 'Extraordinary success', 'Eye worth zero');
checkTor($r->withFaces([11], [6,6], ['tn'=>10,'side'=>'miserable'])['outcome'] === 'Automatic failure', 'Miserable beats total');
checkTor($r->withFaces([12], [6], ['tn'=>99])['outcome'] === 'Great success', 'Automatic with icon');
checkTor($r->withFaces([5], [1,2,3,4,5,6], ['weary'=>1,'tn'=>21])['total'] === 20, 'Weary');
checkTor($r->getResults()['outcome'] === 'Failure' && substr_count(torHtml($r), 'aria-label="Success die') === 6, 'Visible ignored dice');
checkTor($r->withFaces([10], [], ['tn'=>10])['outcome'] === 'Success', 'Meet TN with Feat alone');
checkTor($r->withFaces([9], [6])['outcome'] === null, 'No invented TN');
$r->setReason('Secret <tag>');
foreach (range(0, 4) as $vis) {
	$r->setVisibility($vis);
	$html = torHtml($r);
	checkTor(str_contains($html,'Secret &lt;tag&gt;') === ($vis <= 2), 'Reason visibility');
	checkTor(str_contains($html,'1d12') === in_array($vis, [0,1,4]), 'Pool visibility');
	checkTor(str_contains($html,'<svg') === in_array($vis, [0,4]), 'Dice visibility');
	checkTor(str_contains(torHtml($r, true),'Secret &lt;tag&gt;') && str_contains(torHtml($r, true),'<svg'), 'Privileged view');
}
foreach (['basic','fate','fengshui','starwarsffg','tor'] as $type) checkTor(RollFactory::getRoll($type) instanceof Roll, $type);
$r = RollFactory::getRoll('tor');
$r->newRoll(999, ['mode'=>'favored']);
$r->roll();
checkTor(count($r->getData()['feat']) === 2 && count($r->getData()['success']) === TorRoll::MAX_DICE, 'Pool bound');
ob_start();
rollTR(7, (object)['type'=>'tor', 'reason'=>'A "test"', 'roll'=>'0', 'options'=>['mode'=>'ill','weary'=>1,'tn'=>14], 'visibility'=>3]);
$form = ob_get_clean();
foreach (['rolls[7][roll]', 'A &quot;test&quot;', 'value="ill" selected', 'value="1" checked', 'value="14"', 'value="3" selected'] as $part) {
	checkTor(str_contains($form, $part), 'Forum controls '.$part);
}
echo "TOR 2e roll, visibility and composer tests passed.\n";
