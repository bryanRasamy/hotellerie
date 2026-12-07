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
    }
