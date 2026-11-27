# Implémentation du contrôle empêchant la réutilisation des 5 derniers mots de passe

## Vue d'ensemble

Le principe : à chaque fois qu'un mot de passe est défini ou modifié, son **hash est conservé** dans une table dédiée (`PreviousPasswords`). Au moment d'un changement, le mot de passe proposé est **comparé aux 5 derniers hash enregistrés** avec le vérificateur de mots de passe de Symfony. La comparaison se fait bien sûr sur les **hashs** : le mot de passe en clair n'est jamais stocké.

## 1. Le stockage : l'entité `PreviousPasswords`

- **Fichier** : `src/Entity/PreviousPasswords.php`
- Chaque ligne contient un hash de mot de passe et est **liée à l'utilisateur** concerné (relation `ManyToOne` vers `User`, avec `orphanRemoval` côté propriétaire : la collection `previousPasswords` de `User` est cascade-persistée).
- Le hash est calculé avec le **même algorithme que le mot de passe principal** de l'utilisateur (le hasher est construit à partir de l'entité concernée), ce qui garantit que `isPasswordValid()` pourra comparer le mot de passe proposé au hash archivé.

## 2. L'enregistrement d'un mot de passe dans l'historique

Chaque point d'entrée qui modifie un mot de passe archive systématiquement l'ancien hash **et** insère le nouveau dans l'historique :

- `src/Controller/RegistrationController.php` (lignes 46–56) : à l'inscription,
- `src/Controller/StudentController.php` / `src/Controller/ProfessorController.php` (`new()`) : à la création manuelle d'un étudiant ou d'un professeur,
- `src/Controller/ChangePasswordController.php` (lignes 46–53) : au changement de mot de passe,
- `src/Controller/ResetPasswordController.php` (lignes 135–142) : à la réinitialisation.

Exemple (changement de mot de passe, `ChangePasswordController.php`) :

```php
//encode the plain password for saving it as a previous password
$previousPassword = new PreviousPasswords($user);
$previousPassword->setPassword(
    $passwordHasher->hashPassword($previousPassword, $form->get('plainPassword')->getData())
);
$user->addPreviousPasswords($previousPassword);
```

## 3. Le contrôle lui-même : comparaison aux 5 derniers

Le contrôle est effectué à **deux endroits**, pour les deux parcours (utilisateur connecté ou non) :

### a) Changement de mot de passe — `src/Controller/ChangePasswordController.php`

- **Route** : `/changepassword`, nom `user_change_password` (ligne 17), accessible uniquement à un utilisateur connecté (`#[IsGranted('ROLE_USER')]`).
- **Lignes 28–35** :

```php
//check if the password set is different from the last 5 previous passwords
$passOk = false;
$nbPreviousPasswords = $user->getPreviousPasswords()->count();

for ($i = $nbPreviousPasswords - 1; $i >= $nbPreviousPasswords - 5 && $i >= 0; $i--){
    if($passwordHasher->isPasswordValid($user->getPreviousPasswords()[$i], $form->get('plainPassword')->getData())){
        $passOk = true;
    }
}
```

**Explication ligne par ligne :**
1. On récupère la **collection des mots de passe précédents** de l'utilisateur (`User::getPreviousPasswords()`). Aucun `orderBy` n'est déclaré sur la relation : l'ordre repose sur l'ordre d'insertion (les éléments ajoutés en dernier sont les plus récents, ce qui est le comportement observé ici).
2. La boucle part du **dernier élément** (`$nbPreviousPasswords - 1`, le plus récent) et redescend jusqu'à 5 éléments au maximum (`$nbPreviousPasswords - 5`), sans jamais descendre sous l'index `0` (condition `$i >= 0` qui protège le cas où l'utilisateur a moins de 5 mots de passe en historique).
3. Pour chacun de ces 5 hash, `$passwordHasher->isPasswordValid($previousPassword, $plainPassword)` **re-hash le mot de passe proposé et le compare** au hash archivé. Si l'un des 5 correspond, `$passOk` passe à `true`.
4. Si `$passOk` est `true` (lignes 38–40), le changement est **refusé** avec un message flash : *« Vous ne pouvez pas réutiliser l'un de vos 5 derniers mots de passe »*, et le formulaire est ré-affiché sans modification du mot de passe.

### b) Réinitialisation — `src/Controller/ResetPasswordController.php`

- **Route** : `/reset-password/reset/{token}`, nom `app_reset_password` (ligne 79), accessible sans connexion car l'identité est prouvée par le token e-mail.
- **Lignes 114–126** : la boucle est **identique** à celle du point a) — même itération sur les 5 derniers éléments, même appel à `isPasswordValid()`. En cas de refus, un flash `reset_password_error` est posé et l'utilisateur est redirigé vers `app_reset_password` pour corriger sa saisie.

### c) Cas de la création (inscription / création d'étudiant ou prof)

Le contrôle « 5 derniers » ne s'applique pas à la création : l'utilisateur n'a pas encore d'historique. On se contente d'**initialiser** l'historique avec le premier mot de passe.

## 4. Pourquoi comparer des hashs plutôt que du clair

Stocker les mots de passe en clair (même « juste » pour l'historique) serait une faille de sécurité majeure. En stockant des **hashs** et en utilisant `isPasswordValid()` (qui délègue au hasher configuré — bcrypt/argon2 — et résiste aux attaques par timing), on peut vérifier si le mot de passe proposé est identique à un ancien **sans jamais connaître les anciens mots de passe**.

## 5. Les routes et fichiers concernés — récapitulatif

| Fichier | Éléments concernés | Rôle |
|---|---|---|
| `src/Entity/PreviousPasswords.php` | entité complète | Stockage des hashs historisés |
| `src/Entity/User.php` | `previousPasswords`, `addPreviousPasswords()` | Relation propriétaire de l'historique |
| `src/Controller/ChangePasswordController.php` | route `/changepassword` (l. 17), contrôle l. 28–40, archivage l. 46–53 | Contrôle + archivage (utilisateur connecté) |
| `src/Controller/ResetPasswordController.php` | route `/reset-password/reset/{token}` (l. 79), contrôle l. 114–126, archivage l. 135–142 | Contrôle + archivage (mot de passe oublié) |
| `src/Controller/RegistrationController.php` | l. 46–56 | Initialisation de l'historique à l'inscription |
| `src/Controller/StudentController.php` / `ProfessorController.php` | `new()`, l. 39–50 | Initialisation de l'historique à la création |
| `migrations/` | migration de la table `previous_passwords` | Schéma de la table |

> **Remarque** : un validator personnalisé existe également (`src/Validator/PasswordHistory.php` + `PasswordHistoryValidator.php`) mais il n'est actuellement **rattaché à aucun formulaire** ; le contrôle effectif est réalisé dans les deux controllers décrits ci-dessus.
