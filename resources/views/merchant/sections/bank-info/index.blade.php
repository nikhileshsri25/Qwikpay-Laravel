@extends('merchant.layouts.master')

@push('css')
@endpush

@section('breadcrumb')
    @include('merchant.components.breadcrumb', [
        'breadcrumbs' => [
            [
                'name' => __('Dashboard'),
                'url' => setRoute('merchant.dashboard'),
            ],
        ],
        'active' => __(@$page_title),
    ])
@endsection

@section('content')
    <div class="body-wrapper">
        <div class="table-area">
            <div class="table-wrapper">
                <div class="table-header justify-content-end">
                    <div class="table-btn-area">
                        @if ($bank_info->isEmpty())
                            <a href="#bank-info-add" class="btn--base modal-btn">
                                <i class="fas fa-plus me-1"></i>{{ __('Add Bank Info') }}</a>
                        @endif
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="custom-table bank-info-search-table">
                        <thead>
                            <tr>
                                <th>{{ __('Bank Name') }}</th>
                                <th>{{ __('Account Name') }}</th>
                                <th>{{ __('BSB Number') }}</th>
                                <th>{{ __('Account Number') }}</th>
                                <th>{{ __('PayID') }}</th>
                                <th>{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bank_info ?? [] as $key => $item)
                                <tr data-item="{{ $item->editData }}">
                                    <td>{{ $item->bank_name ?? 'N/A' }}</td>
                                    <td>{{ $item->account_name ?? 'N/A' }} </td>
                                    <td>{{ $item->bsb_number ?? 'N/A' }}</td>
                                    <td>{{ $item->account_number ?? 'N/A' }}</td>
                                    <td>{{ $item->payid ?? 'N/A' }}</td>
                                    <td>
                                        <button class="btn btn--base edit-modal-button" data-id="{{ $item->id }}"><i
                                                class="las la-pencil-alt"></i></button>
                                        <button class="btn btn--base bg-danger delete-modal-button"
                                            data-id="{{ $item->id }}"><i class="las la-trash-alt"></i></button>
                                    </td>
                                </tr>
                            @empty
                                @include('admin.components.alerts.empty', ['colspan' => 6])
                            @endforelse
                        </tbody>
                </div>
                {{ get_paginate($bank_info) }}
            </div>
        </div>
        @include('merchant.components.modals.bank-info.add-bank-info')

        <div id="bank-info-edit" class="mfp-hide large">
            <div class="modal-data">
                <div class="modal-header px-0">
                    <h5 class="modal-title">{{ __('Edit Bank Info') }}</h5>
                </div>
                <div class="modal-form-data">
                    <form class="modal-form" method="POST" action="{{ setRoute('merchant.bank.info.update') }}">
                        @csrf
                        <input type="hidden" name="target" value="{{ old('target') }}">
                        <div class="row mb-10-none mt-3">
                            <div class="form-group">
                                @include('admin.components.form.input', [
                                    'label' => __('Bank Name') . '*',
                                    'name' => 'bank_name',
                                    'value' => old('bank_name'),
                                    'placeholder' => __('Enter the full name of your bank'),
                                ])
                            </div>
                            <div class="form-group">
                                @include('admin.components.form.input', [
                                    'label' => __('Account Name') . '*',
                                    'name' => 'account_name',
                                    'value' => old('account_name'),
                                    'placeholder' => __('Enter the name on your bank account'),
                                ])
                            </div>
                            <div class="form-group show_hide_password" id="">
                                <label for="bsb_number">{{ __('BSB Number') }}*</label>
                                <input type="password" class="form--control" name="bsb_number"
                                    placeholder="{{ __('Enter BSB Number') }}" maxlength="7" minlength="7" required>
                                <a href="javascript:void(0)" class="show-pass profile"><i class="fa fa-eye-slash"
                                        aria-hidden="true"></i></a>
                            </div>
                            <div class="form-group show_hide_password-2" id="">
                                <label for="bsb_number_confirmation">{{ __('Confirm BSB Number') }}*</label>
                                <input type="password" class="form--control" name="bsb_number_confirmation"
                                    placeholder="{{ __('Confirm BSB Number') }}" maxlength="7" minlength="7" required>
                                <a href="javascript:void(0)" class="show-pass profile"><i class="fa fa-eye-slash"
                                        aria-hidden="true"></i></a>
                            </div>
                            <div class="form-group show_hide_password-3" id="">
                                <label for="account_number">{{ __('Account Number') }}*</label>
                                <input type="password" class="form--control" name="account_number"
                                    placeholder="{{ __('Enter Account Number') }}" required>
                                <a href="javascript:void(0)" class="show-pass profile"><i class="fa fa-eye-slash"
                                        aria-hidden="true"></i></a>
                            </div>
                            <div class="form-group show_hide_password-4" id="">
                                <label for="account_number_confirmation">{{ __('Confirm Account Number') }}*</label>
                                <input type="password" class="form--control" name="account_number_confirmation"
                                    placeholder="{{ __('Confirm Account Number') }}" required>
                                <a href="javascript:void(0)" class="show-pass profile"><i class="fa fa-eye-slash"
                                        aria-hidden="true"></i></a>
                            </div>
                            <div class="form-group">
                                @include('admin.components.form.input', [
                                    'label' => __('PayID'),
                                    'name' => 'payid',
                                    'value' => old('payid'),
                                    'placeholder' => __('Enter your PayID (optional)'),
                                ])
                            </div>
                            <div class="form-group">
                                <div class="alert alert-info" role="alert">
                                    <i class="fas fa-info-circle me-2"></i>
                                    {{ __('Take a moment to double-check your banking details to ensure a smooth payment experience. Accurate entries help avoid delays and keep things hassle-free!') }}
                                </div>
                            </div>
                            <div
                                class="col-xl-12 col-lg-12 form-group d-flex align-items-center justify-content-between mt-4">
                                <button type="button" class="btn--base bg-danger modal-close">{{ __('Cancel') }}</button>
                                <button type="submit" class="btn--base">{{ __('Update') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        openModalWhenError("bank-info-add", "#bank-info-add");
        openModalWhenError("bank-info-edit", "#bank-info-edit");

        $(".edit-modal-button").click(function() {
            var oldData = JSON.parse($(this).parents("tr").attr("data-item"));
            var editModal = $("#bank-info-edit");
            var id = $(this).data('id');

            editModal.find("input[name=target]").val(id);
            editModal.find("input[name=bank_name]").val(oldData.bank_name);
            editModal.find("input[name=account_name]").val(oldData.account_name);
            editModal.find("input[name=bsb_number]").val(oldData.bsb_number);
            editModal.find("input[name=account_number]").val(oldData.account_number);
            editModal.find("input[name=payid]").val(oldData.payid);

            openModalBySelector("#bank-info-edit");

        });

        $(".delete-modal-button").click(function() {
            var oldData = JSON.parse($(this).parents("tr").attr("data-item"));
            var id = $(this).data('id');
            var actionRoute = "{{ setRoute('merchant.bank.info.delete') }}";
            var target = id;
            var message = `{{ __('Are you sure to delete this item?') }}`;

            openDeleteModal(actionRoute, target, message);
        });
    </script>
@endpush
