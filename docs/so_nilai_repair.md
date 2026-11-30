# Pemulihan nilai SO 026/WI/SO/XI/2026

Target tunggal: SO `026/WI/SO/XI/2026` (`P2603752`), penawaran `P2612653`, invoice `WI-709/11-2026`.

`nilai_so`, `nilai_ppn`, `grand_total` (header) dan `total_harga` (detail `id_so_detail=8767`) tersimpan 0.00 karena form
Create SO tidak mengirim total (JS `HitungTotal()` tidak sempat jalan). Kolom Nilai DPP di Revenue Recognition membaca `tr_sales_order.nilai_so`.

## Nilai pemulihan
| Field | Dari | Ke |
|---|---:|---:|
| `tr_sales_order_detail.total_harga` | 0 | 21.067.200 |
| `tr_sales_order.nilai_so` | 0 | 21.067.200 |
| `tr_sales_order.nilai_ppn` | 0 | 2.317.392 |
| `tr_sales_order.grand_total` | 0 | 23.384.592 |

Skrip membatalkan diri jika hasil hitung tidak cocok dengan penawaran dan invoice, jika header/detail sudah terisi,
jika revenue sudah dibuat, atau jika data berubah sejak preview. Satu transaksi, dengan baca-ulang sebelum commit.

SO nol lain (mis. 047/WI/SO/XI/2026) memang bernilai 0 di penawarannya dan tidak disentuh.

## Perintah
```powershell
$p = Join-Path $env:TEMP 'waterco-adjustment-php85'
& "$p\php.exe" -n -d "extension_dir=$p\ext" -d extension=mysqli scripts/repair_so_nilai.php > preview.json
& "$p\php.exe" -n -d "extension_dir=$p\ext" -d extension=mysqli scripts/repair_so_nilai.php --apply --preview-file=preview.json --actor=USER_ID
```
Preview juga memuat daftar audit baris detail `total_harga=0` pada SO yang header-nya terisi (hanya laporan).

## Pencegahan
`Wt_sales_order::SaveDealNewSalesOrder` kini menghitung total di server lewat `application/libraries/So_totals.php`
dan menolak SO jika harga terisi tetapi total 0. Tes: `php tests/so_total_test.php`.
