CREATE TABLE IF NOT EXISTS charge (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle        TEXT    NOT NULL,
    montant        INTEGER NOT NULL CHECK (montant > 0),
    date_charge    TEXT    NOT NULL DEFAULT (datetime('now')),
    cree_par       INTEGER NOT NULL,
    FOREIGN KEY (cree_par) REFERENCES utilisateur(id)
);

CREATE INDEX IF NOT EXISTS idx_charge_date ON charge(date_charge);
