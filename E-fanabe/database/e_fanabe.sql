-- Base de données e-Fanabe (compatible MySQL 8+ / MariaDB)
CREATE DATABASE IF NOT EXISTS e_fanabe
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE e_fanabe;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    anarana VARCHAR(100) NOT NULL,
    mailaka VARCHAR(150) NOT NULL UNIQUE,
    tenimiafina VARCHAR(255) NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS mpianatra (
    id INT AUTO_INCREMENT PRIMARY KEY,
    anarana VARCHAR(100) NOT NULL,
    fanampiny VARCHAR(100) NOT NULL,
    daty_nahaterahana DATE NOT NULL,
    lahy_vavy ENUM('lahy','vavy') NOT NULL,
    ray VARCHAR(100),
    reny VARCHAR(100),
    finday_ray VARCHAR(20),
    finday_reny VARCHAR(20),
    mailaka_ray VARCHAR(150) DEFAULT NULL,
    mailaka_reny VARCHAR(150) DEFAULT NULL,
    adiresy VARCHAR(255),
    kilasy VARCHAR(50),
    taom_pianarana VARCHAR(20) DEFAULT '2025-2026',
    solonanarana VARCHAR(50) NOT NULL UNIQUE,
    tenimiafina VARCHAR(255) NOT NULL,
    sary VARCHAR(255) DEFAULT NULL,
    nahary_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS mpampianatra (
    id INT AUTO_INCREMENT PRIMARY KEY,
    anarana VARCHAR(100) NOT NULL,
    fanampiny VARCHAR(100) NOT NULL,
    cin VARCHAR(20) NOT NULL,
    daty_nahaterahana DATE NOT NULL,
    lahy_vavy ENUM('lahy','vavy') NOT NULL,
    finday VARCHAR(20),
    mailaka VARCHAR(150) DEFAULT NULL,
    adiresy VARCHAR(255),
    diploma VARCHAR(100),
    taranja VARCHAR(100),
    solonanarana VARCHAR(50) NOT NULL UNIQUE,
    tenimiafina VARCHAR(255) NOT NULL,
    sary VARCHAR(255) DEFAULT NULL,
    nahary_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS rakitra (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_prof INT NOT NULL,
    matiere VARCHAR(100) NOT NULL,
    classe VARCHAR(50) NOT NULL,
    titre VARCHAR(255) NOT NULL,
    fichier VARCHAR(255),
    date_pub DATE DEFAULT (CURRENT_DATE)
);

CREATE TABLE IF NOT EXISTS devoirs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_prof INT NOT NULL,
    matiere VARCHAR(100) NOT NULL,
    classe VARCHAR(50) NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT,
    date_limite DATE,
    fichier VARCHAR(255),
    date_pub DATE DEFAULT (CURRENT_DATE)
);

CREATE TABLE IF NOT EXISTS devoirs_rendus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_devoir INT NOT NULL,
    id_mpianatra INT NOT NULL,
    fichier VARCHAR(255),
    date_envoi DATETIME,
    appreciation VARCHAR(255),
    FOREIGN KEY (id_devoir) REFERENCES devoirs(id) ON DELETE CASCADE,
    FOREIGN KEY (id_mpianatra) REFERENCES mpianatra(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_prof INT NOT NULL,
    id_mpianatra INT NOT NULL,
    matiere VARCHAR(100) NOT NULL,
    classe VARCHAR(50) NOT NULL,
    note DECIMAL(4,2) NOT NULL,
    coefficient DECIMAL(3,1) DEFAULT 1.0,
    telovolana TINYINT DEFAULT 1,
    taom_pianarana VARCHAR(20) DEFAULT '2025-2026',
    date_note DATE,
    type_note VARCHAR(50),
    appreciation VARCHAR(100)
);

CREATE TABLE IF NOT EXISTS ecolage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_mpianatra INT NOT NULL,
    volana VARCHAR(20),
    taona INT,
    taom_pianarana VARCHAR(20) DEFAULT '2025-2026',
    vola DECIMAL(10,2),
    efa_voaloa TINYINT(1) DEFAULT 0,
    daty_voaloa DATE DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS vaovao (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lohateny VARCHAR(255),
    daty DATE,
    ora TIME,
    votoaty TEXT,
    mpandefa VARCHAR(100),
    mpandray VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS fandaharana (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lohateny VARCHAR(100) NOT NULL,
    karazana VARCHAR(50),
    daty DATE NOT NULL,
    ora_manomboka TIME NOT NULL,
    ora_mifarana TIME NOT NULL,
    efitrano VARCHAR(50),
    mpampianatra VARCHAR(100),
    kilasy VARCHAR(50),
    taom_pianarana VARCHAR(20) DEFAULT '2025-2026',
    fanamarihana VARCHAR(255),
    anarana_admin VARCHAR(100),
    mpampianatra_ids VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS fahatarana_tsy_fahatongavana (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sokajy ENUM('mpianatra','mpampianatra') NOT NULL,
    id_persona INT NOT NULL,
    anarana VARCHAR(100),
    fanampiny VARCHAR(100),
    kilasy VARCHAR(50),
    daty DATE,
    karazana ENUM('Absence','Retard'),
    fanamarihana VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_role VARCHAR(30) NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    destinataires TEXT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    statut VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS hafatra (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT DEFAULT NULL,
    sender_role ENUM('admin','mpampianatra','mpianatra') NOT NULL,
    sender_id INT NOT NULL,
    sender_name VARCHAR(150) NOT NULL,
    recipient_role ENUM('admin','mpampianatra','mpianatra') NOT NULL,
    recipient_id INT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    votoaty TEXT NOT NULL,
    voavaky TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recipient (recipient_role, recipient_id, voavaky),
    INDEX idx_sender (sender_role, sender_id),
    INDEX idx_parent (parent_id)
);
