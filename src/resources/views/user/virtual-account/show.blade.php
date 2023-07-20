@extends('layouts.user.master')

@section('title', __('Virtual Account'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('user.dashboard.index') }}"><i class="fas fa-home"></i></a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Virtual Account list') }}</li>
@endsection

@section('actions')
    <a href="{{ route('user.virtual-accounts.index') }}" class="btn btn-sm btn-neutral">
        {{ __('Back') }}
    </a>
@endsection

@section('content')
    <div class="row search-table">
        <div class="col-sm-12">
            <div class="card">

                <table class="table table-flush">
                    <thead>
                        <tr>
                            <th>{{ __('S / N') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Net Amount') }}</th>
                            <th>{{ __('Charge') }}</th>
                            <th>{{ __('Sender') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $tnx)
                            <tr>
                                <td>1</td>
                                <td>{{ $tnx->amount }}</td>
                                <td>{{ $tnx->net_amount }}</td>
                                <td>{{ $tnx->charge }}</td>
                                <td>{{ $tnx->sender_name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="card-body pb-0">

                </div>
            </div>
        </div>
    </div>

@endsection
