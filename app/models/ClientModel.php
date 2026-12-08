<?php
    namespace app\models;

    use Flight;

    class ClientModel{
        private $db;

        public function __construct($db){
            $this->db = $db;
        }

        public function getclientspourselection(){
            $stmt=$this->db->query("
                SELECT id, civilite, nom, prenom, email, telephone
                FROM client
                WHERE supprime_le IS NULL
                ORDER BY nom ASC, prenom ASC
            ");

            return $stmt->fetchAll();
        }

        public function clientexiste($id){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM client WHERE id = ? AND supprime_le IS NULL");
            $stmt->execute([$id]);

            return $stmt->fetch()['total'] > 0;
        }

        public function emailexiste($email){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM client WHERE email = ? AND supprime_le IS NULL");
            $stmt->execute([$email]);

            return $stmt->fetch()['total'] > 0;
        }

        public function inserer($client, $cree_par){
            $stmt=$this->db->prepare("
                INSERT INTO client (civilite, nom, prenom, email, telephone, date_naissance, nationalite, type_piece, numero_piece, adresse, ville, pays, notes, cree_par)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $client['civilite'],
                $client['nom'],
                $client['prenom'],
                $client['email'],
                $client['telephone'],
                $client['naissance'] === '' ? null : $client['naissance'],
                $client['nationalite'],
                $client['piece'] === '' ? null : $client['piece'],
                $client['numero_piece'],
                $client['adresse'],
                $client['ville'],
                $client['pays'],
                $client['notes'],
                $cree_par
            ]);

            return (int) $this->db->lastInsertId();
        }
    }
