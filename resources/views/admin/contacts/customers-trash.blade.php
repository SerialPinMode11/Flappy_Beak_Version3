@extends('layouts.static')
@section('title', 'Deleted Accounts - Admin Dashboard')
@section('header-title', 'Customer Accounts — Trash')
@section('header-subtitle', 'Deleted customer accounts. You can restore or permanently delete them.')

@section('content')
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
        </div>
    @endif

    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-trash-alt text-red-400 mr-1"></i> Deleted Accounts
                </h2>
                <a href="{{ route('contactforlist.customers') }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition-colors">
                    <i class="fas fa-arrow-left"></i> Back to Active
                </a>
            </div>
            <div class="flex flex-col items-end gap-2">
                <span class="text-sm text-gray-500">Total: {{ $customers->total() }}</span>
                <form method="GET" action="{{ route('contactforlist.customers.trash') }}" id="trashSearchForm">
                    <input
                        type="text"
                        id="trashSearchInput"
                        name="q"
                        value="{{ request('q', '') }}"
                        placeholder="Search deleted accounts..."
                        class="w-72 max-w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    >
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deleted At</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($customers as $customer)
                        <tr class="bg-red-50/30">
                            <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $customer->id }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $customer->name }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $customer->email }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ optional($customer->deleted_at)->format('M d, Y h:i A') }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-center text-sm">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button"
                                        onclick="openTrashModal('restore', '{{ $customer->id }}', '{{ addslashes($customer->name) }}', '{{ $customer->email }}')"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-md hover:bg-emerald-100 transition-colors" title="Restore account">
                                        <i class="fas fa-undo text-[10px]"></i> Restore
                                    </button>
                                    <button type="button"
                                        onclick="openTrashModal('force-delete', '{{ $customer->id }}', '{{ addslashes($customer->name) }}', '{{ $customer->email }}')"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-red-700 bg-red-50 border border-red-200 rounded-md hover:bg-red-100 transition-colors" title="Delete permanently">
                                        <i class="fas fa-times-circle text-[10px]"></i> Delete Forever
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-6 text-center text-sm text-gray-500">No deleted accounts found.</td>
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
<div id="trashConfirmModal" class="hidden fixed inset-0 z-[100] overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20">
        <div class="fixed inset-0 bg-gray-900/60 transition-opacity" onclick="closeTrashModal()"></div>
        <div class="relative bg-white rounded-xl shadow-2xl max-w-md w-full p-6 z-10">
            <div class="flex items-start gap-4">
                <div id="trashModalIconWrap" class="flex-shrink-0 w-11 h-11 rounded-full flex items-center justify-center">
                    <i id="trashModalIcon" class="text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 id="trashModalTitle" class="text-lg font-semibold text-gray-900 mb-1"></h3>
                    <p id="trashModalDesc" class="text-sm text-gray-600 mb-1"></p>
                    <p id="trashModalUser" class="text-sm font-medium text-gray-800"></p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closeTrashModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 transition-colors">
                    Cancel
                </button>
                <form id="trashModalForm" method="POST">
                    @csrf
                    <input type="hidden" id="trashModalMethod" name="_method" value="">
                    <button type="submit" id="trashModalConfirmBtn" class="px-4 py-2 text-sm font-medium text-white rounded-lg transition-colors">
                        Confirm
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    var trashModalConfig = {
        restore: {
            title: 'Restore Account',
            desc: 'This account will be restored and the customer can log in again.',
            icon: 'fas fa-undo',
            iconBg: 'bg-emerald-100',
            iconColor: 'text-emerald-600',
            btnClass: 'bg-emerald-600 hover:bg-emerald-700',
            btnText: 'Restore Account',
            method: 'POST',
            urlTemplate: '{{ url("contactforlist/customers") }}/{id}/restore'
        },
        'force-delete': {
            title: 'Permanently Delete Account',
            desc: 'This action cannot be undone. All data for this customer will be permanently removed.',
            icon: 'fas fa-exclamation-triangle',
            iconBg: 'bg-red-100',
            iconColor: 'text-red-600',
            btnClass: 'bg-red-600 hover:bg-red-700',
            btnText: 'Delete Permanently',
            method: 'DELETE',
            urlTemplate: '{{ url("contactforlist/customers") }}/{id}/force-delete'
        }
    };

    function openTrashModal(action, id, name, email) {
        var cfg = trashModalConfig[action];
        if (!cfg) return;

        document.getElementById('trashModalTitle').textContent = cfg.title;
        document.getElementById('trashModalDesc').textContent = cfg.desc;
        document.getElementById('trashModalUser').textContent = name + ' (' + email + ')';

        var iconWrap = document.getElementById('trashModalIconWrap');
        iconWrap.className = 'flex-shrink-0 w-11 h-11 rounded-full flex items-center justify-center ' + cfg.iconBg;
        var icon = document.getElementById('trashModalIcon');
        icon.className = cfg.icon + ' text-lg ' + cfg.iconColor;

        var btn = document.getElementById('trashModalConfirmBtn');
        btn.className = 'px-4 py-2 text-sm font-medium text-white rounded-lg transition-colors ' + cfg.btnClass;
        btn.textContent = cfg.btnText;

        var form = document.getElementById('trashModalForm');
        form.action = cfg.urlTemplate.replace('{id}', id);

        var methodInput = document.getElementById('trashModalMethod');
        if (cfg.method === 'DELETE') {
            methodInput.value = 'DELETE';
            methodInput.name = '_method';
        } else {
            methodInput.value = '';
            methodInput.name = '';
        }

        document.getElementById('trashConfirmModal').classList.remove('hidden');
    }

    function closeTrashModal() {
        document.getElementById('trashConfirmModal').classList.add('hidden');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeTrashModal();
    });

    (function () {
        const form = document.getElementById('trashSearchForm');
        const input = document.getElementById('trashSearchInput');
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
