<?php
require __DIR__ . '/spycraft2-fixture.php';

// #308. Reopen each saved skill and check both totals with PHP diagnostics enabled.
$skill = ['name' => 'Stealth', 'stat_1' => 'str', 'stat_2' => 'n/a', 'ranks' => '', 'misc' => ''];
ob_start();
spycraft2Character::skillEditFormat(1, $skill, 2);
checkSheet(str_contains(ob_get_clean(), '>+2</span>'), 'legacy blank skill');
foreach ([['', '0', '+2'], ['2', '', '+4'], [' ', '', '+2'], ['0', '0', '+2'], ['1', '-4', '-1'], ['2', '+1', '+5/+6']] as [$ranks, $misc, $expected]) {
	$form['skills'] = [['ranks' => $ranks, 'misc' => $misc, 'stat_2' => str_contains($expected, '/') ? 'dex' : 'n/a'] + $skill];
	$saved = saveSheet($sheet, $form)['skills'][0];
	checkSheet(is_numeric($saved['ranks']) && is_numeric($saved['misc']), 'normalized skill');
	$sheet->load();
	ob_start();
	$sheet->showSkillsEdit();
	preg_match('/class="skill_total lrBuffer shortNum">(.+)<\/span>/', ob_get_clean(), $total);
	checkSheet(strip_tags($total[1]) === $expected, 'skill total ' . $expected);
}
$before = DB::$row;
foreach (['ranks', 'misc'] as $field) {
	$form['skills'] = [[$field => 'abc'] + $skill];
	try {
		saveSheet($sheet, $form);
		throw new RuntimeException('Accepted invalid ' . $field);
	} catch (InvalidArgumentException $e) {
		checkSheet(DB::$row === $before, 'skill rejection wrote data');
	}
}
echo "PASS: Spycraft 2 skills\n";
