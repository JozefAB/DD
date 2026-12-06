<?php

namespace DickDoodle\Studio\Console\Commands;

use DickDoodle\Studio\Services\ReservationService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    /** @var string */
    protected $signature = 'studio:reservations:expire';

    /** @var string */
    protected $description = 'Release elapsed original-artwork reservations';

    /**
     * Execute the command.
     */
    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->expireElapsed();

        $this->info(trans('studio::app.reservations.expired-count', ['count' => $count]));

        return self::SUCCESS;
    }
}
