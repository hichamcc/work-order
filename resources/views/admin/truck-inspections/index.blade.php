{{-- resources/views/admin/truck-inspections/index.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Truck Inspection') }}
            </h2>
            <a href="{{ route('admin.truck-inspections.history') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                {{ __('Inspection History') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12" x-data="truckInspectionList()">
        <div class="max-w-screen-2xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm rounded-lg">
                <div class="p-6">
                    <div class="mb-4 text-sm text-gray-600">
                        {{ __('Mark a truck when it needs an inspection, with the country and date. It stays on this list until the inspection is recorded.') }}
                    </div>

                    <div class="mb-6 border-b border-gray-200">
                        <nav class="-mb-px flex space-x-6">
                            @foreach(['needs_inspection' => __('Needs inspection'), 'all' => __('All trucks')] as $key => $label)
                                <a href="{{ route('admin.truck-inspections.index', array_merge(request()->except(['filter', 'page']), ['filter' => $key])) }}"
                                   class="whitespace-nowrap py-3 px-1 border-b-2 text-sm font-medium {{ $filter === $key ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                                    {{ $label }}
                                    <span class="ml-1 text-xs {{ $key === 'needs_inspection' && $counts[$key] > 0 ? 'text-red-600 font-bold' : 'text-gray-400' }}">
                                        {{ $counts[$key] }}
                                    </span>
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    <form method="GET" class="mb-6 flex flex-wrap gap-4 items-end">
                        <input type="hidden" name="filter" value="{{ $filter }}">
                        <div>
                            <x-input-label for="search" :value="__('Truck NR')" />
                            <x-text-input id="search" name="search" type="text" class="mt-1 block"
                                :value="request('search')" placeholder="{{ __('Search truck') }}" />
                        </div>
                        <x-primary-button>{{ __('Filter') }}</x-primary-button>
                        @if(request()->filled('search'))
                            <a href="{{ route('admin.truck-inspections.index', ['filter' => $filter]) }}" class="text-sm text-gray-600 hover:text-gray-900 pb-2">
                                {{ __('Clear') }}
                            </a>
                        @endif
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Truck NR') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Status') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Country') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Date') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Note') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Flagged') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Last inspected') }}</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($trucks as $row)
                                    @php($inspection = $row['inspection'])
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-4 whitespace-nowrap font-medium text-gray-900">
                                            {{ $row['truck_number'] }}
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            @if($row['needs_inspection'])
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                    {{ __('Needs inspection') }}
                                                </span>
                                            @else
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-700">
                                                    {{ __('OK') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $inspection?->needs_inspection ? ($inspection->country_name ?? '—') : '—' }}
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $inspection?->needs_inspection && $inspection->inspection_date ? $inspection->inspection_date->format('d.m.Y') : '—' }}
                                        </td>
                                        <td class="px-4 py-4 text-sm text-gray-600 max-w-xs">
                                            @if($inspection?->needs_inspection && $inspection->note)
                                                <span class="block truncate" title="{{ $inspection->note }}">{{ $inspection->note }}</span>
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                                            @if($inspection?->flagged_at)
                                                {{ $inspection->flagged_at->format('d.m.Y') }}
                                                <span class="block text-xs text-gray-400">{{ $inspection->flaggedBy->name ?? '—' }}</span>
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $inspection?->last_inspected_at?->format('d.m.Y') ?? '—' }}
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap text-right text-sm">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($row['needs_inspection'])
                                                    @if($inspection->workOrder)
                                                        <a href="{{ route('admin.work-orders.show', $inspection->workOrder) }}"
                                                           class="text-indigo-600 hover:text-indigo-900">
                                                            #{{ $inspection->workOrder->id }}
                                                            <span class="block text-xs text-gray-400">
                                                                {{ $inspection->workOrder->assignedTo->name ?? '—' }}
                                                            </span>
                                                        </a>
                                                    @else
                                                        <button type="button"
                                                                @click="assign({{ $inspection->id }}, @js($row['truck_number']))"
                                                                class="px-3 py-1 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">
                                                            {{ __('Assign') }}
                                                        </button>
                                                    @endif

                                                    <button type="button"
                                                            @click="markInspected({{ $inspection->id }}, @js($row['truck_number']), @js($inspection->country), @js(optional($inspection->inspection_date)->format('Y-m-d')))"
                                                            class="px-3 py-1 rounded-md bg-green-600 text-white hover:bg-green-700">
                                                        {{ __('Inspected') }}
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            @click="flag(@js($row['truck_number']))"
                                                            class="px-3 py-1 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">
                                                        {{ __('Mark needs inspection') }}
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                            @if($filter === 'needs_inspection')
                                                {{ __('No trucks currently need inspection.') }}
                                            @else
                                                {{ __('No trucks available from Mapon. Check the MAPON_API_KEY setting.') }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $trucks->links() }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Mark needs inspection -->
        <div x-show="showFlag" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4"
             @click.self="showFlag = false" @keydown.escape.window="showFlag = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md">
                <form action="{{ route('admin.truck-inspections.flag') }}" method="POST" class="p-6">
                    @csrf
                    <input type="hidden" name="truck_number" :value="truckNumber">

                    <h3 class="text-lg font-medium text-gray-900">{{ __('Mark as needing inspection') }}</h3>
                    <p class="mt-1 text-sm text-gray-500" x-text="truckNumber"></p>

                    <div class="mt-4 grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="flag_country" :value="__('Country')" />
                            <select id="flag_country" name="country"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('Select') }}</option>
                                @foreach($countries as $code => $name)
                                    <option value="{{ $code }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="flag_date" :value="__('Date')" />
                            <x-text-input type="date" id="flag_date" name="inspection_date" class="mt-1 block w-full" />
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-input-label for="flag_note" :value="__('Note (optional)')" />
                        <textarea id="flag_note" name="note" rows="3"
                                  class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="showFlag = false"
                                class="px-4 py-2 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">
                            {{ __('Cancel') }}
                        </button>
                        <x-primary-button>{{ __('Mark needs inspection') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Assign to a worker -->
        <div x-show="showAssign" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4"
             @click.self="showAssign = false" @keydown.escape.window="showAssign = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md">
                <form :action="assignUrl" method="POST" class="p-6">
                    @csrf
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Assign inspection') }}</h3>
                    <p class="mt-1 text-sm text-gray-500" x-text="truckNumber"></p>

                    <div class="mt-4">
                        <x-input-label for="assign_worker" :value="__('Assign to')" />
                        <select id="assign_worker" name="assigned_to" required
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <option value="">{{ __('Select worker') }}</option>
                            @foreach($workers as $worker)
                                <option value="{{ $worker->id }}">{{ $worker->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-4">
                        <x-input-label for="assign_due" :value="__('Due date (optional)')" />
                        <x-text-input type="date" id="assign_due" name="due_date" class="mt-1 block w-full" />
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="showAssign = false"
                                class="px-4 py-2 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">
                            {{ __('Cancel') }}
                        </button>
                        <x-primary-button>{{ __('Create work order') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Mark inspected -->
        <div x-show="showComplete" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4"
             @click.self="showComplete = false" @keydown.escape.window="showComplete = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md">
                <form :action="completeUrl" method="POST" class="p-6">
                    @csrf
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Record inspection') }}</h3>
                    <p class="mt-1 text-sm text-gray-500" x-text="truckNumber"></p>

                    <div class="mt-4 grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="complete_country" :value="__('Country')" />
                            <select id="complete_country" name="country" x-model="completeCountry"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('Select') }}</option>
                                @foreach($countries as $code => $name)
                                    <option value="{{ $code }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="complete_date" :value="__('Date')" />
                            <x-text-input type="date" id="complete_date" name="inspection_date"
                                          class="mt-1 block w-full" x-model="completeDate" />
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-input-label for="complete_note" :value="__('What was done? (optional)')" />
                        <textarea id="complete_note" name="note" rows="3"
                                  class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                    </div>

                    <div class="mt-4 text-sm text-gray-600 bg-gray-50 rounded p-3">
                        {{ __('This records the inspection and takes the truck off the list.') }}
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="showComplete = false"
                                class="px-4 py-2 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">
                            {{ __('Cancel') }}
                        </button>
                        <button class="px-4 py-2 rounded-md bg-green-600 text-white hover:bg-green-700">
                            {{ __('Record inspection') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function truckInspectionList() {
            return {
                showFlag: false,
                showAssign: false,
                showComplete: false,
                truckNumber: '',
                completeCountry: '',
                completeDate: '',
                assignUrl: '',
                completeUrl: '',

                flag(truck) {
                    this.truckNumber = truck;
                    this.showFlag = true;
                },

                assign(id, truck) {
                    this.truckNumber = truck;
                    this.assignUrl = '{{ url('admin/truck-inspections') }}/' + id + '/assign';
                    this.showAssign = true;
                },

                markInspected(id, truck, country, date) {
                    this.truckNumber = truck;
                    this.completeCountry = country || '';
                    this.completeDate = date || '';
                    this.completeUrl = '{{ url('truck-inspections') }}/' + id + '/complete';
                    this.showComplete = true;
                },
            }
        }
    </script>
    @endpush
</x-app-layout>
