<?php
  // Envoyer au noyau de routage le nom du contrôleur et de l'action
  if(isset($_POST['controleur']) && isset($_POST['action'])){
    $controleur = $_POST['controleur'];
    $action = $_POST['action'];
  }
  else{
    // Si rien, on est à l'accueil
    $controleur = 'demarrage';
    $action = 'accueil';
  }

  include_once('vues/outils_vue.php');
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="style.css">
        <title>skillmap</title>
    </head>
    <body>
      <header class="topbar">
        <div class="topbar-inner">
          <a class="brand" href="index.php"><span class="brand-mark"><?php echo icone('logo'); ?></span>skillmap</a>
          <nav class="nav">
            <?php
              // Les liens du menu envoient le contrôleur et l'action en POST
              lienMenu('employes', 'Employés', $controleur);
              lienMenu('competences', 'Compétences', $controleur);
            ?>
          </nav>
        </div>
      </header>

      <main class="page">
      <?php
        // Faire le routage
        include_once('controleurs/root.php');
        Route::routage($controleur, $action);
      ?>
      </main>

      <footer class="footer"><span class="hand">skillmap</span> · les employés et leurs compétences, en MVC</footer>
    </body>
</html>
