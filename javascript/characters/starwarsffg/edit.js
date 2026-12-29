$(function () {
	setupFfgRows($('#skillList'), 'skill');
	setupFfgRows($('#talentList'), 'talent');
	setupFfgRows($('#weapons > .hbMargined'), 'weapon');

	if ($('#talents').length) {
		var nextTalentCount = 0;
		$('#talentList input[name]').each(function () {
			var match = this.name.match(/^talents\[(\d+)\]/);
			if (match) nextTalentCount = Math.max(nextTalentCount, Number(match[1]));
		});
		$('#addTalent').on('click', function (e) {
			e.preventDefault();
			$.post('/characters/ajax/starwarsffg/addTalent/', { key: ++nextTalentCount }, function (data) {
				var $name = $(data).appendTo('#talentList').find('.talent_name').placeholder();
				$name.autocomplete('/characters/ajax/autocomplete/', { type: 'talent', characterID: characterID, system: system });
				$name.focus();
			});
		});
		$('.talent_name').placeholder().each(function () {
			$(this).autocomplete('/characters/ajax/autocomplete/', { type: 'talent', characterID: characterID, system: system });
		});
	}
});
