<?php
/*
 * Gestionnaire de migrations de la base de données de skillmap.
 *
 * Les migrations sont des fichiers SQL du dossier migrations/, nommés
 * NNN_description.sql (ex. 002_ajout_niveau_competence.sql). Elles sont
 * appliquées dans l'ordre de leur numéro, une seule fois : la table
 * migrations_schema garde la trace de celles déjà passées, avec une empreinte
 * (SHA-256) pour détecter un fichier modifié après coup.
 *
 * Utilisation (en ligne de commande, à la racine du projet) :
 *   php migrer.php statut           Affiche les migrations appliquées et en attente
 *   php migrer.php migrer           Applique les migrations en attente
 *   php migrer.php verifier         Échoue s'il reste des migrations en attente
 *                                   ou si une migration appliquée a été modifiée
 *   php migrer.php creer <nom>      Crée un nouveau fichier de migration vide
 *
 * La connexion utilise les mêmes réglages que l'application (voir utils.php) :
 * variables d'environnement DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD.
 */

if(PHP_SAPI !== 'cli'){
  http_response_code(403);
  exit("Ce script se lance uniquement en ligne de commande.\n");
}

require_once(__DIR__.'/utils.php');

const DOSSIER_MIGRATIONS = __DIR__.'/migrations';
const TABLE_SUIVI = 'migrations_schema';
const FORMAT_NOM = '/^(\d{3})_([a-z0-9_]+)\.sql$/';

// Affichage
function info($texte){ fwrite(STDOUT, $texte."\n"); }
function erreur($texte){ fwrite(STDERR, "ERREUR : ".$texte."\n"); }
function arreter($texte, $code = 1){ erreur($texte); exit($code); }

// Lister les fichiers de migration, triés par numéro, en vérifiant leur nom
function fichiersMigrations(){
  if(!is_dir(DOSSIER_MIGRATIONS)){
    return array();
  }

  $migrations = array();
  $problemes = array();
  foreach(scandir(DOSSIER_MIGRATIONS) as $fichier){
    if($fichier[0] === '.' || is_dir(DOSSIER_MIGRATIONS.'/'.$fichier)){
      continue;
    }
    if(!preg_match(FORMAT_NOM, $fichier, $m)){
      $problemes[] = "nom invalide : ".$fichier." (attendu : NNN_description.sql, en minuscules)";
      continue;
    }
    $numero = $m[1];
    if(isset($migrations[$numero])){
      $problemes[] = "numéro ".$numero." utilisé deux fois : ".$migrations[$numero]['fichier']." et ".$fichier;
      continue;
    }
    $chemin = DOSSIER_MIGRATIONS.'/'.$fichier;
    $migrations[$numero] = array(
      'numero'   => $numero,
      'fichier'  => $fichier,
      'chemin'   => $chemin,
      'checksum' => hash_file('sha256', $chemin),
    );
  }

  if($problemes){
    arreter("dossier migrations/ incorrect :\n  - ".implode("\n  - ", $problemes));
  }

  ksort($migrations, SORT_STRING);
  return $migrations;
}

// Connexion au serveur, création de la base si besoin, puis de la table de suivi
function connexionMigrations(){
  $config = configBdd();
  if(!preg_match('/^[A-Za-z0-9_]+$/', $config['bdd'])){
    arreter("nom de base invalide : ".$config['bdd']);
  }

  try{
    $pdo = new PDO(
      "mysql:host=".$config['serveur'].";port=".$config['port'].";charset=utf8mb4",
      $config['identifiant'],
      $config['password'],
      array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC)
    );
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `".$config['bdd']."` CHARACTER SET utf8mb4");
    $pdo->exec("USE `".$config['bdd']."`");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ".TABLE_SUIVI." (
        fichier      VARCHAR(255) NOT NULL,
        checksum     CHAR(64)     NOT NULL,
        appliquee_le DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        duree_ms     INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (fichier)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  }
  catch(PDOException $e){
    arreter("connexion à la base ".$config['bdd']." sur ".$config['serveur'].":".$config['port']
            ." impossible : ".$e->getMessage());
  }
  return $pdo;
}

// Migrations déjà appliquées, indexées par nom de fichier
function migrationsAppliquees($pdo){
  $appliquees = array();
  $resultat = $pdo->query("SELECT fichier, checksum, appliquee_le FROM ".TABLE_SUIVI." ORDER BY fichier");
  foreach($resultat as $ligne){
    $appliquees[$ligne['fichier']] = $ligne;
  }
  return $appliquees;
}

// Comparer les fichiers et la base : en attente, modifiées, disparues
function etat($pdo){
  $fichiers = fichiersMigrations();
  $appliquees = migrationsAppliquees($pdo);

  $etat = array('liste' => array(), 'en_attente' => array(), 'modifiees' => array(), 'disparues' => array());
  $parNom = array();
  foreach($fichiers as $m){
    $parNom[$m['fichier']] = true;
    if(!isset($appliquees[$m['fichier']])){
      $m['statut'] = 'en attente';
      $etat['en_attente'][] = $m;
    }
    elseif($appliquees[$m['fichier']]['checksum'] !== $m['checksum']){
      $m['statut'] = 'MODIFIÉE après application';
      $etat['modifiees'][] = $m;
    }
    else{
      $m['statut'] = 'appliquée le '.$appliquees[$m['fichier']]['appliquee_le'];
    }
    $etat['liste'][] = $m;
  }
  foreach($appliquees as $nom => $ligne){
    if(!isset($parNom[$nom])){
      $etat['disparues'][] = $nom;
      $etat['liste'][] = array('fichier' => $nom, 'statut' => 'FICHIER ABSENT (appliquée le '.$ligne['appliquee_le'].')');
    }
  }
  return $etat;
}

