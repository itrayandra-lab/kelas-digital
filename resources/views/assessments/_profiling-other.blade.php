@if(in_array('Lainnya', $q['options'] ?? [], true))
    <div class="pf-other">
        <label for="{{ $id }}_lainnya">Kalau memilih <b>Lainnya</b>, sebutkan:</label>
        <input type="text" id="{{ $id }}_lainnya" name="{{ $id }}_lainnya" value="{{ $value($id.'_lainnya') }}" maxlength="300" class="pf-input">
    </div>
@endif
