<?php

namespace App\Support;

use Carbon\CarbonInterface;

class GoogleCalendar
{
    /** An "add to calendar" link for an all-day event. Google treats the end date as exclusive. */
    public static function link(string $title, string $details, CarbonInterface $start, CarbonInterface $end): string
    {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => "[Bicol Ube VCA] {$title}",
            'details' => $details,
            'dates' => $start->format('Ymd').'/'.$end->copy()->addDay()->format('Ymd'),
        ]);
    }
}
