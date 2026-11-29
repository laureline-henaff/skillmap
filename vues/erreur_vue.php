<?php
  if(isset($_SESSION['msg'])){
    echo "ERREUR : ".htmlspecialchars($_SESSION['msg'], ENT_QUOTES, 'UTF-8');
  }
  else{
    echo "Il y a un problème...";
  }
?>
