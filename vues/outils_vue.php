<?php
// Petits outils d'affichage partagés par toutes les vues

// Échapper une valeur avant de l'afficher dans la page
function e($valeur){
  return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

// Petites icônes SVG utilisées dans l'interface
function icone($nom){
  $icones = array(
    'logo'        => '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>',
    'employes'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'competences' => '<path d="M12 2l3 6 6 .9-4.5 4.3 1 6.3L12 16.5 6.5 19.5l1-6.3L3 8.9 9 8z"/>',
    'plus'        => '<path d="M12 5v14M5 12h14"/>',
    'corbeille'   => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/>',
    'alerte'      => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
    'vide'        => '<circle cx="12" cy="12" r="9"/><path d="M8 15s1.5-2 4-2 4 2 4 2"/><path d="M9 9h.01M15 9h.01"/>',
  );
  return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
    .$icones[$nom].'</svg>';
}

// Champs cachés qui indiquent au routeur le contrôleur et l'action
function champsRoutage($controleur, $action){
  return "<input type='hidden' name='controleur' value='".e($controleur)."'>"
        ."<input type='hidden' name='action' value='".e($action)."'>";
}

// Lien du menu : un petit formulaire POST vers l'action "show" du contrôleur
function lienMenu($controleur, $texte, $actif){
  $classe = ($controleur == $actif) ? " class='active'" : "";
  echo "<form action='index.php' method='post'>";
  echo champsRoutage($controleur, 'show');
  echo "<button type='submit'".$classe.">".e($texte)."</button>";
  echo "</form>";
}

// Première lettre d'un texte, en majuscule
function premiereLettre($texte){
  if(function_exists('mb_substr')){
    return mb_strtoupper(mb_substr((string) $texte, 0, 1, 'UTF-8'), 'UTF-8');
  }
  return strtoupper(substr((string) $texte, 0, 1));
}

// Message affiché quand une liste est vide
function afficherVide($titre, $texte){
  echo "<div class='empty'>";
  echo "<div class='empty-icon'>".icone('vide')."</div>";
  echo "<div class='empty-title'>".e($titre)."</div>";
  echo "<div>".e($texte)."</div>";
  echo "</div>";
}
?>
