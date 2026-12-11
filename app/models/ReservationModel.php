<?php
    namespace app\models;

    use Flight;

    class ReservationModel{
        private $db;

        public function __construct($db){
            $this->db = $db;
        }

        public function getperiodesoccupees($id_exclu = 0){
            $stmt=$this->db->prepare("
                SELECT id_chambre, date_arrivee, date_depart
                FROM v_reservation_chambre
                WHERE supprime_le IS NULL AND statut <> 'annulee' AND date_depart > date('now')
                AND id_reservation <> ?
                ORDER BY date_arrivee ASC, id_chambre ASC
            ");
            $stmt->execute([$id_exclu]);

            $periodes=[];
            foreach ($stmt->fetchAll() as $ligne) {
                $periodes[$ligne['id_chambre']][]=$ligne['date_arrivee'] . '|' . $ligne['date_depart'];
            }
            return $periodes;
        }

        public function getchambresindisponibles($ids_chambre, $arrivee, $depart, $id_exclu = 0){
            if (empty($ids_chambre)) {
                return [];
            }
            $marques=implode(',', array_fill(0, count($ids_chambre), '?'));
            $stmt=$this->db->prepare("
                SELECT DISTINCT nom
                FROM v_reservation_chambre
                WHERE id_chambre IN ($marques)
                AND supprime_le IS NULL AND statut <> 'annulee'
                AND date_arrivee < ? AND date_depart > ?
                AND id_reservation <> ?
                ORDER BY nom ASC
            ");
            $stmt->execute(array_merge($ids_chambre, [$depart, $arrivee, $id_exclu]));

            return array_column($stmt->fetchAll(), 'nom');
        }

        private function prochainereference(){
            $annee=date('Y');
            $stmt=$this->db->prepare("
                SELECT MAX(CAST(SUBSTR(reference, 10) AS INTEGER)) AS dernier
                FROM reservation
                WHERE reference LIKE ?
            ");
            $stmt->execute(['RES-' . $annee . '-%']);
            $dernier=(int) $stmt->fetch()['dernier'];

            return 'RES-' . $annee . '-' . str_pad((string) ($dernier + 1), 4, '0', STR_PAD_LEFT);
        }

        public function inserer($id_client, $id_utilisateur, $arrivee, $depart, $nbr_personne, $statut, $canal, $acompte, $notes, $chambres){
            $this->db->beginTransaction();
            try {
                $reference=$this->prochainereference();
                $stmt=$this->db->prepare("
                    INSERT INTO reservation (reference, id_client, id_utilisateur, date_arrivee, date_depart, nbr_personne, statut, canal, acompte, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$reference, $id_client, $id_utilisateur, $arrivee, $depart, $nbr_personne, $statut, $canal, $acompte, $notes]);
                $id=(int) $this->db->lastInsertId();

                $stmt=$this->db->prepare("INSERT INTO detail_reservation (id_reservation, id_chambre, prix_nuit) VALUES (?, ?, ?)");
                foreach ($chambres as $chambre) {
                    $stmt->execute([$id, $chambre['id'], $chambre['prix']]);
                }

                $this->db->commit();
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }

            return ['id' => $id, 'reference' => $reference];
        }

        public function getprixlignes($id_reservation){
            $stmt=$this->db->prepare("SELECT id_chambre, prix_nuit FROM detail_reservation WHERE id_reservation = ?");
            $stmt->execute([$id_reservation]);

            return array_column($stmt->fetchAll(), 'prix_nuit', 'id_chambre');
        }

        public function modifier($id, $id_client, $arrivee, $depart, $nbr_personne, $statut, $canal, $acompte, $notes, $chambres){
            $this->db->beginTransaction();
            try {
                $stmt=$this->db->prepare("
                    UPDATE reservation
                    SET id_client = ?, date_arrivee = ?, date_depart = ?, nbr_personne = ?, statut = ?, canal = ?, acompte = ?, notes = ?, modifie_le = datetime('now')
                    WHERE id = ? AND supprime_le IS NULL
                ");
                $stmt->execute([$id_client, $arrivee, $depart, $nbr_personne, $statut, $canal, $acompte, $notes, $id]);

                $stmt=$this->db->prepare("DELETE FROM detail_reservation WHERE id_reservation = ?");
                $stmt->execute([$id]);

                $stmt=$this->db->prepare("INSERT INTO detail_reservation (id_reservation, id_chambre, prix_nuit) VALUES (?, ?, ?)");
                foreach ($chambres as $chambre) {
                    $stmt->execute([$id, $chambre['id'], $chambre['prix']]);
                }

                $this->db->commit();
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        }

        public function changerstatut($id, $ancien, $nouveau){
            $stmt=$this->db->prepare("
                UPDATE reservation
                SET statut = ?, modifie_le = datetime('now')
                WHERE id = ? AND statut = ? AND supprime_le IS NULL
            ");
            $stmt->execute([$nouveau, $id, $ancien]);

            return $stmt->rowCount() === 1;
        }

        private function conditions($filtres, $avecstatut = true){
            $where=['r.supprime_le IS NULL'];
            $params=[];
            if ($avecstatut && $filtres['statut'] !== '') {
                $where[]='r.statut = ?';
                $params[]=$filtres['statut'];
            }
            if ($filtres['q'] !== '') {
                $recherche='%' . $filtres['q'] . '%';
                $where[]="(r.reference LIKE ? OR (r.client_prenom || ' ' || r.client_nom) LIKE ? OR (r.client_nom || ' ' || r.client_prenom) LIKE ?)";
                array_push($params, $recherche, $recherche, $recherche);
            }
            if ($filtres['mois'] !== '') {
                $where[]="strftime('%Y-%m', r.date_arrivee) = ?";
                $params[]=$filtres['mois'];
            }
            if ($filtres['type'] !== '') {
                $where[]='EXISTS (SELECT 1 FROM v_reservation_chambre vrc WHERE vrc.id_reservation = r.id AND vrc.id_type = ?)';
                $params[]=(int) $filtres['type'];
            }
            return [implode(' AND ', $where), $params];
        }

        public function compter($filtres){
            [$where, $params]=$this->conditions($filtres);
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM v_reservation_complete r WHERE $where");
            $stmt->execute($params);

            return (int) $stmt->fetch()['total'];
        }

        public function compterparstatut($filtres){
            [$where, $params]=$this->conditions($filtres, false);
            $stmt=$this->db->prepare("SELECT r.statut, COUNT(*) AS total FROM v_reservation_complete r WHERE $where GROUP BY r.statut");
            $stmt->execute($params);

            return array_column($stmt->fetchAll(), 'total', 'statut');
        }

        public function lister($filtres, $tri, $sens, $limite, $decalage){
            $colonnes=[
                'reference' => ['r.reference'],
                'client' => ['r.client_nom', 'r.client_prenom'],
                'sejour' => ['r.date_arrivee'],
                'montant' => ['montant']
            ];
            $sens=$sens === 'asc' ? 'ASC' : 'DESC';
            $ordre=implode(', ', array_map(function ($colonne) use ($sens) { return $colonne . ' ' . $sens; }, $colonnes[$tri] ?? $colonnes['sejour']));

            [$where, $params]=$this->conditions($filtres);
            $stmt=$this->db->prepare("
                SELECT r.*
                FROM v_reservation_complete r
                WHERE $where
                ORDER BY $ordre, r.id DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute(array_merge($params, [$limite, $decalage]));

            return $stmt->fetchAll();
        }

        public function compterreservations(){
            $stmt=$this->db->query("SELECT COUNT(*) AS total FROM reservation WHERE supprime_le IS NULL");

            return (int) $stmt->fetch()['total'];
        }

        public function getreservationsdujour(){
            $stmt=$this->db->query("
                SELECT id, reference, date_reservation, statut, client_nom, client_prenom, montant
                FROM v_reservation_complete
                WHERE supprime_le IS NULL AND date(date_reservation) = date('now')
                ORDER BY date_reservation DESC, id DESC
            ");

            return $stmt->fetchAll();
        }

        private function bornesdumois($mois){
            $debut=\DateTimeImmutable::createFromFormat('!Y-m', $mois);
            if (!$debut || $debut->format('Y-m') !== $mois) {
                throw new \InvalidArgumentException('Le mois doit être au format AAAA-MM.');
            }

            return [$debut->format('Y-m-d'), $debut->modify('+1 month')->format('Y-m-d')];
        }

        public function getreservationsdumois($mois){
            [$debut, $fin]=$this->bornesdumois($mois);
            $stmt=$this->db->prepare("
                SELECT id, reference, date_reservation, statut, client_nom, client_prenom, montant
                FROM v_reservation_complete
                WHERE supprime_le IS NULL AND date_reservation >= ? AND date_reservation < ?
                ORDER BY date_reservation DESC, id DESC
            ");
            $stmt->execute([$debut, $fin]);

            return $stmt->fetchAll();
        }

        public function getencaissementsdujour(){
            $stmt=$this->db->query("
                SELECT COALESCE(SUM(acompte), 0) AS total
                FROM reservation
                WHERE supprime_le IS NULL AND date(date_reservation) = date('now')
            ");

            return (int) $stmt->fetch()['total'];
        }

        public function getchiffresdumois($mois){
            [$debut, $fin]=$this->bornesdumois($mois);
            $stmt=$this->db->prepare("
                SELECT COUNT(*) AS sejours, COALESCE(SUM(montant), 0) AS chiffre_affaires, COALESCE(SUM(acompte), 0) AS acomptes
                FROM v_reservation_complete
                WHERE supprime_le IS NULL AND statut <> 'annulee' AND date_arrivee >= ? AND date_arrivee < ?
            ");
            $stmt->execute([$debut, $fin]);

            return $stmt->fetch();
        }

        public function getchiffresparjourdumois($mois){
            [$debut, $fin]=$this->bornesdumois($mois);
            $stmt=$this->db->prepare("
                SELECT date(date_arrivee) AS jour, SUM(montant) AS chiffre_affaires, SUM(acompte) AS acomptes
                FROM v_reservation_complete
                WHERE supprime_le IS NULL AND statut <> 'annulee' AND date_arrivee >= ? AND date_arrivee < ?
                GROUP BY date(date_arrivee)
                ORDER BY jour ASC
            ");
            $stmt->execute([$debut, $fin]);

            return $stmt->fetchAll();
        }

        public function getreservation($id){
            $stmt=$this->db->prepare("SELECT * FROM v_reservation_complete WHERE id = ? AND supprime_le IS NULL");
            $stmt->execute([$id]);

            return $stmt->fetch();
        }

        public function getchambresreservees($id_reservation){
            $stmt=$this->db->prepare("
                SELECT id_chambre, numero, nom, type, prix_nuit, nuits, sous_total
                FROM v_reservation_chambre
                WHERE id_reservation = ?
                ORDER BY numero ASC
            ");
            $stmt->execute([$id_reservation]);

            return $stmt->fetchAll();
        }

        public function compterreservationsclient($id_client){
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM reservation WHERE id_client = ? AND supprime_le IS NULL AND statut <> 'annulee'");
            $stmt->execute([$id_client]);

            return (int) $stmt->fetch()['total'];
        }

        public function getreservationsclient($id_client){
            $stmt=$this->db->prepare("
                SELECT id, reference, date_arrivee, date_depart, nuits, montant, statut, chambres
                FROM v_reservation_complete
                WHERE id_client = ? AND supprime_le IS NULL
                ORDER BY date_arrivee DESC, id DESC
            ");
            $stmt->execute([$id_client]);

            return $stmt->fetchAll();
        }

        public function supprimer($id, $id_utilisateur){
            $stmt=$this->db->prepare("
                UPDATE reservation
                SET supprime_le = datetime('now'), supprime_par = ?
                WHERE id = ? AND supprime_le IS NULL AND statut = 'annulee'
            ");
            $stmt->execute([$id_utilisateur, $id]);

            return $stmt->rowCount() > 0;
        }

        public function getreservationsupprimee($id){
            $stmt=$this->db->prepare("
                SELECT r.id, r.reference, r.statut, cl.prenom AS client_prenom, cl.nom AS client_nom, cl.supprime_le AS client_supprime_le
                FROM reservation r
                JOIN client cl ON cl.id = r.id_client
                WHERE r.id = ? AND r.supprime_le IS NOT NULL
            ");
            $stmt->execute([$id]);

            return $stmt->fetch();
        }

        public function restaurer($id){
            $stmt=$this->db->prepare("
                UPDATE reservation
                SET supprime_le = NULL, supprime_par = NULL
                WHERE id = ? AND supprime_le IS NOT NULL
                      AND id_client IN (SELECT id FROM client WHERE supprime_le IS NULL)
            ");
            $stmt->execute([$id]);

            return $stmt->rowCount() > 0;
        }

        public function supprimerdefinitivement($id){
            $stmt=$this->db->prepare("DELETE FROM reservation WHERE id = ? AND supprime_le IS NOT NULL");
            $stmt->execute([$id]);

            return $stmt->rowCount() > 0;
        }
    }
