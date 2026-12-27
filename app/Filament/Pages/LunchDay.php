<?php

namespace App\Filament\Pages;

use App\Actions\Lunch\BuildLunchDaySummary;
use App\Support\LunchCalendar;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

class LunchDay extends Page
{
    protected string $view = 'filament.pages.lunch-day';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Готовить и везти';

    protected static ?string $title = 'Обеды на день';

    protected static string|\UnitEnum|null $navigationGroup = 'Обеды';

    protected static ?int $navigationSort = 1;

    #[Url]
    public string $date = '';

    public function mount(): void
    {
        $this->date = $this->selectedDate()->toDateString();
    }

    public function showDay(string $date): void
    {
        $this->date = $date;
        $this->date = $this->selectedDate()->toDateString();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $selected = $this->selectedDate();

        return [
            'days' => LunchCalendar::upcomingDays()->map(fn (CarbonImmutable $date) => [
                'date' => $date->toDateString(),
                'label' => LunchCalendar::dayLabel($date).', '.$date->format('d.m'),
                'is_selected' => $date->equalTo($selected),
            ]),
            'summary' => app(BuildLunchDaySummary::class)->handle($selected),
            'cutoff' => config('lunch.cutoff'),
        ];
    }

    /**
     * The date comes from the URL, so anything unknown falls back to the nearest day.
     */
    protected function selectedDate(): CarbonImmutable
    {
        $days = LunchCalendar::upcomingDays();

        return $days->first(fn (CarbonImmutable $date) => $date->toDateString() === $this->date) ?? $days->first();
    }
}
