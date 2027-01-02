<p align="center">
  <img src="public/images/khayati-logo.svg" alt="Khayati — خياطي" width="220">
</p>

# Khayati — خياطي

**Khayati** est une plateforme marocaine qui met en relation les **clients**
avec les **tailleurs** (khayatin). Le client découvre un tailleur, lui envoie
une demande complète avec ses mesures, puis suit sa commande grâce à un code
de suivi. Le tailleur gère son atelier au même endroit : demandes, fiches
clients, commandes, publications et avis.

La plateforme réunit les deux modèles d'origine du projet :

- **Marketplace** — comptes clients et tailleurs, découverte de tailleurs,
  profils publics de tailleurs au style Instagram, demandes, avis vérifiés,
  contact WhatsApp / appel.
- **Atelier / CRM** — tableau de bord du tailleur, fiches clients avec
  mesures, commandes avec codes et soldes, suivi public de commande par code.

## Propriétaire du projet

Khayati est le projet de **Tasnime**, propriétaire de la plateforme. Le dépôt
est hébergé sur GitHub sous le compte `tasnimesahli`, et l'application Laravel
vit sur la branche `rebuild/laravel`. Le projet d'origine est conservé
intact à côté de l'application (`back_end/`, `front_end/`,
`database/khayati.sql`) et reste sur la branche `master`.

## Historique

Khayati existait d'abord en deux versions : une **marketplace** reliant
clients et tailleurs, et un **atelier/CRM** destiné aux tailleurs pour gérer
leurs clients et leurs commandes. Ces deux versions sont antérieures à la
reconstruction.

**La reconstruction Laravel a commencé le 1er janvier 2027**, avec
l'objectif de réunir les deux modèles en une seule plateforme moderne,
compléter les fonctionnalités inachevées (avis, publications, langues,
notifications) et offrir une identité visuelle cohérente : **Maison
Minimaliste** — fond blanc/stone lumineux, typographie émeraude, safran en
petit accent, police sans-serif épurée, et le logo **The Dress Form**
(un mannequin de tailleur dans une arche marocaine).

## Pour les clients

- Découvrir les tailleurs avec un filtrage instantané (ville, spécialité,
  note), directement sur la page d'accueil et la page Découvrir.
- Consulter le profil d'un tailleur : photo, bio, ville, spécialités,
  publications, avis, et contact WhatsApp / appel selon ses réglages de
  confidentialité.
- Envoyer une **demande complète** : nom, prénom, ville, date souhaitée,
  téléphone, type de vêtement (caftan, takchita, djellaba, costume,
  retouches…), description, photo d'inspiration optionnelle, et mesures
  pré-remplies depuis le profil (modifiables avant l'envoi).
- Tant que la demande est **En attente**, la modifier librement ou l'annuler.
- Conserver ses mesures (en cm) dans son profil pour les prochaines demandes.
- Suivre ses commandes par code de suivi et demander une modification sur une
  commande en cours.
- Après livraison, laisser un **avis vérifié** (un par tailleur, modifiable).

## Pour les tailleurs

- Arriver directement sur le tableau de bord **Atelier** après connexion.
- Profil public au style Instagram : photo, nom de l'atelier, @username,
  ville, spécialités, bio, publications à ajouter, modifier (⋯ → Modifier)
  ou supprimer (⋯ → Supprimer).
- Recevoir des demandes complètes et les accepter ou les refuser.
- Gérer **commandes, clients et demandes** dans des tableaux avec actions
  Modifier / Supprimer sur chaque ligne et boutons d'ajout ; prix en MAD,
  solde calculé automatiquement.
- Fiches clients CRM avec mesures : clients manuels (« Client manuel ») et
  clients liés à un compte (« Compte lié »).
- Paramètres complets : compte, profil public, sécurité, notifications,
  préférences (langue, thème), confidentialité et suppression de compte.

## Le parcours demande → commande

1. Le client envoie le formulaire de demande complet au tailleur choisi.
2. Le tailleur est notifié dans l'application et voit tout ce que le client
   a envoyé.
3. **L'acceptation crée automatiquement la commande** dans le tableau de
   bord du tailleur, pré-remplie avec l'identité du client, son téléphone, sa
   ville, le vêtement, la description, la date souhaitée et une copie figée
   des mesures. Une fiche client CRM est créée ou liée, et les codes sont
   générés (`KHY-####` pour la commande, `TRK-####-XXXXXX` pour le suivi,
   statut **À faire**).
4. Le client reçoit une notification contenant le **code de suivi** et peut
   suivre l'avancement de sa commande. Un refus le notifie également.
5. Les informations de contact (nom, prénom, téléphone, ville) restent
   synchronisées : si le client les met à jour, la fiche du tailleur suit et
   il est notifié. Les mesures de la commande restent figées ; changer une
   commande en cours passe par une demande de modification que le tailleur
   accepte ou refuse.

## Suivi, notifications et avis

- **Suivi public** par code, limité aux informations nécessaires (ni identité
  du client, ni contact, ni mesures).
- **Notifications dans l'application uniquement** : nouvelle demande,
  demande modifiée ou annulée, demande acceptée (avec code de suivi) ou
  refusée, avancement de commande, demandes de modification et réponses,
  mise à jour des informations client, nouveaux avis. Cloche avec badge dans
  la barre de navigation, pour les clients comme pour les tailleurs.
- **Avis vérifiés** : seul un client ayant reçu sa commande peut évaluer le
  tailleur ; un avis par client et par tailleur, modifiable, affiché dans
  l'onglet Avis du profil avec le badge « Commande vérifiée ».

## Langues et design

Français par défaut, **arabe avec RTL complet** et anglais. Le mode sombre
utilise le même système de couleurs inversé. L'interface suit la direction
**Maison Minimaliste** sur toutes les pages : un seul point d'entrée
« Découvrir les tailleurs », barre de navigation adaptée au rôle, profils
tailleurs modernes et listes déroulantes personnalisées.

## Technologies et outils

| Domaine | Technologies |
|---|---|
| Langage | PHP 8.3 |
| Framework | Laravel 13 (architecture MVC : contrôleurs, modèles Eloquent, Form Requests, policies, couche services, routes nommées) |
| Base de données | MySQL / MariaDB |
| Vues | Blade |
| Style | Tailwind CSS 4, Preline UI |
| Front-end | JavaScript, Vite |
| Notifications | Notifications Laravel en base de données |
| Versionnement | Git et GitHub |

## Structure du projet

```text
app/            Contrôleurs, modèles, policies, services, notifications
config/         Configuration Laravel
database/       Migrations, factories, seeders
docs/           Plan d'implémentation et notes par étape
lang/           Traductions fr / ar / en
public/         Point d'entrée, logo The Dress Form (SVG), favicon
resources/      Vues Blade, CSS Tailwind, JavaScript (Preline)
routes/         Routes web
back_end/       Projet d'origine — conservé intact
front_end/      Projet d'origine — conservé intact
database/khayati.sql  Schéma d'origine — conservé intact
```
