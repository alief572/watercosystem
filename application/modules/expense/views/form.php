<link rel="stylesheet" href="<?=base_url()?>assets/plugins/select2/select2.css">
<script src="<?=base_url()?>assets/plugins/select2/select2.full.min.js"></script>
<?php
$approval_context = !empty($approval_context);
$edit = $edit ?? '0'; $stsview = $stsview ?? '';
$data_approval = $data_approval ?? array();
$expenseFileUrl = function ($file) {
    $file = (string)$file;
    return $file !== '' && basename(str_replace('\\','/',$file)) === $file
        ? html_escape(base_url('assets/expense/' . rawurlencode($file))) : '';
};
$gambar='';
$dept='';$app='';$bank_id='';$accnumber='';$accname='';
if(!isset($data->departement)){
		$data_user = $this->db->get_where('users', ['username' => $this->auth->user_name()])->row();
		// $data_employee = $this->db->get_where('users', ['id_user' => $data_user->id_user])->row();
		// if(!empty($data_employee)) {
			// $dept=$data_employee->department_id;$bank_id=$data_employee->bank_id;$accnumber=$data_employee->accnumber;$accname=$data_employee->accname;
			// $data_head = $this->db->get_where('divisions_head', ['id' => $data_employee->division_head])->row();
			// $app=$data_head->employee_id;
		// }
}
?>
<?=form_open($this->uri->uri_string(),array('id'=>'frm_data','name'=>'frm_data','role'=>'form','class'=>'form-horizontal','enctype'=>'multipart/form-data','data-expense-base'=>base_url('expense/'),'data-expense-mode'=>$approval_context ? ($edit === '1' ? 'edit' : $stsview) : ''));?>
<input type="hidden" name="approval_version" value="<?= html_escape($approval_version ?? '') ?>">
<input type="hidden" id="id" name="id" value="<?= html_escape(set_value('id', isset($data->id) ? $data->id : '')) ?>">
<input type="hidden" id="departement" name="departement" value="<?= html_escape((isset($data->departement) ? $data->departement: $dept)) ?>">
<input type="hidden" id="nama" name="nama" value="<?= html_escape((isset($data->nama) ? $data->nama: $this->auth->user_name() )) ?>">
<style>
@media screen and (max-width: 520px) {
	table {
		width: 100%;
	}
	thead th.column-primary {
		width: 100%;
	}

	thead th:not(.column-primary) {
		display:none;
	}
	
	th[scope="row"] {
		vertical-align: top;
	}
	
	td {
		display: block;
		width: auto;
		text-align: right;
	}
	thead th::before {
		text-transform: uppercase;
		font-weight: bold;
		content: attr(data-header);
	}
	thead th:first-child span {
		display: none;
	}
	td::before {
		float: left;
		text-transform: uppercase;
		font-weight: bold;
		content: attr(data-header);
	}
}

