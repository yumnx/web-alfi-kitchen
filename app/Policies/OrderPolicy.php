<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class OrderPolicy
{
    /**
     * Izinkan admin melakukan semua aksi (opsional).
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return null;
    }

    /**
     * Menentukan apakah user bisa melihat daftar semua pesanan.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Menentukan apakah user bisa melihat detail pesanan tertentu.
     * Hanya pemilik pesanan (atau admin via before()) yang diizinkan.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->user_id
        ? Response::allow()
        : Response::deny('Anda tidak memiliki akses ke pesanan ini.');
    }

    /**
     * Menentukan apakah user bisa membuat pesanan.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Menentukan apakah user bisa memperbarui pesanan.
     */
    public function update(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }

    /**
     * Menentukan apakah user bisa menghapus/membatalkan pesanan.
     */
    public function delete(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }
}