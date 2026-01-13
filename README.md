# Beware - Gestion de Stock de Matériel

Application de gestion de stock développée avec Symfony 6.4.

## 📋 Fonctionnalités

- ✅ Liste des matériels avec DataTables (pagination côté serveur)
- ✅ Ajout et modification de matériel
- ✅ Calcul automatique des prix (HT/TTC) en fonction de la TVA
- ✅ Visualisation détaillée d'un matériel (popup modale)
- ✅ Décrémentation de quantité avec disparition automatique à 0
- ✅ Envoi d'email d'alerte à l'administrateur lors de rupture de stock
- ✅ Fixtures de données de test

## 🛠️ Technologies utilisées

- PHP 8.1+
- Symfony 6.4
- Doctrine ORM
- MySQL/MariaDB
- jQuery + DataTables
- Bootstrap 5
- Symfony Mailer

## 📦 Installation

### Prérequis

- PHP 8.1 ou supérieur
- Composer
- MySQL ou MariaDB
- Node.js et npm (optionnel)

### Étapes d'installation

1. **Cloner le projet**
```bash
git clone https://github.com/GabrielG-prog/gestion-stock-symfony.git
cd beware-test
```

2. **Installer les dépendances**
```bash
composer install
```

3. **Configurer la base de données**

Créez un fichier `.env.local` à la racine du projet :
```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/beware?serverVersion=8.0"

###> symfony/mailer ###
MAILER_DSN=smtp://localhost:1025
ADMIN_EMAIL=admin@example.com
###< symfony/mailer ###
```

4. **Créer la base de données**
```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

5. **Charger les données de test (fixtures)**
```bash
php bin/console doctrine:fixtures:load
```

Cela créera :
- 3 taux de TVA (5.5%, 10%, 20%)
- 6 matériels de test

6. **Lancer le serveur de développement**
```bash
symfony server:start
```

Ou avec PHP :
```bash
php -S localhost:8000 -t public
```

7. **Configuration du serveur mail (pour les alertes de stock)**

Pour le développement, installez [Mailpit](https://github.com/axllent/mailpit) :

**Windows :**
- Téléchargez depuis les [releases](https://github.com/axllent/mailpit/releases)
- Lancez `mailpit.exe`
- Interface web : http://localhost:8025

## 🚀 Utilisation

1. Accédez à l'application : http://localhost:8000/materiel

2. **Liste du matériel** : Consultez tous les matériels disponibles avec recherche et tri

3. **Ajouter un matériel** : Cliquez sur "Ajouter un matériel"
   - Les prix HT/TTC se calculent automatiquement selon la TVA sélectionnée

4. **Voir les détails** : Cliquez sur "Voir" pour afficher les informations complètes

5. **Modifier** : Cliquez sur "Modifier" pour éditer un matériel

6. **Décrémenter** : Cliquez sur "Décrémenter" pour réduire la quantité
   - À 0, le matériel disparaît de la liste
   - Un email d'alerte est envoyé à l'administrateur

## 📧 Configuration des emails

Les emails d'alerte de rupture de stock sont envoyés automatiquement quand un matériel atteint une quantité de 0.

**Configuration :**
- Modifiez `ADMIN_EMAIL` dans `.env.local`
- Configurez `MAILER_DSN` selon votre serveur SMTP

## 🗄️ Structure de la base de données

### Table `tva`
- `id` : Identifiant
- `libelle` : Libellé (ex: "TVA 20%")
- `valeur` : Valeur décimale (ex: 0.20 pour 20%)

### Table `materiel`
- `id` : Identifiant
- `nom` : Nom du matériel
- `prix_ht` : Prix hors taxes
- `tva_id` : Relation vers la table TVA
- `prix_ttc` : Prix toutes taxes comprises
- `quantite` : Quantité en stock
- `date_creation` : Date de création

## 🧪 Tests

Pour tester l'envoi d'emails :
```bash
php bin/console app:test-email
```

## 📝 Notes techniques

- **DataTables en mode serverSide** : Pagination, recherche et tri côté serveur pour de meilleures performances
- **Calculs dynamiques** : JavaScript pour calculer automatiquement les prix lors de la saisie
- **Soft delete** : Les matériels à quantité 0 ne sont plus affichés mais restent en base
- **Logs** : Les emails sont loggés dans `var/log/dev.log`

## 👤 Auteur

Développé par Gabriel G - Développeur Web

## 📄 Licence

Ce projet est un projet de démonstration.