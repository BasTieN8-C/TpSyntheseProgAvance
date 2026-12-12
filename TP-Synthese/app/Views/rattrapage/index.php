<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>rattrapage<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Liste des Rattrapages
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-index.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Rattrapage
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="ds-index-container">
	<!-- Section Filtres -->
	<div class="filters-section">
		<?php echo form_open('rattrapage', ['method' => 'get', 'class' => 'filters-form']); ?>
		
		<div class="filters-row">
			<div class="search-box">
				<input type="text" name="keyword" placeholder="Rechercher" value="<?= esc($filters['keyword'] ?? '') ?>">
			</div>
			
			<div class="date-filters">
				<label>Debut :</label>
				<input type="date" name="date_debut" value="<?= esc($filters['date_debut'] ?? '') ?>">
			</div>
		</div>
		
		<div class="filters-row">
			<div class="dropdown-filters">
				<select name="resource" class="filter-select">
					<option value="">Ressource</option>
					<?php foreach ($resources as $code => $nom): ?>
						<option value="<?= esc($code) ?>" <?= ($filters['resource'] ?? '') === $code ? 'selected' : '' ?>><?= esc($nom) ?></option>
					<?php endforeach; ?>
				</select>
				
				<select name="semester" class="filter-select">
					<option value="">Semestre</option>
					<?php foreach ($semesters as $code => $label): ?>
						<option value="<?= esc($code) ?>" <?= ($filters['semester'] ?? '') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
					<?php endforeach; ?>
				</select>
				
				<select name="teacher" class="filter-select">
					<option value="">Enseignant</option>
					<?php foreach ($teachers as $code => $fullname): ?>
						<option value="<?= esc($code) ?>" <?= ($filters['teacher'] ?? '') === $code ? 'selected' : '' ?>><?= esc($fullname) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			
			<div class="date-filters">
				<label>Fin :</label>
				<input type="date" name="date_fin" value="<?= esc($filters['date_fin'] ?? '') ?>">
			</div>
			
			<div class="filter-buttons">
				<a href="<?= base_url('rattrapage') ?>" class="btn-filter btn-reset">Retirer les filtres</a>
				<button type="submit" class="btn-filter btn-search">Rechercher</button>
			</div>
		</div>
		
		<?php echo form_close(); ?>
	</div>

	<!-- Section Tableau -->
	<div class="table-section">
		<!-- Partie Statistiques -->
		<table class="ds-table">
			<thead>
				<tr>
					<th>Ressource</th>
					<th>Enseignant</th>
					<th>Date DS : Min - Max</th>
					<th>Date rattrapage : Min - Max</th>
					<th>Horaire : Min - Max</th>
					<th>Durée : Min - Max</th>
					<th>Salle</th>
					<th>Type</th>
					<th>État</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($rattrapagesList)): ?>
					<tr>
						<?php for ($i = 0; $i < 9; $i++): ?>
							<td>0</td>
						<?php endfor; ?>
					</tr>
				<?php endif; ?>

				<?php if (!empty($rattrapagesList)): ?>
					<?php $nbRessources = count(array_unique(array_column($rattrapagesList, 'coderessource'))); ?>

					<?php $nbEnseignants = count(array_unique(array_column($rattrapagesList, 'enseignant_nom'))); ?>

					<?php $datesDS = array_column($rattrapagesList, 'date_ds'); ?>
					<?php $dateMinDS = min($datesDS); ?>
					<?php $dateMaxDS = max($datesDS); ?>

					<?php $datesRattrapage = array_column($rattrapagesList, 'date_rattrapage'); ?>
					<?php $dateMinRattrapage = min($datesRattrapage); ?>
					<?php $dateMaxRattrapage = max($datesRattrapage); ?>

					<?php $horaire = array_column($rattrapagesList, 'heure_debut'); ?>
					<?php $horaireMin = min($horaire); ?>
					<?php $horaireMax = max($horaire); ?>

					<?php $duree = array_column($rattrapagesList, 'duree_formatee'); ?>
					<?php $dureeMin = min($duree); ?>
					<?php $dureeMax = max($duree); ?>

					<?php $nbSalles = count(array_unique(array_column($rattrapagesList, 'salle'))); ?>

					<?php $types = array_column($rattrapagesList, 'type_exam'); ?>
					<?php $typeMachine = 0; ?>
					<?php $typePapier = 0; ?>
					<?php $typeOral = 0; ?>
					<?php foreach ($types as $type) : ?>
						<?php if ($type == 'MACHINE') : ?>
							<?php $typeMachine++; ?>
						<?php endif; ?>

						<?php if ($type == 'PAPIER') : ?>
							<?php $typePapier++; ?>
						<?php endif; ?>
							
						<?php if ($type == 'ORAL') : ?>
							<?php $typeOral++; ?>
						<?php endif; ?>
					<?php endforeach; ?>

					<?php $etats = array_column($rattrapagesList, 'etat'); ?>
					<?php $etatPrevu = 0; ?>
					<?php $etatRefuse = 0; ?>
					<?php $etatTermine = 0; ?>
					<?php $etatEnAttente = 0; ?>
					<?php foreach ($etats as $etat) : ?>
						<?php if ($etat == 'PREVU') : ?>
							<?php $etatPrevu++; ?>
						<?php endif; ?>

						<?php if ($etat == 'REFUSE') : ?>
							<?php $etatRefuse++; ?>
						<?php endif; ?>
							
						<?php if ($etat == 'TERMINE') : ?>
							<?php $etatTermine++; ?>
						<?php endif; ?>
						
						<?php if ($etat == 'EN ATTENTE') : ?>
							<?php $etatEnAttente++; ?>
						<?php endif; ?>
					<?php endforeach; ?>

					<tr>
						<td><?= esc($nbRessources) ?> </td>

						<td><?= esc($nbEnseignants) ?> </td>

						<td>
							<?= esc(date('d/m/Y', strtotime($dateMinDS))) . ' - ' ?>
							<?= esc(date('d/m/Y', strtotime($dateMaxDS))) ?>
						</td>

						<td>
							<?= esc(date('d/m/Y', strtotime($dateMinRattrapage))) . ' - ' ?>
							<?= esc(date('d/m/Y', strtotime($dateMaxRattrapage))) ?>
						</td>

						<td>
							<?= esc(substr($horaireMin, 0, 5)) . ' - ' ?>
							<?= esc(substr($horaireMax, 0, 5)) ?>
						</td>

						<td>
							<?= esc($dureeMin) . ' - ' ?>
							<?= esc($dureeMax) ?>
						</td>

						<td><?= esc($nbSalles) ?></td>

						<td>
							<?= esc($typeMachine) . ' Machine -' ?>
							<?= esc($typePapier) . ' Papier -' ?>
							<?= esc($typeOral) . ' Oral' ?>
						</td>

						<td>
							<?= esc($etatPrevu) . ' Prévu -' ?>
							<?= esc($etatRefuse) . ' Refusé -' ?>
							<?= esc($etatTermine) . ' Terminé -' ?>
							<?= esc($etatEnAttente) . ' Attente' ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<!-- Partie Tableau -->
		<table class="ds-table">
			<thead>
				<tr>
					<th>Ressource</th>
					<th>Enseignant</th>
					<th>Date DS</th>
					<th>Date rattrapage</th>
					<th>Horaire</th>
					<th>Durée</th>
					<th>Salle</th>
					<th>Type</th>
					<th>Etat</th>
				</tr>
			</thead>
			<tbody>
				<?php if (!empty($rattrapagesList)): ?>
					<?php foreach ($rattrapagesList as $rattrapage): ?>
						<tr onclick="window.location='<?= base_url('rattrapage/detail/' . $rattrapage['id_rattrapage']) ?>'" style="cursor: pointer;">
							<td><?= esc($rattrapage['coderessource']) ?></td>
							<td><?= esc(strtoupper($rattrapage['enseignant_nom']) . ' ' . ucfirst($rattrapage['enseignant_prenom'])) ?></td>
							<td><?= esc(date('d/m/Y', strtotime($rattrapage['date_ds']))) ?></td>
							<td><?= esc(date('d/m/Y', strtotime($rattrapage['date_rattrapage']))) ?></td>
							<td><?= esc(substr($rattrapage['heure_debut'], 0, 5)) ?></td>
							<td><?= esc($rattrapage['duree_formatee']) ?></td>
							<td><?= esc($rattrapage['salle']) ?></td>
							<td><?= esc(ucfirst(strtolower($rattrapage['type_exam']))) ?></td>
							<td>
								<?php
								switch ($rattrapage['etat']) {
									case 'PREVU':
										$etatTexte = 'Prévu';
										$etatClass = 'etat-prevu';
										break;
									case 'REFUSE':
										$etatTexte = 'Annulé';
										$etatClass = 'etat-refuse';
										break;
									case 'TERMINE':
										$etatTexte = 'Terminé';
										$etatClass = 'etat-termine';
										break;
									case 'EN ATTENTE':
									default:
										$etatTexte = 'En attente';
										$etatClass = 'etat-en-attente';
										break;
								}
								?>
								<span class="etat-badge <?= $etatClass ?>">
									<?= esc($etatTexte) ?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>

					<?php for ($i = count($rattrapagesList ?? []); $i < 10; $i++): ?>
						<tr class="empty-row">
							<?php for ($j = 0; $j < 9; $j++): ?>
								<td></td>
							<?php endfor; ?>
						</tr>
					<?php endfor; ?>
				<?php else: ?>
					<tr>
						<td colspan="9" class="no-data">Aucun rattrapage trouvé</td>
					</tr>
				<?php endif; ?>
				
			</tbody>
		</table>

		<!-- Pagination -->
		<div class="pagination-container">
			<?= $pager->links('default', 'default_full') ?>
		</div>
	</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/rattrapage-index.js') ?>"></script>
<?= $this->endSection() ?>

