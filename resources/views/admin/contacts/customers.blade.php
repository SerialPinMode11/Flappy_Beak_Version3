@extends('layouts.static')
@section('title', 'Customer Accounts - Admin Dashboard')
@section('header-title', 'Customer Accounts')
@section('header-subtitle', 'View all registered customer accounts that can access the customer dashboard and product pages.')

@section('content')
@php
    $search = request('q', '');
    $nameSort = request('name_sort', '');
    $nextNameSort = $nameSort === 'asc' ? 'desc' : 'asc';
@endphp
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
        </div>
    @endif

    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <h2 class="text-lg font-semibold text-gray-800">Registered Customer Users</h2>
                <a href="{{ route('contactforlist.customers.trash') }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition-colors">
                    <i class="fas fa-trash-alt"></i> Trash
                </a>
            </div>
            <div class="flex flex-col items-end gap-2">
                <span class="text-sm text-gray-500">Total on this page: {{ $customers->count() }}</span>
                <form method="GET" action="{{ route('contactforlist.customers') }}" id="customerSearchForm">
                    <input
                        type="text"
                        id="customerSearchInput"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Search Name, Email, Phone, City, Registered Date..."
                        class="w-80 max-w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    >
                    @if(in_array($nameSort, ['asc', 'desc'], true))
                        <input type="hidden" name="name_sort" value="{{ $nameSort }}">
                    @endif
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <a
                                href="{{ route('contactforlist.customers', array_filter(['q' => $search ?: null, 'name_sort' => $nextNameSort])) }}"
                                class="inline-flex items-center gap-1 hover:text-indigo-600"
                                title="Sort by Name"
                            >
                                Name
                                @if($nameSort === 'asc')
                                    <i class="fas fa-sort-alpha-down text-indigo-500"></i>
                                @elseif($nameSort === 'desc')
                                    <i class="fas fa-sort-alpha-up text-indigo-500"></i>
                                @else
                                    <i class="fas fa-sort text-gray-400"></i>
                                @endif
                            </a>
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">City</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registered</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($customers as $customer)
                        <tr class="{{ $customer->isBanned() ? 'bg-red-50/50' : '' }}">
                            <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $customer->id }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $customer->name }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $customer->email }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $customer->phone ?: 'N/A' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $customer->city ?: 'N/A' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-center text-sm">
                                @if($customer->isBanned())
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700">Revoked</span>
                                @elseif($customer->email_verified_at)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">Active</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-700">Unverified</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ optional($customer->created_at)->format('M d, Y h:i A') }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-center text-sm">
                                <div class="flex items-center justify-center gap-1">
                                    @if($customer->isBanned())
                                        <button type="button"
                                            onclick="openModal('grant', '{{ $customer->id }}', '{{ addslashes($customer->name) }}', '{{ $customer->email }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-md hover:bg-emerald-100 transition-colors" title="Grant access">
                                            <i class="fas fa-unlock text-[10px]"></i> Grant
                                        </button>
                                    @else
                                        <button type="button"
                                            onclick="openModal('revoke', '{{ $customer->id }}', '{{ addslashes($customer->name) }}', '{{ $customer->email }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-md hover:bg-amber-100 transition-colors" title="Revoke access">
                                            <i class="fas fa-ban text-[10px]"></i> Revoke
                                        </button>
                                    @endif
                                    <button type="button"
                                        onclick="openModal('delete', '{{ $customer->id }}', '{{ addslashes($customer->name) }}', '{{ $customer->email }}')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-red-700 bg-red-50 border border-red-200 rounded-md hover:bg-red-100 transition-colors" title="Move to trash">
                                        <i class="fas fa-trash-alt text-[10px]"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-6 text-center text-sm text-gray-500">No customer accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $customers->links() }}
    </div>
</div>

