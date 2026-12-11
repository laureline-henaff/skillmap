<?php
  // Données de connexion : lues dans les variables d'environnement
  // (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD), sinon valeurs par défaut
  function configBdd(){
    $valeur = function($nom, $defaut){
      $v = getenv($nom);
      return ($v === false || $v === '') ? $defaut : $v;
    };
    return array(
      'serveur'     => $valeur('DB_HOST', 'localhost'),
      'port'        => $valeur('DB_PORT', '3306'),
      'bdd'         => $valeur('DB_NAME', 'coursphp'),
      'identifiant' => $valeur('DB_USER', 'root'),
      'password'    => $valeur('DB_PASSWORD', 'root'),
    );
  }

  // Chaîne de connexion PDO (DSN) pour MySQL
  function dsnBdd($config){
    return "mysql:host=".$config['serveur'].";port=".$config['port']
          .";dbname=".$config['bdd'].";charset=utf8mb4";
  }

  // Connexion en PDO
  function connect(){
    $config = configBdd();

    // Connexion
    $connexion = null;
    try{
      $connexion = new PDO(dsnBdd($config), $config['identifiant'], $config['password']);
      $connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    catch(PDOException $e){
        echo 'Echec de connexion'.$e->getMessage();
    }
    return $connexion;
  }

  // Déconnexion
  function disconnect($connexion){
    $connexion = null;
  }

  // Requête sans résultat
  function execute($connexion, $sql, $params = array()){
    try{
      // Requête préparée : les valeurs sont passées à part (protection contre l'injection SQL)
      $statement = $connexion->prepare($sql);
      $statement->execute($params);
    }
    catch (PDOException $e){
      echo "Echec de requête ".$e->getMessage();
    }
  }

  // Requête avec résultat
  function query($connexion, $sql, $params = array()){
    $result = null;
    try{
      // Protection contre l'injection SQL
      $statement = $connexion->prepare($sql);

      // Executer la requête
      $statement->execute($params);

      // Récupération du résultat
      $result = $statement->fetchAll();
    }
    catch (PDOException $e){
      echo "Echec de requête ".$e->getMessage();
    }

    return $result;
  }
?>
