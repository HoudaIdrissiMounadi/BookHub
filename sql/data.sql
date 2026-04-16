-- BookHub Pro - Test Data
USE `bibliotheque`;

-- 10 Membres (mot de passe: 'password123' hashé)
INSERT INTO `membres` (`nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `actif`) VALUES
('Dupont', 'Jean', 'jean.dupont@email.com', '0102030405', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Martin', 'Marie', 'marie.martin@email.com', '0607080910', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Bernard', 'Luc', 'luc.bernard@email.com', '0123456789', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Thomas', 'Julie', 'julie.thomas@email.com', '0612345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Petit', 'Pierre', 'pierre.petit@email.com', '0712345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Robert', 'Sophie', 'sophie.robert@email.com', '0198765432', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Richard', 'Michel', 'michel.richard@email.com', '0698765432', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Durand', 'Isabelle', 'isabelle.durand@email.com', '0147258369', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Leroy', 'Alain', 'alain.leroy@email.com', '0647258369', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Moreau', 'Catherine', 'catherine.moreau@email.com', '0159357258', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- 20 Livres
INSERT INTO `livres` (`titre`, `auteur`, `annee`, `categorie`, `description`, `isbn`, `image`, `disponible`) VALUES
('Le Petit Prince', 'Antoine de Saint-Exupéry', 1943, 'Conte', 'Un conte philosophique.', '9782070612758', 'petit_prince.jpg', 1),
('1984', 'George Orwell', 1949, 'Dystopie', 'Big Brother is watching you.', '9780451524935', '1984.jpg', 0),
('L''Étranger', 'Albert Camus', 1942, 'Philosophie', 'Aujourd''hui, maman est morte.', '9782070360024', 'etranger.jpg', 0),
('Les Misérables', 'Victor Hugo', 1862, 'Roman historique', 'Jean Valjean et Javert.', '9782253096337', 'miserables.jpg', 1),
('Le Seigneur des Anneaux', 'J.R.R. Tolkien', 1954, 'Fantasy', 'Un anneau pour les gouverner tous.', '9780261103252', 'sda.jpg', 1),
('Harry Potter 1', 'J.K. Rowling', 1997, 'Jeunesse', 'Le garçon qui a survécu.', '9780747532699', 'hp1.jpg', 0),
('Le Alchimiste', 'Paulo Coelho', 1988, 'Aventure', 'Poursuivez votre légende personnelle.', '9780062315007', 'alchimiste.jpg', 1),
('Da Vinci Code', 'Dan Brown', 2003, 'Thriller', 'Un secret millénaire.', '9780307474278', 'davinci.jpg', 1),
('L''Attrape-cœurs', 'J.D. Salinger', 1951, 'Roman', 'Holden Caulfield.', '9780316769488', 'attrape_coeurs.jpg', 1),
('Le Monde de Narnia', 'C.S. Lewis', 1950, 'Fantasy', 'L''armoire magique.', '9780064404990', 'narnia.jpg', 1),
('Fondation', 'Isaac Asimov', 1951, 'Science-fiction', 'La chute de l''Empire galactique.', '9780553293357', 'fondation.jpg', 1),
('Sapiens', 'Yuval Noah Harari', 2011, 'Sciences', 'Une brève histoire de l''humanité.', '9781846558238', NULL, 1),
('Clean Code', 'Robert C. Martin', 2008, 'Dev informatique', 'A Handbook of Agile Software Craftsmanship.', '9780132350884', NULL, 1),
('Le Deuxième Sexe', 'Simone de Beauvoir', 1949, 'Philosophie', 'On ne naît pas femme, on le devient.', '9782070323517', NULL, 1),
('Une brève histoire du temps', 'Stephen Hawking', 1988, 'Sciences', 'Du Big Bang aux trous noirs.', '9780553380163', NULL, 0),
('L''Art de la Guerre', 'Sun Tzu', -500, 'Histoire', 'L''art de vaincre.', '9781590302255', NULL, 1),
('Le Meilleur des mondes', 'Aldous Huxley', 1932, 'Dystopie', 'Une société parfaite.', '9780060850524', NULL, 1),
('Crimes et Châtiments', 'Fiodor Dostoïevski', 1866, 'Roman', 'Raskolnikov.', '9782253006312', NULL, 1),
('Le Nom de la Rose', 'Umberto Eco', 1980, 'Thriller', 'Meurtre dans une abbaye.', '9782253033134', NULL, 1),
('Astrophysique pour les gens pressés', 'Neil deGrasse Tyson', 2017, 'Sciences', 'L''univers en bref.', '9782100765102', NULL, 1);

-- 15 Emprunts (10 en cours, 2 rendus, 3 en retard)
INSERT INTO `emprunts` (`livre_id`, `membre_id`, `date_emprunt`, `date_retour_prevue`, `date_retour_reelle`, `statut`) VALUES
(2, 1, '2023-10-01', '2023-10-15', NULL, 'en_retard'),
(3, 2, '2023-10-05', '2023-10-19', NULL, 'en_retard'),
(6, 3, '2023-10-10', '2023-10-24', NULL, 'en_retard'),
(15, 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), NULL, 'en_cours'),
(1, 5, '2023-09-01', '2023-09-15', '2023-09-14', 'rendu'),
(4, 6, '2023-09-10', '2023-09-24', '2023-09-25', 'rendu'),
(5, 7, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL, 'en_cours'),
(7, 8, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), NULL, 'en_cours'),
(8, 9, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), NULL, 'en_cours'),
(9, 10, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 13 DAY), NULL, 'en_cours'),
(10, 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), NULL, 'en_cours'),
(11, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_ADD(CURDATE(), INTERVAL 8 DAY), NULL, 'en_cours'),
(12, 3, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL, 'en_cours'),
(13, 4, DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), NULL, 'en_cours'),
(14, 5, DATE_SUB(CURDATE(), INTERVAL 9 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL, 'en_cours');

-- 8 Réservations
INSERT INTO `reservations` (`livre_id`, `membre_id`, `date_reservation`, `statut`) VALUES
(2, 3, CURRENT_TIMESTAMP, 'en_attente'),
(3, 4, CURRENT_TIMESTAMP, 'en_attente'),
(6, 5, CURRENT_TIMESTAMP, 'en_attente'),
(15, 6, CURRENT_TIMESTAMP, 'en_attente'),
(2, 7, CURRENT_TIMESTAMP, 'en_attente'),
(1, 8, CURRENT_TIMESTAMP, 'en_attente'),
(5, 9, CURRENT_TIMESTAMP, 'en_attente'),
(8, 1, CURRENT_TIMESTAMP, 'en_attente');

-- 25 Avis
INSERT INTO `avis` (`livre_id`, `membre_id`, `note`, `commentaire`, `date_avis`) VALUES
(1, 1, 5, 'Magnifique !', CURRENT_TIMESTAMP),
(1, 2, 4, 'Très beau conte.', CURRENT_TIMESTAMP),
(2, 3, 5, 'Effrayant et visionnaire.', CURRENT_TIMESTAMP),
(2, 4, 4, 'Un classique.', CURRENT_TIMESTAMP),
(3, 5, 3, 'Un peu étrange.', CURRENT_TIMESTAMP),
(3, 6, 5, 'Chef d''oeuvre.', CURRENT_TIMESTAMP),
(4, 7, 5, 'Épique.', CURRENT_TIMESTAMP),
(5, 8, 5, 'Incontournable.', CURRENT_TIMESTAMP),
(6, 9, 4, 'Magique.', CURRENT_TIMESTAMP),
(7, 10, 5, 'Inspirant.', CURRENT_TIMESTAMP),
(8, 1, 3, 'Pas mal.', CURRENT_TIMESTAMP),
(9, 2, 4, 'Original.', CURRENT_TIMESTAMP),
(10, 3, 5, 'Sublime.', CURRENT_TIMESTAMP),
(11, 4, 5, 'Visionnaire.', CURRENT_TIMESTAMP),
(12, 5, 4, 'Instructif.', CURRENT_TIMESTAMP),
(13, 6, 5, 'Indispensable pour tout dev.', CURRENT_TIMESTAMP),
(14, 7, 4, 'Profond.', CURRENT_TIMESTAMP),
(15, 8, 5, 'Fascinant.', CURRENT_TIMESTAMP),
(16, 9, 4, 'Instructif.', CURRENT_TIMESTAMP),
(17, 10, 5, 'Terrifiant.', CURRENT_TIMESTAMP),
(18, 1, 4, 'Sombre.', CURRENT_TIMESTAMP),
(19, 2, 5, 'Passionnant.', CURRENT_TIMESTAMP),
(20, 3, 4, 'Très clair.', CURRENT_TIMESTAMP),
(1, 4, 5, 'Une leçon de vie.', CURRENT_TIMESTAMP),
(5, 5, 5, 'Le meilleur de la fantasy.', CURRENT_TIMESTAMP);

-- Logs
INSERT INTO `logs` (`action`, `description`) VALUES
('Installation', 'Initialisation de la base de données avec données de test.');