</style>
<div class="tab-content">
	<div class="tab-pane active">
		<div class="box box-primary">
			<div class="box-body">
				<div class="form-group ">
					<label class="col-sm-2 col-md-2 control-label">Voucher Number</label>
					<div class="col-sm-4 col-md-4">
						<input type="text" class="form-control" id="no_doc" name="no_doc" value="<?= html_escape((isset($data->no_doc) ? $data->no_doc: "")) ?>" placeholder="Automatic" readonly>
					</div>
					<label class="col-sm-2 col-md-2 control-label">Tanggal <b class="text-red">*</b></label>
					<div class="col-sm-4 col-md-4">
						<input type="date" class="form-control" id="tgl_doc" name="tgl_doc" value="<?= html_escape((isset($data->tgl_doc) ? $data->tgl_doc: date("Y-m-d"))) ?>" placeholder="Tanggal Dokumen" required>
					</div>
				</div>
				<div class="form-group ">
					<label class="col-sm-2 col-md-2 control-label">Paid To <b class="text-red">*</b></label>
					<div class="col-sm-4">
						<input type="text" class="form-control" id="informasi" name="informasi" value="<?= html_escape((isset($data->informasi) ? $data->informasi: "")) ?>" placeholder="Paid To" required>
					</div>
					<label class="col-sm-2 col-md-2 control-label">Note</label>		
							
					<div class="col-md-4">
					<input type="text" class="form-control" id="note" name="note" value="<?= html_escape((isset($data->note) ? $data->note: "")) ?>" placeholder="Note" required>
					
					<?php
					if(isset($data->st_reject)){
						if($data->st_reject!=''){
							echo '
							  <div class="alert alert-danger alert-dismissible">
								<h4><i class="icon fa fa-ban"></i> Alasan Penolakan!</h4>
								'.html_escape($data->st_reject).'
							  </div>';
						}
					}
					?>
					</div>
				</div>
				<div class="form-group ">
					<label for="approval" class="col-sm-2 control-label">Approval By<b class="text-red">*</b></label>
					<div class="col-sm-4">
						<select name="approval" id="approval" class="form-control select2" placeholder="Approval">
						<?php
						echo '<option value="">Select an option</option>';
						foreach ($data_approval as $record){
							$selected='';
							if(isset($data->approval)){
								if ($record->username==$data->approval) $selected=' selected';
							}
							echo '<option value="'.html_escape($record->username).'" '.$selected.'>'.html_escape($record->nama_karyawan).'</option>';
						}
						?>
						</select>
					</div>
					<label class="col-md-2 control-label">Bank</label>
					<div class="col-md-4">
						<?php
							echo form_dropdown('bank_nama',$data_coa, (isset($data->bank_nama)?$data->bank_nama:''),array('id'=>'bank_nama','class'=>'form-control select2','style'=>'width:90%'));?>
					</div>
				</div>	
				<div class="hidden">
				<h4>Transfer ke</h4>
				<div class="form-group ">
					<label class="col-md-1 control-label">Bank</label>
					<div class="col-md-2">
						<input type="text" class="form-control" id="bank_id" name="bank_id" value="<?= html_escape((isset($data->bank_id) ? $data->bank_id: $bank_id)) ?>" placeholder="Bank">
					</div>
					<label class="col-md-2 control-label">Nomor Rekening</label>
					<div class="col-md-2">
						<input type="text" class="form-control" id="accnumber" name="accnumber" value="<?= html_escape((isset($data->accnumber) ? $data->accnumber: $accnumber)) ?>" placeholder="Nomor Rekening">
					</div>
					<label class="col-md-2 control-label">Nama Rekening</label>
					<div class="col-md-3">
						<input type="text" class="form-control" id="accname" name="accname" value="<?= html_escape((isset($data->accname) ? $data->accname: $accname)) ?>" placeholder="Nama Pemilik Rekening">
					</div>
				</div>
			</div>
			<div class="table-responsive">
			<table class="table table-bordered table-striped" width="100%">
				<thead>
					<tr>
					<th width="5" scope="col" class="column-primary">#</th>
					<th scope="col" width="250">Nama Coa<br /> Tanggal</th>
					<th scope="col" width="250">Description</th>
					<th scope="col" width=150 nowrap>Jumlah</th>
					<th scope="col" width=200 nowrap>Harga Satuan</th>
					<th scope="col" width="200">Expense</th>
					<th scope="col" width="200">Kasbon</th>
					<th scope="col" width="50">Bon Bukti</th>
					<th scope="col" class="column-primary"><div class="pull-right">
						<!--<a class="btn btn-info btn-xs stsview" href="javascript:void(0)" title="Kasbon" onclick="add_kasbon()" id="add-kasbon"><i class="fa fa-user"></i> Kasbon</a><br />-->
						<a class="btn btn-success btn-xs stsview" href="javascript:void(0)" title="Tambah" onclick="add_detail()" id="add-material"><i class="fa fa-plus"></i> Tambah</a></div></th>
					</tr>
				</thead>
				<tbody id="detail_body">
				<?php $total=0; $idd=1;$grand_total=0;$total_expense=0;$total_kasbon=0; $sub_grand_total=0;
				if(!empty($data_detail)){
					foreach($data_detail AS $record){ 
					$tekskasbon="";
					if($record->id_kasbon!='') $tekskasbon=' readonly';?>
					<tr id='tr1_<?=$idd?>' class='delAll <?=($record->id_kasbon!=''?'kasbonrow':'')?>'>
						<td data-header="#">
						<input type='hidden' name='created_on[]' id='created_on_<?=$idd?>' value='<?= html_escape($record->created_on) ?>'>
						<input type='hidden' name='created_by[]' id='created_by_<?=$idd?>' value='<?= html_escape($record->created_by) ?>'>
						<input type='hidden' name='id_kasbon[]' id='id_kasbon_<?=$idd?>' value='<?= html_escape($record->id_kasbon) ?>'>
						<input type="hidden" name="filename[]" id="filename_<?=$idd?>" value="<?= html_escape($record->doc_file) ?>">
						<input type="hidden" name="record_id[]" value="<?= html_escape($record->id) ?>"><input type="hidden" name="detail_id[]" id="raw_id_<?=$idd?>" value="<?=$idd;?>" class="dtlloop"><?=$idd;?></td>
						<td data-header="Jenis & Tanggal">
						<?php
						if($tekskasbon=='') {
							echo form_dropdown('coa[]',$data_budget, (isset($record->coa)?$record->coa:''),array('id'=>'coa'.$idd,'required'=>'required','class'=>'form-control select2','style'=>'width:300px'));
						} else {
							echo '<input type="hidden" name="coa[]" id="coa'.$idd.'" value="'.html_escape($record->coa).'">';
						}
						?>
						<input type="date" class="form-control input-sm" name="tanggal[]" id="tanggal<?=$idd;?>" required value="<?= html_escape($record->tanggal) ?>" <?=$tekskasbon?> ></td>
						<td data-header="Barang / Jasa & Keterangan"><input type="text" class="form-control input-sm" name="deskripsi[]" id="deskripsi_<?=$idd;?>" maxlength="255" required value="<?= html_escape($record->deskripsi) ?>" <?=$tekskasbon?> style="width:100px;">
						<input type="text" class="form-control input-sm" name="keterangan[]" id="keterangan_<?=$idd;?>" value="<?= html_escape($record->keterangan) ?>"></td>
						<td data-header="Qty"><input type="text" class="form-control divide input-sm" name="qty[]" id="qty_<?=$idd;?>" value="<?= html_escape($record->qty) ?>" onblur="cektotal(<?=$idd;?>)" <?=$tekskasbon?> size="15" style="width:60px;"></td>
						<td data-header="Harga Satuan"><input type="text" class="form-control divide input-sm" name="harga[]" id="harga_<?=$idd;?>" value="<?= html_escape($record->harga) ?>" onblur="cektotal(<?=$idd;?>)" <?=$tekskasbon?> style="width:100px;"></td>
						<td data-header="Expense"><input type="text" class="form-control divide subtotal input-sm" name="expense[]" id="expense_<?=$idd;?>" value="<?=($record->expense);?>" tabindex="-1" readonly style="width:100px;"></td>
						<td data-header="Kasbon"><input type="text" class="form-control divide subkasbon input-sm" name="kasbon[]" id="kasbon_<?=$idd;?>" value="<?=($record->kasbon);?>" tabindex="-1" readonly style="width:100px;"></td>
						<td data-header="Bon Bukti" width="50">
							<div class="upload-btn-wrapper">
							  <!--<label for="doc_file<?=$idd?>" <?=($tekskasbon!=''?'class="hidden"':'')?> >Upload file</label>-->
							  <input type="file" name="doc_file_<?=$idd?>" id="doc_file_<?=$idd?>" />
							</div>
						<span class="pull-right"><?=($expenseFileUrl($record->doc_file) !== ''?'<a href="'.$expenseFileUrl($record->doc_file).'" download target="_blank"><i class="fa fa-download"></i></a>':'')?></span>
						</td>
						<th scope="row" align='center'><button type='button' class='btn btn-danger btn-xs stsview' data-toggle='tooltip' onClick='delDetail(<?=$idd?>)' title='Hapus data'><i class='fa fa-close'></i> Hapus</button></th>
					</tr>
					<?php 
						if($expenseFileUrl($record->doc_file) !== ''){
							 if(strtolower(pathinfo($record->doc_file,PATHINFO_EXTENSION)) === 'pdf'){
								$gambar.='<div class="col-md-12">
								<iframe src="'.$expenseFileUrl($record->doc_file).'#toolbar=0&navpanes=0" title="PDF" style="width:600px; height:500px;" frameborder="0">
										 <a href="'.$expenseFileUrl($record->doc_file).'">Download PDF</a>
								</iframe>
								<br />'.html_escape($record->no_doc).'</div>';
							 }elseif(in_array(strtolower(pathinfo($record->doc_file,PATHINFO_EXTENSION)),array('gif','jpg','jpeg','png','bmp','jfif'),true)){
								$gambar.='<div class="col-md-4"><a href="'.$expenseFileUrl($record->doc_file).'" target="_blank"><img alt="Lampiran expense" src="'.$expenseFileUrl($record->doc_file).'" class="img-responsive"></a><br />'.html_escape($record->no_doc).'</div>';
							 }
						}
						$total_expense=($total_expense+($record->expense));
						$total_kasbon=($total_kasbon+($record->kasbon));
						$idd++;
					}
									}
				
				$hidetransfer='hidden';
				$add_ppn_nilai=(isset($data->add_ppn_nilai) ? $data->add_ppn_nilai: 0);
				$add_pph_nilai=(isset($data->add_pph_nilai) ? $data->add_pph_nilai: 0);
				$add_ppn_coa='';
				if(isset($data->add_ppn_coa)){
					$add_ppn_coa='';
				}else{
					$data_ppn= $this->db->query("select info3 from ms_generate where tipe='ppn' and info4<>''")->row();
					$add_ppn_coa=$data_ppn->info3 ?? '';
				}
				$grand_total=($grand_total+($total_expense+$add_ppn_nilai-$add_pph_nilai-$total_kasbon));
				$sub_grand_total=($sub_grand_total+($total_expense+$add_ppn_nilai-$add_pph_nilai));
				if($grand_total<0) $hidetransfer='';
				
				
				
				?>
				</tbody>
				<tfoot>
					<tr>
						<td colspan="5" align=right>SUB TOTAL</td>
						<td><input type="text" class="form-control divide input-sm" id="total_expense" name="total_expense" value="<?=$total_expense?>" placeholder="Total Expense" tabindex="-1" readonly style='width:100px;'></td>
						<td><input type="text" class="form-control divide input-sm" id="total_kasbon" name="total_kasbon" value="<?=$total_kasbon?>" placeholder="Total Kasbon" tabindex="-1" readonly style='width:100px;'></td>
					</tr>
				<tr>
						<td colspan="5" align=right>PPN</td>
						<td><input type="text" class="form-control divide input-sm" id="add_ppn_nilai" name="add_ppn_nilai" value="<?=$add_ppn_nilai?>" placeholder="PPN" onblur="cektotal(0)"></td>
						<td colspan=3><input type='hidden' name='add_ppn_coa' id='add_ppn_coa' value='<?=$add_ppn_coa?>'></td>
					</tr>
				    <tr>
						<td colspan="5" align=right>PPH</td>
						<td><input type="text" class="form-control divide input-sm" id="add_pph_nilai" name="add_pph_nilai" value="<?=$add_pph_nilai?>" placeholder="PPH" onblur="cektotal(0)"></td>
						<td colspan=3>
							<?php
							$coa_pph='';
							echo form_dropdown('add_pph_coa',$combo_coa_pph,(isset($data->add_pph_coa) ? $data->add_pph_coa: ''),array('id'=>'add_pph_coa','class'=>'form-control'));
							?>
						</td>
					</tr>
					<tr>
						<td colspan="5" align=right>SALDO</td>
						<td><input type="text" class="form-control divide input-sm" id="sub_grand_total" name="sub_grand_total" value="<?=$sub_grand_total?>" placeholder="Sub Total Expense" tabindex="-1" readonly></td>
						<td></td>
						<td><input type="text" class="form-control divide input-sm" id="grand_total" name="grand_total" value="<?=$grand_total?>" placeholder="Grand Total" tabindex="-1" readonly></td>
						<td></td>
					</tr>
					<tr>
					<td colspan="9" id="transfer-area" class="<?=$hidetransfer?>">
						<div class="col-md-3">
							<input type="hidden" name="transferfile" id="transferfile" value="<?=(isset($data->transfer_file)?$data->transfer_file:'');?>">
							Bukti transfer : <input type='file'  name='transfer_file'> <?=(isset($data->transfer_file)?'<a href="'.base_url('assets/expense/'.$data->transfer_file).'">'.$data->transfer_file.'</a>':'')?>
						</div>
						<div class="col-md-4">
							Pilih Bank : <br />
							<?php
							echo form_dropdown('transfer_coa_bank',$data_coa, (isset($data->transfer_coa_bank)?$data->transfer_coa_bank:''),array('id'=>'transfer_coa_bank','class'=>'form-control select2','style'=>'width:90%'));?>
						</div>
						<div class="col-md-2">
							Tanggal Transfer : <input type="text" class="form-control tanggal input-sm" name="transfer_tanggal" id="transfer_tanggal" value="<?=(isset($data->transfer_tanggal)?$data->transfer_tanggal:'');?>"></div>
						<div class="col-md-3">
							Nilai Transfer : <input type="text" class="form-control divide input-sm" name="transfer_jumlah" id="transfer_jumlah" value="<?=(isset($data->transfer_jumlah)?$data->transfer_jumlah:'');?>">
						</div>
					</td>
					</tr>
				</tfoot>
			</table>
			</div>
			<div class="box-footer">
				<div class="form-group">
					<div class="col-sm-offset-2 col-sm-10">
						<?php
						$urlback='';
						if(isset($data)){
							if($data->status==0){
								if($stsview=='approval'){
									$urlback='list_expense_approval';
									if (has_permission('Expense_Approval.Manage')) echo '<button type="button" class="btn btn-warning btn-sm" data-expense-action="approve">Approve</button>';
									if (has_permission('Expense_Approval.Manage')) echo ' <button type="button" class="btn btn-danger btn-sm" data-expense-action="reject">Reject</button>';
								}
							}
						}
						?>
						<input type="hidden" class="form-control divide input-sm" id="edit" name="edit" value="<?=$edit?>">
						<?php
						if($edit=='1'){
						?>
						<button type="submit" name="save" class="btn btn-success btn-sm save_edit" id="submit"><i class="fa fa-save">&nbsp;</i>Simpan Edit</button>
						<?php
						} else {
						?>
						<button type="submit" name="save" class="btn btn-success btn-sm stsview" id="submit"><i class="fa fa-save">&nbsp;</i>Simpan</button>
						
						<?php
						}
						?>
						<?php if ($approval_context): ?><button type="button" class="btn btn-default btn-sm" data-expense-back>Kembali</button><?php else: ?><a class="btn btn-default btn-sm" onclick="window.location.reload();return false;"><i class="fa fa-reply">&nbsp;</i>Batal</a><?php endif; ?>
					</div>
				</div>
				<div class="row">
				<?=$gambar?>
				</div>
			</div>
		</div>
	</div>
