<?php
    namespace app\models;

    use Flight;

    class ChambreModel{
        private $db;

        public function __construct($db){
            $this->db = $db;
        }

        public function getchambresvitrine(){
            $stmt=$this->db->query("
                SELECT c.numero, c.nom, MIN(c.prix) AS prix, c.image, t.nom AS type, d.nbr_personne, d.superficie, d.description
                FROM chambre c
                JOIN detail_chambre d ON d.id_chambre = c.id
                JOIN type t ON t.id = d.id_type
                WHERE c.supprime_le IS NULL AND c.ouverte = 1 AND c.maintenance = 0 AND t.supprime_le IS NULL
                GROUP BY t.id
                ORDER BY prix ASC
            ");

            return $stmt->fetchAll();
        }

        public function compterchambresouvertes(){
            $stmt=$this->db->query("SELECT COUNT(*) AS total FROM chambre WHERE supprime_le IS NULL AND ouverte = 1");

            return $stmt->fetch()['total'];
        }

        public function gettypes(){
            $stmt=$this->db->query("SELECT id, nom, description FROM type WHERE supprime_le IS NULL ORDER BY nom ASC");

            return $stmt->fetchAll();
        }

        public function typeexiste($id_type){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM type WHERE id = ? AND supprime_le IS NULL");
            $stmt->execute([$id_type]);

            return $stmt->fetch()['total'] > 0;
        }

        public function numeroexiste($numero){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM chambre WHERE numero = ? AND supprime_le IS NULL");
            $stmt->execute([$numero]);

            return $stmt->fetch()['total'] > 0;
        }

        public function nomexiste($nom){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM chambre WHERE LOWER(nom) = LOWER(?) AND supprime_le IS NULL");
            $stmt->execute([$nom]);

            return $stmt->fetch()['total'] > 0;
        }

        public function inserer($numero, $nom, $prix, $image, $ouverte, $maintenance, $id_type, $nbr_personne, $nbr_lit, $superficie, $etage, $description){
            $this->db->beginTransaction();
            try {
                $stmt=$this->db->prepare("
                    INSERT INTO chambre (numero, nom, prix, image, ouverte, maintenance)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$numero, $nom, $prix, $image, $ouverte, $maintenance]);
                $id=(int) $this->db->lastInsertId();

                $stmt=$this->db->prepare("
                    INSERT INTO detail_chambre (id_chambre, id_type, nbr_personne, nbr_lit, superficie, etage, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$id, $id_type, $nbr_personne, $nbr_lit, $superficie, $etage, $description]);

                $this->db->commit();
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }

            return $id;
        }
    }
