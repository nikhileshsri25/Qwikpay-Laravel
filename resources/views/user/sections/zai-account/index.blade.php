@extends('user.layouts.master')

@push('css')

@endpush

@section('breadcrumb')
    @include('user.components.breadcrumb',['breadcrumbs' => [
        [
            'name'  => __("Dashboard"),
            'url'   => setRoute("user.dashboard"),
        ]
    ], 'active' => __("Zai Account")])
@endsection

@section('content')

    <div class="body-wrapper">
        @if(strtolower($mode) == 'sandbox')
            <div class="alert alert-danger text-center">{{ __("Payment gateway is in sandbox mode. Transactions are for testing purposes only, and you cannot link your Zai account at this time.") }}</div>
        @else
            {{-- @if($user->zai_account == null)
                <div class="alert alert-primary text-center">{{ __("You haven't linked your Zai account to this platform yet. To connect your Zai account") }} <a href="{{ setRoute('user.zai.account.connect') }}" class="text-primary">{{ __("Click here") }}</a></div>
            @else
                <div class="alert alert-success text-center">{{ __("Your Zai account is successfully connected. Your Zai User ID is:  $user->zai_account . To update your user ID") }} <a href="{{ setRoute('user.zai.account.connect') }}" class="text-primary">{{ __("Click here") }}</a></div>
            @endif --}}

            @if($user->zai_account)
                @if($user->zai_card_account == null)
                    <div class="alert alert-warning text-center">{{ __("You haven't linked your credit card to your Zai account yet. To add your credit card") }} <a href="{{ setRoute('user.zai.account.card') }}" class="text-primary">{{ __("Click here") }}</a></div>
                @else
                    <div class="alert alert-info text-center">{{ __("Your credit card is successfully linked to your Zai account. To update your credit card details ") }}<a href="{{ setRoute('user.zai.account.card') }}" class="text-primary">{{ __("Click here") }}</a></div>
                @endif
            @endif
        @endif
    </div>
@endsection
