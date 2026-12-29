$(function () {
	$('#talents').on('click', '.ffgBody .talent_notesLink', function (e) {
		e.preventDefault();
		$(this).siblings('.talent_notes').slideToggle();
	});

	if (!$('#editCharacter').length || !window.setupFfgRows) return;

	function request(section, action, data) {
		return $.ajax({
			url: location.pathname,
			type: 'POST',
			dataType: 'json',
			timeout: 20000,
			data: $.extend({ ffgSection: section, action: action }, data)
		});
	}

	function setupRows($form) {
		var $list = $form.find('.ffgRows'), type = $list.data('type');
		if (!type) return;
		var next = $list.children().length;
		function prepare($row) {
			$row.find('input, select, textarea').each(function () {
				var field = this.name.match(/\[(\w+)\]$/)[1];
				$(this).attr({ 'data-field': field, 'aria-label': type + ' ' + field });
				if (this.type === 'text') this.placeholder = field.charAt(0).toUpperCase() + field.slice(1);
			});
		}
		prepare($list);
		$form.find('.ffgAdd').on('click', function () {
			var $row = $($form.find('template')[0].content.firstElementChild.cloneNode(true));
			var key = ++next;
			$row.removeAttr('id').find('[name]').each(function () {
				this.name = this.name.replace(/\[\d+\]/, '[' + key + ']');
			});
			prepare($row);
			$list.append($row);
			$row.find('input').first().focus();
		});
		return setupFfgRows($list, type);
	}

	function readSection($form) {
		var $text = $form.find('.ffgText');
		if ($text.length) return $text.val();
		return $form.find('.ffgRows').children().map(function () {
			var row = {};
			$(this).find('[data-field]').each(function () {
				row[this.dataset.field] = this.type === 'checkbox' ? (this.checked ? '1' : '0') : this.value;
			});
			return row;
		}).get();
	}

	$('#charDetails .ffgSection').each(function () {
		var section = this.id, $section = $(this), $body = $section.children('.ffgBody');
		var $header = $section.children('h2'), label = 'Edit ' + $header.text();
		var $button = $('<button type="button" class="ffgEdit"><i class="ra ra-quill-ink" aria-hidden="true"></i></button>')
			.attr({ 'aria-label': label, title: label, 'aria-expanded': 'false' }).appendTo($header);
		var $error = $('<p class="ffgError" role="alert" tabindex="-1" hidden></p>').appendTo($section);
		function showError(xhr) {
			var message = xhr.responseJSON && xhr.responseJSON.error;
			$error.text(message || 'Could not reach the editor. Check your connection and try again.').prop('hidden', false).focus();
		}
		$button.on('click', function () {
			$button.prop('disabled', true);
			$error.prop('hidden', true);
			request(section, 'open').fail(function (xhr) {
				$button.prop('disabled', false);
				showError(xhr);
			}).done(function (data) {
				var $form = $('<form class="ffgQuickForm"></form>').attr('aria-label', label).html(data.html);
				$form.append('<div class="ffgActions"><button type="submit" class="fancyButton">Save</button>' +
					'<button type="button" class="ffgCancel">Cancel</button></div>');
				$button.attr('aria-expanded', 'true');
				$body.hide().after($form);
				var disconnect = setupRows($form);
				$form.find('input,textarea').first().focus();

				function close() {
					if (disconnect) disconnect();
					$form.remove();
					$error.prop('hidden', true);
					$body.show();
					$button.prop('disabled', false).attr('aria-expanded', 'false').focus();
				}
				$form.find('.ffgCancel').on('click', close);
				$form.on('submit', function (e) {
					e.preventDefault();
					if (this.inert) return;
					this.inert = true;
					$error.prop('hidden', true);
					request(section, 'save', { revision: data.revision, value: JSON.stringify(readSection($form)) })
						.done(function (updated) {
							$body.html(updated.html);
							close();
						}).fail(function (xhr) {
							$form[0].inert = false;
							showError(xhr);
						});
				});
			});
		});
	});
});
