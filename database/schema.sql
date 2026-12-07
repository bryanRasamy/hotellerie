PRAGMA foreign_keys = ON;

CREATE TABLE role (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    code     TEXT    NOT NULL UNIQUE,
    libelle  TEXT    NOT NULL,
    niveau   INTEGER NOT NULL UNIQUE CHECK (niveau > 0)
);

CREATE TABLE utilisateur (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    id_role              INTEGER NOT NULL,
    nom                  TEXT    NOT NULL,
    prenom               TEXT    NOT NULL,
    email                TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe         TEXT    NOT NULL,
    telephone            TEXT    NOT NULL DEFAULT '',
    email_verifie_le     TEXT,
    actif                INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    tentatives_echouees  INTEGER NOT NULL DEFAULT 0 CHECK (tentatives_echouees >= 0),
    bloque_jusqu_a       TEXT,
    derniere_connexion   TEXT,
    cree_le              TEXT    NOT NULL DEFAULT (datetime('now')),
    modifie_le           TEXT,
    mot_de_passe_modifie_le TEXT,
    FOREIGN KEY (id_role) REFERENCES role(id)
);

CREATE TABLE jeton (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur  INTEGER NOT NULL,
    type            TEXT    NOT NULL CHECK (type IN ('reinitialisation', 'verification_email')),
    jeton_hash      TEXT    NOT NULL UNIQUE,
    email_cible     TEXT,
    expire_le       TEXT    NOT NULL,
    utilise_le      TEXT,
    cree_le         TEXT    NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE client (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    civilite       TEXT    NOT NULL DEFAULT 'M.' CHECK (civilite IN ('M.', 'Mme')),
    nom            TEXT    NOT NULL,
    prenom         TEXT    NOT NULL DEFAULT '',
    email          TEXT    NOT NULL COLLATE NOCASE,
    telephone      TEXT    NOT NULL,
    date_naissance TEXT,
    nationalite    TEXT    NOT NULL DEFAULT '',
    type_piece     TEXT    CHECK (type_piece IN ('CIN', 'Passeport', 'Permis')),
    numero_piece   TEXT    NOT NULL DEFAULT '',
    adresse        TEXT    NOT NULL DEFAULT '',
    ville          TEXT    NOT NULL DEFAULT '',
    pays           TEXT    NOT NULL,
    notes          TEXT    NOT NULL DEFAULT '',
    cree_le        TEXT    NOT NULL DEFAULT (datetime('now')),
    cree_par       INTEGER,
    modifie_le     TEXT,
    supprime_le    TEXT,
    supprime_par   INTEGER,
    FOREIGN KEY (cree_par)     REFERENCES utilisateur(id),
    FOREIGN KEY (supprime_par) REFERENCES utilisateur(id)
);

CREATE TABLE type (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    nom          TEXT    NOT NULL,
    description  TEXT    NOT NULL DEFAULT '',
    supprime_le  TEXT,
    supprime_par INTEGER,
    FOREIGN KEY (supprime_par) REFERENCES utilisateur(id)
);

CREATE TABLE chambre (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    numero       TEXT    NOT NULL,
    nom          TEXT    NOT NULL,
    prix         INTEGER NOT NULL CHECK (prix > 0),
    image        TEXT    NOT NULL DEFAULT '',
    ouverte      INTEGER NOT NULL DEFAULT 1 CHECK (ouverte IN (0, 1)),
    maintenance  INTEGER NOT NULL DEFAULT 0 CHECK (maintenance IN (0, 1)),
    cree_le      TEXT    NOT NULL DEFAULT (datetime('now')),
    modifie_le   TEXT,
    supprime_le  TEXT,
    supprime_par INTEGER,
    FOREIGN KEY (supprime_par) REFERENCES utilisateur(id)
);

CREATE TABLE detail_chambre (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    id_chambre    INTEGER NOT NULL UNIQUE,
    id_type       INTEGER NOT NULL,
    nbr_personne  INTEGER NOT NULL CHECK (nbr_personne > 0),
    nbr_lit       INTEGER NOT NULL DEFAULT 1 CHECK (nbr_lit > 0),
    superficie    INTEGER CHECK (superficie > 0),
    etage         INTEGER NOT NULL DEFAULT 0 CHECK (etage >= 0),
    description   TEXT    NOT NULL DEFAULT '',
    FOREIGN KEY (id_chambre) REFERENCES chambre(id) ON DELETE CASCADE,
    FOREIGN KEY (id_type)    REFERENCES type(id)
);

CREATE TABLE reservation (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    reference         TEXT    NOT NULL UNIQUE,
    id_client         INTEGER NOT NULL,
    id_utilisateur    INTEGER NOT NULL,
    date_reservation  TEXT    NOT NULL DEFAULT (datetime('now')),
    date_arrivee      TEXT    NOT NULL,
    date_depart       TEXT    NOT NULL,
    nbr_personne      INTEGER NOT NULL DEFAULT 1 CHECK (nbr_personne > 0),
    statut            TEXT    NOT NULL DEFAULT 'en_attente' CHECK (statut IN ('en_attente', 'confirmee', 'en_cours', 'terminee', 'annulee')),
    canal             TEXT    NOT NULL DEFAULT 'comptoir' CHECK (canal IN ('comptoir', 'telephone', 'email', 'agence')),
    acompte           INTEGER NOT NULL DEFAULT 0 CHECK (acompte >= 0),
    notes             TEXT    NOT NULL DEFAULT '',
    modifie_le        TEXT,
    supprime_le       TEXT,
    supprime_par      INTEGER,
    CHECK (date_depart > date_arrivee),
    FOREIGN KEY (id_client)      REFERENCES client(id),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id),
    FOREIGN KEY (supprime_par)   REFERENCES utilisateur(id)
);

