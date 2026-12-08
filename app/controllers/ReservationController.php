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
	const STATUTS = [
		'en_attente' => ['libelle' => 'En attente', 'onglet' => 'En attente', 'classe' => 'bg-warning-subtle text-warning-emphasis', 'icone' => 'bi-hourglass-split'],
		'confirmee' => ['libelle' => 'Confirmée', 'onglet' => 'Confirmées', 'classe' => 'bg-success-subtle text-success-emphasis', 'icone' => 'bi-check-circle'],
		'en_cours' => ['libelle' => 'En cours', 'onglet' => 'En cours', 'classe' => 'text-bg-primary', 'icone' => 'bi-door-open'],
		'terminee' => ['libelle' => 'Terminée', 'onglet' => 'Terminées', 'classe' => 'bg-secondary-subtle text-secondary-emphasis', 'icone' => 'bi-flag'],
		'annulee' => ['libelle' => 'Annulée', 'onglet' => 'Annulées', 'classe' => 'bg-danger-subtle text-danger-emphasis', 'icone' => 'bi-x-circle']
	];
	const TRIS = ['reference', 'client', 'sejour', 'montant'];
	const PAR_PAGE = [10, 25, 50];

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

	public function lister() {
		$requete=Flight::request()->query;
		$chambremodel=new ChambreModel($this->app->db());
		$reservationmodel=new ReservationModel($this->app->db());
		$types=array_column($chambremodel->gettypes(), 'nom', 'id');

		$statut=(string) $requete->statut;
		$q=mb_substr(trim((string) $requete->q), 0, 100);
		$mois=(string) $requete->mois;
		$type=(string) $requete->type;
		$tri=(string) $requete->tri;
		$sens=(string) $requete->sens;
		$par=(int) $requete->par;

		$filtres=[
			'statut' => array_key_exists($statut, self::STATUTS) ? $statut : '',
			'q' => $q,
			'mois' => preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $mois) ? $mois : '',
			'type' => isset($types[(int) $type]) ? (string) (int) $type : ''
		];
		$tri=in_array($tri, self::TRIS, true) ? $tri : 'sejour';
		$sens=$sens === 'asc' ? 'asc' : 'desc';
		$par=in_array($par, self::PAR_PAGE, true) ? $par : self::PAR_PAGE[0];

		$total=$reservationmodel->compter($filtres);
		$pages=max(1, (int) ceil($total / $par));
		$page=$this->entier((string) $requete->page, 1, PHP_INT_MAX) ?: 1;
		$page=min($page, $pages);

		$parametres=array_filter($filtres + [
			'tri' => $tri === 'sejour' ? '' : $tri,
			'sens' => $sens === 'desc' ? '' : $sens,
			'par' => $par === self::PAR_PAGE[0] ? '' : (string) $par,
			'page' => $page === 1 ? '' : (string) $page
		], function ($valeur) { return $valeur !== ''; });

		Flight::render('reservations',[
			'reservations' => $reservationmodel->lister($filtres, $tri, $sens, $par, ($page - 1) * $par),
			'comptes' => $reservationmodel->compterparstatut($filtres),
			'totalreservations' => $reservationmodel->compterreservations(),
			'total' => $total,
			'page' => $page,
			'pages' => $pages,
			'par' => $par,
			'parpage' => self::PAR_PAGE,
			'filtres' => $filtres,
			'tri' => $tri,
			'sens' => $sens,
			'parametres' => $parametres,
			'types' => $types,
			'statuts' => self::STATUTS,
			'succes' => $this->lireflash()
		]);
	}

	public function detail($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Flight::notFound();
			return;
		}

		$journal=new JournalModel($this->app->db());

		Flight::render('reservation-detail',[
			'reservation' => $reservation,
			'chambres' => $reservationmodel->getchambresreservees((int) $reservation['id']),
			'sejoursclient' => $reservationmodel->compterreservationsclient((int) $reservation['id_client']),
			'historique' => $journal->gethistorique('reservation', (int) $reservation['id']),
			'statut' => self::STATUTS[$reservation['statut']],
			'canal' => self::CANAUX[$reservation['canal']] ?? $reservation['canal'],
			'tauxacompte' => self::TAUX_ACOMPTE,
			'succes' => $this->lireflash()
		]);
	}

	public function afficherajout() {
		$chambre=(string) Flight::request()->query->chambre;
		$this->afficherformulaire([], [
			'client' => (string) Flight::request()->query->client,
			'arrivee' => date('Y-m-d'),
			'depart' => date('Y-m-d', strtotime('+1 day')),
			'personnes' => 1,
			'canal' => 'comptoir',
			'chambres' => ctype_digit($chambre) ? [$chambre] : []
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
		Flight::redirect('/reservations/' . $resultat['id']);
	}
}
