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
                SELECT id, numero, nom, MIN(prix) AS prix, image, type, nbr_personne, superficie, description
                FROM v_chambre_detail
                WHERE supprime_le IS NULL AND ouverte = 1 AND maintenance = 0 AND type_supprime_le IS NULL
                GROUP BY id_type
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
                SELECT id, numero, nom, prix, image, ouverte, maintenance, modifie_le,
                       id_type, type, type_description, nbr_personne, nbr_lit, superficie, etage, description,
                       occupee, reservations_actives
                FROM v_chambre_etat
                WHERE id = ? AND supprime_le IS NULL
            ");
            $stmt->execute([$id]);

            return $stmt->fetch();
        }

        public function compterchambres(){
            $stmt=$this->db->query("
                SELECT COUNT(*) AS total,
                       COALESCE(SUM(ouverte = 1 AND maintenance = 0 AND occupee = 0), 0) AS disponibles,
                       COALESCE(SUM(occupee), 0) AS occupees,
                       COALESCE(SUM(maintenance), 0) AS maintenance,
                       COALESCE(ROUND(AVG(prix)), 0) AS prix_moyen
                FROM v_chambre_etat
                WHERE supprime_le IS NULL
            ");

            return $stmt->fetch();
        }

        private function conditions($filtres){
            $where=['supprime_le IS NULL'];
            $params=[];
            if ($filtres['arrivee'] !== '') {
                $where[]="ouverte = 1 AND maintenance = 0 AND id NOT IN (
                    SELECT id_chambre FROM v_reservation_chambre
                    WHERE supprime_le IS NULL AND statut <> 'annulee' AND date_arrivee < ? AND date_depart > ?
                )";
                $params[]=$filtres['depart'];
                $params[]=$filtres['arrivee'];
            }
            if ($filtres['personnes'] !== '') {
                $where[]='nbr_personne >= ?';
                $params[]=(int) $filtres['personnes'];
            }
            if ($filtres['q'] !== '') {
                $where[]='(nom LIKE ? OR numero LIKE ?)';
                $params[]='%' . $filtres['q'] . '%';
                $params[]=$filtres['q'] . '%';
            }
            if ($filtres['type'] !== '') {
                $where[]='id_type = ?';
                $params[]=(int) $filtres['type'];
            }
            $statuts=[
                'libre' => 'ouverte = 1 AND maintenance = 0 AND occupee = 0',
                'occupee' => 'ouverte = 1 AND maintenance = 0 AND occupee = 1',
                'maintenance' => 'maintenance = 1',
                'fermee' => 'ouverte = 0 AND maintenance = 0'
            ];
            if (isset($statuts[$filtres['statut']])) {
                $where[]=$statuts[$filtres['statut']];
            }

            return [implode(' AND ', $where), $params];
        }

        public function compter($filtres){
            [$where, $params]=$this->conditions($filtres);
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM v_chambre_etat WHERE $where");
            $stmt->execute($params);

            return (int) $stmt->fetch()['total'];
        }

        public function lister($filtres, $limite, $decalage){
            $ordres=[
                'numero' => 'numero ASC',
                'prix_asc' => 'prix ASC, numero ASC',
                'prix_desc' => 'prix DESC, numero ASC',
                'capacite' => 'nbr_personne DESC, prix ASC, numero ASC',
                'nom' => 'nom COLLATE NOCASE ASC, numero ASC'
            ];
            $ordre=$ordres[$filtres['tri']] ?? $ordres['numero'];

            [$where, $params]=$this->conditions($filtres);
            $stmt=$this->db->prepare("
                SELECT id, numero, nom, prix, image, ouverte, maintenance, type, nbr_personne, superficie, description,
                       occupee, reservations_actives
                FROM v_chambre_etat
                WHERE $where
                ORDER BY $ordre
                LIMIT ? OFFSET ?
            ");
            $stmt->execute(array_merge($params, [$limite, $decalage]));

            return $stmt->fetchAll();
        }

        public function getoccupations($id, $debut, $fin){
            $stmt=$this->db->prepare("
                SELECT date_arrivee, date_depart
                FROM v_reservation_chambre
                WHERE id_chambre = ? AND supprime_le IS NULL AND statut <> 'annulee'
                      AND date_arrivee < ? AND date_depart > ?
            ");
            $stmt->execute([$id, $fin, $debut]);

            return $stmt->fetchAll();
        }

        public function getprochainesreservations($id, $limite){
            $stmt=$this->db->prepare("
                SELECT r.id, r.reference, r.client_prenom, r.client_nom, r.date_arrivee, r.date_depart, r.statut
                FROM v_reservation_chambre vrc
                JOIN v_reservation_complete r ON r.id = vrc.id_reservation
                WHERE vrc.id_chambre = ? AND vrc.supprime_le IS NULL
                      AND vrc.statut IN ('en_attente', 'confirmee', 'en_cours')
                      AND vrc.date_depart > date('now', 'localtime')
                ORDER BY vrc.date_arrivee ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, $id, \PDO::PARAM_INT);
            $stmt->bindValue(2, $limite, \PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll();
        }

        public function supprimer($id, $id_utilisateur){
            $stmt=$this->db->prepare("
                UPDATE chambre
                SET supprime_le = datetime('now'), supprime_par = ?
                WHERE id = ? AND supprime_le IS NULL
                      AND id IN (SELECT id FROM v_chambre_etat WHERE reservations_actives = 0)
            ");
            $stmt->execute([$id_utilisateur, $id]);

            return $stmt->rowCount() > 0;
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

        public function getchambresupprimee($id){
            $stmt=$this->db->prepare("
                SELECT id, numero, nom, image, type, type_supprime_le
                FROM v_chambre_detail
                WHERE id = ? AND supprime_le IS NOT NULL
            ");
            $stmt->execute([$id]);

            return $stmt->fetch();
        }

        public function restaurer($id){
            $stmt=$this->db->prepare("
                UPDATE chambre
                SET supprime_le = NULL, supprime_par = NULL
                WHERE id = ? AND supprime_le IS NOT NULL
                      AND NOT EXISTS (
                          SELECT 1 FROM chambre c2
                          WHERE c2.supprime_le IS NULL AND (c2.numero = chambre.numero OR LOWER(c2.nom) = LOWER(chambre.nom))
                      )
                      AND id IN (SELECT id FROM v_chambre_detail WHERE type_supprime_le IS NULL)
            ");
            $stmt->execute([$id]);

            return $stmt->rowCount() > 0;
        }

        public function compterlignesreservation($id){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM detail_reservation WHERE id_chambre = ?");
            $stmt->execute([$id]);

            return (int) $stmt->fetch()['total'];
        }

        public function supprimerdefinitivement($id){
            $stmt=$this->db->prepare("
                DELETE FROM chambre
                WHERE id = ? AND supprime_le IS NOT NULL
                      AND NOT EXISTS (SELECT 1 FROM detail_reservation dr WHERE dr.id_chambre = chambre.id)
            ");
            $stmt->execute([$id]);

            return $stmt->rowCount() > 0;
        }
    }
