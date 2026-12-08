<?php

namespace app\controllers;

use app\models\ChambreModel;
use app\models\JournalModel;

use Flight;
use flight\Engine;

class ChambreController {

	protected Engine $app;

	const PRIX_MIN = 1000;
	const PRIX_MAX = 10000000;
	const TAILLE_MAX_PHOTO = 2 * 1024 * 1024;
	const DOSSIER_PHOTOS = 'chambres';

	public function __construct($app) {
		$this->app = $app;
	}

	private function entier($valeur, $min, $max) {
		return filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
	}

	private function photoenvoyee($photo) {
		return is_array($photo) && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
	}

	private function erreurphoto($photo) {
		if (!$this->photoenvoyee($photo)) {
			return 'Choisissez une photo de la chambre.';
		}
		if ($photo['error'] === UPLOAD_ERR_INI_SIZE || $photo['error'] === UPLOAD_ERR_FORM_SIZE || $photo['size'] > self::TAILLE_MAX_PHOTO) {
			return 'La photo dépasse 2 Mo.';
		}
		if ($photo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($photo['tmp_name'])) {
			return 'La photo n\'a pas pu être envoyée. Réessayez.';
		}
		if ($this->extensionphoto($photo['tmp_name']) === null) {
			return 'La photo doit être au format JPG ou PNG.';
		}
		return null;
	}

	private function extensionphoto($chemin) {
		$types=['image/jpeg' => 'jpg', 'image/png' => 'png'];
		$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($chemin);
		return $types[$mime] ?? null;
	}

	private function dossierphotos() {
		return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . self::DOSSIER_PHOTOS;
	}

	private function enregistrerphoto($photo, $numero) {
		$dossier=$this->dossierphotos();
		if (!is_dir($dossier)) {
			mkdir($dossier, 0775, true);
		}

		$fichier='chambre-' . $numero . '-' . bin2hex(random_bytes(6)) . '.' . $this->extensionphoto($photo['tmp_name']);
		if (!move_uploaded_file($photo['tmp_name'], $dossier . DIRECTORY_SEPARATOR . $fichier)) {
			return null;
		}
		return self::DOSSIER_PHOTOS . '/' . $fichier;
	}

	private function supprimerphoto($image) {
		if (strpos($image, self::DOSSIER_PHOTOS . '/') !== 0) {
			return;
		}
		$chemin=$this->dossierphotos() . DIRECTORY_SEPARATOR . basename($image);
		if (is_file($chemin)) {
			unlink($chemin);
		}
	}

	private function afficherformulaire($erreurs, $valeurs, $chambre = null) {
		$chambremodel=new ChambreModel($this->app->db());

		Flight::render('chambre-form',[
			'types' => $chambremodel->gettypes(),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
			'chambre' => $chambre
		]);
	}

	private function lireformulaire() {
		$donnees=Flight::request()->data;
		return [
			'numero' => trim((string) $donnees->numero),
			'nom' => trim((string) $donnees->nom),
			'type' => (string) $donnees->type,
			'description' => trim((string) $donnees->description),
			'prix' => trim((string) $donnees->prix),
			'personnes' => trim((string) $donnees->personnes),
			'lits' => trim((string) $donnees->lits),
			'superficie' => trim((string) $donnees->superficie),
			'ouverte' => empty($donnees->ouverte) ? 0 : 1,
			'maintenance' => empty($donnees->maintenance) ? 0 : 1
		];
	}

