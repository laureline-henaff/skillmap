<div class="page-header">
  <div>
    <span class="eyebrow">Oups</span>
    <h1 class="page-title">Un problème est survenu</h1>
  </div>
</div>

<div class="alert alert-error">
  <?php echo icone('alerte'); ?>
  <div>
  <?php
    if(isset($_SESSION['msg'])){
      echo "ERREUR : ".e($_SESSION['msg']);
    }
    else{
      echo "Il y a un problème...";
    }
  ?>
  </div>
</div>

<p><a class="btn btn-ghost" href="index.php">Retour à l'accueil</a></p>
