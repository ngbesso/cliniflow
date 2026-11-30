# Grille de priorité du triage

> **Grille fictive, sans aucune valeur clinique.** Elle sert uniquement à l'apprentissage
> (voir le README). Ne jamais l'utiliser pour trier de vrais patients.

Référence de la story CLF-18 (TRI-1). La règle est codée dans le Domaine
(`app/Features/Triage/Domain/TriagePriorityCalculator.php`) et testée case par case.

## Principe

Chaque critère donne une priorité. Le patient reçoit **la plus urgente** des priorités
obtenues. Si aucun critère n'est anormal, la priorité est **P5**.

Les raisons sont conservées (par exemple « SpO2 88 % → P1 ») pour expliquer le résultat.

| Priorité | Signification | Délai cible |
|---|---|---|
| P1 | Réanimation | Immédiat |
| P2 | Très urgent | 15 min |
| P3 | Urgent | 30 min |
| P4 | Moins urgent | 60 min |
| P5 | Non urgent | 120 min |

## Signes vitaux

| Critère | P1 | P2 | P3 | P4 | P5 (normal) | Valeurs acceptées |
|---|---|---|---|---|---|---|
| SpO2 (%) | < 90 | — | — | — | ≥ 90 | 50 à 100 |
| Fréquence cardiaque (/min) | < 40 ou > 150 | 40–44 ou 131–150 | 45–49 ou 111–130 | 101–110 | 50–100 | 20 à 250 |
| Fréquence respiratoire (/min) | < 8 ou > 35 | 8–9 ou 31–35 | 26–30 | 21–25 | 10–20 | 4 à 60 |
| Tension systolique (mmHg) | < 80 | 80–89 ou ≥ 220 | 90–99 ou 180–219 | — | 100–179 | 40 à 280 |
| Température (°C) | < 32,0 ou ≥ 41,0 | 32,0–34,9 ou 40,0–40,9 | 39,0–39,9 | 38,0–38,9 | 35,0–37,9 | 30,0 à 43,0 |
| Douleur (0 à 10) | — | 8–10 | 5–7 | 2–4 | 0–1 | 0 à 10 |
| Conscience (AVPU) | Réagit à la douleur ou ne réagit pas | Réagit à la voix | — | — | Alerte | Liste fermée |

Les valeurs sont des entiers, sauf la température (une décimale). Une valeur hors de la
plage acceptée est une erreur de saisie : le triage est refusé (422) et rien n'est
enregistré.

## Symptômes

Un symptôme coché impose sa priorité, quels que soient les signes vitaux.

| Symptôme | Code | Priorité |
|---|---|---|
| Douleur thoracique | `chest-pain` | P1 |
| Détresse respiratoire | `respiratory-distress` | P1 |
| Signes d'AVC (visage, bras, parole) | `stroke-signs` | P1 |
| Hémorragie abondante | `severe-bleeding` | P1 |
| Fracture ouverte | `open-fracture` | P2 |
| Intoxication ou ingestion d'un produit | `poisoning` | P2 |

## Cas de référence (critères d'acceptation de CLF-18)

| Cas | Résultat |
|---|---|
| SpO2 88 % | P1 |
| Douleur thoracique cochée, signes normaux | P1 |
| SpO2 90 % exactement, autres signes normaux | P5 (cas limite : 90 n'est pas < 90) |
| SpO2 120 | Erreur (hors de 50 à 100), rien n'est enregistré |

Signes « normaux » : SpO2 98, FC 80, FR 16, TAS 120, T° 37,0, douleur 0, alerte.
