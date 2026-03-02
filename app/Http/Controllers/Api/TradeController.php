<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TradeController extends Controller
{
    private array $rules = [
        'currency_pair' => 'required|string|max:10',
        'type'          => 'required|in:buy,sell',
        'entry_price'   => 'required|numeric|min:0',
        'exit_price'    => 'nullable|numeric|min:0',
        'lots'          => 'required|numeric|min:0.01',
        'profit_loss'   => 'nullable|numeric',
        'traded_at'     => 'required|date',
    ];

    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Trade::forUser($user)->orderByDesc('traded_at');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            if ($request->status === 'open') {
                $query->whereNull('exit_price');
            } else {
                $query->whereNotNull('exit_price');
            }
        }

        $trades = $query->paginate(15)->withQueryString();

        return response()->json([
            'data'  => $trades->items(),
            'meta'  => [
                'current_page' => $trades->currentPage(),
                'last_page'    => $trades->lastPage(),
                'per_page'     => $trades->perPage(),
                'total'        => $trades->total(),
            ],
            'links' => [
                'first' => $trades->url(1),
                'last'  => $trades->url($trades->lastPage()),
                'prev'  => $trades->previousPageUrl(),
                'next'  => $trades->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data            = $request->validate($this->rules);
        $data['user_id'] = $request->user()->id;

        $trade = Trade::create($data);

        return response()->json([
            'message' => 'Trade created successfully.',
            'data'    => $trade,
        ], 201);
    }
}
