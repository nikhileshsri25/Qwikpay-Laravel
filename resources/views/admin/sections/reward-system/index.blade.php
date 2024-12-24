@extends('admin.layouts.master')

@push('css')

@endpush

@section('page-title')
    @include('admin.components.page-title',['title' => __($page_title)])
@endsection

@section('breadcrumb')
    @include('admin.components.breadcrumb',['breadcrumbs' => [
        [
            'name'  => __("Dashboard"),
            'url'   => setRoute("admin.dashboard"),
        ]
    ], 'active' => __($page_title)])
@endsection

@section('content')
    <div class="custom-card">
        <div class="card-header">
            <h6 class="title">{{ __($page_title) }}</h6>
        </div>
        <div class="card-body">
            <form class="card-form" action="{{ setRoute('admin.reward.system.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method("PUT")
                <div class="row mb-10-none">
                    <div class="col-xl-12 col-lg-12 form-group configForm">
                        <div class="row">
                            <div class="col-xxl-4 col-xl-4 col-lg-4 form-group">
                                <div class="form-group">
                                    <label>{{ __("Reward Rate") }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text append ">1 &nbsp; <span class="default-currency">{{ get_default_currency_code($default_currency) }}</span> = </span>
                                        <input type="te" class="form--control" value="{{ old("reward_rate", $settings->reward_rate) }}" name="reward_rate">
                                        <span class="input-group-text">{{ __("Point") }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xxl-4 col-xl-4 col-lg-4 form-group">
                                <div class="form-group">
                                    @include('admin.components.form.input-amount',[
                                        'label'         => __("Minimum Limit"),
                                        'name'          => "min_limit",
                                        'value'         => old("min_limit",$settings->min_limit),
                                        'currency'      => get_default_currency_code(),
                                    ])
                                </div>
                            </div>
                            <div class="col-xxl-4 col-xl-4 col-lg-4 form-group">
                                <div class="form-group">
                                    <label>{{ __("Redeem Rate") }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text append ">1 &nbsp; <span class="default-currency">{{ get_default_currency_code($default_currency) }}</span> = </span>
                                        <input type="te" class="form--control" value="{{ old("redeem_rate", $settings->redeem_rate) }}" name="redeem_rate">
                                        <span class="input-group-text">{{ __("Point") }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-12 col-lg-12 form-group">
                        @include('admin.components.button.form-btn',[
                            'class'         => "w-100 btn-loading",
                            'text'          => __("update"),
                            'permission'    => "admin.reward.system.update"
                        ])
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
@push('script')
@endpush
