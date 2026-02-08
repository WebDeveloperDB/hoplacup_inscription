<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <?php //wp_head(); 
    ?>
    
    <?php if (isset($styles_head) && is_array($styles_head)) : ?>
        <?php foreach ($styles_head as $style_href) : ?>
            <link rel="stylesheet" href="<?= $style_href ?>">
        <?php endforeach ?>
    <?php endif; ?>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=PT+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
    
    <title><?= isset($page_title) ? $page_title : 'Hopla Cup' ?></title>
</head>

<body>
    <?php 
    if (isset($view_template) && file_exists($view_template)) {
        include($view_template);
    } else {
        echo "<div style='color: red; padding: 20px;'>Erreur: Template non trouvé.</div>";
        error_log("Template non trouvé: " . (isset($view_template) ? $view_template : 'non défini'));
    }
    ?>
</body>
</html>