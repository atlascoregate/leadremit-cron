<?php

namespace App\Http\Controllers\Auth;

use Exception;
use App\Models\User;
use App\Rules\Phone;
use App\Models\Currency;
use App\Models\UserVerify;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Mail\VerificationEmail;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Events\Registered;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Foundation\Auth\RegistersUsers;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'business_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:255', 'unique:users'],
            'phone' => ['required', new Phone],
            'country' => ['required', 'exists:currencies,id'],
            'password' => ['required', Password::default()],
            'agree' => ['accepted']
        ], [
            'agree.accepted' => __('You have to must agree with our terms & conditions')
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {

        $user =  User::where('email', $data['email'])->first();

        if ($user) throw new Exception('Email already registered');

        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'username' => $this->usernameGenerate($data['email']),
            'password' => Hash::make($data['password']),
            'currency_id' => $data['country'],
            'meta' => [
                "business_name" => $data['business_name']
            ]
        ]);
    }

    public function register(Request $request)
    {
        $this->validator($request->all())->validate();

        event(new Registered($user = $this->create($request->all())));
        $this->guard()->login($user);

        if ($response = $this->registered($request, $user)) {
            return $response;
        }

        $token = Str::random(64);

        UserVerify::create([
            'user_id' => $user->id,
            'token' =>$token
        ]);

        if (config('system.queue.mail')) {
            Mail::to(auth()->user()->email)->queue(new VerificationEmail($token));
        } else {
            Mail::to(auth()->user()->email)->send(new VerificationEmail($token));
        }
        $this->guard()->logout();
    
        return $request->wantsJson()
            ? new JsonResponse([
                'message' => __('Registration Successful. A activation mail has been sent to your email address.'),
                'redirect' => route('login')
            ], 201)
            : redirect()->route('login');
    }

    public function usernameGenerate($email)
    {
        $explodeEmail = explode('@', $email);
        $username = $explodeEmail[0];
        $count_username = User::where('username', $username)->count();
        if ($count_username > 0) {
            $username = $username . $count_username + 1;
        }

        return $username;
    }

    public function showRegistrationForm()
    {
        $currencies = Currency::whereStatus(1)
            ->where('country_name', 'Nigeria')
            ->groupBy('country_name')
            ->pluck('country_name', 'id');

        return view('auth.register', compact('currencies'));
    }

    public function verifyAccount(Request $request, $token)
    {
        $verify_user = UserVerify::where('token', $token)->first();
        $message = 'Sorry your email cannot be identified';

        if(!is_null($verify_user)) {
            $user = $verify_user->user;

            if(!$user->is_email_verified) {
                $verify_user->user->is_email_verified = 1;
                $verify_user->user->save();
                $message = "Your e-mail has been verified successfully.";
            } else {
                $message = "Your e-mail is already verified. You can now login.";
            }
        }

        return $request->wantsJson()
            ? new JsonResponse([
                'message' => __('Registration Successful'),
                'redirect' => route('user.set-bank.index')
            ], 201)
            : redirect()->route('user.set-bank.index');
    }
}
