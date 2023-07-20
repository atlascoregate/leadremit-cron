<?php

namespace App\Http\Controllers\User;

use App\Models\User;
use App\Models\UserAccount;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Deposit;
use Illuminate\Support\Facades\Auth;
use App\Services\Collection\CollectionServices;
use Exception;
use App\Helpers\IsVerified;

class VirtualAccountController extends Controller
{
    use IsVerified;
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user_accounts = UserAccount::where('user_id', auth()->id())->latest()->paginate();
        return view('user.virtual-account.index', compact('user_accounts'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('user.virtual-account.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        //verification checks
        if(!$this->isVerified($user)) 
        {
            return back()->with('error', 'Opps! You can only perform action with a verified account.');
        }
        
        try {
            $request->validate([
                'first_name' => 'required',
                'last_name' => 'required',
                'bvn' => 'required|numeric|min:1',
                'dob' => 'required|date',
            ]);

            $data = [
                "first_name" => $request->first_name,
                "last_name" => $request->last_name,
                "bvn" => $request->bvn,
                "date_of_birth" => $request->dob,
            ];

            $user = User::find(Auth::user()->id);
            $virtual_account = (new CollectionServices($user, $data))->virtualAccount();

            if (!$virtual_account->success) {
                return back()->with('error', $virtual_account->message);
            }
            return redirect()->route('user.virtual-accounts.index')->with('success', $virtual_account->message);
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($account_no)
    {
        $transactions = Deposit::where('type_reference', $account_no)->paginate();
        return view('user.virtual-account.show',compact('transactions'));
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
}
