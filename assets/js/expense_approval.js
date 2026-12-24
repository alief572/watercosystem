(function ($, window) {
    'use strict';
    if (window.expenseApprovalInit) {
        $(function () { window.expenseApprovalInit($('#frm_data')); });
        return;
    }
    var table, loadVersion = 0;
    function back() {
        loadVersion++;
        if (!$('#expense-approval-list').length) {
            window.location.href = $('#frm_data').attr('data-expense-base') + 'list_expense_approval';
            return;
        }
        $('#form-data').empty().hide(); $('#expense-approval-list').show();
    }
    function refresh() {
        if (!table) return;
        table.ajax.reload(function () {
            var page = table.page.info();
            if (page.page > 0 && page.start >= page.recordsDisplay) table.page('previous').draw('page');
        }, false);
    }
    function busy(form, value) {
        form.data('expense-busy', value);
        form.find(':submit,[data-expense-action],[data-expense-back]').prop('disabled', value);
    }
    function send(form, action, reason) {
        var base = form.attr('data-expense-base'), id = form.find('[name="id"]').val();
        var data = action === 'edit' ? new FormData(form[0]) : new FormData();
        if (action !== 'edit') {
            data.append('id', id); data.append('approval_version', form.find('[name="approval_version"]').val());
        }
        if (action === 'reject') { data.append('reason', reason); data.append('table', 'tr_expense'); }
        $.ajax({url: base + (action === 'edit' ? 'save_edit' : action === 'approve' ? 'approve/' + encodeURIComponent(id) : 'reject'),
            type: 'POST', data: data, dataType: 'json', processData: false, contentType: false,
            success: function (result) {
                if (result.save === true) { back(); refresh(); }
                else { busy(form, false); swal('Proses gagal', result.pesan || 'Data tidak dapat diproses.', 'error'); }
            },
            error: function () { busy(form, false); swal('Proses gagal', 'Koneksi gagal. Silakan coba lagi.', 'error'); }
        });
    }
    function process(form, action) {
        if (form.data('expense-busy')) return;
        busy(form, true);
        if (action === 'reject') {
            swal({title: 'Alasan penolakan', text: 'Isi alasan penolakan, maksimal 100 karakter.', type: 'input',
                showCancelButton: true, closeOnConfirm: false, closeOnCancel: true}, function (reason) {
                if (reason === false) { busy(form, false); return; }
                reason = String(reason).trim();
                if (!reason || Array.from(reason).length > 100) { swal.showInputError('Alasan wajib diisi, maksimal 100 karakter.'); return false; }
                swal.close(); send(form, action, reason);
            });
            return;
        }
        swal({title: 'Konfirmasi', text: action === 'edit' ? 'Simpan perubahan expense?' : 'Setujui expense ini?', type: 'warning',
            showCancelButton: true, confirmButtonText: 'Ya, proses', cancelButtonText: 'Batal', closeOnConfirm: true}, function (confirmed) {
            if (confirmed) send(form, action); else busy(form, false);
        });
    }
    window.expenseApprovalInit = function (form) {
        if (!form.length || !form.attr('data-expense-mode') || form.data('expense-initialized')) return;
        form.data('expense-initialized', true);
        form.on('submit.expenseApproval', function (event) {
            event.preventDefault();
            if (form.attr('data-expense-mode') === 'edit') process(form, 'edit');
        });
        form.on('click.expenseApproval', '[data-expense-action]', function () { process(form, $(this).attr('data-expense-action')); });
        form.on('click.expenseApproval', '[data-expense-back]', back);
    };
    $(function () {
        var list = $('#tbl_expense_approval');
        if (list.length) table = list.DataTable({processing: true, serverSide: true, autoWidth: false, scrollX: true,
            searchDelay: 350, pageLength: 10, lengthMenu: [10, 25, 50, 100], order: [],
            ajax: {url: list.attr('data-url'), type: 'POST'},
            columns: [{data: 'no', orderable: false, searchable: false}, {data: 'no_doc'}, {data: 'tgl_doc'}, {data: 'nama'},
                {data: 'informasi'}, {data: 'status'}, {data: 'action', orderable: false, searchable: false}],
            language: {processing: 'Memuat approval expense...'}});
        $(document).on('click.expenseApproval', '[data-expense-open]', function (event) {
            event.preventDefault(); var version = ++loadVersion;
            $('#expense-approval-list').hide(); $('#form-data').empty().show().text('Memuat form...');
            $.ajax({url: $(this).attr('href'), type: 'GET', dataType: 'html',
                success: function (html) {
                    if (version !== loadVersion) return;
                    $('#form-data').html(html); window.expenseApprovalInit($('#frm_data'));
                },
                error: function () {
                    if (version !== loadVersion) return;
                    back(); swal('Proses gagal', 'Form tidak dapat dimuat.', 'error');
                }
            });
        });
        window.expenseApprovalInit($('#frm_data'));
    });
}(jQuery, window));
