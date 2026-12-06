-- Une entreprise peut avoir plusieurs offres.
CREATE TABLE entreprises (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL CHECK (length(trim(nom)) > 0),
    secteur TEXT NOT NULL DEFAULT '',
    ville TEXT NOT NULL DEFAULT '',
    site_web TEXT NOT NULL DEFAULT ''
);
CREATE TABLE offres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL CHECK (length(trim(titre)) > 0),
    type TEXT NOT NULL CHECK (type IN ('stage', 'alternance')),
    statut TEXT NOT NULL CHECK (statut IN ('ouverte', 'clôturée')),
    description TEXT NOT NULL DEFAULT '',
    entreprise_id INTEGER NOT NULL REFERENCES entreprises(id) ON DELETE CASCADE
);
CREATE TABLE utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('admin', 'gestionnaire', 'etudiant'))
);
