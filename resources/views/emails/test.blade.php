<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Utils::config(\App\Enums\ConfigKey::AppName) }} · 测试邮件</title>
</head>
<body style="margin:0;background:#f7f4ed;color:#28231d;font:16px/1.6 system-ui,sans-serif">
    <table width="100%" role="presentation" style="background:#f7f4ed">
        <tr><td align="center" style="padding:24px 12px">
            <table role="presentation" style="width:100%;max-width:570px;background:#fffcf7;border:1px solid #ded5c8;border-radius:12px">
                <tr><td style="padding:24px">
                    <h1 style="margin:0 0 16px;font:600 26px Georgia,serif">测试邮件</h1>
                    <p style="margin:0">您好，这是一封来自 {{ \App\Utils::config(\App\Enums\ConfigKey::AppName) }} 的测试邮件，当您看到这封邮件后，说明邮件配置正确。如果不是您本人操作，请忽略。</p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
