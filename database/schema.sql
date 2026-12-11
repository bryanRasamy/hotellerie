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

CREATE TABLE charge (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle        TEXT    NOT NULL,
    montant        INTEGER NOT NULL CHECK (montant > 0),
    date_charge    TEXT    NOT NULL DEFAULT (datetime('now')),
    cree_par       INTEGER NOT NULL,
    FOREIGN KEY (cree_par) REFERENCES utilisateur(id)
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
CREATE INDEX idx_charge_date ON charge(date_charge);

CREATE UNIQUE INDEX ux_chambre_numero ON chambre (numero) WHERE supprime_le IS NULL;

CREATE VIEW v_chambre_detail AS
SELECT c.id, c.numero, c.nom, c.prix, c.image, c.ouverte, c.maintenance, c.cree_le, c.modifie_le, c.supprime_le,
       d.id_type, t.nom AS type, t.description AS type_description, t.supprime_le AS type_supprime_le,
       d.nbr_personne, d.nbr_lit, d.superficie, d.etage, d.description
FROM chambre c
JOIN detail_chambre d ON d.id_chambre = c.id
JOIN type t ON t.id = d.id_type;

CREATE VIEW v_reservation_chambre AS
SELECT dr.id, dr.id_reservation, dr.id_chambre, dr.prix_nuit,
       r.reference, r.date_arrivee, r.date_depart, r.statut, r.supprime_le,
       CAST(julianday(r.date_depart) - julianday(r.date_arrivee) AS INTEGER) AS nuits,
       dr.prix_nuit * CAST(julianday(r.date_depart) - julianday(r.date_arrivee) AS INTEGER) AS sous_total,
       vc.numero, vc.nom, vc.image, vc.id_type, vc.type
FROM detail_reservation dr
JOIN reservation r ON r.id = dr.id_reservation
JOIN v_chambre_detail vc ON vc.id = dr.id_chambre;

CREATE VIEW v_chambre_etat AS
SELECT vc.*,
       EXISTS (
           SELECT 1 FROM v_reservation_chambre vrc
           WHERE vrc.id_chambre = vc.id AND vrc.supprime_le IS NULL
                 AND vrc.statut IN ('en_attente', 'confirmee', 'en_cours')
                 AND vrc.date_arrivee <= date('now', 'localtime') AND vrc.date_depart > date('now', 'localtime')
       ) AS occupee,
       (SELECT COUNT(*) FROM v_reservation_chambre vrc
        WHERE vrc.id_chambre = vc.id AND vrc.supprime_le IS NULL
              AND vrc.statut IN ('en_attente', 'confirmee', 'en_cours')
              AND vrc.date_depart > date('now', 'localtime')) AS reservations_actives
FROM v_chambre_detail vc;

CREATE VIEW v_reservation_complete AS
SELECT r.id, r.reference, r.id_client, r.id_utilisateur, r.date_reservation, r.date_arrivee, r.date_depart,
       r.nbr_personne, r.statut, r.canal, r.acompte, r.notes, r.modifie_le, r.supprime_le,
       cl.civilite AS client_civilite, cl.nom AS client_nom, cl.prenom AS client_prenom,
       cl.email AS client_email, cl.telephone AS client_telephone, cl.pays AS client_pays, cl.cree_le AS client_cree_le,
       cl.supprime_le AS client_supprime_le,
       u.prenom AS utilisateur_prenom, u.nom AS utilisateur_nom,
       CAST(julianday(r.date_depart) - julianday(r.date_arrivee) AS INTEGER) AS nuits,
       (SELECT COUNT(*) FROM detail_reservation dr WHERE dr.id_reservation = r.id) AS nbr_chambres,
       (SELECT COALESCE(SUM(vrc.sous_total), 0) FROM v_reservation_chambre vrc WHERE vrc.id_reservation = r.id) AS montant,
       (SELECT GROUP_CONCAT(vrc.numero || '|' || vrc.nom, ';') FROM v_reservation_chambre vrc WHERE vrc.id_reservation = r.id) AS chambres
FROM reservation r
JOIN client cl ON cl.id = r.id_client
JOIN utilisateur u ON u.id = r.id_utilisateur;

CREATE VIEW v_client_resume AS
SELECT cl.id, cl.civilite, cl.nom, cl.prenom, cl.email, cl.telephone, cl.date_naissance, cl.nationalite,
       cl.type_piece, cl.numero_piece, cl.adresse, cl.ville, cl.pays, cl.notes,
       cl.cree_le, cl.cree_par, cl.modifie_le, cl.supprime_le,
       COUNT(vr.id) AS nbr_sejours,
       COALESCE(SUM(vr.nuits), 0) AS nuits,
       COALESCE(SUM(vr.montant), 0) AS total_depense,
       MAX(vr.date_arrivee) AS dernier_sejour
FROM client cl
LEFT JOIN v_reservation_complete vr ON vr.id_client = cl.id AND vr.supprime_le IS NULL AND vr.statut <> 'annulee'
GROUP BY cl.id;

CREATE VIEW v_corbeille AS
SELECT x.entite, x.id, x.libelle, x.complement, x.supprime_le, x.supprime_par, x.liens,
       u.prenom AS supprime_par_prenom, u.nom AS supprime_par_nom
FROM (
    SELECT 'client' AS entite, cl.id, TRIM(cl.prenom || ' ' || cl.nom) AS libelle, cl.email AS complement,
           cl.supprime_le, cl.supprime_par,
           (SELECT COUNT(*) FROM reservation r WHERE r.id_client = cl.id) AS liens
    FROM client cl
    WHERE cl.supprime_le IS NOT NULL
    UNION ALL
    SELECT 'chambre', c.id, c.numero || ' ' || c.nom, t.nom,
           c.supprime_le, c.supprime_par,
           (SELECT COUNT(*) FROM detail_reservation dr WHERE dr.id_chambre = c.id)
    FROM chambre c
    JOIN detail_chambre d ON d.id_chambre = c.id
    JOIN type t ON t.id = d.id_type
    WHERE c.supprime_le IS NOT NULL
    UNION ALL
    SELECT 'reservation', r.id, r.reference,
           TRIM(cl.prenom || ' ' || cl.nom) || ', du ' || strftime('%d/%m/%Y', r.date_arrivee) || ' au ' || strftime('%d/%m/%Y', r.date_depart),
           r.supprime_le, r.supprime_par, 0
    FROM reservation r
    JOIN client cl ON cl.id = r.id_client
    WHERE r.supprime_le IS NOT NULL
) x
LEFT JOIN utilisateur u ON u.id = x.supprime_par;
