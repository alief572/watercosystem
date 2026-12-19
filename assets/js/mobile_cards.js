/*
 * Mengisi data-label pada sel tabel DataTables ber-class "tbl-cards" dari header kolomnya,
 * supaya assets/css/mobile_cards.css bisa menampilkan tiap baris sebagai kartu di HP.
 * Dipasang sekali di document, jadi aman dimuat sebelum atau sesudah DataTable dibuat.
 */
(function($) {
	$(document).on('draw.dt init.dt', 'table.tbl-cards', function(e, settings) {
		if (!settings) {
			return;
		}
		var api = new $.fn.dataTable.Api(settings);
		var labels = api.columns().header().toArray().map(function(th) {
			// <br> di header ("Nilai<br>Invoice") jadi spasi
			return $.trim($('<div>').html($(th).html().replace(/<br\s*\/?>/gi, ' ')).text());
		});

		$(api.table().container()).addClass('dt-cards');
		$(api.table().body()).find('tr').each(function() {
			$(this).children('td').each(function(i) {
				if (!$(this).hasClass('dataTables_empty')) {
					$(this).attr('data-label', labels[i] || '');
				}
			});
		});
	});
})(jQuery);
