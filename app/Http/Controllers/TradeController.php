<?php

namespace App\Http\Controllers;

use App\Models\Trade;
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

    public function index(Request $request)
    {
        $query = Trade::forUser($request->user())->orderByDesc('traded_at');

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

        return view('trades.index', compact('trades'));
    }

    public function create()
    {
        return view('trades.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules);
        $data['user_id'] = $request->user()->id;

        Trade::create($data);

        return redirect()->route('trades.index')->with('success', 'Trade registrado correctamente.');
    }

    public function edit(Trade $trade)
    {
        $this->authorize($trade);

        return view('trades.edit', compact('trade'));
    }

    public function update(Request $request, Trade $trade)
    {
        $this->authorize($trade);

        $data = $request->validate($this->rules);
        $trade->update($data);

        return redirect()->route('trades.index')->with('success', 'Trade actualizado correctamente.');
    }

    public function destroy(Trade $trade)
    {
        $this->authorize($trade);

        $trade->delete();

        return redirect()->route('trades.index')->with('success', 'Trade eliminado correctamente.');
    }

    private function authorize(Trade $trade): void
    {
        $user = auth()->user();

        if (!$user->isAdmin() && $trade->user_id !== $user->id) {
            abort(403, 'No tienes permiso para modificar este trade.');
        }
    }
}
