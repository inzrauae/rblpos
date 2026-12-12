@extends('layouts.app')
@section('title','Salaries')
@section('page_title','👷 Worker Salaries')
@section('page_subtitle', 'Salaries paid · '.$from->format('d M Y').' – '.$to->format('d M Y').' · deducted from profit')

@section('header_actions')
<a href="{{ route('services.dashboard', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn-outline">📈 View Profit</a>
@endsection

@php
    $cur = $settings['currency_symbol'] ?? 'Rs.';
    $m = fn($v) => $cur.number_format($v, 2);
    $editing = old('_editing');
@endphp

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4"
     x-data="{
        editId: {{ $editing ? (int) $editing : 'null' }},
        form: {
            worker_name: @js(old('worker_name', '')),
            amount: @js(old('amount', '')),
            paid_on: @js(old('paid_on', now()->toDateString())),
            salary_month: @js(old('salary_month', now()->format('Y-m'))),
            method: @js(old('method', 'cash')),
            notes: @js(old('notes', '')),
        },
        edit(p) { this.editId = p.id; this.form = { ...p }; window.scrollTo({ top: 0, behavior: 'smooth' }); },
        reset() {
            this.editId = null;
            this.form = { worker_name: '', amount: '', paid_on: @js(now()->toDateString()), salary_month: @js(now()->format('Y-m')), method: 'cash', notes: '' };
        },
        action() { return this.editId ? @js(url('/salaries')) + '/' + this.editId : @js(route('salaries.store')); },
     }">

    {{-- Add / edit form --}}
    <div class="space-y-4">
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)" x-text="editId ? '✏️ Edit Salary Payment' : '➕ Record Salary Payment'"></h3>
            <form method="POST" :action="action()" class="space-y-3">
                @csrf
                <template x-if="editId"><input type="hidden" name="_method" value="PUT"></template>
                <input type="hidden" name="_editing" :value="editId ?? ''">

                <div>
                    <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Worker *</label>
                    <input type="text" name="worker_name" x-model="form.worker_name" list="worker-list" maxlength="255" required class="input-crystal py-2" placeholder="Worker name">
                    <datalist id="worker-list">
                        @foreach($workers as $w)<option value="{{ $w }}">@endforeach
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Amount *</label>
                    <input type="number" name="amount" x-model="form.amount" step="0.01" min="0.01" required class="input-crystal py-2" placeholder="0.00">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Paid on *</label>
                        <input type="date" name="paid_on" x-model="form.paid_on" required class="input-crystal py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">For month</label>
                        <input type="month" name="salary_month" x-model="form.salary_month" class="input-crystal py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Paid by</label>
                    <select name="method" x-model="form.method" class="input-crystal py-2">
                        @foreach(\App\Models\SalaryPayment::METHODS as $k => $label)
                        <option value="{{ $k }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Notes</label>
                    <input type="text" name="notes" x-model="form.notes" maxlength="500" class="input-crystal py-2" placeholder="e.g. Basic + overtime">
                </div>

                @if($errors->any())
                <p class="text-xs text-rose-500">{{ $errors->first() }}</p>
                @endif

                <button type="submit" class="btn-success w-full" x-text="editId ? '💾 Save Changes' : '✅ Record Salary'"></button>
                <button type="button" x-show="editId" x-cloak @click="reset()" class="btn-outline w-full">Cancel edit</button>
                <p class="text-[11px]" style="color:var(--text-muted)">Salaries count as an expense on the date paid and are taken off gross profit on the Services Dashboard.</p>
            </form>
        </div>

        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">👥 By worker</h3>
            @forelse($byWorker as $w)
            <div class="flex justify-between text-sm py-1.5 border-b last:border-0" style="border-color:var(--border)">
                <a href="{{ request()->fullUrlWithQuery(['worker' => $w->worker_name, 'page' => null]) }}" class="hover:underline">{{ $w->worker_name }} <span class="text-xs" style="color:var(--text-muted)">({{ $w->payments }})</span></a>
                <span class="font-semibold">{{ $m($w->total) }}</span>
            </div>
            @empty
            <p class="text-sm" style="color:var(--text-muted)">No salaries in this period.</p>
            @endforelse
        </div>
    </div>

    {{-- List --}}
    <div class="lg:col-span-2 space-y-4">
        <form method="GET" class="glass-card p-4 flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">From</label>
                <input type="date" name="from" value="{{ $from->toDateString() }}" class="input-crystal py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">To</label>
                <input type="date" name="to" value="{{ $to->toDateString() }}" class="input-crystal py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">Worker</label>
                <select name="worker" class="input-crystal py-2">
                    <option value="">All workers</option>
                    @foreach($workers as $w)
                    <option value="{{ $w }}" @selected(request('worker') === $w)>{{ $w }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-crystal">Apply</button>
            <div class="flex flex-wrap gap-2 ml-auto text-xs">
                <a class="btn-outline btn-sm" href="{{ route('salaries.index') }}">This month</a>
                <a class="btn-outline btn-sm" href="{{ route('salaries.index', ['from' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to' => now()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Last month</a>
                <a class="btn-outline btn-sm" href="{{ route('salaries.index', ['from' => now()->startOfYear()->toDateString(), 'to' => now()->toDateString()]) }}">This year</a>
            </div>
        </form>

        <div class="stat-card border-iridescent">
            <span style="color:var(--text-muted);font-size:12px;font-weight:600;">TOTAL SALARIES{{ request('worker') ? ' · '.request('worker') : '' }}</span>
            <div class="text-2xl font-bold text-rose-500">{{ $m($total) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">Deducted from profit for this period</div>
        </div>

        <div class="glass-card overflow-hidden">
            <table class="data-table">
                <thead><tr><th>Paid on</th><th>Worker</th><th>For month</th><th>Method</th><th>Notes</th><th class="text-right">Amount</th><th></th></tr></thead>
                <tbody>
                    @forelse($payments as $p)
                    <tr>
                        <td>{{ $p->paid_on->format('d M Y') }}</td>
                        <td class="font-semibold">{{ $p->worker_name }}</td>
                        <td>{{ $p->salary_month ? \Carbon\Carbon::createFromFormat('Y-m', $p->salary_month)->format('M Y') : '—' }}</td>
                        <td>{{ $p->method_label }}</td>
                        <td class="text-xs" style="color:var(--text-muted)">{{ $p->notes ?: '—' }}@if($p->recorded_by)<br>by {{ $p->recorded_by }}@endif</td>
                        <td class="text-right font-bold">{{ $m($p->amount) }}</td>
                        <td class="text-right whitespace-nowrap">
                            <button type="button" class="btn-outline btn-sm"
                                @click="edit({ id: {{ $p->id }}, worker_name: @js($p->worker_name), amount: @js(number_format($p->amount, 2, '.', '')), paid_on: @js($p->paid_on->toDateString()), salary_month: @js($p->salary_month ?? ''), method: @js($p->method), notes: @js($p->notes ?? '') })">Edit</button>
                            <form method="POST" action="{{ route('salaries.destroy', $p) }}" class="inline" onsubmit="return confirm('Delete this salary payment?')">
                                @csrf @method('DELETE')
                                <button class="btn-outline btn-sm text-rose-500">Delete</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-8" style="color:var(--text-muted)">No salary payments in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $payments->links() }}
    </div>
</div>
@endsection