</div>
<?= form_close() ?>
<?php
$datacombocoa="";
foreach($data_budget as $keys=>$val){
	$datacombocoa.="<option value='".html_escape($keys)."'>".html_escape($val)."</option>";
}
?>
<script src="<?= base_url('assets/js/number-divider.min.js')?>"></script>
<script type="text/javascript">
    $('.select2').select2();
	var expenseBudgetOptions = <?= json_encode($datacombocoa,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
    var edit = $('#edit').val();
	if(edit =='1'){
	var url_save = siteurl+'expense/save_edit/';
	}else{
	var url_save = siteurl+'expense/save/';
	}
	var nomor=<?=$idd?>;
	$('.divide').divide();
	$('.select2').select2();
	
	
    <?php if (!$approval_context): ?>
    $('#frm_data').on('submit', function(e){
        e.preventDefault();
		var errors="";
		var lops=0;
		// $('.dtlloop').each(function() {
			// lops++;
			// var iddtl= $(this).val();
			// if($("#filename_"+iddtl).val()=="") {
				// if ($('#doc_file_'+iddtl).get(0).files.length === 0) {
					// errors="Bon Bukti harus diupload";
				// }
			// }
		// });
		//if(lops==0) errors="Detail harus diisi";
		if($("#informasi").val()=="") errors="Keterangan tidak boleh kosong";
		if($("#coa").val()=="0") errors="Jenis Expense tidak boleh kosong";
		if($("#tgl_doc").val()=="") errors="Tanggal Transaksi tidak boleh kosong";
		if(errors==""){

		swal({
		  title: "Anda Yakin?",
		  text: "Data Akan Disimpan!",
		  type: "info",
		  showCancelButton: true,
		  confirmButtonText: "Ya, simpan!",
		  cancelButtonText: "Tidak!",
		  closeOnConfirm: false,
		  closeOnCancel: true
		},
		function(isConfirm){
		  if (isConfirm) {
			var formdata = new FormData($('#frm_data')[0]);
			$.ajax({
				url: url_save,
				dataType : "json",
				type: 'POST',
				data: formdata,
				processData	: false,
				contentType	: false,
				success: function(msg){
					if(msg['save']=='1'){
						swal({
							title: "Sukses!",
							text: "Data Berhasil Di Simpan",
							type: "success",
							timer: 1500,
							showConfirmButton: false
						});
						window.location.reload();
					} else {
						swal({
							title: "Gagal!",
							text: msg['pesan'] || "Data Gagal Di Simpan",
							type: "error"
						});
					};
					console.log(msg);
				},
				error: function(msg){
					swal({
						title: "Gagal!",
						text: "Ajax Data Gagal Di Proses",
						type: "error",
						timer: 1500,
						showConfirmButton: false
					});
					console.log(msg);
				}
			});
		  }
		});

//			data_save();
		}else{
			swal(errors);
			return false;
		}
    });
	<?php endif; ?>
	<?php if(isset($stsview)){
		if($stsview=='view'){
			?>
			$(".stsview").addClass("hidden");
			$("#frm_data :input").not("[data-expense-action],[data-expense-back]").prop("disabled", true);
			<?php
		}
		if($stsview=='approval'){
			?>
			$(".stsview").addClass("hidden");
			$("#frm_data :input").not("[data-expense-action],[data-expense-back]").prop("disabled", true);
			<?php
		}
	}?>
	$(function () {
		$(".tanggal").datepicker({
			todayHighlight: true,
			format : "yyyy-mm-dd",
			showInputs: true,
			autoclose:true
		});
	});

	function cektotal(id){
		if(id>0){
			var sqty = String($("#qty_"+id).val()).replace(/,/g, '');
			var pref = String($("#harga_"+id).val()).replace(/,/g, '');
			var subtotal = (parseFloat(sqty)*parseFloat(pref));
			$("#expense_"+id).val(subtotal);
		}
		var sum = 0;
		$('.subtotal').each(function() {
			sum += Number(String($(this).val()).replace(/,/g, ''));
		});
		$("#total_expense").val(sum);
		var sumkasbon = 0;
		$('.subkasbon').each(function() {
			sumkasbon += Number(String($(this).val()).replace(/,/g, ''));
		});
		$("#total_kasbon").val(sumkasbon);
		
		var ppn=String($("#add_ppn_nilai").val()).replace(/,/g, '');
		var pph=String($("#add_pph_nilai").val()).replace(/,/g, '');
		
		console.log(Number(sum)+parseFloat(ppn)-parseFloat(pph)-Number(sumkasbon));

		
		$("#sub_grand_total").val(Number(sum)+parseFloat(ppn)-parseFloat(pph));		
		$("#grand_total").val(Number(sum)+parseFloat(ppn)-parseFloat(pph)-Number(sumkasbon));
		if(Number($("#grand_total").val())<0) {
			$("#transfer-area").removeClass("hidden");
		}else{
			$("#transfer-area").addClass("hidden");
		}
		
	}
	function add_kasbon(){
		$('.kasbonrow').remove();
		var nama = $("#nama").val();
		var departement = $("#departement").val();
		$.ajax({
			url: siteurl +'expense/get_kasbon/'+encodeURIComponent(nama)+'/'+encodeURIComponent(departement)+'/'+encodeURIComponent(<?= json_encode($data->no_doc ?? '',JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>),
			cache: false,
			type: "POST",
			dataType: "json",
			success: function(data){
				var i;
				for(i=0; i<data.length; i++){
					var Rows	 = 	"<tr id='tr1_"+nomor+"' class='delAll kasbonrow'>";
						Rows	+= 		"<td data-header='#'><input type='hidden' name='id_kasbon[]' id='id_kasbon_"+nomor+"' value='"+data[i].no_doc+"'>";
						Rows	+=			"<input type='hidden' name='detail_id[]' id='raw_id_"+nomor+"' value='"+nomor+"'><input type='hidden' name='record_id[]' value=''>";
						Rows	+= 		"<input type='hidden' name='filename[]' id='filename_"+nomor+"' value='"+data[i].doc_file+"'></td>";
						Rows	+= 		"<td data-header='Tanggal'>";
						Rows	+=			"<input type='date' class='form-control input-sm' name='tanggal[]' id='tanggal_"+nomor+"' tabindex='-1' readonly value='"+data[i].tgl_doc+"' />";
						Rows	+= 		"<input type='hidden' name='coa[]' id='coa_"+nomor+"' value='"+data[i].coa+"' />";
						Rows	+= 		"</td>";
						Rows	+= 		"<td data-header='Barang / Jasa & Keteranga'>";
						Rows	+=			"<input type='text' class='form-control input-sm' name='deskripsi[]' id='deskripsi_"+nomor+"' value='"+data[i].keperluan+"' tabindex='-1' readonly />";
						Rows	+=			"<input type='text' class='form-control input-sm' name='keterangan[]' id='keterangan_"+nomor+"' />";
						Rows	+= 		"</td>";
						Rows	+= 		"<td data-header='Qty'>";
						Rows	+=			"<input type='text' class='form-control divide input-sm' name='qty[]' value='1' id='qty_"+nomor+"' tabindex='-1' readonly />";
						Rows	+= 		"</td>";
						Rows	+= 		"<td data-header='Harga Satuan'>";
						Rows	+=			"<input type='text' class='form-control divide input-sm' name='harga[]' value='0' id='harga_"+nomor+"' tabindex='-1' readonly style='width:100px;' />";
						Rows	+= 		"</td>";
						Rows	+= 		"<td data-header='Expense'>";
						Rows	+=			"<input type='text' class='form-control divide input-sm subtotal hidden' name='expense[]' value='0' id='expense_"+nomor+"' tabindex='-1' readonly />";
						Rows	+= 		"</td>";
						Rows	+= 		"<td data-header='Kasbon'>";
						Rows	+=			"<input type='text' class='form-control divide input-sm subkasbon' name='kasbon[]' value='"+data[i].jumlah_kasbon+"' id='kasbon_"+nomor+"' tabindex='-1' readonly style='width:100px;' />";
						Rows	+= 		"</td>";
						Rows	+= 		"<td data-header='Bon Bukti'>";
						Rows	+=			"<input type='file'  name='doc_file_"+nomor+"' id='doc_file_"+nomor+"' class='hidden' />";
						Rows	+=		"<span class='pull-right'>";
						if(data[i].doc_file!=''){
							Rows	+=		"<a href='<?=base_url('assets/expense/')?>"+data[i].doc_file+"' download target='_blank'><i class='fa fa-download'></i></a></span>";
						}
						Rows	+= 		"</td>";
						Rows	+= 		"< th scope='row' align='center'>";
						Rows 	+=			"<button type='button' class='btn btn-danger btn-xs' data-toggle='tooltip' onClick='delDetail("+nomor+")' title='Hapus data'><i class='fa fa-close'></i> Hapus</button>";
						Rows	+= 		"</th>";
						Rows	+= 	"</tr>";
						nomor++;
					$('#detail_body').append(Rows);
					cektotal(nomor-1);
				}
				$(".divide").divide();
			},
			error: function() {
				swal({
					title				: "Error Message !",
					text				: 'Connection Time Out. Please try again..',
					type				: "warning",
					timer				: 3000,
					showCancelButton	: false,
					showConfirmButton	: false,
					allowOutsideClick	: false
				});
			}
		});
	}
	function add_detail(){
		var Rows	 = 	"<tr id='tr1_"+nomor+"' class='delAll'>";
			Rows	+= 		"<td data-header='#'><input type='hidden' name='id_kasbon[]' id='id_kasbon_"+nomor+"' value=''>";
			Rows	+=		"<input type='hidden' name='detail_id[]' id='raw_id_"+nomor+"' value='"+nomor+"' class='dtlloop'><input type='hidden' name='record_id[]' value=''>";
			Rows	+= 		"<input type='hidden' name='filename[]' id='filename_"+nomor+"' value=''></td>";
			Rows	+= 		"<td data-header='Jenis & Tanggal'>";			
			Rows	+= 		"<select name='coa[]' id='coa_"+nomor+"' required='required' class='form-control select2' style='width:300px'>"+expenseBudgetOptions+"</select>";
			Rows	+=			"<input type='date' class='form-control input-sm' placeholder='Tanggal' required name='tanggal[]' id='tanggal_"+nomor+"' />";
			Rows	+= 		"</td>";
			Rows	+= 		"<td data-header='Barang / Jasa & Keterangan'>";
			Rows	+=			"<input type='text' class='form-control input-sm' placeholder='Barang/Jasa' maxlength='255' required name='deskripsi[]' id='deskripsi_"+nomor+"' style='width:100px;' />";
			Rows	+=			"<input type='text' class='form-control input-sm' placeholder='Keterangan' name='keterangan[]' id='keterangan_"+nomor+"' />";
			Rows	+= 		"</td>";
			Rows	+= 		"<td data-header='Qty'>";
			Rows	+=			"<input type='text' class='form-control divide input-sm' name='qty[]' value='0' id='qty_"+nomor+"' onblur='cektotal("+nomor+")' style='width:60px;' />";
			Rows	+= 		"</td>";
			Rows	+= 		"<td data-header='Harga Satuan'>";
			Rows	+=			"<input type='text' class='form-control divide input-sm' name='harga[]' value='0' id='harga_"+nomor+"' onblur='cektotal("+nomor+")' style='width:100px;' />";
			Rows	+= 		"</td>";
			Rows	+= 		"<td data-header='Expense'>";
			Rows	+=			"<input type='text' class='form-control divide input-sm subtotal' name='expense[]' value='0' id='expense_"+nomor+"' tabindex='-1' readonly style='width:100px;' />";
			Rows	+= 		"</td>";
			Rows	+= 		"<td data-header='Kasbon'>";
			Rows	+=			"<input type='text' class='form-control divide input-sm subkasbon hidden' name='kasbon[]' value='0' id='kasbon_"+nomor+"' tabindex='-1' readonly />";
			Rows	+= 		"</td>";
			Rows	+= 		"<td data-header='Bon Bukti'>";
			Rows	+=			"<input type='file'  name='doc_file_"+nomor+"' id='doc_file_"+nomor+"'/>";
			Rows	+= 		"</td>";
			Rows	+= 		"<th align='center' th scope='row'>";
			Rows 	+=			"<button type='button' class='btn btn-danger btn-xs' data-toggle='tooltip' onClick='delDetail("+nomor+")' title='Hapus data'><i class='fa fa-close'></i> Hapus</button>";
			Rows	+= 		"</th>";
			Rows	+= 	"</tr>";
			$("#tanggal_"+nomor).focus();
			nomor++;
		$('#detail_body').append(Rows);
		$(".tanggal").datepicker({
			todayHighlight: true,
			format : "yyyy-mm-dd",
			showInputs: true,
			autoclose:true
		});
		$('.select2').select2();
		$(".divide").divide();
	}

	function delDetail(row){
		$('#tr1_'+row).remove();
		cektotal(row);
	}

</script>
<?php if ($approval_context): ?>
<script src="<?= base_url('assets/js/expense_approval.js') ?>"></script>
<?php endif; ?>
