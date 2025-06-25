<div id="bank-info-add" class="mfp-hide large">
    <div class="modal-data">
        <div class="modal-header px-0">
            <h5 class="modal-title">{{ __('Add Bank Info') }}</h5>
        </div>
        <div class="modal-form-data">
            <form class="modal-form" method="POST" action="{{ setRoute('merchant.bank.info.store') }}">
                @csrf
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
                        <input type="password" class="form--control"
                            name="bsb_number" placeholder="{{ __('Enter BSB Number') }}" maxlength="7" minlength="7" required>
                        <a href="javascript:void(0)" class="show-pass profile"><i class="fa fa-eye-slash"
                                aria-hidden="true"></i></a>
                    </div>
                    <div class="form-group show_hide_password-2" id="">
                        <label for="bsb_number_confirmation">{{ __('Confirm BSB Number') }}*</label>
                        <input type="password" class="form--control"
                            name="bsb_number_confirmation" placeholder="{{ __('Confirm BSB Number') }}" maxlength="7" minlength="7" required>
                        <a href="javascript:void(0)" class="show-pass profile"><i class="fa fa-eye-slash"
                                aria-hidden="true"></i></a>

                    </div>
                     <div class="form-group show_hide_password-3" id="">
                        <label for="account_number">{{ __('Account Number') }}*</label>
                        <input type="password" class="form--control"
                            name="account_number" placeholder="{{ __('Enter Account Number') }}" required>
                        <a href="javascript:void(0)" class="show-pass profile"><i class="fa fa-eye-slash"
                                aria-hidden="true"></i></a>
                    </div>
                    <div class="form-group show_hide_password-4" id="">
                        <label for="account_number_confirmation">{{ __('Confirm Account Number') }}*</label>
                        <input type="password" class="form--control"
                            name="account_number_confirmation" placeholder="{{ __('Confirm Account Number') }}"  required>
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
                    <div class="col-xl-12 col-lg-12 form-group d-flex align-items-center justify-content-between mt-4">
                        <button type="button" class="btn--base bg-danger modal-close">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn--base">{{ __('Add') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
