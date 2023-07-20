@extends('layouts.user.charge')

@section('title', $singleCharge->title)

@section('body')
    <div class="ccontainer mt-5" style="margin:0;padding:0">
        <div class="row justify-content-center" style="margin:0;padding:0">
            <div class="col-md-9" style="margin:0">
                <div class="row justify-content-center" style="margin:0;padding:0">
                    @csrf
                    <div class="card">
                        <div class="card-body card-loader">
                            <div class="card-is-loading"></div>
                            <h4 class="card-title font-weight-bold mb-2" id="abcdxx">
                                {{ str($singleCharge->title)->upper() }}
                                <input type="hidden" value="{{ $singleCharge->title }}" id="businessName">
                            </h4>
                            <p class="mb-3">{{ $singleCharge->description }}</p>
                            <div class="row">
                                <div class="col-lg-3 col-xs-12">
                                    <div class="card_side_bar">
                                        <ul class="nav nav-tabs  mt-4" id="nav-tab" role="tablist">
                                            <li class="nav-item active">
                                                <div class="card_tag">
                                                    <a class="nav-link card_tag_class" id="card-tab" data-toggle="tab"
                                                        href="#card" role="tab" aria-controls="home"
                                                        aria-selected="true">
                                                        <img src="/uploads/card.png" alt="" class="">
                                                    </a>
                                                </div>
                                            </li>
                                            <li class="nav-item ">
                                                <div class="card_tag">
                                                    <a class="nav-link card_tag_class" id="transfer-tab" data-toggle="tab"
                                                        href="#transfer" role="tab" aria-controls="home"
                                                        aria-selected="true">
                                                        <img src="/uploads/transfer.png" alt="" class="">
                                                    </a>
                                                </div>
                                            </li>
                                            <li class="nav-item">
                                                <div class="card_tag">
                                                    <a class="nav-link card_tag_class" id="ussd-tab" data-toggle="tab"
                                                        href="#ussd" role="tab" aria-controls="home"
                                                        aria-selected="true">
                                                        <img src="/uploads/ussd.png" alt="" class="">
                                                    </a>
                                                </div>
                                            </li>
                                        </ul>
                                        <div class="secured_by text-center">
                                            Secured By
                                            <img src="/uploads/1/22/sarepay.JPG" alt="" class="">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-9 col-md-12">

                                    <div class="card_action_wrap">
                                        <div class="tab-content" id="nav-tabContent">
                                            <div class="tab-pane  show active" id="card" role="tabpanel"
                                                aria-labelledby="card-tab">
                                                <form id="cardForm" method="post">
                                                    <div class="row stack-up">

                                                        <div class="col-12">
                                                            <div class="form-group text-left">
                                                                <label for="cardnumber" class="">Card
                                                                    Number</label>
                                                                <div class="input-group ">
                                                                    <input class="form-control" type="text"
                                                                        name="cardnumber" id="cardnumber" value="">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="form-group text-left">
                                                                <label for="expirydate" class="">Expiry
                                                                    (mm/yy)</label>
                                                                <div class="input-group ">
                                                                    <input class="form-control" type="text"
                                                                        name="expirydate" id="expirydate"
                                                                        inputmode="numeric" value="">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="form-group text-left">
                                                                <label for="cvv" class="">Cvv</label>
                                                                <div class="input-group ">
                                                                    <input class="form-control" type="text"
                                                                        pattern="[0-9]*" id="cvv"
                                                                        inputmode="numeric" name="cvv"
                                                                        value="">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-12">
                                                            <div class="form-group text-left">
                                                                <label for="amount" class="">Amount</label>
                                                                <div class="input-group ">
                                                                    <div class="input-group-prepend">
                                                                        <span
                                                                            class="input-group-text text-future">{{ $singleCharge->user->currency->symbol }}</span>
                                                                    </div>
                                                                    <input class="form-control" type="number"
                                                                        name="amount"
                                                                        value="{{ round($singleCharge->amount, 2, PHP_ROUND_HALF_ODD) }}"
                                                                        id="amount" step="any"
                                                                        @if ($singleCharge->amount > 0) readonly @endif>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-12">
                                                            <button class="btn btn-dark-blue loading-btn">
                                                                <div class="btn-load">
                                                                    <div class="line"></div>
                                                                    <div class="line"></div>
                                                                    <div class="line"></div>
                                                                </div>
                                                                {{ __('Pay Now') }}
                                                            </button>
                                                        </div>
                                                    </div>
                                                </form>

                                                <form id="actionForm" method="post">
                                                    <div class="stack-up">
                                                        <div class="col-12">
                                                            @include('frontend.singleCharge.partial._btn', [
                                                                'id' => 'pin',
                                                                'id_tab' => 'PIN_REQUIRED',
                                                                'label' => 'Enter Pin',
                                                                'type' => 'password',
                                                                'value' => '',
                                                            ])
                                                            @include('frontend.singleCharge.partial._btn', [
                                                                'id' => 'otp',
                                                                'id_tab' => 'OTP_REQUIRED',
                                                                'label' => 'Enter OTP',
                                                                'type' => 'text',
                                                                'value' => '',
                                                            ])
                                                            @include('frontend.singleCharge.partial._btn', [
                                                                'id' => 'phone',
                                                                'id_tab' => 'PHONE_NUMBER_REQUIRED',
                                                                'label' => 'Enter Phone no',
                                                                'type' => 'text',
                                                                'value' => '',
                                                            ])
                                                            @include('frontend.singleCharge.partial._btn', [
                                                                'id' => 'birthday',
                                                                'id_tab' => 'BIRTHDAY_DATE_REQUIRED',
                                                                'label' => 'Enter Birthday',
                                                                'type' => 'date',
                                                                'value' => '',
                                                            ])
                                                        </div>


                                                        <div class="col-12">

                                                            <div class="confirm-TAB confirm-INFO" id="confirm-SUCCESSFUL">
                                                                <div class="confirm-IMG">
                                                                    <img src="/uploads/success.png" alt=""
                                                                        class="">
                                                                </div>
                                                                <span class="actionInfo">
                                                                    Transaction successful</span>
                                                                </span>
                                                            </div>

                                                            <div class="confirm-TAB confirm-INFO" id="confirm-PENDING">
                                                                <div class="confirm-IMG">
                                                                    <img src="/uploads/causion.png" alt=""
                                                                        class="">
                                                                </div>
                                                                <span class="actionInfo">
                                                                    Something went wrong <span class="refereshBtn"> Try
                                                                        Again </span>
                                                                </span>
                                                            </div>

                                                            <div class="confirm-TAB confirm-INFO" id="confirm-TIMEOUT">
                                                                <div class="confirm-IMG">
                                                                    <img src="/uploads/causion.png" alt=""
                                                                        class="">
                                                                </div>
                                                                <span class="actionInfo">
                                                                    Your Request timed out.. <span class="refereshBtn"> Try
                                                                        Again </span>
                                                                </span>
                                                            </div>

                                                            <div class="confirm-TAB confirm-INFO" id="confirm-FAILED">
                                                                <div class="confirm-IMG">
                                                                    <img src="/uploads/causion.png" alt=""
                                                                        class="">
                                                                </div>
                                                                <span class="actionInfo">
                                                                    Your Request failed <span class="refereshBtn"> Try
                                                                        Again </span>
                                                                </span>
                                                            </div>

                                                            <div class="confirm-TAB confirm-INFO"
                                                                id="confirm-PAY_OFFLINE">
                                                                <div class="confirm-IMG">
                                                                    <img src="/uploads/causion.png" alt=""
                                                                        class="">
                                                                </div>
                                                                <span class="actionInfo">
                                                                    Your Request failed <span class="refereshBtn"> Try
                                                                        Again </span>
                                                                </span>
                                                            </div>

                                                            <div class="confirm-TAB confirm-INFO" id="confirm-OPEN_URL">
                                                                <div class="confirm-IMG">
                                                                    <img src="/uploads/redirecting.gif" alt=""
                                                                        class="">
                                                                </div>
                                                                <span class="actionInfo">
                                                                    Redirecting . . .
                                                                </span>
                                                            </div>
                                                        </div>
                                                </form>
                                            </div>

                                            <form id="phoneTab" method="post">
                                                <div class="stack-up">
                                                    <div class="col-12">
                                                        <div class="form-group text-left">
                                                            <label for="phone_no" class="">Phone Number</label>
                                                            <div class="input-group ">
                                                                <input class="form-control" type="text"
                                                                    name="phone_no" id="phone_no">
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <button class="btn btn-dark-blue loading-btn">
                                                            <div class="btn-load">
                                                                <div class="line"></div>
                                                                <div class="line"></div>
                                                                <div class="line"></div>
                                                            </div>
                                                            {{ __('Confirm Payment') }}
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>



                                        <div class="tab-pane  " id="transfer" role="tabpanel"
                                            aria-labelledby="transfer-tab">
                                            <div class="transfer_content">

                                                <form id="transferForm" method="post">
                                                    <div class="bankTab">
                                                        <h3 id="accountNO">
                                                            -
                                                        </h3>
                                                        <h4 id="accountBank">
                                                            -
                                                        </h4>
                                                        <p>
                                                            This account will expiry in <span id="expiredAt"><b></b></span>
                                                            (<span id="validTill"></span>)
                                                        </p>
                                                        <input type="text" id="accountReference">
                                                    </div>
                                                    <div class="moreInfo">
                                                        <p>Do notify us when you have made your payment </p>
                                                    </div>
                                                    <button class="btn btn-dark-blue loading-btn">
                                                        <div class="btn-load">
                                                            <div class="line"></div>
                                                            <div class="line"></div>
                                                            <div class="line"></div>
                                                        </div>
                                                        {{ __("I've made this Payment") }}
                                                    </button>
                                                </form>

                                                <div id="transferConfirming">

                                                    <div class="bankTab2">
                                                        <div class="confirm-IMG">
                                                            <img src="/uploads/redirecting.gif">
                                                        </div>
                                                        <p>
                                                            Confirming . . .
                                                        </p>
                                                    </div>
                                                </div>

                                                <div id="transferConfirmed">
                                                    <div class="bankTab2">
                                                        <div class="confirm-IMG">
                                                            <img src="/uploads/success.png" alt=""
                                                                class="">
                                                        </div>
                                                        <span class="actionInfo">
                                                            Transaction successful</span>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>















                                        </div>

                                        <div class="tab-pane" id="ussd" role="tabpanel" aria-labelledby="ussd-tab">

                                            <form id="ussdForm"
                                                action="{{ route('frontend.single-charge.gateway', [$singleCharge->uuid]) }}"
                                                method="post"class="">
                                                <div class="row stack-up">
                                                    <div class="col-12">
                                                        <div class="form-group text-left">
                                                            <label for="bank_code" class="">Select Bank
                                                            </label>
                                                            <div class="input-group ">
                                                                <select class="form-control" type="text"
                                                                    name="bank_code" id="bank_code">
                                                                    <option value=""> ~ Select Bank ~ </option>
                                                                    @foreach ($banks as $bank)
                                                                        <option value="{{ $bank->BankCode }} ">
                                                                            {{ $bank->BankName }} </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <div class="form-group text-left">
                                                            <label for="amount" class="">Amount</label>
                                                            <div class="input-group ">
                                                                <div class="input-group-prepend">
                                                                    <span
                                                                        class="input-group-text text-future">{{ $singleCharge->user->currency->symbol }}</span>
                                                                </div>
                                                                <input class="form-control" type="number"
                                                                    name="ussd_amount"
                                                                    value="{{ round($singleCharge->amount, 2, PHP_ROUND_HALF_ODD) }}"
                                                                    id="ussd_amount" step="any"
                                                                    @if ($singleCharge->amount > 0) readonly @endif>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12">
                                                        <div class="form-group text-left">
                                                            <label for="ussd_code" class="">USSD CODE</label>
                                                            <div class="input-group ">
                                                                <input class="form-control" type="text"
                                                                    name="ussd_code" id="ussd_code" readonly>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12">
                                                        <button class="btn btn-dark-blue loading-btn">
                                                            <div class="btn-load">
                                                                <div class="line"></div>
                                                                <div class="line"></div>
                                                                <div class="line"></div>
                                                            </div>
                                                            {{ __('Confirm Payment') }}
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>

                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
