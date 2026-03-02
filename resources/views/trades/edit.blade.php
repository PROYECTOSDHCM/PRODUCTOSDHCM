<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Editar Trade — {{ $trade->currency_pair }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 sm:p-8">

                <form method="POST" action="{{ route('trades.update', $trade) }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                        <div>
                            <x-input-label for="currency_pair" value="Par de divisas" />
                            <x-text-input id="currency_pair" name="currency_pair" type="text"
                                class="mt-1 block w-full" placeholder="EUR/USD"
                                maxlength="10" :value="old('currency_pair', $trade->currency_pair)" required />
                            <x-input-error :messages="$errors->get('currency_pair')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="type" value="Tipo" />
                            <select id="type" name="type"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                <option value="buy" @selected(old('type', $trade->type) === 'buy')>Compra</option>
                                <option value="sell" @selected(old('type', $trade->type) === 'sell')>Venta</option>
                            </select>
                            <x-input-error :messages="$errors->get('type')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="entry_price" value="Precio de entrada" />
                            <x-text-input id="entry_price" name="entry_price" type="number"
                                step="0.00001" min="0" class="mt-1 block w-full"
                                :value="old('entry_price', $trade->entry_price)" required />
                            <x-input-error :messages="$errors->get('entry_price')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="exit_price" value="Precio de salida (opcional)" />
                            <x-text-input id="exit_price" name="exit_price" type="number"
                                step="0.00001" min="0" class="mt-1 block w-full"
                                :value="old('exit_price', $trade->exit_price)" />
                            <x-input-error :messages="$errors->get('exit_price')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="lots" value="Lotes" />
                            <x-text-input id="lots" name="lots" type="number"
                                step="0.01" min="0.01" class="mt-1 block w-full"
                                :value="old('lots', $trade->lots)" required />
                            <x-input-error :messages="$errors->get('lots')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="profit_loss" value="Ganancia / Pérdida (opcional)" />
                            <x-text-input id="profit_loss" name="profit_loss" type="number"
                                step="0.01" class="mt-1 block w-full"
                                :value="old('profit_loss', $trade->profit_loss)" />
                            <x-input-error :messages="$errors->get('profit_loss')" class="mt-2" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="traded_at" value="Fecha del trade" />
                            <x-text-input id="traded_at" name="traded_at" type="date"
                                class="mt-1 block w-full"
                                :value="old('traded_at', $trade->traded_at->format('Y-m-d'))" required />
                            <x-input-error :messages="$errors->get('traded_at')" class="mt-2" />
                        </div>

                    </div>

                    <div class="flex items-center gap-4 pt-2">
                        <x-primary-button>Actualizar Trade</x-primary-button>
                        <a href="{{ route('trades.index') }}" class="text-sm text-gray-600 hover:text-gray-800">
                            Cancelar
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
