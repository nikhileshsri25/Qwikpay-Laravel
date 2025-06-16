@if (isset($label))
    @php
        $for_id = preg_replace('/[^A-Za-z0-9\-]/', '', strip_tags(Str::lower($label)));
    @endphp
    <label for="{{ $for_id ?? "" }}">{!! $label !!}</label>
@endif

<input
    type="{{ $type ?? "text" }}"
    placeholder="{{ $placeholder ?? __("Write Here..") }}"
    name="{{ $name ?? "" }}"
    class="form--control {{ $class ?? "" }} @error($name ?? false) is-invalid @enderror"
    {{ $attribute ?? "" }}
    value="{{ $value ?? "" }}"
    @isset($data_limit) data-limit="{{ $data_limit }}" @endisset
    @if(($type ?? 'text') == 'number')
        @isset($min) min="{{ $min }}" @endisset
        @isset($max) max="{{ $max }}" @endisset
    @else
        @isset($maxlength) maxlength="{{ $maxlength }}" @endisset
        @isset($minlength) minlength="{{ $minlength }}" @endisset
    @endif
    @isset($required) required @endisset
>
{{-- @error($name ?? false)
    <span class="invalid-feedback" role="alert">
        <strong>{{ $message }}</strong>
    </span>
@enderror --}}
