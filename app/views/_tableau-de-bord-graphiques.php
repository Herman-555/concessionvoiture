<?php
$nombrePeriodes = count($periodes);
$largeurGraphique = max(760, 82 + $nombrePeriodes * 36);
$hauteurGraphique = 300;
$margeGauche = 58;
$margeDroite = 18;
$margeHaut = 22;
$margeBas = 58;
$hauteurTrace = $hauteurGraphique - $margeHaut - $margeBas;
$largeurTrace = $largeurGraphique - $margeGauche - $margeDroite;
$pasX = $largeurTrace / max(1, $nombrePeriodes);

$commandes = array_map(static fn (array $periode): int => (int) $periode['commandes_periode'], $periodes);
$chiffresAffaires = array_map(static fn (array $periode): float => (float) $periode['chiffre_affaires'], $periodes);
$maximumCommandes = max($commandes ?: [0]);
$pasCommandes = max(1, (int) ceil($maximumCommandes / 4));
$maximumAxeCommandes = $pasCommandes * 4;

$maximumChiffreAffaires = max($chiffresAffaires ?: [0]);
$puissanceCa = 10 ** floor(log10(max(1, $maximumChiffreAffaires / 4)));
$pasCa = ceil(($maximumChiffreAffaires / 4) / $puissanceCa) * $puissanceCa;
$pasCa = max(1, $pasCa);
$maximumAxeCa = $pasCa * 4;

$libellePeriode = static function (string $periode) use ($groupement): string {
    if ($groupement === 'jour') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $periode);
        return $date ? $date->format('d/m') : $periode;
    }
    if ($groupement === 'semaine') {
        return preg_replace('/^\d{4}-/', '', $periode) ?? $periode;
    }
    if ($groupement === 'mois' && preg_match('/^\d{4}-\d{2}$/', $periode)) {
        return substr($periode, 5, 2) . '/' . substr($periode, 0, 4);
    }
    return $periode;
};

$formaterAxeCa = static function (float $montant): string {
    if ($montant >= 1000000) {
        return number_format($montant / 1000000, 1, ',', ' ') . ' M';
    }
    if ($montant >= 1000) {
        return number_format($montant / 1000, 0, ',', ' ') . ' k';
    }
    return number_format($montant, 0, ',', ' ');
};

