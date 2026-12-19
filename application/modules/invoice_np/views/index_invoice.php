<?php
$ENABLE_ADD    = has_permission('Penjualan_Non_Product.Add');
$ENABLE_MANAGE = has_permission('Penjualan_Non_Product.Manage');
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">

<style>
	/* Di bawah 768px tiap baris tabel jadi satu kartu; label kolom diambil dari data-label (diisi di createdRow). */
	@media screen and (max-width: 767px) {
		#tbl_invoice_np_wrapper .row>div {
			width: 100%;
			text-align: left !important;
		}

		#tbl_invoice_np_wrapper .dataTables_filter label {
			display: block;
			width: 100%;
			font-weight: 600;
		}

		#tbl_invoice_np_wrapper .dataTables_filter input {
			display: block;
			width: 100% !important;
			margin: 4px 0 0 !important;
			box-sizing: border-box;
		}

		#tbl_invoice_np_wrapper .dataTables_paginate {
			text-align: center;
			float: none;
		}

		#tbl_invoice_np_wrapper .dataTables_info {
			text-align: center;
			white-space: normal;
		}

		#tbl_invoice_np,
		#tbl_invoice_np tbody,
		#tbl_invoice_np tr,
		#tbl_invoice_np td {
			display: block;
			width: 100% !important;
			box-sizing: border-box;
		}

		#tbl_invoice_np thead {
			display: none;
		}

		#tbl_invoice_np {
			border: 0;
		}

		#tbl_invoice_np tbody tr {
			border: 1px solid #ddd;
			border-radius: 3px;
			margin-bottom: 12px;
			background: #fff;
		}

		#tbl_invoice_np tbody td {
			display: flex;
			justify-content: space-between;
			gap: 12px;
			border: 0;
			border-bottom: 1px solid #f0f0f0;
			text-align: right;
			word-break: break-word;
		}

		#tbl_invoice_np tbody td::before {
			content: attr(data-label);
			flex: 0 0 38%;
			text-align: left;
			font-weight: 600;
			color: #555;
		}

		#tbl_invoice_np tbody td>div {
			text-align: right !important;
		}

		#tbl_invoice_np tbody td:last-child {
			border-bottom: 0;
			justify-content: flex-end;
		}

		#tbl_invoice_np tbody td:last-child::before {
			display: none;
		}

		#tbl_invoice_np tbody td .btn {
			min-width: 44px;
			min-height: 38px;
		}

		/* baris "no data" / processing DataTables jangan diberi label */
		#tbl_invoice_np tbody td.dataTables_empty::before {
			display: none;
		}

		#tbl_invoice_np tbody td.dataTables_empty {
			justify-content: center;
		}
	}

	@media screen and (max-width: 767px) {
		.box-header>.btn-success {
			display: block;
			width: 100%;
		}
	}
</style>

<div class="box">
	<?php if ($ENABLE_ADD) : ?>
		<div class="box-header">
			<a class="btn btn-success" href="<?= site_url('invoice_np/data_form') ?>">
				<i class="fa fa-plus">&nbsp;</i> New Invoice Non Product
			</a>
		</div>
	<?php endif; ?>
	<div class="box-body">
		<table class="table table-bordered table-striped" id="tbl_invoice_np" width="100%">
			<thead>
				<tr class="bg-blue">
					<th class="text-center" width="4%">#</th>
					<th class="text-center" width="12%">No Invoice</th>
					<th class="text-center" width="9%">Tgl Invoice</th>
					<th class="text-center" width="9%">No Faktur</th>
					<th class="text-center">Keterangan</th>
					<th class="text-center">Customer</th>
					<th class="text-center" width="12%">Total Invoice</th>
					<th class="text-center" width="14%">Option</th>
				</tr>
			</thead>
			<tbody></tbody>
		</table>
	</div>
</div>

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>

<script type="text/javascript">
	var invoiceUrl = siteurl + 'invoice_np/';

	$(function() {
		$('#tbl_invoice_np').DataTable({
			processing: true,
			serverSide: true,
			autoWidth: false,
			order: [
				[2, 'desc']
			],
			ajax: {
				url: invoiceUrl + 'get_data',
				type: 'POST'
			},
			columns: [{
					data: 'no'
				},
				{
					data: 'no_invoice'
				},
				{
					data: 'tgl_invoice'
				},
				{
					data: 'no_faktur'
				},
				{
					data: 'keterangan'
				},
				{
					data: 'nm_customer'
				},
				{
					data: 'total_invoice'
				},
				{
					data: 'option'
				}
			],
			columnDefs: [{
				orderable: false,
				targets: [0, 7]
			}],
				createdRow: function(row) {
					var labels = ['#', 'No Invoice', 'Tgl Invoice', 'No Faktur', 'Keterangan', 'Customer', 'Total Invoice', 'Option'];
					$('td', row).each(function(i) {
						$(this).attr('data-label', labels[i]);
					});
				}
		});
	});

	$(document).on('click', '.viewed', function() {
		window.location.href = invoiceUrl + 'data_form/' + $(this).data('iddata') + '/view';
	});

</script>
