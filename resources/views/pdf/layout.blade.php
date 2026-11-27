<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>@yield('titulo') - CEAN</title>
    <style>
        @page { margin: 40px 36px 50px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #153b43; }
        h1 { font-size: 18px; margin: 2px 0 6px; }
        h2 { font-size: 12px; margin: 14px 0 4px; }
        .marca { color: #087f78; font-weight: bold; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border-bottom: 1px solid #dbe9e8; padding: 4px 6px; text-align: left; }
        th { background: #e8f6f4; }
        .num { text-align: right; }
        footer { position: fixed; bottom: -30px; left: 0; right: 0; text-align: center; font-size: 8px; color: #718589; }
        footer .pagina:after { content: counter(page); }
    </style>
</head>
<body>
    <footer>SIGA-CEAN • Página <span class="pagina"></span></footer>
    <div class="marca">CEAN • CENTRO DE APOIO AOS ANIMAIS</div>
    <h1>@yield('titulo')</h1>
    <div>Período: {{ $periodo->descricao() }} ({{ $periodo->inicio->format('d/m/Y') }} a {{ $periodo->fim->format('d/m/Y') }})</div>
    <div>Emitido em {{ now()->format('d/m/Y \à\s H:i') }} por {{ auth()->user()->nome }}</div>
    @yield('corpo')
</body>
</html>
