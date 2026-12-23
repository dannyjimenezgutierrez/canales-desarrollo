<tr>
    <th>{!! $column !!}</th>
    <td><input type="text" name="field[{!! $column !!}][label]"
               value="{!! ucwords(str_ireplace('_', ' ', $column)) !!}">
        <input type="hidden" name="field[{!! $column !!}][name]" value="{!! $column !!}">
    </td>

    <td>
        <select class="primary_key" name="field[{!! $column !!}][primary_key]" id="">
            <option value="false" selected>no</option>
            <option value="true">si</option>
        </select>
    </td>
    <td>
        <select class="editable" name="field[{!! $column !!}][editable]" id="">
            <option value="true">si</option>
            <option value="false">no</option>
        </select>
    </td>
    <td>
        <select class="visible" name="field[{!! $column !!}][visible]" id="">
            <option value="true">si</option>
            <option value="false">no</option>
        </select>
    </td>
    <td>
        <select class="searchable" name="field[{!! $column !!}][searchable]" id="">
            <option value="true">si</option>
            <option value="false">no</option>
        </select>
    </td>
    <td>
        <select class="required" name="field[{!! $column !!}][required]" id="">
            <option value="true">si</option>
            <option value="false">no</option>
        </select>
    </td>
    <td>
        <select name="field[{!! $column !!}][type]" id="">
            <option>text</option>
            <option>no edit</option>
            <option>hidden</option>
            <option>password</option>
            <option>span</option>
            <option>checkbox</option>
            <option>datepicker</option>
            <option>email</option>
            <option>number</option>
            <option>select</option>
            <option>select2</option>
            <option>textarea</option>
        </select>
    </td>
    <td>
        <select name="field[{!! $column !!}][col]" id="">
            <option>6</option>
            <option>4</option>
            <option>12</option>
            <option>3</option>
        </select>
    </td>
</tr>


