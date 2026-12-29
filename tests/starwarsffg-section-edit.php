<?php
// Run with php -d short_open_tag=1 tests/starwarsffg-section-edit.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/includes/functions.php';
require_once FILEROOT . '/includes/packages/starwarsffgCharacter.package.php';
require_once FILEROOT . '/includes/characters/starwarsffg/FfgSection.php';

function newItemized($type, $name, $system) {}
set_error_handler(function ($level, $message, $file, $line) {
	throw new ErrorException($message, 0, $level, $file, $line);
});
function checkSection($ok, $message) {
	if (!$ok) throw new RuntimeException($message);
}

// Both full and section editors use this row formatter.
foreach (['2" & <3' => '2&quot; &amp; &lt;3', 0 => '0'] as $rank => $expected) {
	ob_start();
	starwarsffgCharacter::skillEditFormat(1, ['stat' => 'agi', 'rank' => $rank]);
	$row = ob_get_clean();
	checkSection(str_contains($row, 'name="skills[1][rank]" value="' . $expected . '"'), 'Escaped skill rank');
	checkSection(!str_contains($row, 'checked="checked"'), 'Missing career defaults to unchecked');
}

$sheet = new starwarsffgCharacter(null, 1);
$sheet->setName('Test pilot');
$sheet->setSpecies('Human');
$sheet->setItems('Pack');
$sheet->setNotes('Notes');
$pilot = (object) ['name' => 'Pilot "Ace"', 'rank' => '2', 'stat' => 'agi', 'career' => '1'];
$run = (object) ['name' => 'Run', 'rank' => '0', 'stat' => 'bra', 'career' => '0'];
$talent = (object) ['name' => 'Quick', 'notes' => "Pilot's talent"];
$weapon = (object) ['name' => 'Blaster', 'skill' => 'Ranged', 'damage' => '4', 'range' => 'Short', 'critical' => '2', 'notes' => ''];
foreach (['skills' => [$pilot, $run], 'talents' => [$talent], 'weapons' => [$weapon],
	'items' => 'Tools', 'motivations' => 'Explore', 'obligations' => 'Debt', 'notes' => '[b]Text[/b]'] as $section => $value) {
	$before = $sheet->get();
	FfgSection::apply($sheet, $section, $value);
	$after = $sheet->get();
	checkSection(is_array($value) ? count($after[$section]) === count($value) : $after[$section] === $value, $section);
	unset($before[$section], $after[$section]);
	checkSection($before === $after, "Changed unrelated data in $section");
	ob_start();
	require FILEROOT . '/characters/starwarsffg/sectionEditor.php';
	$html = ob_get_clean();
	checkSection($html !== '', "Missing editor for $section");
	if ($section === 'skills') {
		checkSection(str_contains($html, 'Pilot &quot;Ace&quot;'), 'Quoted name');
	}
}
FfgSection::apply($sheet, 'skills', [$run, $pilot]);
$skills = $sheet->get()['skills'];
checkSection($skills[0]['rank'] === 0 && !$skills[0]['career'] && $skills[1]['career'], 'Order, zero and checkbox');
foreach ([
	['stats', []], ['notes', null], ['skills', null], ['skills', (object) []],
	['skills', [$run, (object) ['name' => 'Incomplete']]],
	['talents', [(object) ['name' => '', 'notes' => 'Keep me']]],
	['weapons', [(object) (['damage' => ''] + (array) $weapon)]]
] as [$section, $value]) {
	$before = $sheet->get();
	try {
		FfgSection::apply($sheet, $section, $value);
		throw new RuntimeException("Invalid $section accepted");
	} catch (InvalidArgumentException $e) {
		checkSection($before === $sheet->get(), "Invalid $section mutated data");
	}
}
foreach (array_keys(FfgSection::ROWS + FfgSection::TEXT) as $section) {
	$empty = isset(FfgSection::ROWS[$section]) ? [] : '';
	FfgSection::apply($sheet, $section, $empty);
	checkSection($sheet->get()[$section] === $empty, "Unable to clear $section");
}
echo "PASS: FFG section editors, isolated updates, validation, reordering and clearing\n";
