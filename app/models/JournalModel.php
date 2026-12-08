<?php
    namespace app\models;

    use Flight;

    class JournalModel{
        private $db;

        public function __construct($db){
            $this->db = $db;
        }

        public function ajouter($id_utilisateur, $action, $entite, $id_entite, $libelle, $detail = ''){
            $stmt=$this->db->prepare("
                INSERT INTO journal (id_utilisateur, action, entite, id_entite, libelle, detail, adresse_ip)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$id_utilisateur, $action, $entite, $id_entite, $libelle, $detail, (string) Flight::request()->ip]);
        }

        public function gethistorique($entite, $id_entite){
            $stmt=$this->db->prepare("
                SELECT j.action, j.libelle, j.detail, j.cree_le, u.prenom, u.nom
                FROM journal j
                LEFT JOIN utilisateur u ON u.id = j.id_utilisateur
                WHERE j.entite = ? AND j.id_entite = ?
                ORDER BY j.cree_le DESC, j.id DESC
            ");
            $stmt->execute([$entite, $id_entite]);

            return $stmt->fetchAll();
        }
    }
