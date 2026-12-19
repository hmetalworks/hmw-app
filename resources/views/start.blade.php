<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f4f5f7; color: #1f2937; }
        main { max-width: 28rem; margin: 15vh auto; padding: 2rem; background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        h1 { margin: 0 0 .5rem; font-size: 1.5rem; }
        p { margin: .25rem 0; color: #4b5563; }
        .status { display: inline-block; margin-top: 1rem; padding: .25rem .75rem; border-radius: 999px; background: #dcfce7; color: #166534; font-weight: 600; }
    </style>
</head>
<body>
<main>
    <h1>{{ config('app.name') }}</h1>
    <p>Haan Metal Works B.V.</p>
    <p>Omgeving: {{ app()->environment() }}</p>
    <span class="status">De app draait</span>
</main>
</body>
</html>
