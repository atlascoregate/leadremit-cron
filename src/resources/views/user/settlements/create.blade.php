@extends('layouts.user.master')

@section('title', __('Settlement Account'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('user.dashboard.index') }}"><i class="fas fa-home"></i></a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Settlement Account') }}</li>
@endsection

@section('actions')
    <a href="{{ route('user.settlements.index') }}" class="btn btn-sm btn-neutral"><i class="fa fa-list" aria-hidden="true"></i> {{ __('View list') }}</a>
@endsection

@php
    $option = get_option('charges');
@endphp

@section('content')
    <div class="row justify-content-center">
        <div class="col-sm-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0 h3 font-weight-bolder">{{ __('Create Settlement Amount') }}</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('user.settlements.store') }}" method="post" class="ajaxform_instant_reload">
                        @csrf

                        <div class="row">
                            <div class="col-sm-12 mb-4">
                                <select name="bank_code" id="bank_code" class="form-control" required>
                                    <option value="">-{{ __('Select Bank') }}-</option>
                                    @foreach ($banks as $bank)
                                        <option value="{{ $bank->code }}">{{ isset($bank->name) ? $bank->name : ''}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-12 mb-4">
                                <input type="number" name="account_number" id="account_number" class="form-control" placeholder="{{ __("Account Number") }}" required="">
                            </div>
                            <div class="col-sm-12 mb-4">
                            <input type="text" name="account_name" id="account_name" class="form-control" placeholder="{{ __("Account Name") }}" readonly>
                            </div>
                        </div>

                        <div class="text-right mt-2">
                            <button type="submit" class="btn btn-neutral btn-block submit-btn">
                                {{ __('Submit') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
<script>
    $("#account_number").blur(function () {
    var account_no = $("#account_number").val();
    var bank_code = $("#bank_code").val();
    $("#error").hide();

    $("#account_name").val("");
    $.ajax({
        type: "post",
        url: "{{url('user/verify-account')}}",
        
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            "api-key" : "{{config('api.key')}}",
        },
        data: {
            account_number: account_no,
            bank_code: bank_code,
        },

        dataType: "json",
       
        success: function (result) {
            console.log(result)
            if (result) {
                result.data
                    ? $("#account_name").val(result.data.account_name)
                    : $("#error").show();
            } else {
                $("#error").show();
            }
        },
        error: function (request, status, error) { 
            console.log(error);
        },
    });
    return false;
});
</script>
@endpush
