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
                SELECT numero, nom, MIN(prix) AS prix, image, type, nbr_personne, superficie, description
                FROM v_chambre_detail
                WHERE supprime_le IS NULL AND ouverte = 1 AND maintenance = 0 AND type_supprime_le IS NULL
                GROUP BY id_type
                ORDER BY prix ASC
            ");

            return $stmt->fetchAll();
        }

        public function gettoutesleschambres($limite, $decalage){
            $stmt=$this->db->prepare("
                SELECT c.numero, c.nom, c.prix, c.image, c.ouverte, c.maintenance,
                       t.nom AS type, d.nbr_personne, d.nbr_lit, d.superficie, d.etage, d.description,
                       c.id,
                       (SELECT COUNT(*)
                        FROM detail_reservation dr
                        JOIN reservation r ON r.id = dr.id_reservation
                        WHERE dr.id_chambre = c.id AND r.supprime_le IS NULL
                              AND r.statut IN ('en_attente', 'confirmee', 'en_cours')
                              AND r.date_depart > date('now')) AS reservations_actives
                FROM chambre c
                JOIN detail_chambre d ON d.id_chambre = c.id
                JOIN type t ON t.id = d.id_type
                WHERE c.supprime_le IS NULL
                ORDER BY c.numero ASC
                LIMIT ? OFFSET ?
            ");
            $stmt->bindValue(1, (int) $limite, \PDO::PARAM_INT);
            $stmt->bindValue(2, (int) $decalage, \PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll();
        }

        public function getchambreparid($id){
            $stmt=$this->db->prepare("
                SELECT c.id, c.numero, c.nom, c.prix, c.image, c.ouverte, c.maintenance, c.modifie_le,
                       t.nom AS type, t.description AS description_type,
                       d.nbr_personne, d.nbr_lit, d.superficie, d.etage, d.description
                FROM chambre c
                JOIN detail_chambre d ON d.id_chambre = c.id
                JOIN type t ON t.id = d.id_type
                WHERE c.id = ? AND c.supprime_le IS NULL
            ");
            $stmt->execute([(int) $id]);

            return $stmt->fetch();
        }

        public function getreservationschambre($id, $dateDebut, $dateFin){
            $stmt=$this->db->prepare("
                SELECT r.date_arrivee, r.date_depart, r.statut
                FROM reservation r
                JOIN detail_reservation dr ON dr.id_reservation = r.id
                WHERE dr.id_chambre = ? AND r.supprime_le IS NULL AND r.statut != 'annulee'
                      AND r.date_arrivee < ? AND r.date_depart > ?
                ORDER BY r.date_arrivee ASC
            ");
            $stmt->execute([(int) $id, $dateFin, $dateDebut]);

            return $stmt->fetchAll();
        }

        public function getchambreparsuppression($id){
            $stmt=$this->db->prepare("
                SELECT id, numero, nom
                FROM chambre
                WHERE id = ? AND supprime_le IS NULL
            ");
            $stmt->execute([(int) $id]);

            return $stmt->fetch();
        }

        public function compterreservationsactives($id){
            $stmt=$this->db->prepare("
                SELECT COUNT(*) AS total
                FROM detail_reservation dr
                JOIN reservation r ON r.id = dr.id_reservation
                WHERE dr.id_chambre = ? AND r.supprime_le IS NULL
                      AND r.statut IN ('en_attente', 'confirmee', 'en_cours')
                      AND r.date_depart > date('now')
            ");
            $stmt->execute([(int) $id]);

            return (int) $stmt->fetch()['total'];
        }

        public function supprimerchambre($id, $idUtilisateur){
            $stmt=$this->db->prepare("
                UPDATE chambre
                SET supprime_le = datetime('now'), supprime_par = ?, modifie_le = datetime('now')
                WHERE id = ? AND supprime_le IS NULL
                      AND NOT EXISTS (
                          SELECT 1
                          FROM detail_reservation dr
                          JOIN reservation r ON r.id = dr.id_reservation
                          WHERE dr.id_chambre = chambre.id AND r.supprime_le IS NULL
                                AND r.statut IN ('en_attente', 'confirmee', 'en_cours')
                                AND r.date_depart > date('now')
                      )
            ");
            $stmt->execute([(int) $idUtilisateur, (int) $id]);

            return $stmt->rowCount() > 0;
        }

        public function comptertoutesleschambres(){
            $stmt=$this->db->query("
                SELECT COUNT(*) AS total
                FROM chambre c
                JOIN detail_chambre d ON d.id_chambre = c.id
                JOIN type t ON t.id = d.id_type
                WHERE c.supprime_le IS NULL
            ");

            return (int) $stmt->fetch()['total'];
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
                SELECT id, numero, nom, prix, image, type, nbr_personne, superficie
                FROM v_chambre_detail
                WHERE supprime_le IS NULL AND ouverte = 1 AND maintenance = 0
                ORDER BY numero ASC
            ");

            return $stmt->fetchAll();
        }

        public function getchambresreservablesparids($ids){
            if (empty($ids)) {
                return [];
            }
            $marques=implode(',', array_fill(0, count($ids), '?'));
            $stmt=$this->db->prepare("
                SELECT id, nom, prix, nbr_personne
                FROM v_chambre_detail
                WHERE id IN ($marques) AND supprime_le IS NULL AND ouverte = 1 AND maintenance = 0
            ");
            $stmt->execute(array_values($ids));

            return $stmt->fetchAll();
        }

        public function getchambre($id){
            $stmt=$this->db->prepare("
                SELECT id, numero, nom, prix, image, ouverte, maintenance,
                       id_type, nbr_personne, nbr_lit, superficie, etage, description
                FROM v_chambre_detail
                WHERE id = ? AND supprime_le IS NULL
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
