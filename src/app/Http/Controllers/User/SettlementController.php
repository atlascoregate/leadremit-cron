<?php

namespace App\Http\Controllers\User;

use App\Models\Bank;
use App\Models\UserBank;
use App\Mail\SettlementMail;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use App\Services\Disbursement\DisbursementServices;

class SettlementController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user_banks = UserBank::whereUserId(\Auth::id())->latest()->paginate();
        return view('user.settlements.index', compact('user_banks'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $banks = Bank::select('name', 'id', 'code')->get();
        return view('user.settlements.create', compact('banks'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'bank_code' => 'required',
            'account_number' => 'required',
        ]);

        $data = [
            'account_name' => $request->account_name,
            'account_type' => 'business',
            'account_number' => $request->account_number,
            'routing_number' => '',
        ];

        $bank_id = Bank::whereCode($request->bank_code)->value('id');
        $payload = UserBank::create([
            'user_id' => auth()->id(),
            'bank_id' => $bank_id,
            'data' => $data
        ]);

        //send email
        if (config('system.queue.mail')) {
            Mail::to(auth()->user()->email)->queue(new SettlementMail($payload));
        } else {
            Mail::to(auth()->user()->email)->send(new SettlementMail($payload));
        }

        return response()->json([
            'redirect' => route('user.settlements.index'),
            'message' => "Account created successfully ",
        ], 200);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function lookUpAccountNumber(Request $request)
    {
        $data = [
            "bank_code" => $request->bank_code,
            "account_number" =>$request->account_number
        ];

        $account_number = (new DisbursementServices)->verifyAccountDirect($data);
        return response()->json($account_number);
    }
}
