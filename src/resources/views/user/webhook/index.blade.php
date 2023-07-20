@extends('layouts.user.master')

@section('title', __('Webhook Settings'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('user.dashboard.index') }}"><i class="fas fa-home"></i></a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Webhook Settings') }}</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header header-elements-inline mb-1">
                    <h3 class="mb-0 font-weight-bolder">{{ __('Webhook Settings') }}</h3>
                </div>
                <div class="card-body pt-0">
                    <form action="{{ route('user.webhook.store') }}" method="post" class="ajaxform_instant_reload"
                        id="webhookForm">
                        @csrf
                        <div class="form-group row">
                            <div class="col-12">
                                <div class="checkbox_wrap">
                                    <input type="checkbox" id="enable_webhook" name="enable_webhook" value="true"
                                        style="-webkit-appearance:auto !important" @checked(auth()->user()->enable_webhook)>
                                    <label for="vehicle1"> Enable Webhook</label><br>
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text text-xs text-uppercase">
                                            URL
                                        </span>
                                    </div>

                                    <input type="text" name="webhook_url" class="form-control"
                                        value="{{ auth()->user()->webhook_url }}" placeholder="https://example.com"
                                        name="webhook_url" id="webhook_url"
                                        pattern="[Hh][Tt][Tt][Pp][Ss]?:\/\/(?:(?:[a-zA-Z\u00a1-\uffff0-9]+-?)*[a-zA-Z\u00a1-\uffff0-9]+)(?:\.(?:[a-zA-Z\u00a1-\uffff0-9]+-?)*[a-zA-Z\u00a1-\uffff0-9]+)*(?:\.(?:[a-zA-Z\u00a1-\uffff]{2,}))(?::\d{2,5})?(?:\/[^\s]*)?"
                                        @if (auth()->user()->enable_webhook) required @else readOnly @endif>

                                    <div class="input-group-prepend">
                                        <span class="input-group-text clipboard-button"
                                            data-clipboard-text="{{ auth()->user()->webhook_url }}"
                                            data-message="{{ __('Copy webhook URL') }}">
                                            <i class="fas fa-copy"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <button type="submit"
                                class="btn btn-neutral btn-sm submit-button" @disabled(!auth()->user()->enable_webhook)>{{ __('Set Webhook') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{ asset('plugins/clipboard-js/clipboard.min.js') }}"></script>
    <script>
        $("#enable_webhook").on("change", function() {
            $("#webhookForm").submit();
        });
    </script>
@endpush
