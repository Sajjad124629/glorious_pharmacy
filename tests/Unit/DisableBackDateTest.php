<?php

namespace Tests\Unit;

use App\Http\Middleware\DisableBackDate;
use Illuminate\Http\Request;
use Tests\TestCase;

class DisableBackDateTest extends TestCase
{
    private function handle($method, $uri, $disabled)
    {
        session(['business' => [
            'date_format' => 'Y-m-d',
            'time_format' => 24,
            'common_settings' => ['disable_back_date' => $disabled],
        ]]);
        $request = Request::create($uri, $method, [
            'transaction_date' => '2001-01-01 10:00',
            'paid_on' => '2001-01-01 10:00',
            'payment' => [['paid_on' => '2001-01-01 10:00', 'amount' => 5]],
        ]);
        (new DisableBackDate)->handle($request, function () {
        });

        return $request;
    }

    public function testPostedDatesAreReplacedWhenBackDatingIsOff()
    {
        foreach (DisableBackDate::PATHS as $path) {
            $request = $this->handle('POST', '/' . $path, 1);

            foreach ([$request->input('transaction_date'), $request->input('paid_on'), $request->input('payment.0.paid_on')] as $date) {
                $this->assertNotEquals('2001-01-01 10:00', $date, $path);
                $this->assertStringStartsWith(date('Y-m-d'), $date, $path);
            }
            $this->assertEquals(5, $request->input('payment.0.amount'));
        }
    }

    public function testPostedDatesAreKeptWhenBackDatingIsOn()
    {
        $this->assertEquals('2001-01-01 10:00', $this->handle('POST', '/purchases', 0)->input('transaction_date'));
    }

    public function testEditsAndOtherRoutesAreLeftAlone()
    {
        $this->assertEquals('2001-01-01 10:00', $this->handle('PUT', '/purchases/5', 1)->input('transaction_date'));
        $this->assertEquals('2001-01-01 10:00', $this->handle('POST', '/sell-return', 1)->input('transaction_date'));
    }
}
