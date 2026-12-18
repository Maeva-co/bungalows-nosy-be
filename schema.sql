PRAGMA foreign_keys = ON;

CREATE TABLE bungalow (
    id        INTEGER PRIMARY KEY,
    nom       TEXT    NOT NULL,
    capacite  INTEGER NOT NULL CHECK (capacite > 0),
    prix_base INTEGER NOT NULL CHECK (prix_base > 0)   -- en ariary, par nuit
);

-- Période de fermeture : nuits de `debut` (inclus) à `fin` (exclu).
-- `fin` est donc le premier jour où une arrivée redevient possible.
CREATE TABLE fermeture (
    id          INTEGER PRIMARY KEY,
    id_bungalow INTEGER NOT NULL REFERENCES bungalow(id),
    debut       TEXT NOT NULL,
    fin         TEXT NOT NULL,
    motif       TEXT,
    CHECK (fin > debut)
);

CREATE TABLE reservation (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    id_bungalow   INTEGER NOT NULL REFERENCES bungalow(id),
    nom_client    TEXT    NOT NULL,
    email         TEXT    NOT NULL,
    arrivee       TEXT    NOT NULL,
    depart        TEXT    NOT NULL,
    adultes       INTEGER NOT NULL CHECK (adultes >= 1),
    enfants       INTEGER NOT NULL DEFAULT 0 CHECK (enfants >= 0),
    statut        TEXT    NOT NULL DEFAULT 'CONFIRMEE' CHECK (statut IN ('CONFIRMEE','ANNULEE')),
    net           INTEGER NOT NULL,          -- nuits après remise (hors taxe)
    taxe          INTEGER NOT NULL,          -- taxe de séjour, payée sur place
    verse         INTEGER NOT NULL,          -- somme déjà versée en ligne
    penalite      INTEGER,                   -- renseignée à l'annulation
    remboursement INTEGER,                   -- renseigné à l'annulation
    cree_le       TEXT    NOT NULL,
    annulee_le    TEXT,
    CHECK (depart > arrivee)
);
CREATE INDEX idx_reservation_bungalow ON reservation(id_bungalow, arrivee, depart);

CREATE TABLE remise (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    min_nuits INTEGER NOT NULL,
    pourcentage INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    CHECK (min_nuits >= 1)
);


-- Types de saisons
CREATE TABLE type_saison (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    pourcentage INTEGER NOT NULL CHECK (pourcentage > 0)
);

-- Périodes des saisons
CREATE TABLE saison (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date_debut TEXT NOT NULL,
    date_fin TEXT NOT NULL,
    id_type_saison INTEGER NOT NULL,
    FOREIGN KEY (id_type_saison) REFERENCES type_saison(id)
);

-- Majorations selon le jour de la semaine
CREATE TABLE majoration (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    jour_semaine INTEGER NOT NULL UNIQUE CHECK (jour_semaine BETWEEN 1 AND 7),
    pourcentage INTEGER NOT NULL CHECK (pourcentage > 0)
);


-- Barème des pénalités d'annulation
CREATE TABLE penalite_annulation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    haute_saison INTEGER NOT NULL CHECK (haute_saison IN (0, 1)),
    jours_min INTEGER NOT NULL CHECK (jours_min >= 0),
    jours_max INTEGER,
    pourcentage INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    CHECK (jours_max IS NULL OR jours_max >= jours_min),
    UNIQUE (haute_saison, jours_min)
);

