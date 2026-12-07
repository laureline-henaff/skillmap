<?php
  // Un brin de nettoyage (on peut aussi le cibler du 'controleur' et 'action')
  unset($_POST);
  unset($_SESSION);
?>
<section class="hero">
  <span class="eyebrow">Bienvenue</span>
  <h1 class="page-title">Choisissez une action</h1>
  <p class="page-subtitle">Gérez les employés de l'entreprise et les compétences qu'ils maîtrisent.</p>
</section>

<!--
    Toutes les fonctions seront comme ci-après
    On passera toujours par index.php
  -->
<div class="tiles">
  <form class="tile-form" action="index.php" method="post">
    <input type="hidden" name="controleur" value="employes">
    <input type="hidden" name="action" value="show">
    <button type="submit" class="tile">
      <span class="tile-icon"><?php echo icone('employes'); ?></span>
      <span class="tile-title">Employés</span>
      <span class="tile-text">Voir tous les employés, en ajouter ou en supprimer.</span>
      <span class="tile-link">Voir tous les employés →</span>
    </button>
  </form>

  <form class="tile-form" action="index.php" method="post">
    <input type="hidden" name="controleur" value="competences">
    <input type="hidden" name="action" value="show">
    <button type="submit" class="tile">
      <span class="tile-icon"><?php echo icone('competences'); ?></span>
      <span class="tile-title">Compétences</span>
      <span class="tile-text">Voir toutes les compétences, en ajouter ou en supprimer.</span>
      <span class="tile-link">Voir toutes les compétences →</span>
    </button>
  </form>
</div>
