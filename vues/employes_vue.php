<?php
  $employes = isset($_SESSION['employes']) ? $_SESSION['employes'] : array();
?>
<div class="page-header">
  <div>
    <span class="eyebrow">Annuaire</span>
    <h1 class="page-title">Les employés</h1>
    <p class="page-subtitle">Tous les employés de l'entreprise.</p>
  </div>
</div>

<!-- Formulaire de création d'un employé -->
<div class="card">
  <div class="card-header"><h2 class="card-title">Ajouter un employé</h2></div>
  <div class="card-body">
    <form class="form-grid" action="index.php" method="post">
      <div class="field">
        <label for="nom">Nom</label>
        <input class="input" type="text" name="nom" id="nom" required>
      </div>
      <div class="field">
        <label for="prenom">Prénom</label>
        <input class="input" type="text" name="prenom" id="prenom" required>
      </div>
      <?php echo champsRoutage('employes', 'create'); ?>
      <button type="submit" class="btn btn-primary"><?php echo icone('plus'); ?> Ajouter</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Liste des employés</h2>
    <span class="count"><?php echo count($employes); ?></span>
  </div>
<?php
if(count($employes) > 0){
  echo "<div class='table-wrap'><table class='table'>";
  echo "<thead><tr><th>Employé</th><th>Matricule</th><th></th></tr></thead><tbody>";
  foreach($employes as $e){
    echo "<tr>";
    echo "<td><div class='person'>";
    echo "<span class='avatar'>".e(premiereLettre($e->prenom).premiereLettre($e->nom))."</span>";
    echo "<span class='person-name'>".e($e->prenom)." ".e($e->nom)."</span>";
    echo "</div></td>";
    echo "<td><span class='code'>".e($e->matricule)."</span></td>";

    // Pour effacer un employé
    echo "<td class='actions'>";
    echo "<form action='index.php' method='post' onsubmit=\"return confirm('Supprimer cet employé ?');\">";
    echo champsRoutage('employes', 'delete');
    echo "<input type='hidden' name='id' value='".e($e->matricule)."'>";
    echo "<button type='submit' class='btn btn-danger btn-sm' aria-label='Supprimer'>".icone('corbeille')."<span class='btn-label'>Supprimer</span></button>";
    echo "</form>";
    echo "</td></tr>";
  }
  echo "</tbody></table></div>";
}
else{
  afficherVide("Aucun employé", "Ajoutez un premier employé avec le formulaire ci-dessus.");
}
?>
</div>
