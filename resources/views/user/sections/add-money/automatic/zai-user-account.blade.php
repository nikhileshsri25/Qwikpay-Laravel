@extends('user.layouts.master')

@push('css')
    <style>
        .dash-payment-item-wrapper{
            width: 474px;
        }
        @media only screen and (max-width: 500px) {
            .dash-payment-item-wrapper{
                width: 100%;
            }
        }
    </style>
@endpush

@section('breadcrumb')
    @include('user.components.breadcrumb',['breadcrumbs' => [
        [
            'name'  => __("Dashboard"),
            'url'   => setRoute("user.dashboard"),
        ]
    ], 'active' => __(@$page_title)])
@endsection

@section('content')
<div class="body-wrapper">
    <div class="dash-payment-item-wrapper">
        <div class="dash-payment-item active">
            <div class="dash-payment-title-area">
                <span class="dash-payment-badge">!</span>
                <h5 class="title">{{__(@$page_title)}}</h5>
            </div>

            @if($mode == 'sandbox') {{ __("Application payment mode is Sandbox. So, You can put anything in zai user id field.") }} @endif
            <div class="dash-payment-body">
                <form class="card-form" action="{{ setRoute('user.add.money.zai.account.store') }}" method="POST">
                    <div class="row">
                        @csrf
                        <input type="hidden" name="identifier" value="{{ $identifier }}">
                        <div class="col-xl-12 col-lg-12 form-group">
                            <label>{{ __("Zai User Id") }}</label>
                            <input type="text" class="form--control" name="account" placeholder="{{ __("Enter your zai user account") }}" required>
                        </div>
                        <div class="col-xl-12 col-lg-12">
                            <button type="submit" class="btn--base w-100 btn-loading">{{ __("Submit") }} <i class="las la-arrow-right"></i></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')

@endpush
