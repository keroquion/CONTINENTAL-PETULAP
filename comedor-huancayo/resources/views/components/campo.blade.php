@props(['nombre', 'etiqueta', 'tipo' => 'text', 'valor' => '', 'ayuda' => null, 'error' => 'Completa este dato.', 'opciones' => null])
<div class="campo">
    <label for="{{ $nombre }}">{{ $etiqueta }}</label>
    @if ($ayuda) <span id="{{ $nombre }}-ayuda" class="ayuda">{{ $ayuda }}</span> @endif
    @php
        $malo = $errors->has($nombre);
        $aria = trim(($ayuda ? "$nombre-ayuda " : '').($malo ? "$nombre-error" : ''));
    @endphp
    @if ($opciones !== null)
        <select id="{{ $nombre }}" name="{{ $nombre }}" data-error="{{ $nombre }}-error" @if ($aria) aria-describedby="{{ $aria }}" @endif @if ($malo) aria-invalid="true" @endif {{ $attributes }}>
            {{ $slot }}
            @foreach ($opciones as $k => $v)
                <option value="{{ $k }}" @selected((string) old($nombre, $valor) === (string) $k)>{{ $v }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $tipo }}" id="{{ $nombre }}" name="{{ $nombre }}" @if ($tipo !== 'password') value="{{ old($nombre, $valor) }}" @endif data-error="{{ $nombre }}-error" @if ($aria) aria-describedby="{{ $aria }}" @endif @if ($malo) aria-invalid="true" @endif {{ $attributes }}>
    @endif
    <div id="{{ $nombre }}-error" class="error @if ($malo) error-visible @endif"><strong>Error:</strong> {{ $malo ? $errors->first($nombre) : $error }}</div>
</div>
