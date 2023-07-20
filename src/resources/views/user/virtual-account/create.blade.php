@extends('layouts.user.master')

@section('title', __('Virtual Account'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('user.dashboard.index') }}"><i class="fas fa-home"></i></a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Virtual Account Create') }}</li>
@endsection

@section('actions')
    <a href="{{ route('user.virtual-accounts.index') }}" class="btn btn-sm btn-neutral"><i class="fa fa-list" aria-hidden="true"></i> {{ __('View list') }}</a>
@endsection

@php
    $option = get_option('charges');
@endphp

@section('content')
    <div class="row justify-content-center">
        <div class="col-sm-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0 font-weight-bolder">{{ __('Add New Virtual Account') }}</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('user.virtual-accounts.store') }}" method="post" enctype="multipart/form-data">
                        @csrf

                        <div class="row">
                            <div class="col-sm-6 mb-4">
                                <label for="first_name" class="col-form-label">{{ __('First Name') }}</label>
                                <input type="text" value="{{ old('first_name') }}"class="form-control" name="first_name"  required="" placeholder="{{ __("Enter First Name") }}">
                            </div>
                            <div class="col-sm-6 mb-4">
                                <label for="last_name" class="col-form-label">{{ __('Last Name') }}</label>
                                <input type="text" value="{{ old('last_name') }}" class="form-control" name="last_name"  required="" placeholder="{{ __("Enter Last Name") }}">
                            </div>
                            <div class="col-sm-12 mb-4">
                                <label for="bvn" class="col-form-label">{{ __('BVN') }}</label>
                                <input type="number" value="{{ old('bvn') }}" step="any" maxlength="11" class="form-control" name="bvn"  required="" placeholder="{{ __("Enter BVN") }}">
                            </div>
                            <div class="col-sm-12 mb-4">
                                <label for="dob" class="col-form-label">{{ __('Date of Birth') }}</label>
                                <input type="date" value="{{ old('dob') }}" name="dob" class="form-control" placeholder="{{ __("Date of Birth") }}" required="">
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
