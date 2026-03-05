# 📚 Gestion de Bibliothèque - Projet Complet (PHP/MySQL)

Ce projet est un système de gestion de bibliothèque simple et moderne, incluant une interface publique et un panel d'administration sécurisé.

## 🚀 Fonctionnalités

### Public
- Affichage dynamique des livres (Titre, Auteur, Année, Catégorie, Image).
- Recherche par titre ou auteur.
- Filtrage par catégorie.
- Tri dynamique (Titre, Auteur, Année).
- Pagination (10 livres par page).

### Administration (Login requis : `admin` / `admin123`)
- Dashboard pour gérer tous les livres.
- Ajouter un nouveau livre avec upload d'image.
- Modifier un livre existant (incluant le remplacement de l'image).
- Supprimer un livre avec confirmation.
- Protection contre les injections SQL et les failles XSS.

## 🛠️ Installation et Utilisation (XAMPP / MAMP)

### 1. Préparation des fichiers
1.  Copiez le dossier du projet dans votre répertoire de serveur local :
    -   **XAMPP** : `C:\xampp\htdocs\votre_projet`
    -   **MAMP** : `/Applications/MAMP/htdocs/votre_projet`

### 2. Configuration de la base de données
1.  Démarrez Apache et MySQL via votre panneau de contrôle XAMPP/MAMP.
2.  Ouvrez **phpMyAdmin** (`http://localhost/phpmyadmin`).
3.  Créez une nouvelle base de données nommée `bibliotheque`.
4.  Importez le fichier `sql/setup.sql` situé dans le dossier du projet pour créer la table `livres` et insérer les données de test.

### 3. Configuration du code
1.  Ouvrez le fichier `includes/db.php`.
2.  Vérifiez les identifiants de connexion (par défaut `root` sans mot de passe pour XAMPP). Modifiez le mot de passe si nécessaire pour MAMP (`root` par défaut).

### 4. Lancer le projet
1.  Ouvrez votre navigateur et accédez à `http://localhost/votre_projet/`.
2.  Pour accéder à l'administration, cliquez sur "Connexion Admin" ou allez directement à `http://localhost/votre_projet/admin/`.
    -   **Utilisateur** : `admin`
    -   **Mot de passe** : `admin123`

## 📂 Structure du Projet

-   `index.php` : Page d'accueil publique.
-   `admin/` : Contient les pages d'administration (login, CRUD).
-   `includes/` : Logique backend (connexion DB, authentification, fonctions).
-   `assets/` : Fichiers CSS et JS.
-   `uploads/` : Dossier stockant les images des livres.
-   `sql/` : Script de création de la base de données.

## 🔒 Sécurité
- Utilisation de **PDO** avec requêtes préparées pour contrer les injections SQL.
- Échappement des sorties avec `htmlspecialchars()` pour contrer les failles XSS.
- Système de session PHP pour sécuriser l'accès à l'administration.
