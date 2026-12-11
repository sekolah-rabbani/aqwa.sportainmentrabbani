<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('status', 'semua');

        $orders = Order::query()
            ->where('user_id', $user->id)
            ->with('plan')
            ->when($filter === 'lunas', fn ($q) => $q->where('status', 'paid'))
            ->when($filter === 'belum', fn ($q) => $q->where('status', 'unpaid'))
            ->when($filter === 'visit', fn ($q) => $q->whereHas('plan', fn ($p) => $p->where('type', 'visit')))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $hitung = [
            'semua' => Order::where('user_id', $user->id)->count(),
            'lunas' => Order::where('user_id', $user->id)->where('status', 'paid')->count(),
            'belum' => Order::where('user_id', $user->id)->where('status', 'unpaid')->count(),
            'visit' => Order::where('user_id', $user->id)->whereHas('plan', fn ($p) => $p->where('type', 'visit'))->count(),
        ];

        return view('member.orders', compact('orders', 'filter', 'hitung'));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load('plan', 'payments');

        return view('member.order-show', compact('order'));
    }
}
