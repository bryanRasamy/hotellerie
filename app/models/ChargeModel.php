<?php

namespace app\models;

class ChargeModel {

	private $db;

	public function __construct($db) {
		$this->db = $db;
	}

	public function ajouter($libelle, $montant, $idutilisateur) {
		$stmt=$this->db->prepare("
			INSERT INTO charge (libelle, montant, cree_par)
			VALUES (?, ?, ?)
		");
		$stmt->execute([$libelle, $montant, $idutilisateur]);

		return (int) $this->db->lastInsertId();
	}

	public function getchargesdujour() {
		$stmt=$this->db->query("
			SELECT id, libelle, montant, date_charge
			FROM charge
			WHERE date(date_charge) = date('now')
			ORDER BY date_charge DESC, id DESC
		");

		return $stmt->fetchAll();
	}

	private function bornesdumois($mois) {
		$debut=\DateTimeImmutable::createFromFormat('!Y-m', $mois);
		if (!$debut || $debut->format('Y-m') !== $mois) {
			throw new \InvalidArgumentException('Le mois doit être au format AAAA-MM.');
		}

		return [$debut->format('Y-m-d'), $debut->modify('+1 month')->format('Y-m-d')];
	}

	public function getchargesdumois($mois) {
		[$debut, $fin]=$this->bornesdumois($mois);
		$stmt=$this->db->prepare("
			SELECT id, libelle, montant, date_charge
			FROM charge
			WHERE date_charge >= ? AND date_charge < ?
			ORDER BY date_charge DESC, id DESC
		");
		$stmt->execute([$debut, $fin]);

		return $stmt->fetchAll();
	}

	public function totaldujour() {
		$stmt=$this->db->query("
			SELECT COALESCE(SUM(montant), 0) AS total
			FROM charge
			WHERE date(date_charge) = date('now')
		");

		return (int) $stmt->fetch()['total'];
	}

	public function totaldumois($mois) {
		[$debut, $fin]=$this->bornesdumois($mois);
		$stmt=$this->db->prepare("
			SELECT COALESCE(SUM(montant), 0) AS total
			FROM charge
			WHERE date_charge >= ? AND date_charge < ?
		");
		$stmt->execute([$debut, $fin]);

		return (int) $stmt->fetch()['total'];
	}

	public function getchargesparjourdumois($mois) {
		[$debut, $fin]=$this->bornesdumois($mois);
		$stmt=$this->db->prepare("
			SELECT date(date_charge) AS jour, SUM(montant) AS total
			FROM charge
			WHERE date_charge >= ? AND date_charge < ?
			GROUP BY date(date_charge)
			ORDER BY jour ASC
		");
		$stmt->execute([$debut, $fin]);

		return $stmt->fetchAll();
	}
}
