<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\BiomassLog;
use App\Models\FeedingLog;
use App\Models\HarvestLog;
use App\Models\User;
use App\Models\WasteIntakeLog;
use App\Support\Clock;
use App\Support\Decimal;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/** KPI memakai periode WIB; FCR hanya cohort batch selesai yang sama. */
class DashboardService
{
    public function ownerKpis(User $actor, string $month): array
    {
        Gate::forUser($actor)->authorize('manage');
        Validator::make(['month' => $month], ['month' => 'required|date_format:Y-m'])->validate();
        [$from,$until] = Clock::month($month);
        $harvest = HarvestLog::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until);
        $maggot = (string) (clone $harvest)->sum('maggot_kg');
        $kasgot = (string) (clone $harvest)->sum('kasgot_kg');
        $income = (clone $harvest)->selectRaw('COALESCE(SUM(maggot_kg*maggot_price + kasgot_kg*kasgot_price),0) AS total')->value('total');
        $fed = (string) FeedingLog::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->sum('weight_kg');
        $received = (string) WasteIntakeLog::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->sum('weight_kg');
        $cohort = Batch::query()->where('status', 'completed')->withSum('feedingLogs', 'weight_kg')->withSum('harvestLogs', 'maggot_kg')->get();
        $fcr = null;
        if ($cohort->isNotEmpty() && $cohort->every(fn (Batch $batch): bool => bccomp((string) ($batch->feeding_logs_sum_weight_kg ?? 0), '0', 3) > 0 && bccomp((string) ($batch->harvest_logs_sum_maggot_kg ?? 0), '0', 3) > 0)) {
            $feed = Decimal::sum($cohort->pluck('feeding_logs_sum_weight_kg'));
            $yield = Decimal::sum($cohort->pluck('harvest_logs_sum_maggot_kg'));
            $fcr = bcdiv($feed, $yield, 3);
        }

        return ['maggot_kg' => $maggot, 'kasgot_kg' => $kasgot, 'fed_tons' => bcdiv($fed, '1000', 3),
            'fed_kg' => $fed, 'received_kg' => $received, 'income' => (string) $income, 'fcr' => $fcr,
            'active_batches' => Batch::query()->whereIn('status', ['active', 'ready'])->whereNull('archived_at')->count()];
    }

    public function charts(User $actor, string $month, ?int $batchId): array
    {
        Gate::forUser($actor)->authorize('manage');
        Validator::make(['month' => $month], ['month' => 'required|date_format:Y-m'])->validate();
        [$from,$until] = Clock::month($month);
        $biomass = BiomassLog::query()->where('batch_id', $batchId ?? 0)->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->orderByDesc('occurred_at')->orderByDesc('id')->limit(60)->get()->reverse()->values();
        $daily = FeedingLog::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->orderBy('occurred_at')->get()->groupBy(fn (FeedingLog $log): string => $log->occurred_at->timezone(config('maggot.timezone'))->format('d M'));
        $harvestDaily = HarvestLog::query()->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->orderBy('occurred_at')->get()->groupBy(fn (HarvestLog $log): string => $log->occurred_at->timezone(config('maggot.timezone'))->format('d M'));

        return [
            'biomass' => ['labels' => $biomass->map(fn (BiomassLog $log): string => Clock::display($log->occurred_at))->all(), 'values' => $biomass->pluck('weight_kg')->all()],
            'feeding' => ['labels' => $daily->keys()->all(), 'values' => $daily->map(fn ($logs): string => Decimal::sum($logs->pluck('weight_kg')))->values()->all()],
            'harvest' => ['labels' => $harvestDaily->keys()->all(),
                'maggot' => $harvestDaily->map(fn ($logs): string => Decimal::sum($logs->pluck('maggot_kg')))->values()->all(),
                'kasgot' => $harvestDaily->map(fn ($logs): string => Decimal::sum($logs->pluck('kasgot_kg')))->values()->all()],
        ];
    }
}