// Découper un fichier SQL en instructions : chaque instruction se termine
// par un « ; » en fin de ligne ; les lignes commençant par « -- » sont ignorées
function instructionsSql($sql){
  $lignes = array();
  foreach(preg_split('/\R/', $sql) as $ligne){
    if(strpos(ltrim($ligne), '--') !== 0){
      $lignes[] = $ligne;
    }
  }
  $instructions = array();
  foreach(preg_split('/;\s*(?:\R|$)/', implode("\n", $lignes)) as $instruction){
    if(trim($instruction) !== ''){
      $instructions[] = trim($instruction);
    }
  }
  return $instructions;
}

function afficherStatut($etat){
  if(!$etat['liste']){
    info("Aucune migration dans migrations/.");
    return;
  }
  foreach($etat['liste'] as $m){
    info(sprintf("  %-45s %s", $m['fichier'], $m['statut']));
  }
  info(sprintf("\n%d migration(s), %d en attente, %d modifiée(s), %d fichier(s) absent(s).",
    count($etat['liste']), count($etat['en_attente']), count($etat['modifiees']), count($etat['disparues'])));
}

function verifierIntegrite($etat){
  $problemes = array();
  foreach($etat['modifiees'] as $m){
    $problemes[] = $m['fichier']." a été modifiée après avoir été appliquée : créez une nouvelle migration plutôt que de modifier une ancienne";
  }
  foreach($etat['disparues'] as $nom){
    $problemes[] = $nom." a été appliquée mais le fichier n'existe plus";
  }
  return $problemes;
}

// --- Commandes ---------------------------------------------------------------

function commandeStatut(){
  afficherStatut(etat(connexionMigrations()));
}

function commandeMigrer(){
  $pdo = connexionMigrations();

  // Verrou : empêche deux exécutions simultanées sur la même base
  if((int)$pdo->query("SELECT GET_LOCK('skillmap_migrations', 30)")->fetchColumn() !== 1){
    arreter("une autre exécution des migrations est en cours.");
  }

  $etat = etat($pdo);
  if($problemes = verifierIntegrite($etat)){
    arreter("migrations incohérentes :\n  - ".implode("\n  - ", $problemes));
  }
  if(!$etat['en_attente']){
    info("Base à jour : aucune migration en attente.");
    return;
  }

  foreach($etat['en_attente'] as $m){
    info("→ ".$m['fichier']);
    $debut = microtime(true);
    $instructions = instructionsSql(file_get_contents($m['chemin']));
    foreach($instructions as $i => $sql){
      try{
        $pdo->exec($sql);
      }
      catch(PDOException $e){
        erreur("échec de ".$m['fichier'].", instruction ".($i + 1)."/".count($instructions)." :\n".$sql."\n\n".$e->getMessage());
        if($i > 0){
          erreur("MySQL valide automatiquement les CREATE/ALTER/DROP : les instructions précédentes"
                ." de cette migration sont peut-être déjà appliquées. Vérifiez la base avant de relancer.");
        }
        exit(1);
      }
    }
    $duree = (int)round((microtime(true) - $debut) * 1000);
    $statement = $pdo->prepare("INSERT INTO ".TABLE_SUIVI." (fichier, checksum, duree_ms) VALUES (?, ?, ?)");
    $statement->execute(array($m['fichier'], $m['checksum'], $duree));
    info("  ok (".count($instructions)." instruction(s), ".$duree." ms)");
  }

  $pdo->query("SELECT RELEASE_LOCK('skillmap_migrations')");
  info(count($etat['en_attente'])." migration(s) appliquée(s).");
}

function commandeVerifier(){
  $etat = etat(connexionMigrations());
  afficherStatut($etat);
  $problemes = verifierIntegrite($etat);
  foreach($etat['en_attente'] as $m){
    $problemes[] = $m['fichier']." n'est pas appliquée";
  }
  if($problemes){
    arreter("la base n'est pas à jour :\n  - ".implode("\n  - ", $problemes));
  }
  info("Base à jour et migrations intactes.");
}

function commandeCreer($nom){
  $nom = strtolower(trim((string)$nom));
  $nom = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nom);
  $nom = trim(preg_replace('/[^a-z0-9]+/', '_', $nom), '_');
  if($nom === ''){
    arreter("donnez une description, ex. : php migrer.php creer ajout_niveau_competence");
  }

  $dernier = 0;
  foreach(fichiersMigrations() as $m){
    $dernier = max($dernier, (int)$m['numero']);
  }
  if(!is_dir(DOSSIER_MIGRATIONS)){
    mkdir(DOSSIER_MIGRATIONS, 0775, true);
  }
  $fichier = sprintf("%03d_%s.sql", $dernier + 1, $nom);
  file_put_contents(DOSSIER_MIGRATIONS.'/'.$fichier,
    "-- ".$fichier."\n"
    ."-- Une instruction par bloc, terminée par « ; » en fin de ligne.\n"
    ."-- Ne modifiez plus ce fichier une fois appliqué : créez-en un nouveau.\n\n");
  info("Créée : migrations/".$fichier);
}

// --- Point d'entrée ----------------------------------------------------------

$commande = isset($argv[1]) ? $argv[1] : 'aide';
switch($commande){
  case 'statut':   commandeStatut(); break;
  case 'migrer':   commandeMigrer(); break;
  case 'verifier': commandeVerifier(); break;
  case 'creer':    commandeCreer(isset($argv[2]) ? implode('_', array_slice($argv, 2)) : ''); break;
  default:
    info("Utilisation : php migrer.php statut | migrer | verifier | creer <description>");
    exit($commande === 'aide' ? 0 : 1);
}