{{-- Confirmation Modal --}}
<div id="confirmModal" class="hidden fixed inset-0 z-[100] overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20">
        <div class="fixed inset-0 bg-gray-900/60 transition-opacity" onclick="closeModal()"></div>
        <div class="relative bg-white rounded-xl shadow-2xl max-w-md w-full p-6 z-10">
            <div class="flex items-start gap-4">
                <div id="modalIconWrap" class="flex-shrink-0 w-11 h-11 rounded-full flex items-center justify-center">
                    <i id="modalIcon" class="text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 id="modalTitle" class="text-lg font-semibold text-gray-900 mb-1"></h3>
                    <p id="modalDesc" class="text-sm text-gray-600 mb-1"></p>
                    <p id="modalUser" class="text-sm font-medium text-gray-800"></p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 transition-colors">
                    Cancel
                </button>
                <form id="modalForm" method="POST">
                    @csrf
                    <input type="hidden" id="modalMethod" name="_method" value="">
                    <button type="submit" id="modalConfirmBtn" class="px-4 py-2 text-sm font-medium text-white rounded-lg transition-colors">
                        Confirm
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    var modalConfig = {
        revoke: {
            title: 'Revoke Account Access',
            desc: 'This customer will no longer be able to log in. You can grant access back later.',
            icon: 'fas fa-ban',
            iconBg: 'bg-amber-100',
            iconColor: 'text-amber-600',
            btnClass: 'bg-amber-600 hover:bg-amber-700',
            btnText: 'Revoke Access',
            method: 'POST',
            urlTemplate: '{{ url("contactforlist/customers") }}/{id}/ban'
        },
        grant: {
            title: 'Grant Account Access',
            desc: 'This customer will be able to log in and access their account again.',
            icon: 'fas fa-unlock',
            iconBg: 'bg-emerald-100',
            iconColor: 'text-emerald-600',
            btnClass: 'bg-emerald-600 hover:bg-emerald-700',
            btnText: 'Grant Access',
            method: 'POST',
            urlTemplate: '{{ url("contactforlist/customers") }}/{id}/unban'
        },
        'delete': {
            title: 'Move Account to Trash',
            desc: 'This account will be soft-deleted. You can restore it from the Trash page later.',
            icon: 'fas fa-trash-alt',
            iconBg: 'bg-red-100',
            iconColor: 'text-red-600',
            btnClass: 'bg-red-600 hover:bg-red-700',
            btnText: 'Move to Trash',
            method: 'DELETE',
            urlTemplate: '{{ url("contactforlist/customers") }}/{id}'
        }
    };

    function openModal(action, id, name, email) {
        var cfg = modalConfig[action];
        if (!cfg) return;

        document.getElementById('modalTitle').textContent = cfg.title;
        document.getElementById('modalDesc').textContent = cfg.desc;
        document.getElementById('modalUser').textContent = name + ' (' + email + ')';

        var iconWrap = document.getElementById('modalIconWrap');
        iconWrap.className = 'flex-shrink-0 w-11 h-11 rounded-full flex items-center justify-center ' + cfg.iconBg;
        var icon = document.getElementById('modalIcon');
        icon.className = cfg.icon + ' text-lg ' + cfg.iconColor;

        var btn = document.getElementById('modalConfirmBtn');
        btn.className = 'px-4 py-2 text-sm font-medium text-white rounded-lg transition-colors ' + cfg.btnClass;
        btn.textContent = cfg.btnText;

        var form = document.getElementById('modalForm');
        form.action = cfg.urlTemplate.replace('{id}', id);

        var methodInput = document.getElementById('modalMethod');
        if (cfg.method === 'DELETE') {
            methodInput.value = 'DELETE';
            methodInput.name = '_method';
        } else {
            methodInput.value = '';
            methodInput.name = '';
        }

        document.getElementById('confirmModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('confirmModal').classList.add('hidden');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModal();
    });

    (function () {
        const form = document.getElementById('customerSearchForm');
        const input = document.getElementById('customerSearchInput');
        if (!form || !input) return;

        let debounceTimer = null;
        const initialValue = (input.value || '').trim();

        input.addEventListener('input', function () {
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                const currentValue = (input.value || '').trim();
                if (currentValue === initialValue) return;
                form.submit();
            }, 350);
        });
    })();
</script>
@endpush
@endsection
