<?php
// Only these seven fields can be edited from the sheet view.
class FfgSection {
	const TEXT = ['items' => 'setItems', 'motivations' => 'setMotivations', 'obligations' => 'setObligations', 'notes' => 'setNotes'];
	const ROWS = [
		'skills' => ['name', 'stat', 'rank', 'career'],
		'talents' => ['name', 'notes'],
		'weapons' => ['name', 'skill', 'damage', 'range', 'critical', 'notes']
	];

	public static function valid($section) {
		return is_string($section) && (isset(self::TEXT[$section]) || isset(self::ROWS[$section]));
	}

	public static function apply($sheet, $section, $value) {
		if (!self::valid($section)) {
			throw new InvalidArgumentException('Unknown section.');
		}
		if (isset(self::TEXT[$section])) {
			if (!is_string($value)) {
				throw new InvalidArgumentException('Expected text for this section.');
			}
			$sheet->{self::TEXT[$section]}($value);
			return;
		}

		if (!is_array($value) || !array_is_list($value)) {
			throw new InvalidArgumentException('Expected a list of rows.');
		}
		$rows = [];
		foreach ($value as $row) {
			$fields = self::ROWS[$section];
			if (!is_object($row)) {
				throw new InvalidArgumentException('Invalid row.');
			}
			$row = (array) $row;
			if (array_diff($fields, array_keys($row)) || array_diff(array_keys($row), $fields)
				|| count(array_filter($row, 'is_string')) !== count($fields)) {
				throw new InvalidArgumentException('Incomplete row. Check all fields.');
			}
			$row = array_map('trim', $row);
			$entered = $row;
			if ($section === 'skills') {
				if (!array_key_exists($row['stat'], starwarsffg_consts::getStatNames())
					|| !in_array($row['career'], ['0', '1'], true)) {
					throw new InvalidArgumentException('Check the skill stat and career selection.');
				}
				if ($row['rank'] !== '' && !ctype_digit($row['rank'])) {
					throw new InvalidArgumentException('Skill ranks must be whole numbers.');
				}
				unset($entered['stat']);
				if ($entered['career'] === '0') {
					unset($entered['career']);
				}
			}
			if (!array_filter($entered, 'strlen')) {
				continue;
			}
			if ($row['name'] === '') {
				throw new InvalidArgumentException('Give each filled row a name.');
			}
			if ($section === 'weapons' && ($row['skill'] === '' || $row['damage'] === '')) {
				throw new InvalidArgumentException('Enter a skill and damage for each weapon.');
			}
			$rows[] = $row;
		}

		$add = ['skills' => 'addSkill', 'talents' => 'addTalent', 'weapons' => 'addWeapon'][$section];
		$sheet->clearVar($section);
		foreach ($rows as $row) {
			$sheet->$add($row);
		}
	}
}
