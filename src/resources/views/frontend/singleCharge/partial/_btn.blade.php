<div class="form-group confirm-TAB" id="confirm-{{ $id_tab }}">
    <label for="pin" class="">{{ $label }}</label>
    <div class="input-group">
        <input class="form-control actionInput" type="{{ $type }}" id="{{ $id }}" name="{{ $id }}" value="{{ $value }}">
    </div>
    <button class="btn btn-dark-blue loading-btn">
        <div class="btn-load">
            <div class="line"></div>
            <div class="line"></div>
            <div class="line"></div>
        </div>
        {{ __('Enter') }}
    </button>
</div>
