<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\View\View;

class PriceListController extends Controller
{
    public function index(): View
    {
        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'type',
                'price',
            ]);

        $regularServices = $services
            ->where('type', 'regular')
            ->values();

        $coinServices = $services
            ->where('type', 'coin')
            ->values();

        return view('customer.prices.index', compact(
            'regularServices',
            'coinServices'
        ));
    }
}
