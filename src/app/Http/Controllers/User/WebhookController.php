<?php

namespace App\Http\Controllers\User;

use Str;
use Exception;
use App\Models\User;
use App\Models\Payout;
use GuzzleHttp\Client;
use App\Models\Deposit;
use App\Jobs\WebhookJob;
use App\Models\CallBackLog;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class WebhookController extends Controller
{
    public function index()
    {
        return view('user.webhook.index');
    }

    public function store(Request $request)
    {
        $user = User::find(Auth::user()->id);
        $user->enable_webhook = (isset($request->enable_webhook) && $request->enable_webhook);
        $user->webhook_url = $request->webhook_url ?? $user->webhook_url;
        $user->save();

        return response()->json([
            'message' => __('Webhook details update'),
            'redirect' => route('user.webhook.index')
        ]);
    }

    public function processWebhook()
    {
        $ok['payout'] = $this->payoutWebhooks();
        $ok['payin'] = $this->payInWebhooks();
        return $ok;
    }

    public function payoutWebhooks()
    {
        $transactions = Payout::where('enable_webhook', true)
            ->where('callback_sent', false)
            ->where('status', '<>' , 'pending')
            ->where('callback_attempts', '<', config('app.callback_attempts_count'))
            ->get();
        foreach ($transactions as $unit_tnx) {
            $user = $unit_tnx->user;
            if ($user->enable_webhook) {
                $payload = [
                    'event' => 'payout',
                    'data' => [
                        'reference' => $unit_tnx->reference,
                        'amount' => $unit_tnx->amount,
                        'net_amount' => $unit_tnx->net_amount,
                        'charge' => $unit_tnx->charge,
                        'status' => $unit_tnx->status,
                        'recipient' => [
                            'recipient_name' => $unit_tnx->recipient_name,
                            'recipient_account_number' => $unit_tnx->recipient_account_number,
                            'recipient_bank_code' => $unit_tnx->recipient_bank_code
                        ]
                    ],
                    'key' => $user->public_key
                ];
                dispatch(new WebhookJob($user, $unit_tnx, $payload));
            }
        }
        return 'payin-ok';
    }

    public function payInWebhooks()
    {
        $transactions = Deposit::where('enable_webhook', true)
            ->where('callback_sent', false)
            ->where('status', '<>' , 'pending')
            ->where('callback_attempts', '<', config('app.callback_attempts_count'))
            ->get();
        foreach ($transactions as $unit_tnx) {
            $user = $unit_tnx->user;
            if ($user->enable_webhook) {
                $payload = [
                    'event' => 'payin',
                    'data' => [
                        'type' =>  $unit_tnx->type,
                        'reference' => $unit_tnx->reference,
                        'amount' => $unit_tnx->amount,
                        'net_amount' => $unit_tnx->net_amount,
                        'charge' => $unit_tnx->charge,
                        'status' => $unit_tnx->status,
                        'sender' => [
                            'sender_name' => $unit_tnx->sender_name,
                            'sender_account_number' => $unit_tnx->sender_account_number,
                            'sender_account_number' => $unit_tnx->sender_account_number,
                            'narration' => $unit_tnx->narration
                        ]
                    ],
                ];
                dispatch(new WebhookJob($user, $unit_tnx, $payload));
            }
        }
        return 'payout-ok';
    }
}
