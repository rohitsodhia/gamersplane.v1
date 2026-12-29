<?php
// php -d short_open_tag=1 tests/spycraft2-skill-display.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
require_once FILEROOT . '/includes/Systems.class.php';
addPackage('spycraft2Character');

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

function renderRow($callback, ...$args) {
	ob_start();
	try {
		$callback(...$args);
		return ob_get_contents();
	} finally {
		ob_end_clean();
	}
}

function expectMarkup($ok, $message) {
	if (!$ok) throw new RuntimeException($message);
}

$sheet = new spycraft2Character(null, 1);
// #310. Include legacy rows without IDs or numeric values.
expectMarkup(str_contains(renderRow([$sheet, 'displaySkills']), 'id="noSkills"'), 'no skills');
$sheet->setStat('str', 14);
$sheet->setStat('dex', 16);
function newItemized($type, $name, $system) {}
$sheet->addSkill(['name' => 'Sneak', 'skillID' => '1', 'stat_1' => 'dex', 'stat_2' => 'n/a',
	'ranks' => '2', 'misc' => '-1', 'error' => '1', 'threat' => '20']);
$sheet->addSkill(['name' => 'Climb', 'stat_1' => 'str', 'stat_2' => 'dex',
	'ranks' => '', 'misc' => '+1', 'error' => '0', 'threat' => '19']);
$sheet->addSkill(['name' => 'Lift', 'stat_1' => 'str', 'stat_2' => '', 'ranks' => '0', 'misc' => '']);
$html = renderRow([$sheet, 'displaySkills']);
preg_match_all('/id="(skill_[^"]+)"/', $html, $ids);
expectMarkup(count(array_unique($ids[1])) === 3 && $ids[1][0] === 'skill_1', 'unique identifiers');
expectMarkup(substr_count($html, 'skill_total_2') === 1, 'only one secondary ability');
$text = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
expectMarkup($text === 'Sneak +4 Dex +2 -1 1 20 Climb +3/+4 Str/Dex +0 +1 0 19 Lift +2 Str +0 +0', $text);
echo "PASS: Spycraft 2 skill-display\n";