	private function valider($valeurs, $photo, $id_exclu = 0) {
		$chambremodel=new ChambreModel($this->app->db());

		$erreurs=[];
		if (!preg_match('/^[0-9]{2}$/', $valeurs['numero'])) {
			$erreurs['numero']='Le numéro est composé de 2 chiffres, par exemple 14.';
		} elseif ($chambremodel->numeroexiste($valeurs['numero'], $id_exclu)) {
			$erreurs['numero']='Ce numéro est déjà attribué à une autre chambre.';
		}
		if ($valeurs['nom'] === '') {
			$erreurs['nom']='Le nom de la chambre est obligatoire.';
		} elseif (mb_strlen($valeurs['nom']) > 60) {
			$erreurs['nom']='Le nom ne doit pas dépasser 60 caractères.';
		} elseif ($chambremodel->nomexiste($valeurs['nom'], $id_exclu)) {
			$erreurs['nom']='Une chambre porte déjà ce nom.';
		}
		if ($this->entier($valeurs['type'], 1, PHP_INT_MAX) === false || !$chambremodel->typeexiste((int) $valeurs['type'])) {
			$erreurs['type']='Choisissez un type dans la liste.';
		}
		if (mb_strlen($valeurs['description']) > 600) {
			$erreurs['description']='La description ne doit pas dépasser 600 caractères.';
		}
		if ($this->entier($valeurs['prix'], self::PRIX_MIN, self::PRIX_MAX) === false) {
			$erreurs['prix']='Saisissez un prix entre 1 000 et 10 000 000 Ar.';
		}
		if ($this->entier($valeurs['personnes'], 1, 10) === false) {
			$erreurs['personnes']='Entre 1 et 10 personnes.';
		}
		if ($this->entier($valeurs['lits'], 1, 6) === false) {
			$erreurs['lits']='Entre 1 et 6 lits.';
		}
		if ($valeurs['superficie'] !== '' && $this->entier($valeurs['superficie'], 1, 500) === false) {
			$erreurs['superficie']='Entre 1 et 500 m².';
		}
		$photoobligatoire=$id_exclu === 0;
		if (($photoobligatoire || $this->photoenvoyee($photo)) && $this->erreurphoto($photo)) {
			$erreurs['photo']=$this->erreurphoto($photo);
		}

		return $erreurs;
	}

	private function champsmodifies($avant, $valeurs) {
		$chambremodel=new ChambreModel($this->app->db());
		$types=array_column($chambremodel->gettypes(), 'nom', 'id');
		$ouinon=function ($valeur) { return $valeur ? 'oui' : 'non'; };
		$prix=function ($valeur) { return number_format((int) $valeur, 0, ',', ' ') . ' Ar'; };
		$surface=function ($valeur) { return $valeur === '' ? 'non renseignée' : $valeur . ' m²'; };

		$comparaison=[
			'Numéro' => [$avant['numero'], $valeurs['numero']],
			'Nom' => [$avant['nom'], $valeurs['nom']],
			'Type' => [$types[$avant['id_type']] ?? '?', $types[(int) $valeurs['type']] ?? '?'],
			'Prix' => [$prix($avant['prix']), $prix($valeurs['prix'])],
			'Personnes' => [(string) $avant['nbr_personne'], $valeurs['personnes']],
			'Lits' => [(string) $avant['nbr_lit'], $valeurs['lits']],
			'Superficie' => [$surface((string) $avant['superficie']), $surface($valeurs['superficie'])],
			'Ouverte à la réservation' => [$ouinon($avant['ouverte']), $ouinon($valeurs['ouverte'])],
			'Maintenance' => [$ouinon($avant['maintenance']), $ouinon($valeurs['maintenance'])]
		];

		$changements=[];
		foreach ($comparaison as $champ => $paire) {
			if ($paire[0] !== $paire[1]) {
				$changements[]=$champ . ' : ' . $paire[0] . ' → ' . $paire[1];
			}
		}
		if ($avant['description'] !== $valeurs['description']) {
			$changements[]='Description modifiée';
		}
		return $changements;
	}

	public function afficherajout() {
		$this->afficherformulaire([], ['personnes' => 2, 'lits' => 1, 'ouverte' => 1, 'maintenance' => 0]);
	}

