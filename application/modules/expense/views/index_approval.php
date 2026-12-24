<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<div class="box" id="expense-approval-list">
    <div class="box-body">
        <table id="tbl_expense_approval" data-url="<?= html_escape(base_url('expense/data_expense_approval')) ?>"
               class="table table-bordered table-striped" style="width:100%">
            <thead><tr><th>#</th><th>No Dokumen</th><th>Tanggal</th><th>Nama</th><th>Keterangan</th><th>Status</th><th>Action</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>
<div id="form-data" style="display:none" aria-live="polite"></div>
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script src="<?= base_url('assets/js/expense_approval.js') ?>"></script>
