<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Trades</h2>
            <a href="{{ route('trades.create') }}">
                <x-primary-button>+ Nuevo Trade</x-primary-button>
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            {{-- Mensajes flash --}}
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-800 px-4 py-3 rounded-md text-sm">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Filtros --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                <form method="GET" action="{{ route('trades.index') }}" class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
                        <select name="type" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">Todos</option>
                            <option value="buy" @selected(request('type') === 'buy')>Compra</option>
                            <option value="sell" @selected(request('type') === 'sell')>Venta</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                        <select name="status" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                            <option value="">Todos</option>
                            <option value="open" @selected(request('status') === 'open')>Abierto</option>
                            <option value="closed" @selected(request('status') === 'closed')>Cerrado</option>
                        </select>
                    </div>
                    <x-primary-button type="submit">Filtrar</x-primary-button>
                    @if(request()->hasAny(['type', 'status']))
                        <a href="{{ route('trades.index') }}" class="text-sm text-gray-500 hover:text-gray-700 self-center">Limpiar</a>
                    @endif
                </form>
            </div>

            {{-- Tabla --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    @if($trades->isEmpty())
                        <div class="p-6 text-sm text-gray-500">No hay trades que mostrar.</div>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Par</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-500 uppercase tracking-wider">Entrada</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-500 uppercase tracking-wider">Salida</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-500 uppercase tracking-wider">Lotes</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-500 uppercase tracking-wider">P&L</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($trades as $trade)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $trade->currency_pair }}</td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold
                                                {{ $trade->type === 'buy' ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800' }}">
                                                {{ $trade->type === 'buy' ? 'Compra' : 'Venta' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right text-gray-700">{{ number_format($trade->entry_price, 5) }}</td>
                                        <td class="px-4 py-3 text-right text-gray-700">
                                            {{ $trade->exit_price ? number_format($trade->exit_price, 5) : '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-gray-700">{{ $trade->lots }}</td>
                                        <td class="px-4 py-3 text-right font-medium
                                            {{ $trade->profit_loss === null ? 'text-gray-400' : ($trade->profit_loss >= 0 ? 'text-green-600' : 'text-red-600') }}">
                                            @if($trade->profit_loss !== null)
                                                {{ $trade->profit_loss >= 0 ? '+' : '' }}{{ number_format($trade->profit_loss, 2) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">{{ $trade->traded_at->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold
                                                {{ $trade->status === 'open' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800' }}">
                                                {{ $trade->status === 'open' ? 'Abierto' : 'Cerrado' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <a href="{{ route('trades.edit', $trade) }}"
                                               class="text-indigo-600 hover:text-indigo-800 text-xs font-medium mr-3">Editar</a>
                                            <form method="POST" action="{{ route('trades.destroy', $trade) }}" class="inline"
                                                  onsubmit="return confirm('¿Eliminar este trade?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-medium">
                                                    Eliminar
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="px-4 py-3 border-t border-gray-200">
                            {{ $trades->links() }}
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
