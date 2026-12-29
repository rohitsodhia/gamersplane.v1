<?
	class shadowrun5Character extends Character {
		const SYSTEM = 'shadowrun5';

		protected $metatype = '';
		protected $reputation = ['street' => 0, 'notoriety' => 0, 'public' => 0];
		protected $karma = ['spent' => 0, 'total' => 0];
		protected $stats = [
			'body' => 0,
			'agility' => 0,
			'reaction' => 0,
			'strength' => 0,
			'willpower' => 0,
			'logic' => 0,
			'intuition' => 0,
			'charisma' => 0,
			'edge' => 0,
			'essence' => 0,
			'mag_res' => 0,
			'initiative' => 0,
			'matrix_initiative' => 0,
			'astral_initiative' => 0
		];
		protected $limits = ['physical' => 0, 'mental' => 0, 'social' => 0];
		protected $damage = ['physical' => ['modify' => 0, 'current' => 0, 'overflow' => 0], 'stun' => ['modify' => 0, 'current' => 0]];
		protected $skills = [];
		protected $qualities = [];
		protected $contacts = [];
		protected $weapons = ['ranged' => [], 'melee' => []];
		protected $armor = [];
		protected $cyberdeck = ['model' => '', 'rating' => 0, 'attack' => 0, 'sleaze' => 0, 'data' => 0, 'firewall' => 0, 'programs' => [], 'condition' => 0, 'notes' => ''];
		protected $augmentations = [];
		protected $sprcf = [];
		protected $powers = [];
		protected $gear = [];

		public function setMetatype($value) {
			$this->metatype = sanitizeString($value);
		}

		public function setReputation($rep, $value = 0) {
			if (array_key_exists($rep, $this->reputation) && (int) $value >= 0) {
				$this->reputation[$rep] = (int) $value;
			} else {
				return false;
			}
		}

		public function setKarma($key, $value = 0) {
			if (array_key_exists($key, $this->karma) && (int) $value >= 0) {
				$this->karma[$key] = (int) $value;
			} else {
				return false;
			}
		}

		public function setStat($stat, $value = 0) {
			$value = (float) $value;
			if (array_key_exists($stat, $this->stats) && $value >= 0) {
				$this->stats[$stat] = $value;
			} else {
				return false;
			}
		}

		public function setLimit($limit, $value) {
			$value = (int) $value;
			if (array_key_exists($limit, $this->limits) && $value >= 0) {
				$this->limits[$limit] = $value;
			} else {
				return false;
			}
		}

		public function setDamage($damage, $type, $value = 0) {
			if (array_key_exists($damage, $this->damage) && array_key_exists($type, $this->damage[$damage])) {
				$this->damage[$damage][$type] = (int) $value;
			} else {
				return false;
			}
		}

		public function addSkill($skill) {
			if (strlen($skill->name) && (int) $skill->rating > 0 && ($skill->type == 'a' || $skill->type == 'k')) {
				characters::newItemized('skill', $skill->name, $this::SYSTEM);
				$this->skills[] = [
					'name' => sanitizeString($skill->name),
					'rating' => (int) $skill->rating,
					'type' => $skill->type
				];
			}
		}

		public function addQuality($quality) {
			if (strlen($quality->name) && ($quality->type == 'p' || $quality->type == 'n')) {
				characters::newItemized('quality', $quality->name, $this::SYSTEM);
				$this->qualities[] = [
					'name' => sanitizeString($quality->name),
					'notes' => sanitizeString($quality->notes),
					'type' => $quality->type
				];
			}
		}

		public function addContact($contact) {
			if (strlen($contact->name))
				$this->contacts[] = [
					'name' => sanitizeString($contact->name),
					'loyalty' => (int) $contact->loyalty >= 0?(int) $contact->loyalty:0,
					'connection' => (int) $contact->connection >= 0?(int) $contact->connection:0,
					'notes' => sanitizeString($contact->notes)
				];
		}

		public function addWeapon($type, $weapon) {
			if ($type == 'ranged' && strlen($weapon->name) && strlen($weapon->damage))
				$this->weapons['ranged'][] = [
					'name' => sanitizeString($weapon->name),
					'damage' => sanitizeString($weapon->damage),
					'accuracy' => sanitizeString($weapon->accuracy),
					'ap' => (int) $weapon->ap,
					'mode' => sanitizeString($weapon->mode),
					'rc' => (int) $weapon->rc,
					'ammo' => sanitizeString($weapon->ammo),
					'notes' => sanitizeString($weapon->notes)
				];
			elseif ($type == 'melee' && strlen($weapon->name) && strlen($weapon->damage))
				$this->weapons['melee'][] = [
					'name' => sanitizeString($weapon->name),
					'damage' => sanitizeString($weapon->damage),
					'accuracy' => sanitizeString($weapon->accuracy),
					'ap' => (int) $weapon->ap,
					'reach' => (int) $weapon->reach,
					'notes' => sanitizeString($weapon->notes)
				];
		}

		public function addArmor($armor) {
			if (strlen($armor->name))
				$this->armor[] = [
					'name' => sanitizeString($armor->name),
					'rating' => (int) $armor->rating >= 0?(int) $armor->rating:0,
					'notes' => sanitizeString($armor->notes)
				];
		}

		public function setCyberdeck($key, $value) {
			if (array_key_exists($key, $this->cyberdeck)) {
				if ($key == 'model' || $key == 'notes')
					$this->cyberdeck[$key] = sanitizeString($value);
				else
					$this->cyberdeck[$key] = intval($value) >= 0?intval($value):0;
			}
		}

		public function addProgram($program) {
			if (strlen($program->name)) {
				characters::newItemized('program', $program->name, $this::SYSTEM);
				$this->cyberdeck['programs'][] = [
					'name' => sanitizeString($program->name),
					'notes' => sanitizeString($program->notes)
				];
			}
		}

		public function addAugmentation($augmentation) {
			if (strlen($augmentation->name)) {
				characters::newItemized('augmentation', sanitizeString($augmentation->name), $this::SYSTEM);
				$this->augmentations[] = [
					'name' => sanitizeString($augmentation->name),
					'rating' => (int) $augmentation->rating >= 0?(int) $augmentation->rating:0,
					'notes' => sanitizeString($augmentation->notes),
					'essence' => (float) $augmentation->essence >= 0?(float) $augmentation->essence:0,
				];
			}
		}

		public function addSPRCF($sprcf) {
			if (strlen($sprcf->name)) {
				characters::newItemized('sprcf', sanitizeString($sprcf->name), $this::SYSTEM);
				$this->sprcf[] = [
					'name' => sanitizeString($sprcf->name),
					'tt' => sanitizeString($sprcf->tt),
					'range' => sanitizeString($sprcf->range),
					'duration' => sanitizeString($sprcf->duration),
					'drain' => sanitizeString($sprcf->drain),
					'notes' => sanitizeString($sprcf->notes)
				];
			}
		}

		public function addPower($power) {
			if (strlen($power->name)) {
				characters::newItemized('power', sanitizeString($power->name), $this::SYSTEM);
				$this->powers[] = [
					'name' => sanitizeString($power->name),
					'rating' => (int) $power->rating >= 0?(int) $power->rating:0,
					'notes' => sanitizeString($power->notes)
				];
			}
		}

		public function addGear($gear) {
			if (strlen($gear->name))
				$this->gear[] = [
					'name' => sanitizeString($gear->name),
					'rating' => (int) $gear->rating >= 0?(int) $gear->rating:0,
					'notes' => sanitizeString($gear->notes)
				];
		}

		public function save($bypass = false) {
			$data = $_POST['character'] ?? null;
			if (is_object($data) && !$bypass) {
				$this->applyEditorFields($data, [
					'name' => 'setName',
					'metatype' => 'setMetatype',
					'notes' => 'setNotes',
				], [
					'skills' => 'addSkill',
					'qualities' => 'addQuality',
					'contacts' => 'addContact',
					'armor' => 'addArmor',
					'augmentations' => 'addAugmentation',
					'sprcf' => 'addSPRCF',
					'powers' => 'addPower',
					'gear' => 'addGear',
				]);
				foreach ($data->reputation ?? [] as $rep => $value)
					$this->setReputation($rep, $value);
				foreach ($data->karma ?? [] as $type => $value)
					$this->setKarma($type, $value);
				foreach ($data->stats ?? [] as $stat => $value)
					$this->setStat($stat, $value);
				foreach ($data->limits ?? [] as $limit => $value)
					$this->setLimit($limit, $value);
				foreach ($data->damage->physical ?? [] as $key => $value)
					$this->setDamage('physical', $key, $value);
				foreach ($data->damage->stun ?? [] as $key => $value)
					$this->setDamage('stun', $key, $value);
				foreach (['ranged', 'melee'] as $type) {
					if (is_array($data->weapons->$type ?? null)) {
						$this->weapons[$type] = [];
						foreach ($data->weapons->$type as $weapon) {
							$this->addWeapon($type, $weapon);
						}
					}
				}
				foreach (['model', 'rating', 'attack', 'sleaze', 'data', 'firewall', 'condition', 'notes'] as $key) {
					if (isset($data->cyberdeck->$key)) {
						$this->setCyberdeck($key, $data->cyberdeck->$key);
					}
				}
				if (is_array($data->cyberdeck->programs ?? null)) {
					$this->cyberdeck['programs'] = [];
					foreach ($data->cyberdeck->programs as $program) {
						$this->addProgram($program);
					}
				}
			}

			parent::save();
		}
	}
?>
