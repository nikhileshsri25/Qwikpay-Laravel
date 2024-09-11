@extends('user.layouts.user_auth')


@push('css')
<style>
    .account-wrapper{
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
</style>
@endpush

@section('content')
    <div class="account-wrapper">
        <div class="row justify-content-center">
            <div class="col-lg-3 col-md-4">
                <div class="dash-payment-item active">
                    <div class="dash-payment-title-area">
                        <span class="dash-payment-badge">!</span>
                        <h5 class="title">{{__(@$page_title)}}</h5>
                    </div>

                    @if(strtolower($mode) == 'sandbox') {{ __("Application payment mode is Sandbox. So, You can put anything in zai user id field.") }} @endif
                    <div class="dash-payment-body">
                        <form class="card-form" action="{{ setRoute('api.user.withdraw.money.zai.account.store') }}" method="POST">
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
    </div>
@endsection

@push('script')

@endpush
