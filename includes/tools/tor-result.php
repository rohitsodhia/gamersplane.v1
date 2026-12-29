<?php
// Each face has a text equivalent, including the reason it was set aside.
$die = static function ($value, $feat, $ignored) {
	$label = $feat ? ([11 => 'Eye of Sauron', 12 => 'Gandalf rune'][$value] ?? 'Feat '.$value)
		: 'Success die '.$value.($value === 6 ? ', one Success icon' : '');
	if ($ignored) $label .= $feat ? ', discarded' : ', counts as zero';
	?>
	<span class="torDie<?= $feat ? ' torFeat' : '' ?><?= $ignored ? ' torIgnored' : '' ?>" role="img" aria-label="<?= $label ?>" title="<?= $label ?>">
		<svg viewBox="0 0 64 64" aria-hidden="true">
			<?php if ($feat) { ?>
				<path class="torBody" d="M30 2Q32 1 34 2L59 16Q61 17 61 20V44Q61 47 58 49L34 62Q32 63 30 62L6 49Q3 47 3 44V20Q3 17 6 16Z"/>
				<path fill="#fff" opacity=".19" d="M4 18L32 2L60 18L53 24L32 9L11 24Z"/>
				<path fill="#180900" opacity=".19" d="M3 19L11 24L19 49H45L53 24L61 19V46L32 62L3 46Z"/>
				<path d="M32 9L53 24L45 49H19L11 24Z M3 46L19 49M61 46L45 49M32 9V2" class="torEdge"/>
			<?php } else { ?>
				<rect class="torBody" x="2" y="2" width="60" height="60" rx="10"/>
				<rect class="torEdge" x="6" y="6" width="52" height="52" rx="7"/>
			<?php } ?>
			<?php if ($value === 11) { ?>
				<path d="M15 33Q32 13 49 33Q32 51 15 33ZM19 33Q32 44 45 33Q32 20 19 33Z" fill-rule="evenodd"/>
				<path d="M32 21Q40 33 32 44Q24 33 32 21ZM19 29L17 23L24 27ZM45 29L47 23L40 27ZM23 39L20 43L27 40ZM41 39L44 43L37 40Z"/>
			<?php } elseif ($value === 12) { ?>
				<!-- Draw ᚠ as strokes so it also works without a Runic font. -->
				<g class="torRune">
					<path d="M28 22V39 M28 29Q34 25 36 20 M28 35Q40 27 42 21" fill="none" stroke="currentColor" stroke-width="3.3" stroke-linecap="round"/>
					<circle cx="28" cy="16.5" r="2.3"/>
					<circle cx="28" cy="44.5" r="2.3"/>
					<circle cx="20" cy="31" r="2.3"/>
					<circle cx="40" cy="33" r="2.3"/>
				</g>
			<?php } elseif (!$feat && $value === 6) { ?>
				<text x="29" y="44" text-anchor="middle" font-size="39">6</text>
				<!-- Elvish numeral one, the Success icon. -->
				<path class="torSuccessIcon" d="M39 14Q41 11 45 12Q50 13 54 11Q53 15 47 15C41 17 42 24 47 23Q50 23 50 19Q55 18 53 22C50 29 36 27 40 18L42 15Z"/>
			<?php } else { ?>
				<text x="32" y="<?= $feat ? 40 : 42 ?>" text-anchor="middle" font-size="<?= $feat ? ($value === 10 ? 25 : 30) : 39 ?>" class="<?= !$feat && $value <= 3 ? 'torOutline' : '' ?>"><?= $value ?></text>
			<?php } ?>
		</svg>
		<?php if ($ignored) { ?><small><?= $feat ? 'drop' : '0' ?></small><?php } ?>
	</span>
	<?php
};
?>
<div class="torPool<?= $opts['side'] === 'adversary' ? ' torDark' : '' ?>">
	<div class="torGroup">
		<?php foreach ($faces['feat'] as $i => $value) $die($value, true, $i !== $result['keep']); ?>
	</div>
	<?php foreach ($faces['success'] as $value) $die($value, false, $opts['weary'] && $value <= 3); ?>
</div>
<div class="torOutcome">
	<?php if ($result['automatic']) { ?>
		<strong>Automatic success</strong><?= $result['icons'] ? ' · '.$result['outcome'] : '' ?>
	<?php } else { ?>
		<?php if ($result['outcome']) { ?><strong><?= $result['outcome'] ?></strong> · <?php } ?>
		Total <?= $result['total'] ?>
	<?php } ?>
	· <?= $result['icons'] ?> Success icon<?= $result['icons'] === 1 ? '' : 's' ?>
</div>
