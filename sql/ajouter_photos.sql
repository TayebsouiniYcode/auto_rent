-- Seulement pour une base créée avant l'ajout des photos.
USE autorent;
ALTER TABLE voitures ADD COLUMN photo VARCHAR(255) DEFAULT NULL;

-- Conserver les fiches existantes et illustrer les modèles connus.
UPDATE voitures SET photo = 'Dacia.jpg' WHERE modele = 'Dacia Logan';
UPDATE voitures SET photo = 'Renault.jpg' WHERE modele = 'Renault Clio';
UPDATE voitures SET photo = 'Hyundai.jpg' WHERE modele = 'Hyundai Tucson';
