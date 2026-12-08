<?php
    namespace app\models;

    use Flight;

    class ReservationModel{
        private $db;

        public function __construct($db){
            $this->db = $db;
        }

        public function getperiodesoccupees(){
            $stmt=$this->db->query("
                SELECT dr.id_chambre, r.date_arrivee, r.date_depart
                FROM detail_reservation dr
                JOIN reservation r ON r.id = dr.id_reservation
                WHERE r.supprime_le IS NULL AND r.statut <> 'annulee' AND r.date_depart > date('now')
                ORDER BY r.date_arrivee ASC
            ");

            $periodes=[];
            foreach ($stmt->fetchAll() as $ligne) {
                $periodes[$ligne['id_chambre']][]=$ligne['date_arrivee'] . '|' . $ligne['date_depart'];
            }
            return $periodes;
        }

        public function getchambresindisponibles($ids_chambre, $arrivee, $depart){
            if (empty($ids_chambre)) {
                return [];
            }
            $marques=implode(',', array_fill(0, count($ids_chambre), '?'));
            $stmt=$this->db->prepare("
                SELECT DISTINCT c.nom
                FROM detail_reservation dr
                JOIN reservation r ON r.id = dr.id_reservation
                JOIN chambre c ON c.id = dr.id_chambre
                WHERE dr.id_chambre IN ($marques)
                AND r.supprime_le IS NULL AND r.statut <> 'annulee'
                AND r.date_arrivee < ? AND r.date_depart > ?
                ORDER BY c.nom ASC
            ");
            $stmt->execute(array_merge($ids_chambre, [$depart, $arrivee]));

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
    }
