<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $stage = $request->string('stage')->toString();
        $orders = $request->user()->orders();

        return view('customer.orders', [
            'orders' => (clone $orders)
                ->with('items.product')
                ->when($stage === 'unpaid', fn ($query) => $query->where('payment_status', 'unpaid'))
                ->when($stage === 'preparing', fn ($query) => $query->where('payment_status', 'paid')->where('status', '!=', 'completed'))
                ->when($stage === 'completed', fn ($query) => $query->where('status', 'completed'))
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'stage' => $stage,
            'counts' => [
                'all' => (clone $orders)->count(),
                'unpaid' => (clone $orders)->where('payment_status', 'unpaid')->count(),
                'preparing' => (clone $orders)->where('payment_status', 'paid')->where('status', '!=', 'completed')->count(),
                'completed' => (clone $orders)->where('status', 'completed')->count(),
            ],
        ]);
    }
}
