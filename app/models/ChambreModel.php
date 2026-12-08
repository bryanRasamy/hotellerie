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

        public function numeroexiste($numero, $id_exclu = 0){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM chambre WHERE numero = ? AND id <> ? AND supprime_le IS NULL");
            $stmt->execute([$numero, $id_exclu]);

            return $stmt->fetch()['total'] > 0;
        }

        public function nomexiste($nom, $id_exclu = 0){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM chambre WHERE LOWER(nom) = LOWER(?) AND id <> ? AND supprime_le IS NULL");
            $stmt->execute([$nom, $id_exclu]);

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

        public function getchambresreservables(){
            $stmt=$this->db->query("
                SELECT c.id, c.numero, c.nom, c.prix, c.image, t.nom AS type, d.nbr_personne, d.superficie
                FROM chambre c
                JOIN detail_chambre d ON d.id_chambre = c.id
                JOIN type t ON t.id = d.id_type
                WHERE c.supprime_le IS NULL AND c.ouverte = 1 AND c.maintenance = 0
                ORDER BY c.numero ASC
            ");

            return $stmt->fetchAll();
        }

        public function getchambresreservablesparids($ids){
            if (empty($ids)) {
                return [];
            }
            $marques=implode(',', array_fill(0, count($ids), '?'));
            $stmt=$this->db->prepare("
                SELECT c.id, c.nom, c.prix, d.nbr_personne
                FROM chambre c
                JOIN detail_chambre d ON d.id_chambre = c.id
                WHERE c.id IN ($marques) AND c.supprime_le IS NULL AND c.ouverte = 1 AND c.maintenance = 0
            ");
            $stmt->execute(array_values($ids));

            return $stmt->fetchAll();
        }

        public function getchambre($id){
            $stmt=$this->db->prepare("
                SELECT c.id, c.numero, c.nom, c.prix, c.image, c.ouverte, c.maintenance,
                       d.id_type, d.nbr_personne, d.nbr_lit, d.superficie, d.etage, d.description
                FROM chambre c
                JOIN detail_chambre d ON d.id_chambre = c.id
                WHERE c.id = ? AND c.supprime_le IS NULL
            ");
            $stmt->execute([$id]);

            return $stmt->fetch();
        }

        public function modifier($id, $numero, $nom, $prix, $image, $ouverte, $maintenance, $id_type, $nbr_personne, $nbr_lit, $superficie, $etage, $description){
            $this->db->beginTransaction();
            try {
                $stmt=$this->db->prepare("
                    UPDATE chambre
                    SET numero = ?, nom = ?, prix = ?, image = ?, ouverte = ?, maintenance = ?, modifie_le = datetime('now')
                    WHERE id = ?
                ");
                $stmt->execute([$numero, $nom, $prix, $image, $ouverte, $maintenance, $id]);

                $stmt=$this->db->prepare("
                    UPDATE detail_chambre
                    SET id_type = ?, nbr_personne = ?, nbr_lit = ?, superficie = ?, etage = ?, description = ?
                    WHERE id_chambre = ?
                ");
                $stmt->execute([$id_type, $nbr_personne, $nbr_lit, $superficie, $etage, $description, $id]);

                $this->db->commit();
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        }
    }
