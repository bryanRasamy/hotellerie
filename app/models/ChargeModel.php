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

	public function totaldujour() {
		$stmt=$this->db->query("
			SELECT COALESCE(SUM(montant), 0) AS total
			FROM charge
			WHERE date(date_charge) = date('now')
		");

		return (int) $stmt->fetch()['total'];
	}
}