CREATE TABLE detail_reservation (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation  INTEGER NOT NULL,
    id_chambre      INTEGER NOT NULL,
    prix_nuit       INTEGER NOT NULL CHECK (prix_nuit > 0),
    UNIQUE (id_reservation, id_chambre),
    FOREIGN KEY (id_reservation) REFERENCES reservation(id) ON DELETE CASCADE,
    FOREIGN KEY (id_chambre)     REFERENCES chambre(id)
);

CREATE TABLE journal (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur  INTEGER,
    action          TEXT    NOT NULL CHECK (action IN ('creation', 'modification', 'suppression', 'restauration', 'suppression_definitive', 'connexion', 'echec_connexion', 'deconnexion')),
    entite          TEXT    NOT NULL,
    id_entite       INTEGER,
    libelle         TEXT    NOT NULL DEFAULT '',
    detail          TEXT    NOT NULL DEFAULT '',
    adresse_ip      TEXT    NOT NULL DEFAULT '',
    cree_le         TEXT    NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE UNIQUE INDEX ux_client_email ON client(email) WHERE supprime_le IS NULL;
CREATE UNIQUE INDEX ux_type_nom ON type(nom) WHERE supprime_le IS NULL;
CREATE UNIQUE INDEX ux_chambre_nom ON chambre(nom) WHERE supprime_le IS NULL;
CREATE INDEX idx_utilisateur_role ON utilisateur(id_role);
CREATE INDEX idx_jeton_utilisateur ON jeton(id_utilisateur);
CREATE INDEX idx_client_nom ON client(nom, prenom);
CREATE INDEX idx_detail_chambre_type ON detail_chambre(id_type);
CREATE INDEX idx_reservation_client ON reservation(id_client);
CREATE INDEX idx_reservation_dates ON reservation(date_arrivee, date_depart);
CREATE INDEX idx_reservation_statut ON reservation(statut);
CREATE INDEX idx_detail_reservation_chambre ON detail_reservation(id_chambre);
CREATE INDEX idx_journal_date ON journal(cree_le);
CREATE INDEX idx_journal_entite ON journal(entite, id_entite);

CREATE UNIQUE INDEX ux_chambre_numero ON chambre (numero) WHERE supprime_le IS NULL;
