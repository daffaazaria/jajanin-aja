<?php

namespace App\Console\Commands;

use App\Models\Restaurant;
use Illuminate\Console\Command;

class UpdateRestaurantHours extends Command
{
    protected $signature = 'restaurants:update-hours';

    protected $description = 'Update restaurant open state from operating hours';

    public function handle(): int
    {
        $now = now();
        $day = (int) $now->format('w');
        $time = $now->format('H:i:s');
        $restaurants = Restaurant::query()
            ->where('is_active', true)
            ->whereHas('operatingHours', fn ($query) => $query->where('day_of_week', $day))
            ->with(['operatingHours' => fn ($query) => $query->where('day_of_week', $day)])
            ->get();

        foreach ($restaurants as $restaurant) {
            $hour = $restaurant->operatingHours->first();
            $isOpen = ! $hour->is_closed
                && $hour->open_time
                && $hour->close_time
                && $time >= $hour->open_time
                && $time <= $hour->close_time;
            $restaurant->update(['is_open' => $isOpen]);
        }

        $this->info('Updated '.$restaurants->count().' restaurants.');

        return self::SUCCESS;
    }
}
