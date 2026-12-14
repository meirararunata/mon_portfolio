# Mon Portfolio

Site e-portfolio de **Manal Ferdaoui**, étudiante en 1re année de BUT Réseaux et Télécommunications à l'IUT de Roanne.

Il présente mon parcours, mes trois compétences du semestre (RT1, RT2, RT3) avec mes preuves et mon niveau pour chaque apprentissage critique, mes projets personnels, mon CV et un moyen de me contacter. Il est réalisé dans le cadre de la SAÉ 1.04.

**Site en ligne :** _à compléter avec l'adresse une fois le site hébergé_

## Les pages

| Page | Adresse | Contenu |
|---|---|---|
| Accueil | `/` | Présentation et centres d'intérêt |
| E-portfolio | `/competences` | Les compétences RT1, RT2 et RT3, avec preuves, niveaux et synthèses |
| En savoir plus | `/en-savoir-plus` | Passions, qualités et projets personnels |
| Mon CV | `/cv` | Formulaire à remplir pour télécharger mon CV en PDF ou en Word |
| Contact | `/contact` | Envoyer un mail, GitHub, CV |

## Technologies

- PHP 8.4 et Symfony 8
- Twig pour les pages
- CSS écrit à la main (`public/css/style.css`), police Poppins
- Bootstrap 5 chargé depuis un CDN

## Lancer le site en local

Il faut PHP 8.4 ou plus et [Composer](https://getcomposer.org/).

```bash
git clone https://github.com/meirararunata/mon_portfolio.git
cd mon_portfolio
composer install
php -S localhost:8000 -t public
```

Le site est ensuite accessible sur http://localhost:8000. Avec la commande Symfony, `symfony server:start` fonctionne aussi.

Après avoir modifié des fichiers de configuration ou des routes, vide le cache :

```bash
php bin/console cache:clear
```

## Le formulaire de téléchargement du CV

Pour télécharger mon CV, le visiteur remplit un formulaire (nom, prénom, email, objet de la demande, format). Chaque demande est ajoutée à `var/demandes_cv.csv`, un fichier qui n'est pas accessible depuis le site et qui n'est pas envoyé sur GitHub. Les fichiers du CV sont dans `public/documents/`.

## Structure du projet

- `src/Controller/HomeController.php` : les pages et le formulaire du CV
- `templates/` : les pages Twig (`home/`) et le menu (`partials/`)
- `public/` : le CSS, les images et les documents
- `config/` : la configuration de Symfony

## Auteur

Manal Ferdaoui, BUT Réseaux et Télécommunications, IUT de Roanne.