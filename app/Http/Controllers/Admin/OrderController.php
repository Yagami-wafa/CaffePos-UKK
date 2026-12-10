<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    /** Status pesanan yang bisa dipilih di filter riwayat. */
    public const STAGES = ['unpaid', 'preparing', 'completed'];

    public function index(Request $request): View
    {
        $stage = $request->string('stage')->toString();
        $audience = $request->string('audience')->toString();
        $search = $request->string('q')->toString();

        $orders = Order::query()
            ->with(['items', 'customer', 'payer', 'completer'])
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('order_number', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
            ))
            ->when($stage === 'unpaid', fn ($query) => $query->where('payment_status', 'unpaid'))
            ->when($stage === 'preparing', fn ($query) => $query->where('payment_status', 'paid')->where('status', '!=', 'completed'))
            ->when($stage === 'completed', fn ($query) => $query->where('status', 'completed'))
            ->when($audience === 'guest', fn ($query) => $query->whereNull('user_id'))
            ->when($audience === 'account', fn ($query) => $query->whereNotNull('user_id'))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders', [
            'orders' => $orders,
            'filters' => ['stage' => $stage, 'audience' => $audience, 'q' => $search],
            'summary' => [
                'all' => Order::query()->count(),
                'unpaid' => Order::query()->where('payment_status', 'unpaid')->count(),
                'preparing' => Order::query()->where('payment_status', 'paid')->where('status', '!=', 'completed')->count(),
                'completed' => Order::query()->where('status', 'completed')->count(),
                'guest' => Order::query()->whereNull('user_id')->count(),
                'account' => Order::query()->whereNotNull('user_id')->count(),
                'revenue' => (int) Order::query()->where('payment_status', 'paid')->sum('total'),
            ],
        ]);
    }
}
