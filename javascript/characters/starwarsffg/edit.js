$(function () {
	var removeDialog = $('<dialog aria-label="Confirm removal"><form method="dialog"><p></p><button value="cancel" autofocus>Cancel</button> <button value="remove">Remove</button></form></dialog>').appendTo(document.body)[0];

	$('#skills, #talents, #weapons').on('click', '.skill_remove, .talent_remove, .remove', function (e) {
		e.preventDefault();

		var $row = $(this).closest('.skill, .talent, .weapon');
		var $name = $row.find('input[name$="[name]"]');
		var name = $name.hasClass('default') ? '' : ($name.val() || '').trim();
		var type = $row.is('.skill') ? 'skill' : $row.is('.talent') ? 'talent' : 'weapon';
		removeDialog.returnValue = '';
		$(removeDialog).find('p').text(name ? 'Remove the ' + type + ' \u201c' + name + '\u201d?' : 'Remove this ' + type + '?');
		$(removeDialog).off('close').one('close', function () {
			if (this.returnValue !== 'remove') return;

			$row.remove();
			if (type === 'talent' && !$('#talentList .talent').length) $('#addTalent').click();
		});
		removeDialog.showModal();
	});

	if ($('#talents').length) {
		var nextTalentCount = 1;

		$('#talents').on('click', '#addTalent', function (e) {
			e.preventDefault();

			nextTalentCount += 1;
			$.post('/characters/ajax/starwarsffg/addTalent/', { key: nextTalentCount }, function (data) {
				$newTalent = $(data);
				$newTalent.appendTo('#talentList').find('.talent_name').placeholder().autocomplete('/characters/ajax/autocomplete/', { type: 'talent', characterID: characterID, system: system }).find('input').focus();
			});
		}
		$list.on('click', '.ffgControl', function (e) {
			e.preventDefault();
			var $button = $(this), $row = $button.closest('.' + type), action = $button.attr('data-action');
			if ($button.hasClass('ffgNotes')) {
				var $notes = $row.children('textarea').toggle();
				$button.attr('aria-expanded', $notes.is(':visible') ? 'true' : 'false');
				return;
			}
			if (action === 'delete') {
				var $focusRow = $row.next('.' + type);
				if (!$focusRow.length) $focusRow = $row.prev('.' + type);
				$row.remove();
				refresh();
				if ($focusRow.length) $focusRow.find('.ffgControl').last().focus();
				else $list.closest('#skills, #talents, #weapons').find('.addItem, #addTalent, #addWeapon').focus();
				return;
			}
			var $neighbor = action === 'up' ? $row.prev('.' + type) : $row.next('.' + type);
			if (!$neighbor.length) return;
			if (action === 'up') $row.insertBefore($neighbor);
			else $row.insertAfter($neighbor);
			refresh();
			// Keep keyboard focus usable when the moved button reaches a boundary.
			if ($button.prop('disabled')) $row.find('[data-action="' + (action === 'up' ? 'down' : 'up') + '"]').focus();
			else $button.focus();
		});
		if ($list.length) new MutationObserver(refresh).observe($list[0], { childList: true });
		refresh();
	}

	setupOrderedList($('#skillList'), 'skill');
	setupOrderedList($('#talentList'), 'talent');
	setupOrderedList($('#weapons > .hbMargined'), 'weapon');

	if ($('#talents').length) {
		var nextTalentCount = 0;
		$('#talentList input[name]').each(function () {
			var match = this.name.match(/^talents\[(\d+)\]/);
			if (match) nextTalentCount = Math.max(nextTalentCount, Number(match[1]));
		});
		$('#addTalent').on('click', function (e) {
			e.preventDefault();
			$.post('/characters/ajax/starwarsffg/addTalent/', { key: ++nextTalentCount }, function (data) {
				$(data).appendTo('#talentList').find('.talent_name').placeholder().autocomplete('/characters/ajax/autocomplete/', { type: 'talent', characterID: characterID, system: system }).find('input').focus();
			});
		});
		$('.talent_name').placeholder().each(function () {
			$(this).autocomplete('/characters/ajax/autocomplete/', { type: 'talent', characterID: characterID, system: system });
		});
	}
});
