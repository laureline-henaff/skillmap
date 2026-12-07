# skillmap

Petite application web PHP pour gérer les **employés** d'une entreprise et leurs **compétences**, construite à la main selon l'architecture **Modèle, Vue, Contrôleur (MVC)**.

_Projet de TP par Laureline_

## Fonctionnalités

- Afficher la liste des employés (matricule, nom, prénom)
- Ajouter ou supprimer un employé
- Afficher la liste des compétences (code, nom)
- Ajouter ou supprimer une compétence
- Page d'erreur quand un contrôleur ou une action n'existe pas
- Interface soignée : barre de navigation, cartes, tableaux, confirmation avant suppression, affichage adapté aux téléphones

## Architecture

Toutes les requêtes passent par `index.php`. Le contrôleur et l'action à appeler sont envoyés en `POST` (`controleur` et `action`), puis le routeur les vérifie dans son registre avant de les exécuter.

```
index.php                 Point d'entrée (démarre la session)
layout.php                Gabarit HTML commun (barre de navigation), lance le routage
style.css                 Feuille de style de l'interface
SimpleHandmade.otf / .ttf Police manuscrite des titres et du logo
utils.php                 Connexion PDO et fonctions d'accès à la base
controleurs/
  root.php                Routeur (registre des contrôleurs et actions)
  demarrage_controleur.php   Accueil et erreur
  employes_controleur.php    show, create, delete
  competences_controleur.php show, create, delete
modeles/
  employe_modele.php      Classe Employe (table employes)
  competence_modele.php   Classe Competence (table competences)
vues/
  outils_vue.php          Fonctions d'affichage partagées (icônes, échappement, menu)
  accueil_vue.php
  employes_vue.php
  competences_vue.php
  erreur_vue.php
```

## Base de données

L'application se connecte à une base MySQL `coursphp` sur `localhost` (identifiants définis dans `utils.php`). Elle utilise trois tables :

| Table         | Colonnes                       | Rôle                                   |
|---------------|--------------------------------|----------------------------------------|
| `employes`    | `matricule`, `nom`, `prenom`   | Les employés                           |
| `competences` | `codeC`, `nomC`                | Les compétences                        |
| `avoir`       | `matricule`, `codeC`           | Lien entre un employé et ses compétences |

## Lancer le projet

1. Créer la base `coursphp` et les tables ci-dessus dans MySQL.
2. Adapter si besoin les identifiants de connexion dans `utils.php`.
3. Démarrer un serveur PHP à la racine du projet :

   ```bash
   php -S localhost:8000
   ```

4. Ouvrir http://localhost:8000 dans un navigateur.