$pointsCa = [];
foreach ($chiffresAffaires as $index => $montant) {
    $x = $margeGauche + $pasX * ($index + 0.5);
    $y = $margeHaut + $hauteurTrace - ($montant / $maximumAxeCa) * $hauteurTrace;
    $pointsCa[] = round($x, 2) . ',' . round($y, 2);
}
?>
<div class="dashboard-charts" aria-label="Graphiques des commandes et du chiffre d'affaires par période">
    <section class="dashboard-chart" aria-labelledby="graphique-commandes-titre">
        <div class="chart-heading">
            <div>
                <h3 id="graphique-commandes-titre">Nombre de commandes</h3>
                <p>Commandes par <?= htmlspecialchars($groupement, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            </div>
            <span class="chart-key chart-key-bars" aria-hidden="true"></span>
        </div>
        <div class="chart-scroll" tabindex="0" aria-label="Graphique défilant horizontalement">
            <svg class="dashboard-svg" width="<?= $largeurGraphique ?>" height="<?= $hauteurGraphique ?>" viewBox="0 0 <?= $largeurGraphique ?> <?= $hauteurGraphique ?>" role="img" aria-labelledby="graphique-commandes-titre graphique-commandes-description">
                <desc id="graphique-commandes-description">Histogramme du nombre de commandes entre le <?= htmlspecialchars($dateDebut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> et le <?= htmlspecialchars($dateFin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>, regroupées par <?= htmlspecialchars($groupement, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</desc>
                <?php for ($tick = 0; $tick <= 4; $tick++):
                    $y = $margeHaut + $hauteurTrace - ($tick / 4) * $hauteurTrace;
                    $valeur = $tick * $pasCommandes;
                ?>
                    <line class="chart-gridline" x1="<?= $margeGauche ?>" y1="<?= round($y, 2) ?>" x2="<?= $largeurGraphique - $margeDroite ?>" y2="<?= round($y, 2) ?>" />
                    <text class="chart-axis-label" x="<?= $margeGauche - 12 ?>" y="<?= round($y + 4, 2) ?>" text-anchor="end"><?= $valeur ?></text>
                <?php endfor; ?>
                <?php foreach ($periodes as $index => $periode):
                    $valeur = (int) $periode['commandes_periode'];
                    $centreX = $margeGauche + $pasX * ($index + 0.5);
                    $barreLargeur = min(28, max(6, $pasX * 0.58));
                    $barreHauteur = ($valeur / $maximumAxeCommandes) * $hauteurTrace;
                    $barreY = $margeHaut + $hauteurTrace - $barreHauteur;
                    $titrePeriode = (string) $periode['periode'];
                ?>
                    <rect class="chart-bar" x="<?= round($centreX - $barreLargeur / 2, 2) ?>" y="<?= round($barreY, 2) ?>" width="<?= round($barreLargeur, 2) ?>" height="<?= round(max(0, $barreHauteur), 2) ?>" rx="4">
                        <title><?= htmlspecialchars($titrePeriode . ' : ' . $valeur . ' commande(s)', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
                    </rect>
                    <text class="chart-period-label" x="<?= round($centreX, 2) ?>" y="<?= $margeHaut + $hauteurTrace + 24 ?>" text-anchor="middle" transform="rotate(-32 <?= round($centreX, 2) ?> <?= $margeHaut + $hauteurTrace + 24 ?>)"><?= htmlspecialchars($libellePeriode($titrePeriode), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
        <p class="chart-footnote">Une barre représente le nombre de commandes de la période.</p>
    </section>

    <section class="dashboard-chart" aria-labelledby="graphique-ca-titre">
        <div class="chart-heading">
            <div>
                <h3 id="graphique-ca-titre">Chiffre d'affaires</h3>
                <p>Évolution en euros par <?= htmlspecialchars($groupement, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            </div>
            <span class="chart-key chart-key-line" aria-hidden="true"></span>
        </div>
        <div class="chart-scroll" tabindex="0" aria-label="Graphique défilant horizontalement">
            <svg class="dashboard-svg" width="<?= $largeurGraphique ?>" height="<?= $hauteurGraphique ?>" viewBox="0 0 <?= $largeurGraphique ?> <?= $hauteurGraphique ?>" role="img" aria-labelledby="graphique-ca-titre graphique-ca-description">
                <desc id="graphique-ca-description">Courbe du chiffre d'affaires des commandes validées ou livrées, entre le <?= htmlspecialchars($dateDebut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> et le <?= htmlspecialchars($dateFin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>, regroupé par <?= htmlspecialchars($groupement, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</desc>
                <?php for ($tick = 0; $tick <= 4; $tick++):
                    $y = $margeHaut + $hauteurTrace - ($tick / 4) * $hauteurTrace;
                    $valeur = $tick * $pasCa;
                ?>
                    <line class="chart-gridline" x1="<?= $margeGauche ?>" y1="<?= round($y, 2) ?>" x2="<?= $largeurGraphique - $margeDroite ?>" y2="<?= round($y, 2) ?>" />
                    <text class="chart-axis-label" x="<?= $margeGauche - 10 ?>" y="<?= round($y + 4, 2) ?>" text-anchor="end"><?= htmlspecialchars($formaterAxeCa((float) $valeur), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></text>
                <?php endfor; ?>
                <?php if (count($pointsCa) > 1): ?>
                    <polyline class="chart-line" points="<?= implode(' ', $pointsCa) ?>" />
                <?php endif; ?>
                <?php foreach ($periodes as $index => $periode):
                    $montant = (float) $periode['chiffre_affaires'];
                    $centreX = $margeGauche + $pasX * ($index + 0.5);
                    $y = $margeHaut + $hauteurTrace - ($montant / $maximumAxeCa) * $hauteurTrace;
                    $titrePeriode = (string) $periode['periode'];
                ?>
                    <circle class="chart-point" cx="<?= round($centreX, 2) ?>" cy="<?= round($y, 2) ?>" r="4">
                        <title><?= htmlspecialchars($titrePeriode . ' : ' . number_format($montant, 2, ',', ' ') . ' €', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
                    </circle>
                    <text class="chart-period-label" x="<?= round($centreX, 2) ?>" y="<?= $margeHaut + $hauteurTrace + 24 ?>" text-anchor="middle" transform="rotate(-32 <?= round($centreX, 2) ?> <?= $margeHaut + $hauteurTrace + 24 ?>)"><?= htmlspecialchars($libellePeriode($titrePeriode), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
        <p class="chart-footnote">Le chiffre d'affaires comprend les commandes validées ou livrées.</p>
    </section>
</div>
