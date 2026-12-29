<?php if ($section === 'skills') { ?>
	<div class="tr labelTR">
		<label class="medText">Skill</label>
		<label class="skill_stat alignCenter lrBuffer">Stat</label>
		<label class="shortNum alignCenter lrBuffer">Rank</label>
		<label class="shortNum alignCenter lrBuffer">Career</label>
	</div>
<?php
	$sheet->displaySkills();
} elseif ($section === 'talents') {
	$sheet->displayTalents();
} elseif ($section === 'weapons') {
	$sheet->displayWeapons();
} else {
	$getter = ['items' => 'getItems', 'motivations' => 'getMotivations', 'obligations' => 'getObligations', 'notes' => 'getNotes'][$section];
	echo BBCode2Html($sheet->$getter(true));
}
?>
