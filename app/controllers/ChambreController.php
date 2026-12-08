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

	private function erreurphoto($photo) {
		if (!is_array($photo) || ($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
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

	private function enregistrerphoto($photo, $numero) {
		$dossier=dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . self::DOSSIER_PHOTOS;
		if (!is_dir($dossier)) {
			mkdir($dossier, 0775, true);
		}

		$fichier='chambre-' . $numero . '-' . bin2hex(random_bytes(6)) . '.' . $this->extensionphoto($photo['tmp_name']);
		if (!move_uploaded_file($photo['tmp_name'], $dossier . DIRECTORY_SEPARATOR . $fichier)) {
			return null;
		}
		return self::DOSSIER_PHOTOS . '/' . $fichier;
	}

	public function afficherajout() {
		$chambre=new ChambreModel($this->app->db());

		Flight::render('chambre-form',[
			'types' => $chambre->gettypes(),
			'erreurs' => [],
			'valeurs' => ['personnes' => 2, 'lits' => 1, 'ouverte' => 1, 'maintenance' => 0]
		]);
	}

	public function ajouter() {
		$donnees=Flight::request()->data;
		$numero=trim((string) $donnees->numero);
		$nom=trim((string) $donnees->nom);
		$type=(string) $donnees->type;
		$description=trim((string) $donnees->description);
		$prix=trim((string) $donnees->prix);
		$personnes=trim((string) $donnees->personnes);
		$lits=trim((string) $donnees->lits);
		$superficie=trim((string) $donnees->superficie);
		$ouverte=empty($donnees->ouverte) ? 0 : 1;
		$maintenance=empty($donnees->maintenance) ? 0 : 1;
		$photo=$_FILES['photo'] ?? null;

		$chambre=new ChambreModel($this->app->db());

		$erreurs=[];
		if (!preg_match('/^[0-9]{2}$/', $numero)) {
			$erreurs['numero']='Le numéro est composé de 2 chiffres, par exemple 14.';
		} elseif ($chambre->numeroexiste($numero)) {
			$erreurs['numero']='Ce numéro est déjà attribué à une autre chambre.';
		}
		if ($nom === '') {
			$erreurs['nom']='Le nom de la chambre est obligatoire.';
		} elseif (mb_strlen($nom) > 60) {
			$erreurs['nom']='Le nom ne doit pas dépasser 60 caractères.';
		} elseif ($chambre->nomexiste($nom)) {
			$erreurs['nom']='Une chambre porte déjà ce nom.';
		}
		if ($this->entier($type, 1, PHP_INT_MAX) === false || !$chambre->typeexiste((int) $type)) {
			$erreurs['type']='Choisissez un type dans la liste.';
		}
		if (mb_strlen($description) > 600) {
			$erreurs['description']='La description ne doit pas dépasser 600 caractères.';
		}
		if ($this->entier($prix, self::PRIX_MIN, self::PRIX_MAX) === false) {
			$erreurs['prix']='Saisissez un prix entre 1 000 et 10 000 000 Ar.';
		}
		if ($this->entier($personnes, 1, 10) === false) {
			$erreurs['personnes']='Entre 1 et 10 personnes.';
		}
		if ($this->entier($lits, 1, 6) === false) {
			$erreurs['lits']='Entre 1 et 6 lits.';
		}
		if ($superficie !== '' && $this->entier($superficie, 1, 500) === false) {
			$erreurs['superficie']='Entre 1 et 500 m².';
		}
		if ($this->erreurphoto($photo)) {
			$erreurs['photo']=$this->erreurphoto($photo);
		}

		$valeurs=[
			'numero' => $numero,
			'nom' => $nom,
			'type' => $type,
			'description' => $description,
			'prix' => $prix,
			'personnes' => $personnes,
			'lits' => $lits,
			'superficie' => $superficie,
			'ouverte' => $ouverte,
			'maintenance' => $maintenance
		];

		if (empty($erreurs)) {
			$image=$this->enregistrerphoto($photo, $numero);
			if ($image === null) {
				$erreurs['photo']='La photo n\'a pas pu être enregistrée. Réessayez.';
			}
		}

		if (!empty($erreurs)) {
			Flight::render('chambre-form',['types' => $chambre->gettypes(), 'erreurs' => $erreurs, 'valeurs' => $valeurs]);
			return;
		}

		$id=$chambre->inserer(
			$numero,
			$nom,
			(int) $prix,
			$image,
			$ouverte,
			$maintenance,
			(int) $type,
			(int) $personnes,
			(int) $lits,
			$superficie === '' ? null : (int) $superficie,
			(int) $numero[0],
			$description
		);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'creation', 'chambre', $id, $numero . ' ' . $nom);

		$_SESSION['succes']='La chambre ' . $numero . ' « ' . $nom . ' » a été ajoutée.';
		Flight::redirect('/chambres');
	}
}
