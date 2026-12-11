-- Jeu de données utilisé pour vérifier qu'une montée de version de MySQL
-- conserve les données à l'identique (accents et caractères sur 4 octets compris).
INSERT INTO employes (nom, prenom) VALUES
  ('Durand', 'Éloïse'),
  ('Nguyễn', 'Đức'),
  ('Martin', 'Léa 🚀');
INSERT INTO competences (codeC, nomC) VALUES
  ('PHP', 'Développement PHP'),
  ('SQL', 'Bases de données'),
  ('UX', 'Ergonomie & accessibilité');
INSERT INTO avoir (matricule, codeC) VALUES
  (1, 'PHP'), (1, 'SQL'), (2, 'UX'), (3, 'PHP');
