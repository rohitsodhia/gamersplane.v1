<?
	class RollFactory {
		private static $systemMap = array('basic' => 'Basic', 'starwarsffg' => 'StarWarsFFG', 'fate' => 'Fate', 'fengshui' => 'FengShui', 'tor' => 'Tor');

		private function __construct() { }

		public static function getRoll($type) {
			if (!array_key_exists($type, self::$systemMap))
				return false;

			if (class_exists($type.'Roll'))
				$classname = $type.'Roll';
			elseif (class_exists(self::$systemMap[$type].'Roll'))
				$classname = $this->systemMap[$type].'Roll';
			else
				throw new Exception('Invalid type');
			return new $classname();
		}
	}
?>
