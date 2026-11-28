<!DOCTYPE html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;padding:24px">
        <h1 style="margin:0 0 4px;font-size:18px">Olá, {{ $primeiroNome }}!</h1>
        @if ($empresa)
            <p style="margin:0 0 16px;color:#475569">{{ $empresa->nome }}</p>
        @endif

        <p>
            @if ($quantidade > 1)
                Seguem em anexo as <strong>{{ $quantidade }} carteirinhas</strong> da sua família, num PDF só.
            @else
                Segue em anexo a sua <strong>carteirinha</strong> em PDF.
            @endif
        </p>
        <p>Apresente o QR Code na entrada — pode ser no celular ou impresso.</p>

        <p style="margin-top:24px;font-size:12px;color:#94a3b8">Arquivo anexo: {{ $arquivo }}</p>
    </div>
</body>
</html>
