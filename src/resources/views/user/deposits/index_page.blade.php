@extends('layouts.user.master')

@section('title', __('Deposits'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('user.dashboard.index') }}"><i class="fas fa-home"></i></a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Deposits list') }}</li>
@endsection

@section('content')

    <div class="card card-primary search-table">
        <div class="card-header pb-2">
            <h4></h4>
            <form action="{{ route('user.deposits.index') }}" class="card-header-form">
                @csrf
                <div class="input-group">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                        placeholder="{{ __('Trx ID') }}">
                    <div class="input-group-btn">
                        <button class="btn btn-primary btn-icon"><i class="fas fa-search"></i></button>
                    </div>
                </div>
            </form>
        </div>
        <div class="table-responsive pb-5">
            <table class="table table-flush">
                <thead class="thead-light">
                    <tr>
                        <th>{{ __('S/N') }}</th>
                        <th>{{ __('Trx ID') }}</th>
                        <th>{{ __('Balance Before') }}</th>
                        <th>{{ __('Amount') }}</th>
                        <th>{{ __('Net Amount') }}</th>
                        <th>{{ __('Charge') }}</th>
                        <th>{{ __('Balance') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Payment Method') }}</th>
                        <th>{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($deposits as $deposit)
                        <tr>
                            <td>{{ $loop->index + 1 }}</td>
                            <td>{{ $deposit->trx }}</td>
                            @if(isset($deposit->wallet_log))
                                <td>{{ currency_format($deposit->wallet_log->previous_bal, currency: user_currency()) }}</td>
                            @else
                                <td>N/A</td>
                            @endif
                            <td>{{ currency_format($deposit->amount, currency: user_currency()) }}</td>
                            <td>{{ currency_format($deposit->net_amount, currency: user_currency()) }}</td>
                            <td>{{ number_format($deposit->charge, 2) }}</td>
                            @if(isset($deposit->wallet_log))
                                <td>{{ currency_format($deposit->wallet_log->current_bal, currency: user_currency()) }}</td>
                             @else
                                <td>N/A</td>
                            @endif
                            <td>{{ formatted_date($deposit->created_at) }}</td>
                            <td class="text-center">
                                <div class="badge badge-success">
                                    {{ $deposit->type }}
                                </div>
                            </td>
                            <td>
                                @if ($deposit->status == 'pending')
                                    <span class="badge badge-warning">
                                        {{ __('Pending') }}
                                    </span>
                                @elseif ($deposit->status == 'approved')
                                    <span class="badge badge-success">
                                        {{ __('Approved') }}
                                    </span>
                                @else
                                    <span class="badge badge-danger font-weight-600">
                                        {{ __('Rejected') }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <input type="hidden" id="get-deposits-url" value="{{ route('user.get-deposits') }}">
@endsection

@push('script')
    <script src="{{ asset('user/js/card-data.js') }}"></script>
    <script>
        getTotalDeposits()
    </script>
@endpush
