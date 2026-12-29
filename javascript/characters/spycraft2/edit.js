$(function() {
	// The shared d20 sumRow assumes integer inputs and a single active total.
	function updateSkill() {
		var $row = $(this).closest('.skill');
		var $stats = $row.find('.skill_stat select');
		var base = (Number($row.find('.skill_ranks').val()) || 0) + (Number($row.find('.skill_misc').val()) || 0);
		var second = $stats.eq(1).val();
		$row.find('.skill_total_1').text(showSign(base + statBonus[$stats.eq(0).val()]));
		$row.find('.skill_total_2').text(second === 'n/a' ? '' : '/' + showSign(base + statBonus[second]));
	}

	$('#skills').on('input change', '.skill_ranks, .skill_misc, .skill_stat select', updateSkill);
	$('.stat').on('blur', function () {
		$('#skills .skill').each(updateSkill);
	});

	var nextFocusCount = 1;

	$('#focuses').on('click', '.focus_remove', function (e) {
		e.preventDefault();

		$(this).parent().remove();
		if (!$('#focusList .focus').length) $('#addFocus').click();
	}).on('click', '#addFocus', function (e) {
		e.preventDefault();

		nextFocusCount += 1;
		$.post('/characters/ajax/spycraft2/addFocus/', { key: nextFocusCount }, function (data) {
			var $newFocus = $(data);
			var $name = $newFocus.appendTo('#focusList').prettify().find('.focus_name').placeholder();
			$name.autocomplete('/characters/ajax/autocomplete/', { type: 'focus', characterID: characterID, system: system });
			$name.focus();
		});
	}).on('click', '.focus_notesLink', function(e) {
		e.preventDefault();

		$(this).siblings('textarea').slideToggle();
	});

	nextFocusCount = $('#focusList .focus').length;
	$('.focus_name').placeholder().autocomplete('/characters/ajax/autocomplete/', { type: 'focus', characterID: characterID, system: system });
});