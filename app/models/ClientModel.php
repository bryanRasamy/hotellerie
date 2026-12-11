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

        private function conditions($filtres){
            $where=['c.supprime_le IS NULL'];
            $params=[];
            if ($filtres['q'] !== '') {
                $recherche='%' . $filtres['q'] . '%';
                $where[]="((c.prenom || ' ' || c.nom) LIKE ? OR (c.nom || ' ' || c.prenom) LIKE ? OR c.email LIKE ? OR REPLACE(c.telephone, ' ', '') LIKE ?)";
                array_push($params, $recherche, $recherche, $recherche, '%' . str_replace(' ', '', $filtres['q']) . '%');
            }
            if ($filtres['pays'] !== '') {
                $where[]='c.pays = ?';
                $params[]=$filtres['pays'];
            }
            if ($filtres['fidelite'] === 'reguliers') {
                $where[]='c.nbr_sejours >= 3';
            } elseif ($filtres['fidelite'] === 'nouveaux') {
                $where[]="c.cree_le >= datetime('now', '-30 days')";
            } elseif ($filtres['fidelite'] === 'sans') {
                $where[]='c.nbr_sejours = 0';
            }
            return [implode(' AND ', $where), $params];
        }

        public function compter($filtres){
            [$where, $params]=$this->conditions($filtres);
            $stmt=$this->db->prepare("SELECT COUNT(*) AS total FROM v_client_resume c WHERE $where");
            $stmt->execute($params);

            return (int) $stmt->fetch()['total'];
        }

        public function lister($filtres, $tri, $sens, $limite, $decalage){
            $colonnes=[
                'client' => ['c.nom', 'c.prenom'],
                'pays' => ['c.pays', 'c.nom'],
                'sejours' => ['c.nbr_sejours'],
                'dernier' => ['c.dernier_sejour'],
                'total' => ['c.total_depense']
            ];
            $sens=$sens === 'desc' ? 'DESC' : 'ASC';
            $ordre=implode(', ', array_map(function ($colonne) use ($sens) { return $colonne . ' ' . $sens; }, $colonnes[$tri] ?? $colonnes['client']));

            [$where, $params]=$this->conditions($filtres);
            $stmt=$this->db->prepare("
                SELECT c.*
                FROM v_client_resume c
                WHERE $where
                ORDER BY $ordre, c.id ASC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute(array_merge($params, [$limite, $decalage]));

            return $stmt->fetchAll();
        }

        public function getpays(){
            $stmt=$this->db->query("SELECT DISTINCT pays FROM client WHERE supprime_le IS NULL ORDER BY pays ASC");

            return array_column($stmt->fetchAll(), 'pays');
        }

        public function compterclients(){
            $stmt=$this->db->query("
                SELECT COUNT(*) AS total,
                       SUM(CASE WHEN strftime('%Y-%m', cree_le) = strftime('%Y-%m', 'now') THEN 1 ELSE 0 END) AS nouveaux
                FROM client
                WHERE supprime_le IS NULL
            ");

            return $stmt->fetch();
        }

        public function getclient($id){
            $stmt=$this->db->prepare("SELECT * FROM v_client_resume WHERE id = ? AND supprime_le IS NULL");
            $stmt->execute([$id]);

            return $stmt->fetch();
        }

        public function compterreservationsactives($id){
            $stmt=$this->db->prepare("
                SELECT COUNT(*) AS total FROM reservation
                WHERE id_client = ? AND supprime_le IS NULL AND statut IN ('en_attente', 'confirmee', 'en_cours')
            ");
            $stmt->execute([$id]);

            return (int) $stmt->fetch()['total'];
        }

        public function supprimer($id, $id_utilisateur){
            $stmt=$this->db->prepare("
                UPDATE client
                SET supprime_le = datetime('now'), supprime_par = ?
                WHERE id = ? AND supprime_le IS NULL
                      AND NOT EXISTS (
                          SELECT 1 FROM reservation r
                          WHERE r.id_client = client.id AND r.supprime_le IS NULL AND r.statut IN ('en_attente', 'confirmee', 'en_cours')
                      )
            ");
            $stmt->execute([$id_utilisateur, $id]);

            return $stmt->rowCount() > 0;
        }

        public function getclientsupprime($id){
            $stmt=$this->db->prepare("SELECT id, nom, prenom, email FROM client WHERE id = ? AND supprime_le IS NOT NULL");
            $stmt->execute([$id]);

            return $stmt->fetch();
        }

        public function restaurer($id){
            $stmt=$this->db->prepare("
                UPDATE client
                SET supprime_le = NULL, supprime_par = NULL
                WHERE id = ? AND supprime_le IS NOT NULL
                      AND NOT EXISTS (SELECT 1 FROM client c2 WHERE c2.email = client.email AND c2.supprime_le IS NULL)
            ");
            $stmt->execute([$id]);

            return $stmt->rowCount() > 0;
        }

        public function supprimerdefinitivement($id){
            $stmt=$this->db->prepare("
                DELETE FROM client
                WHERE id = ? AND supprime_le IS NOT NULL
                      AND NOT EXISTS (SELECT 1 FROM reservation r WHERE r.id_client = client.id)
            ");
            $stmt->execute([$id]);

            return $stmt->rowCount() > 0;
        }
    }
