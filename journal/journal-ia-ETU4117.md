# Journal d'usage de l'IA individuel

**Nom et prénom :** RATOMBONTSOA Maeva
**Numéro étudiant :** ETU4117
**Binôme avec :** RANRDIAMANJATO Nomenjanahary Elie (ETU3895)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 12h15 | ChatGPT | Guide moi pour faire les verifications des dates | Modifiee | structure de code, suppression de ce qui n'est pas utile | lecture et comprehension, jeu d'essai | 9b68050 |
| 2 | 13h00 | ChatGPT | Comment implementer la verification de capacite | Gardee |  | lecture, jeu d'essai | 36d032e |
| 3 | 13h30 | ChatGPT | Guide moi pour implementer la verification du duree de sejour | Gardee | | legere relecture, jeu d'essai | aff1a98 |
| 4 | 14h00 | ChatGPT | Guide moi pour implementer la tarification selon les saisons, sachant que mes tables concernees sont les suivantes | Modifiee | structure de code | relecture, jeu d'essai | b082de3 |
| 5 | 15h00 | ChatGPT | Guide moi pour implementer la tarification selon la nuit, sachant que la table concernee est majoration | Gardee |  | relecture, jeu d'essai | d99add9 |
| 6 | 15h35 | ChatGPT | Guide moi pour implementer le sejour minimal selon la saison/date | Modifiee | structure de code, ajout d'importation | jeu d'essai, relecture | 9f5b2cb |
| 7 | 16h | ChatGPT | Guide moi pour implementer les penalites d'annulations | Gardee | | relecture et jeu d'essai | 3b34749 |
| 8 | 16h40 | ChatGPT | Guide moi pout implementer la verification haute saison | Gardee | | relecture, jeu d'essai | 612313f |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : j'ai remarque qu'il avait mis les parametres (pourcentage saison) directement dans le code qu'il m'avait suggere quand je lui ai dit de me guider pour cette regle. Du coup, j'ai explique que je voulais que ce soit parametrable et lui ai envoye pour qu'il adapte sa reponse.
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R1

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
