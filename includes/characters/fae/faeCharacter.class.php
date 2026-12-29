<?
	class faeCharacter extends Character {
		const SYSTEM = 'fae';

		protected $fatePoints = ['current' => 3, 'refresh' => 0];
		protected $highConcept = '';
		protected $trouble = '';
		protected $aspects = [];
		protected $approaches = [];
		protected $stunts = [];
		protected $stress = 0;
		protected $consequences = [];

		public function __construct($characterID = null, $userID = null) {
			foreach (fae_consts::getApproaches() as $approach) {
				$this->approaches[$approach] = 0;
			}
			for ($count = 2; $count <= 6; $count += 2) {
				$this->consequences[$count] = '';
			}
			parent::__construct($characterID, $userID);
		}

		public function setFatePoints($key, $value) {
			if (array_key_exists($key, $this->fatePoints)) {
				$this->fatePoints[$key] = intval($value);
			} else {
				return false;
			}
		}

		public function setHighConcept($highConcept) {
			$this->highConcept = sanitizeString($highConcept);
		}

		public function setTrouble($trouble) {
			$this->trouble = sanitizeString($trouble);
		}

		public function addAspect($aspect) {
			if (strlen($aspect->name)) {
				$this->aspects[] = sanitizeString($aspect->name);
			}
		}

		public function setApproaches($key, $value) {
			if (array_key_exists($key, $this->approaches)) {
				$this->approaches[$key] = intval($value);
			} else {
				return false;
			}
		}

		public function addStunt($stunt) {
			if (strlen($stunt->name)) {
				$this->stunts[] = sanitizeString($stunt->name);
			}
		}

		public function setStress($value) {
			if ($value >= 0 && $value <= 3) {
				$this->stress = (int) $value;
			} else {
				$this->stress = 0;
			}
		}

		public function setConsequences($level, $consequences) {
			$level = (int) $level;
			if (in_array($level, [2, 4, 6])) {
				$this->consequences[$level] = sanitizeString($consequences);
			}
		}

		public function save($bypass = false) {
			$data = $_POST['character'] ?? null;
			if (is_object($data) && !$bypass && !isset($data->create)) {
				$this->applyEditorFields($data, [
					'name' => 'setName',
					'highConcept' => 'setHighConcept',
					'trouble' => 'setTrouble',
					'notes' => 'setNotes',
				], [
					'aspects' => 'addAspect',
					'stunts' => 'addStunt',
				]);
				if (isset($data->fatePoints->current)) {
					$this->setFatePoints('current', $data->fatePoints->current);
				}
				if (isset($data->fatePoints->refresh)) {
					$this->setFatePoints('refresh', $data->fatePoints->refresh);
				}
				foreach ($data->approaches ?? [] as $approach => $value) {
					$this->setApproaches($approach, max(0, (int) $value));
				}
				if (isset($data->stress)) {
					$this->setStress($data->stress);
				}
				foreach ($data->consequences ?? [] as $level => $consequence) {
					$this->setConsequences($level, $consequence);
				}
			}

			parent::save();
		}
	}
?>
