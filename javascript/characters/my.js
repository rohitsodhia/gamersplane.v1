app.controller('myCharacters', ['$scope', '$http', '$sce', '$timeout', '$filter', 'CurrentUser', 'CharactersService', 'SystemsService', function ($scope, $http, $sce, $timeout, $filter, CurrentUser, CharactersService, SystemsService) {
	$scope.characters = [];
	$scope.library = [];
	$scope.systems = [];
	$scope.loadingSystems = true;
	$scope.charTypes = ['PC', 'NPC', 'Mob'];
	$scope.newChar = { 'label': '', 'system': '', 'charType': '' };
	$scope.editing = {
		'characterID': null,
		'new': {
			'label': '',
			'cCharType': ''
		}
	};
	$scope.deleting = null;
	$scope.activeRequests = [];
	$scope.pagination = { numItems: 0, itemsPerPage: 25 };
	$scope.filter = { search: '' };

	$scope.$emit('pageLoading');
	CurrentUser.load().then(function () {
		CharactersService.getMy({ 'library': true }).then(function (data) {
			$scope.$emit('pageLoading');
			$scope.characters = typeof data.characters != 'undefined' ? data.characters : null;
			$scope.library = typeof data.library != 'undefined' ? data.library : null;
			$scope.pagination.numItems = $scope.characters.length;
		});
		$scope.loadSystems = function () {
			$scope.loadingSystems = true;
			$scope.systems = [];
			return SystemsService.get().then(function (data) {
				if (!data || !Array.isArray(data.systems)) return;
				data.systems.forEach(function (system) {
					if (system && system.has_char_sheet && system.id && system.name) {
						$scope.systems.push({ value: system.id, display: system.name });
					}
				});
			}, angular.noop).finally(function () {
				$scope.loadingSystems = false;
			});
		};
		$scope.loadSystems();

		$scope.editBasic = function (character) {
			$scope.editing.characterID = character.characterID;
			$scope.editing.new.label = character.label;
			$scope.editing.new.cCharType = character.charType;
		};
		$scope.updateCharType = function (character, type) {
			$scope.editing.new.cCharType = type;
		};
		$scope.saveEdit = function (character) {
			CharactersService.saveBasic({
				'characterID': character.characterID,
				'label': $scope.editing.new.label,
				'charType': $scope.editing.new.cCharType
			}).then(function (data) {
				if (data.success) {
					character.label = $scope.editing.new.label;
					character.charType = $scope.editing.new.cCharType;
					$scope.editing = {
						'characterID': null,
						'new': {
							'label': '',
							'cCharType': ''
						}
					};
				}
			});
		};
		$scope.cancelEditing = function (character) {
			$scope.editing = {
				'characterID': null,
				'new': {
					'label': '',
					'cCharType': ''
				}
			};
		};

		$scope.toggleLibrary = function (character, library) {
			CharactersService.toggleLibrary(character.characterID).then(function (data) {
				if (data.success)
					character.inLibrary = data.state;
			});
		};

		$scope.deleteChar = function (character) {
			$scope.deleting = character.characterID;
		};
		$scope.confirmDelete = function (character) {
			CharactersService.delete({
				'characterID': character.characterID,
			}).then(function (data) {
				if (data.success) {
					$scope.deleting = null;
					index = $scope.characters.indexOf(character);
					$scope.characters.splice(index, 1);
				}
			});
		};
		$scope.cancelDeleting = function (character) {
			$scope.deleting = null;
		};

		$scope.unfavorite = function (character) {
			CharactersService.toggleFavorite(character.characterID).then(function (data) {
				removeEle($scope.library, character);
			});
		};

		$scope.setSystem = function (search, system) {
			// Clearing the combobox can leave its previous ID behind.
			$scope.newChar.system = $scope.systems.some(function (option) {
				return option.value === system && decodeHTML(option.display).toLowerCase() === (search || '').toLowerCase();
			}) ? system : '';
		};
		$scope.createChar = function () {
			if ($scope.creating || $scope.loadingSystems || !$scope.systems.length) return;
			var data = copyObject($scope.newChar);
			data.label = data.label.trim();
			if (!data.label) {
				$scope.createError = 'Enter a character label.';
				return;
			}
			if (!data.system) {
				$scope.createError = 'Choose a system from the list.';
				return;
			}
			$scope.createError = '';
			$scope.creating = true;
			function creationFailed(response) {
				var errors = response && Array.isArray(response.errors) ? response.errors : [];
				if (errors.indexOf('invalidLabel') !== -1) {
					$scope.createError = 'Enter a different character label.';
				} else if (errors.indexOf('invalidSystem') !== -1) {
					$scope.createError = 'Choose a valid system from the list.';
				} else {
					$scope.createError = 'Could not confirm character creation. Check My Characters before trying again.';
				}
				$scope.creating = false;
			}
			return CharactersService.new(data).then(function (result) {
				if (result && result.success && result.system && result.characterID) {
					window.location.href = '/characters/' + result.system + '/' + result.characterID + '/edit/';
				} else {
					creationFailed(result);
				}
			}, function (response) {
				creationFailed(response && response.data);
			});
		};

		$scope.$watch(function () { return $scope.filter.search; }, function () {
			$scope.pagination.numItems = $filter('filter')($scope.characters, { $: $scope.filter.search }).length;
			$scope.pagination.current = 1;
		});

	});
}]);
