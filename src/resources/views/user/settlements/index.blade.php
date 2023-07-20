@extends('layouts.user.master')

@section('title', __('Settlement Account'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('user.dashboard.index') }}"><i class="fas fa-home"></i></a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Settlement Account list') }}</li>
@endsection

@section('actions')
    <a href="{{ route('user.settlements.create') }}" class="btn btn-sm btn-neutral"><i class="fa fa-plus" aria-hidden="true"></i> {{ __('Add Settlement Account') }}</a>
@endsection

@section('content')
    <div class="row search-table">
        <div class="col-sm-12">
            <div class="card">
                
                <table class="table table-flush">
                    <thead>
                        <tr>
                            <th>{{ __('S / N') }}</th>
                            <th>{{ __('Account Name') }}</th>
                            <th>{{ __('Account Number') }}</th>
                            <th>{{ __('Bank') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($user_banks as $user_bank)
                        <tr>
                            <td>{{ $loop->index+1 }}</td>
                            <td>{{$user_bank->data['account_name'] ?? ''}}</td>
                            <td>{{$user_bank->data['account_number'] ?? ''}}</td>
                            <td>{{$user_bank->bank->name}}</td>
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