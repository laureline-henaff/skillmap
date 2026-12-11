-- Schéma initial de skillmap : employés, compétences et lien entre les deux.
-- « IF NOT EXISTS » permet d'appliquer cette migration sur une base
-- déjà créée à la main sans rien casser.

CREATE TABLE IF NOT EXISTS employes (
  matricule INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom       VARCHAR(100) NOT NULL,
  prenom    VARCHAR(100) NOT NULL,
  PRIMARY KEY (matricule)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS competences (
  codeC VARCHAR(20)  NOT NULL,
  nomC  VARCHAR(100) NOT NULL,
  PRIMARY KEY (codeC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS avoir (
  matricule INT UNSIGNED NOT NULL,
  codeC     VARCHAR(20)  NOT NULL,
  PRIMARY KEY (matricule, codeC),
  CONSTRAINT fk_avoir_employe    FOREIGN KEY (matricule) REFERENCES employes (matricule),
  CONSTRAINT fk_avoir_competence FOREIGN KEY (codeC)     REFERENCES competences (codeC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
