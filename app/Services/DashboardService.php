<?php

namespace App\Services;

use App\Enums\InsuranceType;
use App\Enums\SaleStatus;
use App\Models\Claim;
use App\Models\Owner;
use App\Models\Sale;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Live office totals, charts, and the next renewals.
     *
     * Date grouping happens in PHP so the same code runs on MySQL in the
     * office and on SQLite in tests. The sale table is small enough for that.
     *
     * @return array<string, mixed>
     */
    public function metrics(): array
    {
        $sales = Sale::query()->get(['saleId', 'company', 'insuranceType', 'status', 'startDate']);
        $expiringQuery = Sale::query()
            ->with('owner')
            ->where('status', SaleStatus::Active->value)
            ->whereBetween('endDate', [now(), now()->addDays(30)])
            ->orderBy('endDate');
        $unpaid = $this->unpaidBalances();

        return [
            'ownerCount' => Owner::query()->where('type', 'account')->count(),
            'leadCount' => Owner::query()->where('type', 'lead')->count(),
            'saleCount' => $sales->count(),
            'claimCount' => Claim::query()->count(),
            'activeCount' => $sales->where('status', SaleStatus::Active->value)->count(),
            'expiringCount' => (clone $expiringQuery)->count(),
            'unpaidCount' => $unpaid['count'],
            'unpaidTotal' => $unpaid['total'],
            'expiring' => $expiringQuery->limit(10)->get(),
            'byStatus' => $this->statusBreakdown($sales),
            'byType' => $this->typeBreakdown($sales),
            'byYear' => $this->yearBreakdown($sales),
            'byMonth' => $this->monthBreakdown($sales),
            'byCompany' => $this->companyBreakdown($sales),
            'chartYear' => (int) now()->year,
        ];
    }

    /**
     * Count matches the balances report (any non-zero remainder).
     * Total is money still owed, so credit balances are left out.
     *
     * @return array{count: int, total: float}
     */
    private function unpaidBalances(): array
    {
        $lastIds = Transaction::query()
            ->select('saleId', DB::raw('MAX(transId) as last_trans_id'))
            ->groupBy('saleId')
            ->pluck('last_trans_id');

        $rows = Transaction::query()
            ->whereIn('transId', $lastIds)
            ->where('remainder', '!=', 0)
            ->get(['remainder']);

        return [
            'count' => $rows->count(),
            'total' => round((float) $rows->where('remainder', '>', 0)->sum('remainder'), 2),
        ];
    }

    /**
     * @param  Collection<int, Sale>  $sales
     * @return list<array{key: string, label: string, count: int, percent: float}>
     */
    private function statusBreakdown(Collection $sales): array
    {
        $counts = $sales->countBy(fn (Sale $sale): string => (string) $sale->status);
        $rows = [];

        foreach (SaleStatus::cases() as $status) {
            $rows[] = [
                'key' => $status->value,
                'label' => $status->label(),
                'count' => (int) ($counts[$status->value] ?? 0),
            ];
        }

        return $this->withPercents($rows);
    }

    /**
     * @param  Collection<int, Sale>  $sales
     * @return list<array{key: string, label: string, count: int, percent: float}>
     */
    private function typeBreakdown(Collection $sales): array
    {
        $counts = $sales->countBy(fn (Sale $sale): string => (string) $sale->insuranceType);
        $rows = [];

        foreach (InsuranceType::cases() as $type) {
            $rows[] = [
                'key' => $type->value,
                'label' => $type->label(),
                'count' => (int) ($counts[$type->value] ?? 0),
            ];
            unset($counts[$type->value]);
        }

        foreach ($counts as $key => $count) {
            if ($key === '') {
                continue;
            }

            $rows[] = [
                'key' => (string) $key,
                'label' => (string) $key,
                'count' => (int) $count,
            ];
        }

        return $this->withPercents($rows);
    }

    /**
     * @param  Collection<int, Sale>  $sales
     * @return list<array{key: string, label: string, count: int, percent: float}>
     */
    private function yearBreakdown(Collection $sales): array
    {
        $currentYear = (int) now()->year;
        $counts = [];

        foreach ($sales as $sale) {
            if ($sale->startDate === null) {
                continue;
            }

            $year = (int) $sale->startDate->year;
            $counts[$year] = ($counts[$year] ?? 0) + 1;
        }

        $rows = [];
        for ($year = $currentYear - 9; $year <= $currentYear; $year++) {
            $rows[] = [
                'key' => (string) $year,
                'label' => (string) $year,
                'count' => (int) ($counts[$year] ?? 0),
            ];
        }

        return $this->withPercents($rows);
    }

    /**
     * @param  Collection<int, Sale>  $sales
     * @return list<array{key: string, label: string, count: int, percent: float}>
     */
    private function monthBreakdown(Collection $sales): array
    {
        $year = (int) now()->year;
        $counts = array_fill(1, 12, 0);

        foreach ($sales as $sale) {
            if ($sale->startDate === null || (int) $sale->startDate->year !== $year) {
                continue;
            }

            $counts[(int) $sale->startDate->month]++;
        }

        $rows = [];
        for ($month = 1; $month <= 12; $month++) {
            $rows[] = [
                'key' => sprintf('%02d', $month),
                'label' => now()->startOfYear()->month($month)->translatedFormat('M'),
                'count' => $counts[$month],
            ];
        }

        return $this->withPercents($rows);
    }

    /**
     * @param  Collection<int, Sale>  $sales
     * @return list<array{key: string, label: string, count: int, percent: float}>
     */
    private function companyBreakdown(Collection $sales): array
    {
        $counts = $sales
            ->countBy(fn (Sale $sale): string => trim((string) $sale->company) !== '' ? (string) $sale->company : __('dashboard.unknown_company'))
            ->sortDesc();

        $rows = [];
        $other = 0;
        $index = 0;

        foreach ($counts as $company => $count) {
            if ($index < 8) {
                $rows[] = [
                    'key' => (string) $company,
                    'label' => (string) $company,
                    'count' => (int) $count,
                ];
            } else {
                $other += (int) $count;
            }
            $index++;
        }

        if ($other > 0) {
            $rows[] = [
                'key' => 'other',
                'label' => __('dashboard.other_companies'),
                'count' => $other,
            ];
        }

        return $this->withPercents($rows);
    }

    /**
     * @param  list<array{key: string, label: string, count: int}>  $rows
     * @return list<array{key: string, label: string, count: int, percent: float}>
     */
    private function withPercents(array $rows): array
    {
        $max = 0;
        foreach ($rows as $row) {
            $max = max($max, $row['count']);
        }

        return array_map(function (array $row) use ($max): array {
            $row['percent'] = $max > 0 ? round(($row['count'] / $max) * 100, 1) : 0.0;

            return $row;
        }, $rows);
    }
}
