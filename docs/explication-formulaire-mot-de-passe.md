# Réutilisation du même formulaire pour le changement et la réinitialisation du mot de passe

## La mécanique en quelques lignes

L'application utilise **un seul et unique formulaire** (`App\Form\ChangePasswordFormType`) pour les deux cas d'usage : le changement de mot de passe d'un utilisateur **connecté** et la réinitialisation d'un mot de passe **oublié**. Ce formulaire contient par défaut trois champs : le mot de passe actuel (`plainPasswordCurrent`) et le nouveau mot de passe en double saisie (`plainPassword`, un `RepeatedType`).

C'est le **controller qui adapte le formulaire à son contexte**, et non l'inverse :

- Dans le cas du **changement de mot de passe** (`ChangePasswordController`, route `/changepassword`), le formulaire est utilisé tel quel : le champ « Mot de passe actuel » est présent et contraint par `UserPassword` (contrainte de sécurité Symfony qui vérifie que la saisie correspond bien au mot de passe de l'utilisateur **connecté**). Cette vérification est indispensable car l'utilisateur est authentifié : on doit prouver qu'il est bien le propriétaire du compte avant de modifier son mot de passe.

- Dans le cas du **mot de passe oublié** (`ResetPasswordController::reset()`, route `/reset-password/reset/{token}`), l'utilisateur n'est **pas connecté** : exiger son mot de passe actuel n'aurait aucun sens (c'est justement parce qu'il l'a oublié qu'il fait cette démarche). Le controller appelle donc :

  ```php
  $form = $this->createForm(ChangePasswordFormType::class);
  $form->remove('plainPasswordCurrent'); // ResetPasswordController.php, ligne 109
  ```

  La méthode `remove()` du FormBuilder **supprime dynamiquement le champ** (et ses contraintes) avant le `handleRequest()`. Le champ de saisie de l'ancien mot de passe n'apparaît donc pas dans la page de réinitialisation.

Côté affichage, le template `templates/reset_password/reset.html.twig` s'adapte aussi : il teste `{% if resetForm.plainPasswordCurrent is defined %}` avant d'afficher le champ, alors que `templates/change_password/index.html.twig` l'affiche systématiquement.

**Pourquoi la différence ?** La présence du champ « mot de passe actuel » n'est pas liée au formulaire mais au **niveau d'authentification** de la personne qui le remplit :

| Contexte | Utilisateur authentifié ? | Champ « mot de passe actuel » | Justification |
|---|---|---|---|
| Changement (`/changepassword`) | Oui (`#[IsGranted('ROLE_USER')]`) | Affiché et vérifié par `UserPassword` | Confirmer l'identité du propriétaire du compte en session |
| Réinitialisation (`/reset-password/reset/{token}`) | Non | Retiré via `$form->remove()` | L'utilisateur a oublié son mot de passe ; l'identité est prouvée par le **token unique, à usage unique et expirable** envoyé par e-mail (bundle `symfonycasts/reset-password-bundle`) |

En réinitialisation, c'est donc le **token signé stocké en session et validé côté serveur** (`validateTokenAndFetchUser()`) qui remplace la preuve d'identité que constitue le mot de passe actuel.
