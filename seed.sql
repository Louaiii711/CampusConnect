-- Données du projet initial : identifiants et valeurs conservés.
INSERT INTO entreprises (id, nom, ville) VALUES (10, 'google', 'toulouse');
INSERT INTO offres (id, titre, type, statut, entreprise_id)
VALUES (8, 'developpeur web', 'stage', 'ouverte', 10);

-- Exemples fictifs pour la soutenance.
INSERT INTO entreprises (nom, secteur, ville) VALUES
    ('NordTech', 'Informatique', 'Lille'),
    ('PixelForge', 'Développement web', 'Roubaix'),
    ('GreenData', 'Data', 'Villeneuve-d’Ascq');
INSERT INTO offres (titre, type, statut, description, entreprise_id) VALUES
    ('Assistant développeur PHP', 'stage', 'ouverte', 'Participer à la création et aux tests d’une application web.', 11),
    ('Technicien informatique', 'alternance', 'ouverte', 'Accompagner les utilisateurs et maintenir le parc informatique.', 12),
    ('Assistant data', 'stage', 'clôturée', 'Participer à la préparation de tableaux de bord.', 13);
