@extends('layouts.user.master')

@section('title', __('Virtual Account'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('user.dashboard.index') }}"><i class="fas fa-home"></i></a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Virtual Account list') }}</li>
@endsection

@section('actions')
    <a href="{{ route('user.virtual-accounts.create') }}" class="btn btn-sm btn-neutral"><i class="fa fa-plus" aria-hidden="true"></i> {{ __('Add Virtual Account') }}</a>
@endsection

@section('content')
    <div class="row search-table">
        <div class="col-sm-12">
            <div class="card">
                
                <table class="table table-flush">
                    <thead>
                        <tr>
                            <th>{{ __('S / N') }}</th>
                            <th>{{ __('Account Number') }}</th>
                            <th>{{ __('Account Name') }}</th>
                            <th>{{ __('Bank') }}</th>
                            <th>{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user_accounts as $user_account)
                        <tr>
                            <td>{{ $loop->index+1 }}</td>
                            <td>{{$user_account->account_number}}</td>
                            <td>{{$user_account->account_name}}</td>
                            <td>{{$user_account->bank}}</td>
                            <td>
                                <a href="{{ route('user.virtual-accounts.show', $user_account->account_number) }}" class="btn btn-sm btn-neutral"> {{ __('View Transactions') }}</a>
                            </td>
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