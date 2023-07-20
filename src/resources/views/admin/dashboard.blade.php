@extends('layouts.backend.app')

@section('title', __('Dashboard'))

@section('content')
    <section class="section">
        <div class="row">
            <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{ __(' Total Customers') }}</h4>
                        </div>
                        <div class="card-body" id="total_customers">
                            <img src="{{ asset('uploads/loader.gif') }}">
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-danger">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{ __('Active Customer') }}</h4>
                        </div>
                        <div class="card-body" id="total_active_website">
                            <img src="{{ asset('uploads/loader.gif') }}">
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-warning">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{ __('Total Revenue') }}</h4>
                        </div>
                        <div class="card-body" id="total_earnings">
                            <img src="{{ asset('uploads/loader.gif') }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{ __(' Total Disbursements') }}</h4>
                        </div>
                        <!-- <div class="card-body" id="total_customers">
                            <img src="{{ asset('uploads/loader.gif') }}">
                        </div> -->
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-danger">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{ __('Total Collections') }}</h4>
                        </div>
                        <!-- <div class="card-body" id="total_active_website">
                            <img src="{{ asset('uploads/loader.gif') }}">
                        </div> -->
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-warning">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{ __('Total Virtual Accounts') }}</h4>
                        </div>
                        <!-- <div class="card-body" id="total_earnings">
                            <img src="{{ asset('uploads/loader.gif') }}">
                        </div> -->
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12 col-md-12 col-12 col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-header-title">{{ __('Revenue performance') }} <img
                                src="{{ asset('uploads/loader.gif') }}" height="20" id="earning_performance"></h4>
                        <div class="card-header-action">
                            <select class="form-control" id="performance">
                                <option value="7">{{ __('Last 7 Days') }}</option>
                                <option value="15">{{ __('Last 15 Days') }}</option>
                                <option value="30">{{ __('Last 30 Days') }}</option>
                                <option value="365">{{ __('Last 365 Days') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <canvas id="myChart" height="145"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <input type="hidden" id="base_url" value="{{ url('/') }}">
    <input type="hidden" id="site_url" value="{{ url('/') }}">
    <input type="hidden" id="dashboard_static" value="{{ url('/admin/dashboard/static') }}">
    <input type="hidden" id="dashboard_performance" value="{{ url('/admin/dashboard/performance') }}">
    <input type="hidden" id="deposit_perfomance" value="{{ url('/admin/dashboard/deposit/perfomance') }}">
    <input type="hidden" id="dashboard_order_statics" value="{{ url('/admin/dashboard/order_statics') }}">
    <input type="hidden" id="gif_url" value="{{ asset('uploads/loader.gif') }}">
    <input type="hidden" id="month" value="{{ date('F') }}">
    <input type="hidden" id="defaultCurrency" value="{{ default_currency('code') }}">
@endsection

@push('script')
    <script src="{{ asset('admin/plugins/chatjs/Chart.min.js') }}"></script>
    <script src="{{ asset('admin/plugins/jquerysparkline/jquery.sparkline.min.js') }}"></script>
    <script src="{{ asset('admin/pages/dashboard.js') }}"></script>
@endpush
