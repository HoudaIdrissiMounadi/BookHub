-- Création de la base de données
CREATE DATABASE IF NOT EXISTS `bibliotheque` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bibliotheque`;

-- Structure de la table `livres`
CREATE TABLE IF NOT EXISTS `livres` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) NOT NULL,
  `auteur` varchar(255) NOT NULL,
  `annee` int(4) NOT NULL,
  `categorie` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertion de quelques données de test
INSERT INTO `livres` (`titre`, `auteur`, `annee`, `categorie`, `image`) VALUES
('Le Petit Prince', 'Antoine de Saint-Exupéry', 1943, 'Conte', 'petit_prince.jpg'),
('1984', 'George Orwell', 1949, 'Dystopie', '1984.jpg'),
('L''Étranger', 'Albert Camus', 1942, 'Philosophie', 'etranger.jpg'),
('Les Misérables', 'Victor Hugo', 1862, 'Roman historique', 'miserables.jpg'),
('Le Seigneur des Anneaux', 'J.R.R. Tolkien', 1954, 'Fantasy', 'sda.jpg'),
('Harry Potter à l''école des sorciers', 'J.K. Rowling', 1997, 'Jeunesse', 'hp1.jpg'),
('Le Alchimiste', 'Paulo Coelho', 1988, 'Aventure', 'alchimiste.jpg'),
('Da Vinci Code', 'Dan Brown', 2003, 'Thriller', 'davinci.jpg'),
('L''Attrape-cœurs', 'J.D. Salinger', 1951, 'Roman', 'attrape_coeurs.jpg'),
('Le Lion, la Sorcière blanche et l''Armoire magique', 'C.S. Lewis', 1950, 'Fantasy', 'narnia.jpg'),
('Fondation', 'Isaac Asimov', 1951, 'Science-fiction', 'fondation.jpg');
