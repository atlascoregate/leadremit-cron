<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PortalMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, $portal)
    {
       
        $current_portal = config('app.portal_type');
        if(($portal == 'admin') && ($current_portal != 'admin')){
            return response()->json('Unfortunately we can not allow you view this resource... kindly contact system administrator');
        }
        // if($portal != $current_portal){
        //     return response()->json('Unfortunately we can not allow you view this resource... kindly contact system administrator');
        // }
        return $next($request);
    }
}
