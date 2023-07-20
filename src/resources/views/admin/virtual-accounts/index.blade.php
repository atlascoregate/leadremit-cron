@extends('layouts.backend.app')

@section('title', __('Virtual Account History'))

@section('content')


    <div class="row">
        <div class="col-12">
            <div class="card card-primary">
                <div class="card-header">
                    <h4>{{ __('Virtual Account History') }}</h4>
                    <form action="{{ route('admin.transfers.index') }}" class="card-header-form">
                        @csrf
                        <div class="input-group">
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('Search by trx id/email/amount') }}">
                            <div class="input-group-btn">
                                <button class="btn btn-primary btn-icon"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-flush" id="table">
                            <thead class="thead-light">
                                <tr>
                                    <th>{{ __('S/N') }}</th>
                                    <th>{{ __('Account Number') }}</th>
                                    <th>{{ __('Account Name') }}</th>
                                    <th>{{ __('Bank') }}</th>
                                    <!-- <th>{{ __('Action') }}</th> -->
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($user_accounts as $user_account)
                                <tr>
                                <td>{{ $loop->index + 1 }}</td>
                                <td>{{$user_account->account_number}}</td>
                                <td>{{$user_account->account_name}}</td>
                                <td>{{$user_account->bank}}</td>
                                <!-- <td>
                                    <a href="{{ route('user.virtual-accounts.show', 1) }}" class="btn btn-sm btn-neutral"> {{ __('View Transactions') }}</a>
                                </td> -->
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer">
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" id="get-transfers-url" value="{{ route('admin.get-transfers') }}">
@endsection

@push('script')
    <script src="{{ asset('admin/js/admin.js') }}"></script>
    <script>
        "use strict";
        getTotalTransfers()
    </script>
@endpush
