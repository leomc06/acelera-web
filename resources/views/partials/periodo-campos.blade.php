{{-- Mantém o período ao enviar os filtros. --}}
<input type="hidden" name="tipo" value="{{ $periodo->tipo }}">
@if ($periodo->tipo === 'personalizado')
    <input type="hidden" name="de" value="{{ $periodo->inicio->toDateString() }}">
    <input type="hidden" name="ate" value="{{ $periodo->fim->toDateString() }}">
@else
    <input type="hidden" name="ref" value="{{ $periodo->inicio->toDateString() }}">
@endif