	public function ajouter() {
		$valeurs=$this->lireformulaire();
		$photo=$_FILES['photo'] ?? null;

		$erreurs=$this->valider($valeurs, $photo);

		if (empty($erreurs)) {
			$image=$this->enregistrerphoto($photo, $valeurs['numero']);
			if ($image === null) {
				$erreurs['photo']='La photo n\'a pas pu être enregistrée. Réessayez.';
			}
		}

		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, $valeurs);
			return;
		}

		$chambremodel=new ChambreModel($this->app->db());
		$id=$chambremodel->inserer(
			$valeurs['numero'],
			$valeurs['nom'],
			(int) $valeurs['prix'],
			$image,
			$valeurs['ouverte'],
			$valeurs['maintenance'],
			(int) $valeurs['type'],
			(int) $valeurs['personnes'],
			(int) $valeurs['lits'],
			$valeurs['superficie'] === '' ? null : (int) $valeurs['superficie'],
			(int) $valeurs['numero'][0],
			$valeurs['description']
		);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'creation', 'chambre', $id, $valeurs['numero'] . ' ' . $valeurs['nom']);

		$_SESSION['succes']='La chambre ' . $valeurs['numero'] . ' « ' . $valeurs['nom'] . ' » a été ajoutée.';
		Flight::redirect('/chambres');
	}

	public function affichermodification($id) {
		$chambremodel=new ChambreModel($this->app->db());
		$chambre=$chambremodel->getchambre((int) $id);
		if (!$chambre) {
			Flight::notFound();
			return;
		}

		$this->afficherformulaire([], [
			'numero' => $chambre['numero'],
			'nom' => $chambre['nom'],
			'type' => (string) $chambre['id_type'],
			'description' => $chambre['description'],
			'prix' => (string) $chambre['prix'],
			'personnes' => (string) $chambre['nbr_personne'],
			'lits' => (string) $chambre['nbr_lit'],
			'superficie' => (string) $chambre['superficie'],
			'ouverte' => (int) $chambre['ouverte'],
			'maintenance' => (int) $chambre['maintenance']
		], $chambre);
	}

	public function modifier($id) {
		$chambremodel=new ChambreModel($this->app->db());
		$chambre=$chambremodel->getchambre((int) $id);
		if (!$chambre) {
			Flight::notFound();
			return;
		}

		$valeurs=$this->lireformulaire();
		$photo=$_FILES['photo'] ?? null;

		$erreurs=$this->valider($valeurs, $photo, (int) $chambre['id']);

		$image=$chambre['image'];
		if (empty($erreurs) && $this->photoenvoyee($photo)) {
			$image=$this->enregistrerphoto($photo, $valeurs['numero']);
			if ($image === null) {
				$erreurs['photo']='La photo n\'a pas pu être enregistrée. Réessayez.';
			}
		}

		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, $valeurs, $chambre);
			return;
		}

		$champs=$this->champsmodifies($chambre, $valeurs);
		if ($image !== $chambre['image']) {
			$champs[]='Photo remplacée';
		}

		if (empty($champs)) {
			$_SESSION['succes']='Aucune modification : la chambre ' . $valeurs['numero'] . ' est restée identique.';
			Flight::redirect('/chambres');
			return;
		}

		$chambremodel->modifier(
			(int) $chambre['id'],
			$valeurs['numero'],
			$valeurs['nom'],
			(int) $valeurs['prix'],
			$image,
			$valeurs['ouverte'],
			$valeurs['maintenance'],
			(int) $valeurs['type'],
			(int) $valeurs['personnes'],
			(int) $valeurs['lits'],
			$valeurs['superficie'] === '' ? null : (int) $valeurs['superficie'],
			(int) $valeurs['numero'][0],
			$valeurs['description']
		);

		if ($image !== $chambre['image']) {
			$this->supprimerphoto($chambre['image']);
		}

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'modification', 'chambre', (int) $chambre['id'], $valeurs['numero'] . ' ' . $valeurs['nom'], implode(' ; ', $champs));

		$_SESSION['succes']='La chambre ' . $valeurs['numero'] . ' « ' . $valeurs['nom'] . ' » a été modifiée.';
		Flight::redirect('/chambres');
	}
}
