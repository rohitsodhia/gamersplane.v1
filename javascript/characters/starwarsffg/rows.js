(function () {
	var removeDialog = $('<dialog aria-label="Confirm removal"><form method="dialog"><p></p><button value="cancel" autofocus>Cancel</button> <button value="remove">Remove</button></form></dialog>')[0];
	window.setupFfgRows = function ($list, type) {
		function refresh() {
			var $rows = $list.children('.' + type);
			$rows.each(function (index) {
				var $row = $(this);
				if (!$row.children('.ffgControls').length) {
					var $controls = $('<span class="ffgControls"></span>');
					if (type === 'talent') {
						$row.find('.talent_notesLink').remove();
						$('<button type="button" class="ffgControl ffgNotes" title="Talent notes" aria-label="Talent notes" aria-expanded="false"><i class="ra ra-quill-ink" aria-hidden="true"></i></button>').appendTo($controls);
					}
					['up', 'down', 'delete'].forEach(function (action) {
						var label = action === 'delete' ? 'Delete ' + type : 'Move ' + type + ' ' + action;
						$('<button type="button" class="ffgControl"></button>').attr({ 'data-action': action, title: label, 'aria-label': label })
							.append($('<span aria-hidden="true" class="sprite"></span>').addClass(action === 'delete' ? 'cross' : action + 'Arrow')).appendTo($controls);
					});
					if (type === 'weapon') $row.find('a.remove').parent().remove();
					else $row.find('.' + type + '_remove').remove();
					$row.append($controls);
				}
				$row.find('[data-action="up"]').prop('disabled', index === 0);
				$row.find('[data-action="down"]').prop('disabled', index === $rows.length - 1);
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
				var $name = $row.find('input[name$="[name]"]');
				var name = $name.hasClass('default') ? '' : ($name.val() || '').trim();
				removeDialog.returnValue = '';
				$(removeDialog).find('p').text(name ? 'Remove the ' + type + ' \u201c' + name + '\u201d?' : 'Remove this ' + type + '?');
				$(removeDialog).off('close').one('close', function () {
					if (this.returnValue !== 'remove') return;
					var $focusRow = $row.next('.' + type);
					if (!$focusRow.length) $focusRow = $row.prev('.' + type);
					$row.remove();
					refresh();
					if (type === 'talent' && !$list.hasClass('ffgRows') && !$list.children('.talent').length) $('#addTalent').click();
					if ($focusRow.length) $focusRow.find('.ffgControl').last().focus();
					else $list.closest('#skills, #talents, #weapons').find('.addItem, #addTalent, #addWeapon, .ffgAdd').focus();
				});
				if (!removeDialog.isConnected) document.body.appendChild(removeDialog);
				removeDialog.showModal();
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
		if (!$list.length) return;
		var observer = new MutationObserver(refresh);
		observer.observe($list[0], { childList: true });
		refresh();
		return function () { observer.disconnect(); };
	};
})();
