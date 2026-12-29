<?php if (isset(FfgSection::TEXT[$section])) { ?>
	<textarea class="ffgText" aria-label="<?=ucfirst($section)?>"><?=htmlspecialchars($sheet->get()[$section] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)?></textarea>
<?php } else {
	$type = ['skills' => 'skill', 'talents' => 'talent', 'weapons' => 'weapon'][$section];
?>
<?php if ($section === 'skills') { ?>
	<div class="labelTR"><span>Skill</span><span>Stat</span><span>Rank</span><span>Career</span></div>
<?php } ?>
	<div class="ffgRows" data-type="<?=$type?>">
<?php if ($section === 'skills') {
		$sheet->showSkillsEdit();
	} elseif ($section === 'talents') {
		$sheet->showTalentsEdit();
	} else {
		$sheet->showWeaponsEdit(1);
	} ?>
	</div>
	<template><?php
	if ($section === 'skills') {
		$sheet->skillEditFormat();
	} elseif ($section === 'talents') {
		$sheet->talentEditFormat();
	} else {
		$sheet->weaponEditFormat(0);
	}
	?></template>
	<button type="button" class="ffgAdd">Add <?=ucfirst($type)?></button>
<?php } ?>
