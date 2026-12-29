$(function() {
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