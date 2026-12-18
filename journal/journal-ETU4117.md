# Journal de bord individuel

**Nom et prénom :** RATOMBONTSOA Maeva
**Numéro étudiant :** ETU4117
**Binôme avec :** RANRDIAMANJATO Nomenjanahary Elie (ETU3895)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h45 | 1 | Ajout validation des dates | 9b68050 | nouvelle demande avec date arrivee apres date depart et date arrivee dans le passe | Il y a deja un affichage prevu pour les erreurs dans acceuil |
| 2 | 18/12 13h20 | 1 | Ajout de la verification de la capacite | 36d032e | nouvelle demande: bungalow Ylang -> adultes 2, enfants 4 | |
| 3 | 18/12 13h40 | 1 | Ajout de la verification de la duree de sejour | aff1a98 | nouvelles demandes: 1-aucun adulte, 2- duree de sejour>30| |
| 4 | 18/12 14h40 | 2 | Ajout des tables saison et type_saison; implementation des pourcentages impactant la tarification selon les saisons | b082de3 | nouvelles demandes: 10 au 12 janvier 2027, 14 au 17 juillet 2027, 4 au 7 janvier 2027 | |
| 5 | 18/12 15h20 | 2 | Ajout de la tarification selon la nuit | d99add9 | nouvelles demandes: bungalow Ylang -> nuit du lundi 12 juillet 2027, vendredi 16 juillet 2027, jeudi 15 juillet 2027, samedi 17 juillet 2027 | |
| 6 | 18/12 15h50 | 2 | Ajout de la condition de sejour minimal selon la date/saison | 9f5b2cb | nouvelles demandes: 10 au 12 fevrier 2027 acceptee; 15 au 17 juillet 2027 refusee; 15 au 18 juillet 2027 acceptee; 23 au 27 decembre 2027 refusee; 23 au 28 decembre 2027 acceptee | |
| 7 | 18/12 16h30 | 3 | Ajout de penalite sur les annulations | 3b34749 | Annulation reservation n6 avec penalite, reservation n10 penalite 0 | |
| 8 | 18/12 16 | 3 | Ajout de verification de haute saison impactant le seuil de jour | 612313f | Annulation reservation 6 en haute saison, reservation 7 hors haute saison | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | 9f07dda | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | fdefa0f |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
