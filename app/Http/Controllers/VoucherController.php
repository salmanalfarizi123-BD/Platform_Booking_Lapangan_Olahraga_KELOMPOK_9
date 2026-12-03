<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Services\VoucherService;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function check(Request $request, VoucherService $vouchers)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'integer', 'min:0'],
        ]);

        try {
            [$voucher, $discount] = $vouchers->apply($data['code'], $data['subtotal']);
        } catch (BookingException $e) {
            return response()->json(['valid' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'valid' => true,
            'discount' => $discount,
            'message' => 'Voucher '.$voucher->code.' dipakai: hemat '.rupiah($discount).'.',
        ]);
    }
}
