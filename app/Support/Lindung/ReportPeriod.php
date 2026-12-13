<?php

namespace App\Support\Lindung;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The window a Lindung report covers, chosen from a few presets or a custom
 * range. Read from the query string so a report can be linked and exported
 * exactly as it was seen.
 */
final class ReportPeriod
{
    public const PRESETS = ['today', 'last_7_days', 'last_30_days', 'this_month', 'previous_month', 'custom'];

    public function __construct(
        public readonly string $preset,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $until,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $preset = in_array($request->query('period'), self::PRESETS, true) ? $request->query('period') : 'last_30_days';
        $today = CarbonImmutable::today();

        if ($preset === 'custom') {
            $from = rescue(fn () => CarbonImmutable::parse((string) $request->query('from'))->startOfDay(), null, false);
            $until = rescue(fn () => CarbonImmutable::parse((string) $request->query('until'))->endOfDay(), null, false);

            if ($from && $until && $from->lte($until) && $from->diffInDays($until) <= 731) {
                return new self('custom', $from, $until);
            }

            $preset = 'last_30_days';
        }

        [$from, $until] = match ($preset) {
            'today' => [$today, $today->endOfDay()],
            'last_7_days' => [$today->subDays(6), $today->endOfDay()],
            'this_month' => [$today->startOfMonth(), $today->endOfDay()],
            'previous_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            default => [$today->subDays(29), $today->endOfDay()],
        };

        return new self($preset, $from, $until);
    }

    /**
     * @return array{period: string, from?: string, until?: string}
     */
    public function query(): array
    {
        return $this->preset === 'custom'
            ? ['period' => 'custom', 'from' => $this->from->toDateString(), 'until' => $this->until->toDateString()]
            : ['period' => $this->preset];
    }

    public function label(): string
    {
        return $this->from->translatedFormat('j M Y').' – '.$this->until->translatedFormat('j M Y');
    }
}
