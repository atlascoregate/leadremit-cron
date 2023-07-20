@extends('layouts.auth.app')

@section('title', __('Reset Password'))

@section('form')
    @if (session('status'))
        <div class="alert alert-success" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="input_field">
            <input type="email" name="email" placeholder="Email Address" class="form-control focus-input100" required />
        </div>
        <div data-lastpass-icon-root="true" style="position: relative !important; height: 0px !important; width: 0px !important; float: left !important; margin: 5% !important;"></div>

        <input class="site-btn w-100 submit-btn" type="submit" value=" {{ __('Send Password Reset Link') }}" />
    </form>

    <div class="other-sign-up-area text-center">
        <span>Have an account? <a href="/login">Login</a></span>
    </div>
@endsection
