<?php
// Inclusion du modèle avec vérification
$model_path = plugin_dir_path(__FILE__) . 'model.php';
if (file_exists($model_path)) {
    include_once($model_path);
} else {
    error_log("Fichier model.php non trouvé à l'emplacement: " . $model_path);
}

// Définition du chemin du template avec vérification
$view_template = plugin_dir_path(__FILE__) . 'template.php';
if (!file_exists($view_template)) {
    error_log("Fichier template.php non trouvé à l'emplacement: " . $view_template);
}

// Inclusion du fichier screen.php avec vérification
$screen_path = dirname(dirname(plugin_dir_path(__FILE__))) . '/template-parts/screen.php';
if (file_exists($screen_path)) {
    require_once($screen_path);
} else {
    error_log("Fichier screen.php non trouvé à l'emplacement: " . $screen_path);
    echo "Erreur: Fichier screen.php non trouvé. Vérifiez les logs pour plus d'informations.";
}