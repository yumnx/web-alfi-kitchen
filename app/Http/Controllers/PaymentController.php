<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Order;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // Mengambil semua riwayat pembayaran beserta data order-nya
    public function index()
    {
        $payments = Payment::with('order')->latest()->get();
        return response()->json($payments);
    }

    // Menyimpan data pembayaran baru (DP / Full / Pelunasan)
    // Menyimpan data pembayaran baru (upload bukti transfer dari halaman Riwayat Pesanan)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_type' => 'nullable|in:full,dp,settlement',
            'payment_method' => 'required|string|max:50',
            'payment_proof' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'payment_proof.required' => 'Wajib mengunggah foto bukti transfer.',
            'payment_proof.image' => 'File bukti transfer harus berupa gambar (JPG/JPEG/PNG).',
            'payment_proof.max' => 'Ukuran file bukti transfer maksimal 2MB.',
        ]);

        $order = Order::findOrFail($validated['order_id']);

        // Customer hanya boleh membayar pesanannya sendiri.
        if (
            auth()->user()->role !== 'admin' &&
            $order->user_id !== auth()->id()
        ) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        // Cek apakah pesanan sudah dibatalkan atau melewati batas 24 jam
        if ($order->status === 'cancelled') {
            return redirect()->back()->with('error', 'Pesanan ini sudah dibatalkan dan tidak dapat dibayar.');
        }

        if (now()->greaterThan($order->created_at->copy()->addHours(24))) {
            $order->update(['status' => 'cancelled']);
            return redirect()->back()->with('error', 'Batas waktu pembayaran 24 jam telah habis. Pesanan otomatis dibatalkan.');
        }

        // Simpan file bukti transfer ke storage/app/public/payments
        $proofPath = $request->file('payment_proof')->store('payments', 'public');

        $order->payments()->create([
            'payment_type' => $validated['payment_type'] ?? 'full',
            'payment_method' => $validated['payment_method'],
            'amount' => $order->total_price,
            'payment_proof' => $proofPath,
            'status' => 'pending',
        ]);

        return redirect()->back()->with(
            'success',
            'Bukti transfer untuk pesanan ' . $order->order_code . ' berhasil diunggah dan sedang menunggu verifikasi admin!'
        );
    }

    // Menampilkan detail 1 pembayaran
    public function show($id)
{
    $payment = Payment::with('order')->findOrFail($id);

    // Customer hanya boleh melihat pembayaran miliknya.
    // Admin boleh melihat semua pembayaran.
    if (
        auth()->user()->role !== 'admin' &&
        $payment->order->user_id !== auth()->id()
    ) {
        abort(403, 'Anda tidak memiliki akses ke pembayaran ini.');
    }

    return response()->json($payment);
}

    // Verifikasi atau update status pembayaran oleh admin
    public function update(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:pending,verified,rejected',
        ]);

        if ($validated['status'] === 'verified') {
            $validated['verified_at'] = now();

            // Otomatis update payment_status pada tabel orders via relasi Eloquent
            $order = $payment->order;
            if ($payment->payment_type === 'dp') {
                $order->update(['payment_status' => 'partial_dp']);
            } else {
                $order->update(['payment_status' => 'paid']);
            }
        }

        $payment->update($validated);
        return redirect()->back()->with('success', 'Status pembayaran berhasil diperbarui.');
    }

    // Soft Delete: Menghapus riwayat pembayaran secara lunak
    public function destroy($id)
    {
        $payment = Payment::findOrFail($id);
        $payment->delete();

        return redirect()->back()->with('success', 'Data pembayaran berhasil dihapus (Soft Delete).');
    }

    // Mengembalikan data pembayaran yang sudah di-Soft Delete
    public function restore($id)
    {
        $payment = Payment::withTrashed()->findOrFail($id);
        $payment->restore();

        return redirect()->back()->with('success', 'Data pembayaran berhasil dipulihkan.');
    }
}