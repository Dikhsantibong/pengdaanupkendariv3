<?php

namespace App\Http\Controllers;

use App\Models\MonthlyBudget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * The Anggaran role, and only it, sets the pagu of each month of a year,
 * which the cash cards and the procurements spend.
 */
class MonthlyBudgetController extends Controller
{
    /**
     * Save the twelve monthly pagu of a year; a month left empty is zero.
     */
    public function update(Request $request): RedirectResponse
    {
        // Only the Anggaran role keeps the pagu; not even the administrator.
        abort_unless(MonthlyBudget::isKeptBy($request->user()), 403);

        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'pagu' => ['required', 'array'],
            'pagu.*' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
        ], [], [
            'year' => 'tahun',
            'pagu.*' => 'pagu',
        ]);

        $year = (int) $validated['year'];
        $userId = $request->user()->id;

        DB::transaction(function () use ($validated, $year, $userId): void {
            foreach (range(1, 12) as $month) {
                $value = (float) ($validated['pagu'][$month] ?? 0);
                $budget = MonthlyBudget::query()->firstOrNew(['year' => $year, 'month' => $month]);

                if (! $budget->exists && $value === 0.0) {
                    continue;
                }

                if ($budget->exists && (float) $budget->pagu_value === $value) {
                    continue;
                }

                $budget->fill(['pagu_value' => $value, 'updated_by' => $userId])->save();
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Pagu anggaran bulanan {$year} disimpan."]);

        return back();
    }
}
