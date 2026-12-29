<?php
require __DIR__ . '/spycraft2-fixture.php';

// #307. Use the editor's actual field names, including the empty placeholder row.
ob_start();
$sheet->showArmorEdit(1);
preg_match_all('/name="armor\[0\]\[(\w+)\]"/', ob_get_clean(), $fields);
checkSheet(count($fields[1]) === 8, 'armor field names');
$empty = array_fill_keys($fields[1], '');
$vest = ['name' => 'Vest', 'reduction' => '2', 'resist' => '0', 'notes' => 'Size "M"'] + $empty;
$coat = ['name' => 'Coat', 'reduction' => '0', 'check' => '-1'] + $empty;
$form['armor'] = [$vest, 3 => $coat, 4 => $empty];
checkSheet(saveSheet($sheet, $form)['armor'] == [$vest, $coat], 'armor save');
$form['notes'] = 'Changed';
checkSheet(saveSheet($sheet, $form)['armor'] == [$vest, $coat], 'armor resave');
$before = DB::$row;
foreach ([['armor' => [['name' => 'Vest']]], ['armor' => [['resist' => '0'] + $empty]], ['armors' => [2 => ['dc' => '2']]]] as $invalid) {
	try {
		saveSheet($sheet, $invalid + $form);
		throw new RuntimeException('Accepted incomplete armor');
	} catch (InvalidArgumentException $e) {
		checkSheet(DB::$row === $before, 'armor rejection wrote data');
	}
}
$form['armor'] = [3 => ['name' => 'Coat', 'notes' => '']];
$form['armors'] = [3 => array_diff_key($coat, $form['armor'][3])];
checkSheet(saveSheet($sheet, $form)['armor'] == [$coat], 'legacy armor and deletion');
unset($form['armor'], $form['armors']);
checkSheet(saveSheet($sheet, $form)['armor'] === [], 'delete final armor');
echo "PASS: Spycraft 2 armor\n";
