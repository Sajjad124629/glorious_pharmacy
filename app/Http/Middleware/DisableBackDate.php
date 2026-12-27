<?php

namespace App\Http\Middleware;

use App\Utils\Util;
use Closure;

class DisableBackDate
{
    //Create routes of the screens whose date field the business can hide.
    const PATHS = ['pos', 'purchases', 'stock-adjustments', 'expenses', 'payments', 'payments/pay-contact-due'];

    /**
     * When back dating is off the hidden date field must not be trusted, so the
     * posted dates are replaced with the current time.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if ($request->isMethod('post') && $request->is(...self::PATHS)
            && session('business.common_settings.disable_back_date')) {
            $now = (new Util)->format_date('now', true);
            $payments = $request->input('payment');
            if (is_array($payments)) {
                foreach ($payments as $key => $payment) {
                    if (is_array($payment)) {
                        $payments[$key]['paid_on'] = $now;
                    }
                }
                $request->merge(['payment' => $payments]);
            }
            $request->merge(['transaction_date' => $now, 'paid_on' => $now]);
        }

        return $next($request);
    }
}
