<?php

namespace App\Http\Controllers;

use App\Models\SalaryPayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Record wages paid to workers. They are deducted from profit as an expense. */
class SalaryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to'   => 'nullable|date|after_or_equal:from',
        ]);

        $from = $request->from ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to   = $request->to   ? Carbon::parse($request->to)->endOfDay()     : now()->endOfDay();

        $base = SalaryPayment::whereBetween('paid_on', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($request->worker, fn ($q, $w) => $q->where('worker_name', $w));

        $payments = (clone $base)->orderByDesc('paid_on')->orderByDesc('id')->paginate(25)->withQueryString();
        $total    = (float) (clone $base)->sum('amount');
        $byWorker = (clone $base)->groupBy('worker_name')
            ->selectRaw('worker_name, SUM(amount) as total, COUNT(*) as payments')
            ->orderByDesc('total')->get();

        $workers = SalaryPayment::query()->distinct()->orderBy('worker_name')->pluck('worker_name')
            ->merge(User::where('is_active', true)->orderBy('name')->pluck('name'))
            ->unique()->sort()->values();
        $users = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('salaries.index', compact('payments', 'total', 'byWorker', 'workers', 'users', 'from', 'to'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['recorded_by'] = auth()->user()?->name;
        SalaryPayment::create($data);

        return back()->with('success', 'Salary of '.number_format($data['amount'], 2).' recorded for '.$data['worker_name'].'.');
    }

    public function update(Request $request, SalaryPayment $salary)
    {
        $salary->update($this->validated($request));
        return redirect()->route('salaries.index')->with('success', 'Salary payment updated.');
    }

    public function destroy(SalaryPayment $salary)
    {
        $salary->delete();
        return back()->with('success', 'Salary payment deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'worker_name'  => 'required|string|max:255',
            'user_id'      => 'nullable|exists:users,id',
            'amount'       => 'required|numeric|min:0.01|max:9999999999',
            'paid_on'      => 'required|date',
            'salary_month' => 'nullable|date_format:Y-m',
            'method'       => ['required', Rule::in(array_keys(SalaryPayment::METHODS))],
            'notes'        => 'nullable|string|max:500',
        ]);

        // Link to a system user when the name matches one.
        if (empty($data['user_id'])) {
            $data['user_id'] = User::where('name', $data['worker_name'])->value('id');
        }

        return $data;
    }
}
