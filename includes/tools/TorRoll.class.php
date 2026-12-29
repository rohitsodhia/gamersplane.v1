<?php
class TorRoll extends Roll {
	const MODES = ['normal' => 'Normal', 'favored' => 'Favored', 'ill' => 'Ill-favored'];
	const SIDES = ['hero' => 'Hero', 'miserable' => 'Miserable hero', 'adversary' => 'Adversary'];
	const MAX_DICE = 12;

	private $count;
	private $options;
	private $result;

	function __construct() {}

	function newRoll($diceString, $options = []) {
		$this->count = max(0, min(self::MAX_DICE, (int)$diceString));
		$tn = (int)($options['tn'] ?? 0);
		$this->options = [
			'mode' => in_array($options['mode'] ?? null, array_keys(self::MODES), true) ? $options['mode'] : 'normal',
			'side' => in_array($options['side'] ?? null, array_keys(self::SIDES), true) ? $options['side'] : 'hero',
			'weary' => !empty($options['weary']),
			'tn' => $tn > 0 ? min(99, $tn) : null
		];
		$this->rolls = [];
		$this->result = null;
	}

	function roll() {
		$feat = new BasicDie(12);
		$success = new BasicDie(6);
		$faces = [$feat->roll()];
		if ($this->options['mode'] !== 'normal') $faces[] = $feat->roll();
		$dice = [];
		for ($i = 0; $i < $this->count; $i++) $dice[] = $success->roll();
		$this->resolve($faces, $dice);
	}

	// Rank the automatic face above 10 and the other symbol below 1.
	// Neither symbol contributes points to the numeric total.
	protected function resolve($faces, $dice) {
		$this->rolls = ['feat' => $faces, 'success' => $dice];
		$autoFace = $this->options['side'] === 'adversary' ? 11 : 12;
		$rank = static function ($face) use ($autoFace) {
			return $face === $autoFace ? 11 : ($face > 10 ? 0 : $face);
		};
		$keep = 0;
		if (isset($faces[1])) {
			$compare = $rank($faces[1]) <=> $rank($faces[0]);
			if ($compare === ($this->options['mode'] === 'favored' ? 1 : -1)) $keep = 1;
		}
		$face = $faces[$keep];
		$automatic = $face === $autoFace;
		$failure = $face === 11 && $this->options['side'] === 'miserable';
		$total = $face <= 10 ? $face : 0;
		$icons = 0;
		foreach ($dice as $die) {
			if (!$this->options['weary'] || $die > 3) $total += $die;
			if ($die === 6) $icons++;
		}
		$tn = $this->options['tn'];
		$outcome = null;
		if ($failure) $outcome = 'Automatic failure';
		elseif ($automatic || ($tn !== null && $total >= $tn)) {
			$outcome = ['Success', 'Great success', 'Extraordinary success'][min(2, $icons)];
		} elseif ($tn !== null) $outcome = 'Failure';
		$this->result = compact('keep', 'automatic', 'total', 'icons', 'outcome');
	}

	function getResults() {
		return $this->result;
	}

	function forumSave($postID) {
		global $mysql;
		$save = $mysql->prepare("INSERT INTO rolls SET postID = ?, type = 'tor', reason = ?, roll = ?,
			indivRolls = ?, results = ?, visibility = ?, extras = '2e'");
		$save->execute([$postID, $this->reason, $this->count,
			json_encode(['options' => $this->options, 'faces' => $this->rolls]),
			json_encode($this->result), $this->visibility]);
	}

	function forumLoad($row) {
		$this->rollID = $row['rollID'];
		$this->setReason($row['reason']);
		$this->setVisibility($row['visibility']);
		$data = json_decode($row['indivRolls'], true);
		$this->newRoll($row['roll'], $data['options']);
		$this->rolls = $data['faces'];
		$this->result = json_decode($row['results'], true);
	}

	function showHTML($showAll = false) {
		if (!$this->result) return;
		$vis = (int)$this->visibility;
		$opts = $this->options;
		$summary = [self::SIDES[$opts['side']], self::MODES[$opts['mode']],
			count($this->rolls['feat']).'d12 + '.$this->count.'d6'];
		if ($opts['weary']) $summary[] = 'Weary';
		if ($opts['tn']) $summary[] = 'TN '.$opts['tn'];
		echo '<div class="roll torRoll"><p class="rollString">';
		if ($showAll && $vis) echo '<span class="hidden">'.$this->visText[$vis].'</span> ';
		if ($showAll || $vis <= 2) {
			if ($this->reason !== '') echo '<strong>'.htmlspecialchars($this->reason, ENT_QUOTES, 'UTF-8').'</strong>';
		}
		else echo 'Secret Roll';
		if ($showAll || in_array($vis, [0, 1, 4], true)) {
			if ((!$showAll && $vis === 4) || $this->reason !== '') echo ' · ';
			echo '<span class="torSummary">The One Ring 2e · '.implode(' · ', $summary).'</span>';
		}
		echo '</p>';
		if ($showAll || $vis === 0 || $vis === 4) {
			$result = $this->result;
			$faces = $this->rolls;
			require __DIR__.'/tor-result.php';
		}
		echo '</div>';
	}
}
