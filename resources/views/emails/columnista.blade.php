{{-- Correo simple para columnistas. Variables: $saludo, $parrafos (array de texto plano), $boton, $url, $nota (opcional) --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background:#f5f1ea;font-family:Georgia,'Times New Roman',serif;color:#222;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f1ea;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-top:6px solid #fc5648;">
                    <tr>
                        <td style="padding:28px 32px 8px;font-size:22px;font-weight:bold;">
                            El Pionero de Valparaíso
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 32px 24px;font-size:16px;line-height:1.6;">
                            <p style="margin:0 0 16px;">{{ $saludo }}</p>
                            @foreach ($parrafos as $parrafo)
                                <p style="margin:0 0 16px;">{{ $parrafo }}</p>
                            @endforeach

                            @if (! empty($nota))
                                <div style="margin:0 0 16px;padding:12px 16px;background:#fdf3e1;border-left:4px solid #eba81d;white-space:pre-line;">{{ $nota }}</div>
                            @endif

                            @if (! empty($url))
                                <p style="margin:24px 0;">
                                    <a href="{{ $url }}" style="display:inline-block;background:#fc5648;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:6px;font-family:Arial,sans-serif;font-weight:bold;">{{ $boton }}</a>
                                </p>
                                <p style="margin:0 0 16px;font-size:13px;color:#666;font-family:Arial,sans-serif;">
                                    Si el botón no funciona, copia este enlace en tu navegador:<br>
                                    <a href="{{ $url }}" style="color:#d94439;word-break:break-all;">{{ $url }}</a>
                                </p>
                            @endif

                            <p style="margin:24px 0 0;">Un abrazo,<br>Equipo de El Pionero</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
