<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta http-equiv="Content-Language" content="<?= $lang ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="<?= plugin_dir_url(__FILE__) . 'global.css' ?>">

    <?php foreach ($styles_head as $style_href) : ?>
        <link rel="stylesheet" href="<?= $style_href ?>">
    <?php endforeach ?>

    <?php foreach ($scripts_head as $script_src) : ?>
        <script src="<?= $script_src ?>"></script>
    <?php endforeach ?>

    <title><?= $page_title ?></title>

</head>


<body>

    <?php require_once plugin_dir_path(__FILE__) . 'header.php'; ?>

    <?php require_once($view_template) ?>

    <?php require_once plugin_dir_path(__FILE__) . 'footer.php'; ?>

</body>

</html>