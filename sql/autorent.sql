CREATE DATABASE IF NOT EXISTS autorent CHARACTER SET utf8mb4;
USE autorent;

CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telephone VARCHAR(25) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE voitures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modele VARCHAR(100) NOT NULL,
    immatriculation VARCHAR(30) NOT NULL UNIQUE,
    photo VARCHAR(255) DEFAULT NULL,
    tarif INT NOT NULL CHECK (tarif BETWEEN 1 AND 1000000)
) ENGINE=InnoDB;

-- Le montant mémorise le prix calculé lors du dernier enregistrement.
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    debut DATE NOT NULL,
    fin DATE NOT NULL,
    montant BIGINT NOT NULL,
    annulee BOOLEAN NOT NULL DEFAULT FALSE,
    CHECK (fin > debut),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Une ligne par voiture choisie. La paire ne peut apparaître qu'une fois.
CREATE TABLE reservation_voiture (
    reservation_id INT NOT NULL,
    voiture_id INT NOT NULL,
    PRIMARY KEY (reservation_id, voiture_id),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (voiture_id) REFERENCES voitures(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO clients (nom,email,telephone) VALUES
('Salma Idrissi','salma@example.org','0600000001'),
('Amine Amrani','amine@example.org','0600000002');
INSERT INTO voitures (modele,immatriculation,tarif,photo) VALUES
('Dacia Logan','12345-A-6',200,'Dacia.jpg'),
('Renault Clio','23456-B-6',300,'Renault.jpg'),
('Hyundai Tucson','34567-C-6',550,'Hyundai.jpg');
