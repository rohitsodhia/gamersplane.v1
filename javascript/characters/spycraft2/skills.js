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
});
