<!DOCTYPE html>
<html lang="<?= Security::e(Lang::current()) ?>" dir="<?= Security::e(Lang::dir()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? Lang::get('app.name')) ?></title>
    <link rel="stylesheet" href="/eLMIS/public/assets/css/style.css">
</head>
<body>