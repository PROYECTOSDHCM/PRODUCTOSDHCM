<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Tarjetas de estadísticas --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm font-medium text-gray-500">Total Trades</p>
                    <p class="mt-1 text-3xl font-bold text-gray-900">{{ $totalTrades }}</p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm font-medium text-gray-500">Win Rate</p>
                    <p class="mt-1 text-3xl font-bold {{ $winRate >= 50 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $winRate }}%
                    </p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm font-medium text-gray-500">Ganancia Total</p>
                    <p class="mt-1 text-3xl font-bold {{ $totalProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $totalProfit >= 0 ? '+' : '' }}{{ number_format($totalProfit, 2) }}
                    </p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm font-medium text-gray-500">Drawdown Máximo</p>
                    <p class="mt-1 text-3xl font-bold text-red-600">
                        -{{ number_format($maxDrawdown, 2) }}
                    </p>
                </div>

            </div>

            {{-- Gráficos de rendimiento --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Curva de Equity</h3>
                <canvas id="equityChart" height="80"></canvas>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Wins vs Losses por mes</h3>
                    <canvas id="monthlyChart"></canvas>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Distribución de pares</h3>
                    <canvas id="pairChart"></canvas>
                </div>
            </div>

            {{-- Últimos trades --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Últimos trades</h3>
                        <a href="{{ route('trades.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800">
                            Ver todos →
                        </a>
                    </div>

                    @if($recentTrades->isEmpty())
                        <p class="text-sm text-gray-500">No hay trades registrados aún.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Par</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Lotes</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">P&L</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($recentTrades as $trade)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 font-medium text-gray-900">{{ $trade->currency_pair }}</td>
                                            <td class="px-4 py-3">
                                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                                    {{ $trade->type === 'buy' ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800' }}">
                                                    {{ $trade->type === 'buy' ? 'Compra' : 'Venta' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">{{ $trade->lots }}</td>
                                            <td class="px-4 py-3 font-medium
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
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    <script>
        window.dashboardCharts = {
            equityData:       @json($equityData),
            monthlyStats:     @json($monthlyStats),
            pairDistribution: @json($pairDistribution),
        };
    </script>

    @push('scripts')
        @vite('resources/js/dashboard-charts.js')
    @endpush
</x-app-layout>
