<?php

namespace app\controllers;

use app\models\ChambreModel;
use app\models\ClientModel;
use app\models\JournalModel;
use app\models\ReservationModel;

use Flight;
use flight\Engine;

class ReservationController {

	protected Engine $app;

	const CANAUX = ['comptoir' => 'Comptoir', 'telephone' => 'Téléphone', 'email' => 'E-mail', 'agence' => 'Agence'];
	const MAX_PERSONNES = 20;
	const MAX_NUITS = 90;
	const TAUX_ACOMPTE = 0.3;

	public function __construct($app) {
		$this->app = $app;
	}

	private function entier($valeur, $min, $max) {
		return filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
	}

	private function date($valeur) {
		$date=\DateTime::createFromFormat('!Y-m-d', $valeur);
		if (!$date || $date->format('Y-m-d') !== $valeur) {
			return null;
		}
		return $date;
	}

	private function lireflash() {
		$message=$_SESSION['succes'] ?? null;
		unset($_SESSION['succes']);
		return $message;
	}

	private function afficherformulaire($erreurs, $valeurs, $succes = null) {
		$client=new ClientModel($this->app->db());
		$chambre=new ChambreModel($this->app->db());
		$reservation=new ReservationModel($this->app->db());

		Flight::render('reservation-form',[
			'clients' => $client->getclientspourselection(),
			'chambres' => $chambre->getchambresreservables(),
			'periodes' => $reservation->getperiodesoccupees(),
			'canaux' => self::CANAUX,
			'aujourdhui' => date('Y-m-d'),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
			'succes' => $succes
		]);
	}

	public function afficherajout() {
		$this->afficherformulaire([], [
			'client' => (string) Flight::request()->query->client,
			'arrivee' => date('Y-m-d'),
			'depart' => date('Y-m-d', strtotime('+1 day')),
			'personnes' => 1,
			'canal' => 'comptoir',
			'chambres' => []
		], $this->lireflash());
	}

	public function ajouter() {
		$donnees=Flight::request()->data;
		$id_client=(string) $donnees->client;
		$arrivee=trim((string) $donnees->arrivee);
		$depart=trim((string) $donnees->depart);
		$personnes=trim((string) $donnees->personnes);
		$canal=(string) $donnees->canal;
		$acompte=trim((string) $donnees->acompte);
		$notes=trim((string) $donnees->notes);
		$ids_chambre=is_array($donnees->chambres) ? $donnees->chambres : [];

		$clientmodel=new ClientModel($this->app->db());
		$chambremodel=new ChambreModel($this->app->db());
		$reservationmodel=new ReservationModel($this->app->db());

		$erreurs=[];
		if ($this->entier($id_client, 1, PHP_INT_MAX) === false || !$clientmodel->clientexiste((int) $id_client)) {
			$erreurs['client']='Choisissez le client qui réserve.';
		}

		$datearrivee=$this->date($arrivee);
		$datedepart=$this->date($depart);
		$aujourdhui=new \DateTime('today');
		if ($datearrivee === null) {
			$erreurs['arrivee']='Saisissez une date d\'arrivée valide.';
		} elseif ($datearrivee < $aujourdhui) {
			$erreurs['arrivee']='La date d\'arrivée ne peut pas être dans le passé.';
		}
		$nuits=0;
		if ($datedepart === null) {
			$erreurs['depart']='Saisissez une date de départ valide.';
		} elseif ($datearrivee !== null) {
			$nuits=(int) $datearrivee->diff($datedepart)->format('%r%a');
			if ($nuits < 1) {
				$erreurs['depart']='Le départ doit être au moins un jour après l\'arrivée.';
			} elseif ($nuits > self::MAX_NUITS) {
				$erreurs['depart']='Un séjour ne peut pas dépasser ' . self::MAX_NUITS . ' nuits.';
			}
		}

		if ($this->entier($personnes, 1, self::MAX_PERSONNES) === false) {
			$erreurs['personnes']='Entre 1 et ' . self::MAX_PERSONNES . ' personnes.';
		}

		$ids=[];
		foreach ($ids_chambre as $id) {
			if ($this->entier($id, 1, PHP_INT_MAX) !== false) {
				$ids[(int) $id]=(int) $id;
			}
		}
		$chambres=$chambremodel->getchambresreservablesparids($ids);
		if (empty($ids)) {
			$erreurs['chambres']='Choisissez au moins une chambre.';
		} elseif (count($chambres) !== count($ids) || count($ids) !== count($ids_chambre)) {
			$erreurs['chambres']='Une des chambres choisies n\'est plus proposée à la réservation.';
		} elseif (!isset($erreurs['arrivee']) && !isset($erreurs['depart'])) {
			$indisponibles=$reservationmodel->getchambresindisponibles(array_values($ids), $arrivee, $depart);
			if (!empty($indisponibles)) {
				$erreurs['chambres']='Déjà réservée(s) sur ces dates : ' . implode(', ', $indisponibles) . '.';
			}
		}
		$capacite=array_sum(array_column($chambres, 'nbr_personne'));
		if (!isset($erreurs['chambres']) && !isset($erreurs['personnes']) && $capacite < (int) $personnes) {
			$erreurs['chambres']='Les chambres choisies accueillent ' . $capacite . ' personne(s), pour ' . (int) $personnes . ' prévue(s). Ajoutez une chambre.';
		}

		if (!array_key_exists($canal, self::CANAUX)) {
			$erreurs['canal']='Choisissez un canal dans la liste.';
		}

		$total=array_sum(array_column($chambres, 'prix')) * max($nuits, 0);
		if ($acompte === '') {
			$acompte='0';
		}
		if ($this->entier($acompte, 0, PHP_INT_MAX) === false) {
			$erreurs['acompte']='L\'acompte est un montant positif en ariary.';
		} elseif ($total > 0 && (int) $acompte > $total) {
			$erreurs['acompte']='L\'acompte ne peut pas dépasser le total du séjour (' . number_format($total, 0, ',', ' ') . ' Ar).';
		}

		if (mb_strlen($notes) > 500) {
			$erreurs['notes']='Les notes ne doivent pas dépasser 500 caractères.';
		}

		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, [
				'client' => $id_client,
				'arrivee' => $arrivee,
				'depart' => $depart,
				'personnes' => $personnes,
				'canal' => $canal,
				'acompte' => $acompte === '0' ? '' : $acompte,
				'notes' => $notes,
				'chambres' => array_map('strval', $ids)
			]);
			return;
		}

		$statut=(int) $acompte >= $total * self::TAUX_ACOMPTE ? 'confirmee' : 'en_attente';
		$utilisateur=$_SESSION['utilisateur'];

		$resultat=$reservationmodel->inserer(
			(int) $id_client,
			$utilisateur['id'],
			$arrivee,
			$depart,
			(int) $personnes,
			$statut,
			$canal,
			(int) $acompte,
			$notes,
			$chambres
		);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($utilisateur['id'], 'creation', 'reservation', $resultat['id'], $resultat['reference'], $arrivee . ' → ' . $depart . ', ' . count($chambres) . ' chambre(s)');

		$_SESSION['succes']='La réservation ' . $resultat['reference'] . ' a été enregistrée' . ($statut === 'confirmee' ? ' et confirmée.' : '. Elle sera confirmée à réception d\'un acompte de 30 %.');
		Flight::redirect('/reservations');
	}
}
