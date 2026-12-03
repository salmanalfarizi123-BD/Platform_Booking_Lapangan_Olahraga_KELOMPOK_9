<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\Role;
use App\Models\Refund;
use App\Models\User;
use App\Models\Venue;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $pending = Refund::where('status', 'pending');

        return [
            Stat::make('Venue aktif', Venue::approved()->count())->description(Venue::where('status', 'pending')->count().' menunggu verifikasi'),
            Stat::make('Pemain terdaftar', User::where('role', Role::Customer->value)->count())->description(User::where('role', Role::Owner->value)->count().' mitra'),
            Stat::make('Refund menunggu', (clone $pending)->count())->description(rupiah((int) (clone $pending)->sum('amount')))->color('warning'),
        ];
    }
}
