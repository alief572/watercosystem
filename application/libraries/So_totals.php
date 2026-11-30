<?php
defined('BASEPATH') or define('BASEPATH', true);

/**
 * Hitung total baris Sales Order di server.
 * Rumus sama dengan HitungTotal() di wt_sales_order/views/create_so.php:
 * total = qty_so * harga - diskon% + freight.
 */
class So_totals
{
	public function baris(array $row)
	{
		$num = static function ($v) {
			return (float) str_replace(',', '', (string) ($v ?? ''));
		};
		$qty     = $num($row['qty_so'] ?? 0);
		$harga   = $num($row['harga_satuan'] ?? 0);
		$diskon  = $num($row['diskon'] ?? 0);
		$freight = $num($row['freight_cost'] ?? 0);

		$bruto       = $qty * $harga;
		$nilaiDiskon = round($diskon * $bruto / 100, 2);

		return [
			'qty_so'       => $qty,
			'harga_satuan' => $harga,
			'nilai_diskon' => $nilaiDiskon,
			'total_harga'  => round($bruto - $nilaiDiskon + $freight, 2),
		];
	}
}
