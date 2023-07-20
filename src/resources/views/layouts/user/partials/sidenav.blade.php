@php
    $logo = get_option('logo_setting');
@endphp

<!-- Sidenav -->
<nav class="sidenav navbar navbar-vertical fixed-left navbar-expand-xs navbar-light bg-white" id="sidenav-main">
    <div class="scrollbar-inner">
        <!-- Brand -->
        <div class="sidenav-header d-flex align-items-center">
            <a class="navbar-brand" href="{{ route('user.dashboard.index') }}">
                <img src="/uploads/1/22/sarepay.JPG" alt="{{ config('app.name') }}" class="dark-version-logo">
            </a>
            <div class="ml-auto">
                <!-- Sidenav toggler -->
                <div class="sidenav-toggler d-none d-xl-block" data-action="sidenav-unpin" data-target="#sidenav-main">
                    <div class="sidenav-toggler-inner">
                        <i class="sidenav-toggler-line"></i>
                        <i class="sidenav-toggler-line"></i>
                        <i class="sidenav-toggler-line"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-10">
                <h3 class="mb-0">@lang('Balance'):
                    <b>{{ currency_format(auth()->user()->wallet, currency: user_currency()) }}</b></h3>
            </div>
        </div>
        <div class="navbar-inner">
            <!-- Collapse -->
            <div class="collapse navbar-collapse" id="sidenav-collapse-main">
                <!-- Nav items -->
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.dashboard.index')]) href="{{ route('user.dashboard.index') }}">
                            <i class="fas fa-home text-primary"></i>
                            <span class="nav-link-text">{{ __('Dashboard') }}</span>
                        </a>
                    </li>
                </ul>
                <!-- Heading -->
                <h6 class="navbar-heading p-0 mt-3 text-muted">{{ __('YOUR BUSINESS') }}</h6>
                <!-- Navigation -->
                <ul class="navbar-nav mb-md-3">
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.profiles.index')]) href="{{ route('user.profiles.index') }}">
                            <i class="fa fa-user text-primary"></i>
                            <span class="nav-link-text">{{ __('Profile') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class([
                            'nav-link',
                            'active' => Route::is('user.kyc-verifications.index'),
                        ]) href="{{ route('user.kyc-verifications.index') }}">
                            <i class="fa fa-unlock-alt text-info"></i>
                            <span class="nav-link-text">{{ __('Kyc Verification') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class([
                            'nav-link',
                            'active' =>
                                Route::is('user.websites.index') || Route::is('user.websites.create'),
                        ]) href="{{ route('user.websites.index') }}">
                            <i class="fas fa-laptop"></i>
                            <span class="nav-link-text">{{ __('Sub Account') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.settlements.create') || Route::is('user.settlements.index')]) 
                            href="{{ route('user.settlements.index') }}">
                            <i class="fas fa-qrcode text-info"></i>
                            <span class="nav-link-text">{{ __('Settlement Account') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.api-keys.index')]) href="{{ route('user.api-keys.index') }}">
                            <i class="fa fa-cog text-orange"></i>
                            <span class="nav-link-text">{{ __('API Keys') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.webhook.index')]) href="{{ route('user.webhook.index') }}">
                            <i class="fas fa-street-view"></i>
                            <span class="nav-link-text">{{ __('Webhook') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.supports.index')]) href="{{ route('user.supports.index') }}">
                            <i class="fas fa-flag-usa text-default"></i>
                            <span class="nav-link-text">{{ __('Support') }}</span>
                        </a>
                    </li>

                    <!-- <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.deposits.index')]) href="{{ route('user.deposits.index') }}">
                            <i class="fas fa-arrow-up text-info"></i>
                            <span class="nav-link-text">{{ __('Deposit') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class([
                            'nav-link',
                            'active' =>
                                Route::is('user.transfers.index') || Route::is('user.transfers.create'),
                        ]) href="{{ route('user.transfers.index') }}">
                            <i class="fas fa-random text-orange"></i>
                            <span class="nav-link-text">{{ __('Transfer Money') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.qr-payments.index')]) href="{{ route('user.qr-payments.index') }}">
                            <i class="fas fa-qrcode text-info"></i>
                            <span class="nav-link-text">{{ __('Qr Payments') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.subscribers.index')]) href="{{ route('user.subscribers.index') }}">
                            <i class="fa fa-user text-primary" aria-hidden="true"></i>
                            <span class="nav-link-text">{{ __('Subscribers') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.transactions.index')]) href="{{ route('user.transactions.index') }}">
                            <i class="fas fa-money-check-alt text-green"></i>
                            <span class="nav-link-text">{{ __('Transactions') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.payouts.index')]) href="{{ route('user.payouts.index') }}">
                            <i class="fas fa-arrow-circle-down text-info"></i>
                            <span class="nav-link-text">{{ __('Payouts') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.charges.index')]) href="{{ route('user.charges.index') }}">
                            <i class="fas fa-comment-dollar text-red"></i>
                            <span class="nav-link-text">{{ __('Charges') }}</span>
                        </a>
                    </li> -->
                </ul>
                <h6 class="navbar-heading p-0 text-muted">{{ __('DISBURSEMENT') }}</h6>
                <ul class="navbar-nav mb-md-3">
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.payouts.index')]) href="{{ route('user.payouts.index') }}">
                            <i class="fas fa-arrow-circle-up text-info"></i>
                            <span class="nav-link-text">{{ __('Disbursement History') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.transfers.index')]) href="{{ route('user.transfers.index') }}">
                            <i class="fas fa-random text-orange"></i>
                            <span class="nav-link-text">{{ __('Sarepay Disbursement') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.interbank.create')]) href="{{ route('user.interbank.create') }}">
                            <i class="fas fa-arrow-circle-up text-success"></i>
                            <span class="nav-link-text">{{ __('Interbank Disbursement') }}</span>
                        </a>
                    </li>
                </ul>
                <h6 class="navbar-heading p-0 text-muted">{{ __('COLLECTIONS') }}</h6>
                <ul class="navbar-nav mb-md-3">
                    <li class="nav-item">
                        <a @class([
                            'nav-link',
                            'active' => Request::is('user/get-deposits-history*'),
                        ]) href="{{ route('user.get-deposits-history') }}">
                            <i class="fas fa-arrow-circle-down text-info"></i>
                            <span class="nav-link-text">{{ __('Collection History') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Request::is('user/single-charges*')]) href="{{ route('user.single-charges.index') }}">
                            <i class="fas fa-link text-primary"></i>
                            <span class="nav-link-text">{{ __('Payment Links') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.plans.index')]) href="{{ route('user.plans.index') }}">
                            <i class="fas fa-layer-group text-info"></i>
                            <span class="nav-link-text">{{ __('Recurring Payment') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.invoices.index')]) href="{{ route('user.invoices.index') }}">
                            <i class="fas fa-envelope text-red"></i>
                            <span class="nav-link-text">{{ __('Invoice') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class([
                            'nav-link',
                            'active' =>
                                Route::is('user.virtual-accounts.index') ||
                                Route::is('user.virtual-accounts.create') ||
                                Route::is('user.virtual-accounts.show'),
                        ]) href="{{ route('user.virtual-accounts.index') }}">
                            <i class="fas fa-money-check-alt text-green"></i>
                            <span class="nav-link-text">{{ __('Virtual Account') }}</span>
                        </a>
                    </li>

                    <!-- <li class="nav-item">
                        <a @class([
                            'nav-link',
                            'active' => Route::is('user.request-money.index'),
                        ]) href="{{ route('user.request-money.index') }}">
                            <i class="fas fa-handshake text-success"></i>
                            <span class="nav-link-text">{{ __('Request Money') }}</span>
                        </a>
                    </li>
                   
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Request::is('user/donations')]) href="{{ route('user.donations.index') }}">
                            <i class="fas fa-gift text-default"></i>
                            <span class="nav-link-text">{{ __('Donation') }}</span>
                        </a>
                    </li> -->

                </ul>

                <h6 class="navbar-heading p-0 text-muted">{{ __('E-COMMERCE') }}</h6>
                <ul class="navbar-nav mb-md-3">
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.storefronts.index')]) href="{{ route('user.storefronts.index') }}">
                            <i class="fas fa-store-alt text-pink"></i>
                            <span class="nav-link-text">{{ __('Online Store') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.categories.index')]) href="{{ route('user.categories.index') }}">
                            <i class="fas fa-sitemap text-dark"></i>
                            <span class="nav-link-text">{{ __('Product Categories') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class([
                            'nav-link',
                            'active' =>
                                request()->is('*/digital-products') ||
                                request()->is('*/physical-products'),
                        ]) href="#navbar-products" data-toggle="collapse"
                            role="button" aria-expanded="false" aria-controls="navbar-dashboards">
                            <i class="fas fa-shopping-bag text-gray"></i>
                            <span class="nav-link-text">{{ __('Products') }}</span>
                        </a>
                        <div class="{{ request()->is('*/digital-products') || request()->is('*/physical-products') ? '' : 'collapse' }}"
                            id="navbar-products">
                            <ul class="nav nav-sm flex-column">
                                <li class="nav-item">
                                    <a href="{{ route('user.physical-products.index') }}"
                                        @class(['nav-link', 'active' => request()->is('*/physical-products')])>{{ __('Physical products') }}</a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('user.digital-products.index') }}"
                                        @class(['nav-link', 'active' => request()->is('*/digital-products')])>{{ __('Digital products') }}</a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a @class([
                            'nav-link',
                            'active' => Route::is('user.shipping-rate.index'),
                        ]) href="{{ route('user.shipping-rate.index') }}">
                            <i class="fas fa-street-view"></i>
                            <span class="nav-link-text">{{ __('Shipping Settings') }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => Route::is('user.orders.index')]) href="{{ route('user.orders.index') }}">
                            <i class="fas fa-shopping-cart text-info"></i>
                            <span class="nav-link-text">{{ __('Orders') }}</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>
