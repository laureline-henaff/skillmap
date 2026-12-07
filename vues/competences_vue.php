<?php
  $competences = isset($_SESSION['competences']) ? $_SESSION['competences'] : array();
?>
<div class="page-header">
  <div>
    <span class="eyebrow">Référentiel</span>
    <h1 class="page-title">Les compétences</h1>
    <p class="page-subtitle">Toutes les compétences connues dans l'entreprise.</p>
  </div>
</div>

<!-- Formulaire de création d'une compétence -->
<div class="card">
  <div class="card-header"><h2 class="card-title">Ajouter une compétence</h2></div>
  <div class="card-body">
    <form class="form-grid" action="index.php" method="post">
      <div class="field">
        <label for="code">Code</label>
        <input class="input" type="text" name="code" id="code" required>
      </div>
      <div class="field">
        <label for="nom">Nom</label>
        <input class="input" type="text" name="nom" id="nom" required>
      </div>
      <?php echo champsRoutage('competences', 'create'); ?>
      <button type="submit" class="btn btn-primary"><?php echo icone('plus'); ?> Ajouter</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Liste des compétences</h2>
    <span class="count"><?php echo count($competences); ?></span>
  </div>
<?php
if(count($competences) > 0){
  echo "<div class='table-wrap'><table class='table'>";
  echo "<thead><tr><th>Code</th><th>Compétence</th><th></th></tr></thead><tbody>";
  foreach($competences as $c){
    echo "<tr>";
    echo "<td><span class='code'>".e($c->codeC)."</span></td>";
    echo "<td><div class='person'><span class='avatar'>".icone('competences')."</span>";
    echo "<span class='person-name'>".e($c->nomC)."</span></div></td>";

    // Pour effacer une compétence
    echo "<td class='actions'>";
    echo "<form action='index.php' method='post' onsubmit=\"return confirm('Supprimer cette compétence ?');\">";
    echo champsRoutage('competences', 'delete');
    echo "<input type='hidden' name='id' value='".e($c->codeC)."'>";
    echo "<button type='submit' class='btn btn-danger btn-sm' aria-label='Supprimer'>".icone('corbeille')."<span class='btn-label'>Supprimer</span></button>";
    echo "</form>";
    echo "</td></tr>";
  }
  echo "</tbody></table></div>";
}
else{
  afficherVide("Aucune compétence", "Ajoutez une première compétence avec le formulaire ci-dessus.");
}
?>
</div>
