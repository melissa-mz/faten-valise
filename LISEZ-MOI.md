# Faten Valise : installation sous WAMP

1. Copier le dossier `faten-valise` dans `C:\wamp64\www\`.
2. Lancer WAMP (icône verte), ouvrir phpMyAdmin (http://localhost/phpmyadmin).
3. Onglet **Importer** → choisir `database.sql` → Exécuter (crée la base `faten_valise`, les catégories et 6 articles d'exemple).
4. Placer la vidéo du hero dans `assets/videos/hero.mp4`.
5. Ouvrir http://localhost/faten-valise/
6. Admin : http://localhost/faten-valise/admin/login.php
   Premier accès : utilisateur `admin`, mot de passe `admin123` (créé automatiquement, à changer ensuite).

## Personnalisation
- Infos boutique, téléphone, Instagram, adresse, frais de livraison : `config.php`
- Témoignages : fonction `testimonials()` dans `config.php` (remplacer par les vrais avis Google)
- Couleurs : variables `:root` en haut de `assets/css/style.css`
- Si `uploads/` n'est pas accessible en écriture, créer le dossier manuellement.
