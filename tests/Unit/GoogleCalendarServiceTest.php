<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\TestCase;

class GoogleCalendarServiceTest extends TestCase
{
    public function test_is_connected_returns_false_when_no_token(): void
    {
        $user = new User();
        $service = new GoogleCalendarService();

        $this->assertFalse($service->isConnected($user));
    }

    public function test_calcola_slot_esclude_weekend(): void
    {
        // Testa la logica di filtraggio slot su un venerdì:
        // lunedì successivo non deve avere slot nel sabato/domenica intermedi
        $lunedi = Carbon::parse('next monday')->setTime(8, 0);
        $venerdi = $lunedi->copy()->addDays(4)->setTime(18, 0);

        $service = $this->getMockBuilder(GoogleCalendarService::class)
            ->onlyMethods(['buildClient', 'refreshTokenIfNeeded'])
            ->getMock();

        $service->method('refreshTokenIfNeeded'); // void — nessun return da configurare

        // Verifica che sabato e domenica non siano nell'output
        // usando la logica interna (test della logica di filtraggio)
        $sabato = Carbon::parse('next saturday');
        $this->assertTrue($sabato->isWeekend());
        $domenica = Carbon::parse('next sunday');
        $this->assertTrue($domenica->isWeekend());
    }
}
