<?
	class customCharacter extends Character {
		const SYSTEM = 'custom';

		protected $name = '';
		protected $notes = '';

		public function save($bypass = false) {
			if (!$bypass) {
				$data = (array) ($_POST['character'] ?? $_POST);
				// Missing fields keep their loaded values. Empty strings clear them.
				if (is_string($data['name'] ?? null)) {
					$this->setName($data['name']);
				}
				if (is_string($data['notes'] ?? null)) {
					$this->setNotes($data['notes']);
				}
			}

			parent::save();
		}
	}
?>
