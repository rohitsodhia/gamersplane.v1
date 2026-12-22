<?php
// Shared by the standalone tool and each independently numbered forum row.
function torControls($index = null, $data = null) {
	$forum = $index !== null;
	$prefix = 'rolls['.(int)$index.']';
	$options = $forum ? $prefix.'[options]' : 'options';
	$values = (array)($data->options ?? []);
	?>
	<div class="torControls">
		<?php if ($forum) { ?>
			<input type="hidden" name="<?= $prefix ?>[type]" value="tor">
			<input type="hidden" name="<?= $prefix ?>[modifier]" value="0">
			<label class="torReason">Reason
				<input type="text" name="<?= $prefix ?>[reason]" maxlength="100" value="<?= htmlspecialchars($data->reason ?? '', ENT_QUOTES, 'UTF-8') ?>">
			</label>
		<?php } ?>
		<label>Success dice
			<input name="<?= $forum ? $prefix.'[roll]' : 'dice' ?>" type="number" min="0" max="<?= TorRoll::MAX_DICE ?>" required value="<?= (int)($data->roll ?? 2) ?>">
		</label>
		<?php foreach (['mode' => ['Feat die', TorRoll::MODES], 'side' => ['Roll as', TorRoll::SIDES]] as $key => [$label, $choices]) { ?>
			<label><?= $label ?>
				<select class="notPretty" name="<?= $options ?>[<?= $key ?>]">
					<?php foreach ($choices as $keyValue => $name) { ?>
						<option value="<?= $keyValue ?>"<?= ($values[$key] ?? null) === $keyValue ? ' selected' : '' ?>><?= $name ?></option>
					<?php } ?>
				</select>
			</label>
		<?php } ?>
		<label>Target number
			<input type="number" min="1" max="99" placeholder="Optional" name="<?= $options ?>[tn]" value="<?= empty($values['tn']) ? '' : (int)$values['tn'] ?>">
		</label>
		<label class="torWeary"><input class="notPretty" type="checkbox" name="<?= $options ?>[weary]" value="1"<?= empty($values['weary']) ? '' : ' checked' ?>> Weary</label>
		<?php if ($forum) { ?>
			<label>Visibility
				<select class="notPretty" name="<?= $prefix ?>[visibility]">
					<?php foreach (['Hide Nothing', 'Hide Roll/Result', 'Hide Dice &amp; Roll', 'Hide Everything', 'Hide Reason'] as $id => $label) { ?>
						<option value="<?= $id ?>"<?= (int)($data->visibility ?? 0) === $id ? ' selected' : '' ?>><?= $label ?></option>
					<?php } ?>
				</select>
			</label>
		<?php } ?>
	</div>
	<?php
}
